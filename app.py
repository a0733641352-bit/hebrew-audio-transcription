import os, uuid
from pathlib import Path
from fastapi import FastAPI, UploadFile, File, HTTPException
from faster_whisper import WhisperModel

DATA_DIR = Path(os.getenv("DATA_DIR", "/var/data"))
AUDIO_DIR = DATA_DIR / "audio"
TEXT_DIR = DATA_DIR / "transcripts"
AUDIO_DIR.mkdir(parents=True, exist_ok=True)
TEXT_DIR.mkdir(parents=True, exist_ok=True)

MODEL_SIZE = os.getenv("WHISPER_MODEL", "tiny")
COMPUTE_TYPE = os.getenv("WHISPER_COMPUTE_TYPE", "int8")
model = WhisperModel(MODEL_SIZE, device="cpu", compute_type=COMPUTE_TYPE)

app = FastAPI(title="Hebrew Audio Transcription")

@app.get("/health")
def health():
    return {"status": "ok", "model": MODEL_SIZE}

@app.post("/transcribe")
async def transcribe(file: UploadFile = File(...)):
    suffix = Path(file.filename or "audio.bin").suffix.lower()
    if suffix not in {".wav", ".mp3", ".m4a", ".ogg", ".webm", ".mp4", ".mpeg", ".mpga", ".flac"}:
        suffix = ".audio"
    recording_id = uuid.uuid4().hex
    audio_path = AUDIO_DIR / f"{recording_id}{suffix}"
    text_path = TEXT_DIR / f"{recording_id}.txt"
    size = 0
    try:
        with audio_path.open("wb") as out:
            while chunk := await file.read(1024 * 1024):
                size += len(chunk)
                if size > 50 * 1024 * 1024:
                    raise HTTPException(status_code=413, detail="הקובץ גדול מדי")
                out.write(chunk)
        segments, info = model.transcribe(str(audio_path), language="he", beam_size=5, vad_filter=True)
        parts = [segment.text.strip() for segment in segments if segment.text.strip()]
        text = " ".join(parts).strip()
        if not text:
            raise HTTPException(status_code=422, detail="לא זוהה דיבור בהקלטה")
        text_path.write_text(text + "\n", encoding="utf-8")
        return {"success": True, "id": recording_id, "text": text, "language": info.language,
                "duration": round(info.duration, 2), "text_url": f"/files/{recording_id}.txt"}
    except HTTPException:
        raise
    except Exception as exc:
        raise HTTPException(status_code=500, detail=f"שגיאת תמלול: {type(exc).__name__}") from exc
    finally:
        await file.close()

@app.get("/files/{name}")
def get_text(name: str):
    if not name.endswith(".txt") or Path(name).name != name:
        raise HTTPException(status_code=400, detail="שם קובץ לא תקין")
    path = TEXT_DIR / name
    if not path.is_file():
        raise HTTPException(status_code=404, detail="הקובץ לא נמצא")
    from fastapi.responses import FileResponse
    return FileResponse(path, media_type="text/plain; charset=utf-8", filename=name)
