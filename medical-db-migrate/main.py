"""
main.py  –  db_medical Migration API
"""
from contextlib import asynccontextmanager

from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse

import uvicorn

from app.config import settings
from app.database import check_connection
from app.routers import migrate, templates


@asynccontextmanager
async def lifespan(app: FastAPI):
    # Startup: verify DB
    if check_connection():
        print("✅ Database connection OK")
    else:
        print("⚠️  Database unreachable — check .env settings")
    yield
    # Shutdown (nothing to clean up)


app = FastAPI(
    title="db_medical Migration API",
    root_path=settings.app_root_path,
    description=(
        "Upload CSV or Excel files to migrate data into the **db_medical** database.\n\n"
        "### Supported tables\n"
        "- `drugs_store`\n"
        "- `patients`\n"
        "- `suppliers`\n"
        "- `users`\n\n"
        "### Workflow\n"
        "1. Download a CSV template from `/templates/<table>`.\n"
        "2. Fill in the data.\n"
        "3. POST the file to `/migrate/<table>`.\n"
        "4. Check the response for inserted / skipped counts and any row errors."
    ),
    version="1.0.0",
    lifespan=lifespan,
)

# ── CORS (adjust origins for production) ─────────────────────────────────────
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# ── Routers ───────────────────────────────────────────────────────────────────
app.include_router(migrate.router)
app.include_router(templates.router)


# ── Health check ──────────────────────────────────────────────────────────────
@app.get("/health", tags=["System"])
def health() -> JSONResponse:
    db_ok = check_connection()
    return JSONResponse(
        status_code=200 if db_ok else 503,
        content={"status": "ok" if db_ok else "db_unavailable", "db": db_ok},
    )


@app.get("/", tags=["System"])
def root() -> dict:
    return {
        "service": "db_medical Migration API",
        "docs": "/docs",
        "redoc": "/redoc",
        "health": "/health",
    }


if __name__ == "__main__":
    uvicorn.run(
        "main:app",
        host=settings.app_host,
        port=settings.app_port,
        reload=settings.debug,
    )
