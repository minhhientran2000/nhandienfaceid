"""
Face Recognition Script - Analyze event photos and identify faces.
Reads event photos from Su_Kien directory, detects faces,
matches against the encodings bank, and sends results to Laravel API.
"""

import os
import sys
import json
import pickle
import requests
import face_recognition
import numpy as np
import argparse
from pathlib import Path
from PIL import Image, ImageOps


def load_config():
    """Load configuration from config.json."""
    config_path = Path(__file__).parent / "config.json"
    with open(config_path, "r", encoding="utf-8") as f:
        return json.load(f)


def load_encodings(encodings_file):
    """Load the face encodings bank from pickle file."""
    if not os.path.exists(encodings_file):
        print(f"[ERROR] Encodings file not found: {encodings_file}")
        print("  Please run encode_faces.py first!")
        sys.exit(1)

    with open(encodings_file, "rb") as f:
        encodings_bank = pickle.load(f)

    print(f"[INFO] Loaded {len(encodings_bank)} member(s) from encodings bank")
    return encodings_bank


def get_image_dimensions(image_path):
    """Get image width and height (handling orientation)."""
    with Image.open(image_path) as img:
        img = ImageOps.exif_transpose(img)
        return img.width, img.height


def recognize_faces_in_photo(image_path, encodings_bank, tolerance=0.5, model="hog"):
    """
    Detect and recognize faces in a single photo.

    Returns:
        list of dict: Each dict contains:
            - member_code: str or None (if unknown)
            - member_name: str or 'Chưa rõ'
            - x_percent, y_percent, width_percent, height_percent: float
    """
    results = []

    try:
        # Load image with PIL to handle EXIF orientation
        with Image.open(image_path) as img:
            img = ImageOps.exif_transpose(img)
            img_width, img_height = img.size
            # Convert to RGB for face_recognition
            image_rgb = np.array(img.convert("RGB"))

        # Detect face locations
        # Upsample 1 time to help find smaller/angled faces
        face_locations = face_recognition.face_locations(image_rgb, number_of_times_to_upsample=1, model=model)

        # Filter out small detections (potentially false positives like flowers/noise)
        # Min size: 2% of image dimension
        min_h = img_height * 0.02
        min_w = img_width * 0.02
        face_locations = [
            loc for loc in face_locations 
            if (loc[2] - loc[0]) > min_h and (loc[1] - loc[3]) > min_w
        ]

        if not face_locations:
            return results

        # Prepare face crops directory
        # We assume image_path is .../storage/app/public/events/{event_id}/{filename}
        # We want to save crops to .../storage/app/public/face_crops/{event_id}/
        img_path_obj = Path(image_path)
        event_id_str = img_path_obj.parent.name
        crops_dir = img_path_obj.parent.parent.parent / "face_crops" / event_id_str
        crops_dir.mkdir(parents=True, exist_ok=True)

        # Encode detected faces
        face_encodings = face_recognition.face_encodings(image_rgb, face_locations)

        # Build known encodings list for comparison
        known_codes = []
        known_names = []
        known_encodings = []

        for code, data in encodings_bank.items():
            for encoding in data["encodings"]:
                known_codes.append(code)
                known_names.append(data["name"])
                known_encodings.append(encoding)

        # Match each detected face
        for i, (face_encoding, face_location) in enumerate(zip(face_encodings, face_locations)):
            top, right, bottom, left = face_location

            # --- CROP FACE (Target 3x4 Ratio) ---
            f_width = right - left
            f_height = bottom - top
            center_x = (left + right) / 2
            center_y = (top + bottom) / 2
            
            # We want the face to occupy about 55% of the crop width
            target_width = f_width / 0.55
            target_height = target_width * (4/3) # 3:4 ratio
            
            # If target height is too small for the face, scale up
            if target_height < f_height / 0.65:
                target_height = f_height / 0.65
                target_width = target_height * (3/4)

            c_left = int(max(0, center_x - target_width / 2))
            c_top = int(max(0, center_y - target_height * 0.45)) # Face slightly above center
            c_right = int(min(img_width, c_left + target_width))
            c_bottom = int(min(img_height, c_top + target_height))
            
            # Recalculate to maintain ratio if hitting edges
            actual_w = c_right - c_left
            actual_h = c_bottom - c_top
            
            # Crop
            face_crop = img.crop((c_left, c_top, c_right, c_bottom))
            
            # Save crop with unique name
            crop_filename = f"crop_{img_path_obj.stem}_{i}.jpg"
            crop_path = crops_dir / crop_filename
            # Resize to a standard size for consistency (e.g., 300x400)
            face_crop = face_crop.resize((300, 400), Image.Resampling.LANCZOS)
            face_crop.convert("RGB").save(crop_path, "JPEG", quality=95)
            
            # Relative path for Laravel storage
            relative_crop_path = f"face_crops/{event_id_str}/{crop_filename}"

            # Calculate percentage coordinates
            x_percent = round((left / img_width) * 100, 4)
            y_percent = round((top / img_height) * 100, 4)
            width_percent = round(((right - left) / img_width) * 100, 4)
            height_percent = round(((bottom - top) / img_height) * 100, 4)

            # Compare with known faces
            member_code = None
            member_name = "Chưa rõ"

            if known_encodings:
                # Calculate face distances
                face_distances = face_recognition.face_distance(known_encodings, face_encoding)
                best_match_index = np.argmin(face_distances)

                if face_distances[best_match_index] <= tolerance:
                    member_code = known_codes[best_match_index]
                    member_name = known_names[best_match_index]

            results.append({
                "member_code": member_code,
                "member_name": member_name,
                "x_percent": x_percent,
                "y_percent": y_percent,
                "width_percent": width_percent,
                "height_percent": height_percent,
                "face_crop_path": relative_crop_path,
            })

    except Exception as e:
        print(f"    [ERROR] Failed to process {image_path}: {e}")

    return results


