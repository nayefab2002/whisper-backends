import requests
from fastapi import FastAPI, HTTPException, UploadFile, File, logger, Form
from fastapi.responses import JSONResponse
import os
import uvicorn
import openai
import httpx
app = FastAPI()
openaiModel = "whisper-1"
client = openai.AsyncOpenAI(api_key="")
@app.post("/transcribe")
async def transcribe_audio(file: UploadFile = File(...),job_id: str = Form(...)):
    temp_file = f"temp_{file.filename}"
    print(f"Received file: {file.filename} for job_id: {job_id}")
    try:
        with open(temp_file, "wb") as buffer:
            buffer.write(await file.read())
        
        logger.logger.info(f"Starting transcription for job {job_id}")
        
        # Transcribe the audio
        print(f"Transcribing file: {temp_file}")
        #result = model.transcribe(temp_file)
        result = await client.audio.transcriptions.create(
            file=open(temp_file, "rb"),
            model=openaiModel,
        )
       
        transcription = result.text
        print(f"Transcription result: {transcription}")
    
        logger.logger.info(f"Completed transcription for job {job_id}")
        
       
         # Send back to Laravel
        async with httpx.AsyncClient(timeout=30.0) as http_client:
            response = await http_client.post(
            "http://127.0.0.1:8000/api/transcription-callback",
            json={
                "job_id": job_id,
                "transcription": transcription, 
                "status": "completed",
            }
            )
            response.raise_for_status()
            logger.logger.info(f"Sent transcription result back to Laravel for job {job_id}")
    
        return {"status": "success", "message": "Transcription completed"}
    except Exception as e:
        logger.logger.error(f"Error processing job {job_id}: {str(e)}")
        # if os.path.exists(temp_file):
        #     os.remove(temp_file)
            
        return {
            "job_id": job_id,
            "status": "failed",
            "error": str(e)
        }
  

     
@app.get("/health")
async def status():
    return {"status": "Whisper service is running"}
    
if __name__ == "__main__":
    uvicorn.run(app, port=9000)
    logger.logger.info("Whisper service started on http://localhost:9000")
    logger.logger.info("Ready to accept audio transcription requests")