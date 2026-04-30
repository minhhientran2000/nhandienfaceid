"""
Face Encoding Script - Build face encodings bank from sample photos.
Scans the Anh_Mau directory, parses filenames (Name_ID format),
and creates 128-dimensional face vectors for each member.
"""

import os
import sys
import json
import pickle
import requests
import argparse
import face_recognition
import numpy as np
from pathlib import Path


def load_config():
    """Load configuration from config.json."""
    config_path = Path(__file__).parent / "config.json"
    with open(config_path, "r", encoding="utf-8") as f:
        return json.load(f)
def load_existing_encodings(encodings_file):
    """Load existing encodings from file if it exists."""
    if os.path.exists(encodings_file):
        try:
            with open(encodings_file, "rb") as f:
                return pickle.load(f)
        except Exception as e:
            print(f"[WARNING] Could not load existing encodings: {e}")
    return {}


def parse_filename(filename):
    """
    Parse filename in format: Name_ID.ext
    Example: NguyenVanA_TM12.jpg -> ('NguyenVanA', 'TM12')
    Multiple photos of the same person share the same Name_ID.
    """
    stem = Path(filename).stem  # Remove extension
    parts = stem.rsplit("_", 1)  # Split from the right, max 1 split

    if len(parts) == 2:
        name = parts[0]
        code = parts[1]
        return name, code
    else:
        print(f"  [WARNING] Cannot parse filename: {filename}, skipping...")
        return None, None


def encode_faces_from_api(api_url, api_token, model="hog", target_member_code=None, existing_bank=None):
    """
    Fetch member photos metadata from Laravel API and create face encodings.
    """
    encodings_bank = existing_bank if existing_bank is not None else {}

    headers = {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "Authorization": f"Bearer {api_token}",
    }

    try:
        # Build training data URL from base process-result URL
        training_url = api_url.replace("process-result", "training-data")
        
        # Add filter if target member is specified
        if target_member_code:
            training_url += f"?code={target_member_code}"
            print(f"[INFO] Training ONLY member: {target_member_code}")
            
        print(f"[INFO] Fetching training data from: {training_url}")
        
        response = requests.get(training_url, headers=headers, timeout=30)
        if response.status_code != 200:
            print(f"[ERROR] Failed to fetch training data: {response.text}")
            return encodings_bank
            
        members_data = response.json()
        
        # If no members found and no target specified, something is wrong
        if not members_data:
            print("[WARNING] No members found to encode.")
            return encodings_bank

        print(f"[INFO] Processing {len(members_data)} member(s)")
        print("-" * 50)

        success_count = 0
        fail_count = 0

        for member in members_data:
            code = member["code"]
            name = member["name"]
            photos = member["photos"]
            
            print(f"  Member: {name} ({code}) - {len(photos)} photo(s)")
            
            if code not in encodings_bank:
                encodings_bank[code] = {
                    "name": name,
                    "encodings": []
                }

            for photo in photos:
                filepath = photo["path"]
                if not os.path.exists(filepath):
                    print(f"    [WARNING] File not found: {filepath}")
                    fail_count += 1
                    continue

                try:
                    # Load image and detect faces
                    image = face_recognition.load_image_file(filepath)
                    face_locations = face_recognition.face_locations(image, model=model)

                    if len(face_locations) == 0:
                        print(f"    [WARNING] No face detected in photo")
                        fail_count += 1
                        continue

                    # Encode the first face found
                    # Use num_jitters=10 to increase accuracy (slower but much better for tilted faces)
                    face_encoding = face_recognition.face_encodings(image, face_locations[:1], num_jitters=10)[0]
                    encodings_bank[code]["encodings"].append(face_encoding)
                    success_count += 1
                    print(f"    [OK] Encoded successfully (with jitter)")

                except Exception as e:
                    print(f"    [ERROR] Failed to process photo: {e}")
                    fail_count += 1

        print("-" * 50)
        print(f"[SUMMARY] Processed: {success_count} OK, {fail_count} failed")
        print(f"[SUMMARY] Total members in bank: {len(encodings_bank)}")

    except Exception as e:
        print(f"[ERROR] API request failed: {e}")

    return encodings_bank


def save_encodings(encodings_bank, output_file):
    """Save encodings bank to a pickle file."""
    with open(output_file, "wb") as f:
        pickle.dump(encodings_bank, f)
    print(f"[INFO] Encodings saved to: {output_file}")


def main():
    """Main entry point for face encoding."""
    parser = argparse.ArgumentParser(description="Encode faces from sample photos.")
    parser.add_argument("--code", type=str, help="Target member code to encode (optional)")
    args = parser.parse_args()

    print("=" * 60)
    print("  FACE ENCODING SCRIPT - Build Face Encodings Bank")
    print("=" * 60)

    config = load_config()
    output_file = Path(__file__).parent / config["encodings_file"]
    model = config.get("model", "hog")

    print(f"[CONFIG] Output file: {output_file}")
    print(f"[CONFIG] Detection model: {model}")
    if args.code:
        print(f"[CONFIG] Target Member: {args.code}")
    print()

    # Load existing bank to avoid rebuilding everything
    existing_bank = load_existing_encodings(str(output_file))
    if existing_bank:
        print(f"[INFO] Loaded {len(existing_bank)} members from existing bank.")

    # Build/Update encodings
    encodings_bank = encode_faces_from_api(
        config["laravel_api_url"], 
        config["api_token"], 
        model=model,
        target_member_code=args.code,
        existing_bank=existing_bank
    )

    if encodings_bank:
        save_encodings(encodings_bank, str(output_file))
        print()
        print("[DONE] Face encoding bank updated successfully!")
    else:
        print("[WARNING] No faces were encoded. Please check your sample photos.")


if __name__ == "__main__":
    main()