def send_results_to_api(api_url, api_token, event_name, photo_filename, img_width, img_height, tags):
    """Send recognition results to Laravel API via webhook."""
    payload = {
        "event_name": event_name,
        "photo": {
            "filename": photo_filename,
            "width": img_width,
            "height": img_height,
        },
        "tags": tags,
    }

    headers = {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "Authorization": f"Bearer {api_token}",
    }

    try:
        response = requests.post(api_url, json=payload, headers=headers, timeout=30)
        if response.status_code == 200:
            print(f"    [API] Sent successfully -> {response.json().get('message', 'OK')}")
            return True
        else:
            print(f"    [API] Failed (HTTP {response.status_code}): {response.text}")
            return False
    except requests.exceptions.ConnectionError:
        print(f"    [API] Connection refused. Is Laravel running?")
        return False
    except Exception as e:
        print(f"    [API] Error: {e}")
        return False


def send_progress_to_api(api_url, api_token, event_id, status, percent):
    """Send analysis progress to Laravel API."""
    # Build progress URL from base process-result URL
    progress_url = api_url.replace("process-result", "progress")
    
    payload = {
        "event_id": event_id,
        "status": status,
        "percent": percent,
    }

    headers = {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "Authorization": f"Bearer {api_token}",
    }

    try:
        requests.post(progress_url, json=payload, headers=headers, timeout=5)
    except Exception:
        pass  # Progress reporting is non-critical


