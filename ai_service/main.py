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
    known_faces_json: str = Form(...) # Expecting JSON string of { "member_code": [vector], ... }
):
    """
    Detect all faces in an image and match them against known vectors.
    Uses RetinaFace for high accuracy in crowds.
    """
    try:
        # Read image
        contents = await file.read()
        nparr = np.frombuffer(contents, np.uint8)
        img = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
        
        # Parse known faces
        known_faces = json.loads(known_faces_json)
        
        # 1. Detect all faces and their embeddings
        detected_faces = DeepFace.represent(
            img_path=img,
            model_name=MODELS["recognition"],
            detector_backend=MODELS["detection"],
            enforce_detection=False, # We want all potential faces
            align=True
        )
        
        results = []
        
        # 2. Match each detected face with known vectors
        for face in detected_faces:
            detected_embedding = np.array(face["embedding"])
            facial_area = face["facial_area"] # {x, y, w, h}
            
            best_match = "unknown"
            min_dist = 1.0 # Facenet512 uses cosine distance usually
            
            # Threshold for Facenet512 (can be tuned)
            # Cosine distance threshold is typically around 0.3 - 0.4
            threshold = 0.4 
            
            for code, known_vector in known_faces.items():
                known_embedding = np.array(known_vector)
                
                # Manual Cosine Distance calculation for speed
                dot_product = np.dot(detected_embedding, known_embedding)
                norm_a = np.linalg.norm(detected_embedding)
                norm_b = np.linalg.norm(known_embedding)
                cosine_similarity = dot_product / (norm_a * norm_b)
                dist = 1 - cosine_similarity
                
                if dist < min_dist:
                    min_dist = dist
                    if dist < threshold:
                        best_match = code
            
            results.append({
                "code": best_match,
                "confidence": 1 - min_dist,
                "box": {
                    "x": facial_area["x"],
                    "y": facial_area["y"],
                    "w": facial_area["w"],
                    "h": facial_area["h"]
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
