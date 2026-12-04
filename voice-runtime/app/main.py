from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from app.routers import telephony, websocket, voice_profiles

app = FastAPI(
    title="AI Voice Agent Platform - Live Voice Runtime",
    version="1.0.0",
    description="Real-time voice streaming service with consented voice cloning and sub-second latency."
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

app.include_router(telephony.router)
app.include_router(websocket.router)
app.include_router(voice_profiles.router)

@app.get("/health")
async def health_check():
    return {
        "status": "healthy",
        "service": "voice-runtime",
        "version": "1.0.0",
        "target_latency": "< 1000ms",
    }