def process_event_folder(event_dir, event_name, encodings_bank, config, specific_photos=None):
    """Process all photos in an event folder."""
    supported_extensions = {".jpg", ".jpeg", ".png", ".bmp", ".webp"}
    
    if specific_photos:
        photos = [p for p in specific_photos if Path(p).suffix.lower() in supported_extensions]
    else:
        photos = [
            f for f in os.listdir(event_dir)
            if Path(f).suffix.lower() in supported_extensions
        ]

    if not photos:
        print(f"  [WARNING] No photos found in event: {event_name}")
        return

    print(f"\n  Event: {event_name} ({len(photos)} photo(s))")
    print(f"  {'─' * 40}")

    tolerance = config.get("tolerance", 0.5)
    model = config.get("model", "hog")
    api_url = config["laravel_api_url"]
    api_token = config["api_token"]
    event_id = config.get("current_event_id")  # We'll pass this via CLI if needed

    total_photos = len(photos)
    for i, photo_filename in enumerate(sorted(photos)):
        photo_path = os.path.join(event_dir, photo_filename)
        print(f"    Analyzing: {photo_filename}...")

        # Update progress if event_id is known
        if event_id:
            current_percent = 20 + int((i / total_photos) * 70)
            send_progress_to_api(api_url, api_token, event_id, f"Đang xử lý {photo_filename}...", current_percent)

        # Get image dimensions
        img_width, img_height = get_image_dimensions(photo_path)

        # Recognize faces
        tags = recognize_faces_in_photo(photo_path, encodings_bank, tolerance, model)

        if tags:
            identified = sum(1 for t in tags if t["member_code"] is not None)
            unknown = len(tags) - identified
            print(f"      Found {len(tags)} face(s): {identified} identified, {unknown} unknown")

            for tag in tags:
                status = f"{tag['member_name']} ({tag['member_code']})" if tag["member_code"] else "Chưa rõ"
                print(f"        - {status} @ ({tag['x_percent']}%, {tag['y_percent']}%)")

            # Send to Laravel API
            send_results_to_api(api_url, api_token, event_name, photo_filename, img_width, img_height, tags)
        else:
            print(f"      No faces detected")


def main():
    """Main entry point for face recognition."""
    parser = argparse.ArgumentParser(description="Face Recognition Script")
    parser.add_argument("--event-dir", type=str, help="Path to the event directory to process")
    parser.add_argument("--event-name", type=str, help="Name of the event")
    parser.add_argument("--event-id", type=int, help="Database ID of the event")
    parser.add_argument("--photos", type=str, nargs="*", help="Specific filenames to process (space separated)")
    args = parser.parse_args()

    print("=" * 60)
    print("  FACE RECOGNITION SCRIPT - Analyze Event Photos")
    print("=" * 60)

    config = load_config()
    encodings_file = Path(__file__).parent / config["encodings_file"]

    # Inject CLI args into config for easier access
    if args.event_id:
        config["current_event_id"] = args.event_id
    
    # Load encodings bank
    encodings_bank = load_encodings(str(encodings_file))

    if args.event_dir and args.event_name:
        # Process a specific event directory passed via CLI
        if not os.path.exists(args.event_dir):
            print(f"[ERROR] Event directory not found: {args.event_dir}")
            sys.exit(1)
        
        # If specific photos are provided, only process those
        if args.photos:
            print(f"[INFO] Processing {len(args.photos)} specific photo(s)")
            process_event_folder(args.event_dir, args.event_name, encodings_bank, config, specific_photos=args.photos)
        else:
            process_event_folder(args.event_dir, args.event_name, encodings_bank, config)
    else:
        # Process all event folders in the configured directory
        events_dir = Path(__file__).parent / config["events_photos_dir"]
        print(f"[CONFIG] Events dir: {events_dir}")
        
        if not os.path.exists(events_dir):
            print(f"[ERROR] Events directory not found: {events_dir}")
            sys.exit(1)

        event_folders = [
            d for d in os.listdir(events_dir)
            if os.path.isdir(os.path.join(events_dir, d))
        ]

        if not event_folders:
            print("[WARNING] No event folders found.")
            return

        print(f"\n[INFO] Found {len(event_folders)} event(s) to process")

        for event_name in sorted(event_folders):
            event_path = os.path.join(events_dir, event_name)
            process_event_folder(event_path, event_name, encodings_bank, config)

    print("\n" + "=" * 60)
    print("  [DONE] Processing completed!")
    print("=" * 60)


if __name__ == "__main__":
    main()
