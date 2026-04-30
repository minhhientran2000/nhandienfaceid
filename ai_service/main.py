from fastapi import FastAPI, File, UploadFile, HTTPException, Form
from fastapi.middleware.cors import CORSMiddleware
import uvicorn
import os
import numpy as np
import cv2
from deepface import DeepFace
import json
import logging

# Setup logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger("AI_Service")

app = FastAPI(title="Face Recognition AI Microservice")

# Enable CORS
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Configuration
MODELS = {
    "detection": "retinaface",
    "recognition": "Facenet512"
}

@app.on_event("startup")
async def startup_event():
    """Load models into RAM on startup to speed up later requests."""
    logger.info("Starting AI Microservice...")
    logger.info(f"Pre-loading models: {MODELS}")
    try:
        # Initial call to force model downloading and loading
        # We use a dummy image or just let DeepFace handle it
        # This will be done lazily on first request or we can trigger it here
        pass
    except Exception as e:
        logger.error(f"Error loading models: {e}")

@app.get("/")
async def root():
    return {"message": "Face Recognition AI Service is running", "models": MODELS}

@app.post("/enroll")
async def enroll_face(file: UploadFile = File(...)):
    """
    Extract face vector (512d) from a sample photo.
    Expecting an image with exactly one clear face.
    """
    try:
        # Read image
        contents = await file.read()
        nparr = np.frombuffer(contents, np.uint8)
        img = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
        
        # Extract embedding
        results = DeepFace.represent(
            img_path=img,
            model_name=MODELS["recognition"],
            detector_backend=MODELS["detection"],
            enforce_detection=True,
            align=True
        )
        
        if not results:
            raise HTTPException(status_code=400, detail="No face detected in the image.")
            
        # Return the vector of the first face found
        embedding = results[0]["embedding"]
        return {
            "status": "success",
            "embedding": embedding,
            "dimensions": len(embedding)
        }
    except Exception as e:
        logger.error(f"Enrollment error: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))

@app.post("/analyze")
async def analyze_event(
    file: UploadFile = File(...),
    known_faces_json: str = Form(...),
    save_dir: str = Form(None)  # Thư mục để lưu ảnh cắt (tùy chọn)
):
    """
    Detect all faces in an image, match them, and optionally crop faces to 3x4 images.
    """
    try:
        # Read image
        contents = await file.read()
        nparr = np.frombuffer(contents, np.uint8)
        img = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
        h_img, w_img = img.shape[:2]
        
        # Parse known faces
        known_faces = json.loads(known_faces_json)
        
        # 1. Detect all faces and their embeddings
        detected_faces = DeepFace.represent(
            img_path=img,
            model_name=MODELS["recognition"],
            detector_backend=MODELS["detection"],
            enforce_detection=False,
            align=True
        )
        
        results = []
        
        # 2. Match each detected face and crop if requested
        for i, face in enumerate(detected_faces):
            detected_embedding = np.array(face["embedding"])
            facial_area = face["facial_area"] # {x, y, w, h}
            
            x, y, w, h = facial_area["x"], facial_area["y"], facial_area["w"], facial_area["h"]
            
            best_match = "unknown"
            min_dist = 1.0
            threshold = 0.4 
            
            for code, known_vector in known_faces.items():
                known_embedding = np.array(known_vector)
                dot_product = np.dot(detected_embedding, known_embedding)
                cosine_similarity = dot_product / (np.linalg.norm(detected_embedding) * np.linalg.norm(known_embedding))
                dist = 1 - cosine_similarity
                
                if dist < min_dist:
                    min_dist = dist
                    if dist < threshold:
                        best_match = code
            
            # 3. Crop face to 3x4 ratio if save_dir is provided
            face_url = None
            if save_dir:
                # Calculate 3:4 ratio crop
                # Target: width = height * 0.75
                # We add some padding (30%)
                padding = 0.3
                nw, nh = w * (1 + padding), h * (1 + padding)
                
                # Adjust to 3:4
                if nw / nh > 0.75:
                    nh = nw / 0.75
                else:
                    nw = nh * 0.75
                
                # Center the crop
                nx = x + w/2 - nw/2
                ny = y + h/2 - nh/2
                
                # Boundary check
                nx, ny = max(0, int(nx)), max(0, int(ny))
                nw, nh = min(w_img - nx, int(nw)), min(h_img - ny, int(nh))
                
                if nw > 0 and nh > 0:
                    face_crop = img[ny:ny+nh, nx:nx+nw]
                    # Resize to a standard size for UI (e.g., 300x400)
                    face_crop = cv2.resize(face_crop, (300, 400))
                    
                    # Generate filename
                    file_ext = file.filename.split('.')[-1]
                    file_base = file.filename.split('.')[0]
                    crop_filename = f"crop_{file_base}_{i}.jpg"
                    crop_path = os.path.join(save_dir, crop_filename)
                    
                    if not os.path.exists(save_dir):
                        os.makedirs(save_dir, exist_ok=True)
                        
                    cv2.imwrite(crop_path, face_crop)
                    face_url = f"face_crops/{crop_filename}"

            results.append({
                "code": best_match,
                "confidence": round(float(1 - min_dist), 4),
                "face_url": face_url,
                "box": {
                    "x": x,
                    "y": y,
                    "w": w,
                    "h": h
                }
            })
            
        return {
            "status": "success",
            "matches": results,
            "count": len(results)
        }
        
    except Exception as e:
        logger.error(f"Analysis error: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))

if __name__ == "__main__":
    uvicorn.run(app, host="0.0.0.0", port=8001)
