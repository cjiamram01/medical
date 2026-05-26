"""
routers/migrate.py
All /migrate endpoints — one per table + a generic upload route.
"""
from fastapi import APIRouter, Depends, File, HTTPException, UploadFile, status
from sqlalchemy.orm import Session

from app.database import get_db
from app.migrate_service import TABLE_CONFIG, migrate_file
from app.schemas import MigrateResponse

router = APIRouter(prefix="/migrate", tags=["Migration"])

_MAX_FILE_SIZE = 10 * 1024 * 1024  # 10 MB


async def _read_upload(file: UploadFile) -> bytes:
    content = await file.read()
    if len(content) > _MAX_FILE_SIZE:
        raise HTTPException(
            status_code=status.HTTP_413_REQUEST_ENTITY_TOO_LARGE,
            detail="File exceeds the 10 MB limit.",
        )
    return content


# ── Generic endpoint (table chosen by query-param) ────────────────────────────
@router.post(
    "/upload",
    response_model=MigrateResponse,
    summary="Upload CSV/Excel and migrate to any supported table",
)
async def upload_and_migrate(
    table_name: str,
    file: UploadFile = File(..., description="CSV or Excel file"),
    db: Session = Depends(get_db),
) -> MigrateResponse:
    if table_name not in TABLE_CONFIG:
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail=f"Unknown table '{table_name}'. Supported: {list(TABLE_CONFIG)}",
        )
    content = await _read_upload(file)
    try:
        return migrate_file(
            db=db,
            table_name=table_name,
            filename=file.filename or "upload",
            content=content,
        )
    except ValueError as exc:
        raise HTTPException(status_code=status.HTTP_400_BAD_REQUEST, detail=str(exc))


# ── Table-specific endpoints ──────────────────────────────────────────────────
@router.post(
    "/drugs-store",
    response_model=MigrateResponse,
    summary="Migrate CSV/Excel → drugs_store",
)
async def migrate_drugs_store(
    file: UploadFile = File(...),
    db: Session = Depends(get_db),
) -> MigrateResponse:
    content = await _read_upload(file)
    try:
        return migrate_file(
            db=db,
            table_name="drugs_store",
            filename=file.filename or "upload",
            content=content,
        )
    except ValueError as exc:
        raise HTTPException(status_code=status.HTTP_400_BAD_REQUEST, detail=str(exc))


@router.post(
    "/patients",
    response_model=MigrateResponse,
    summary="Migrate CSV/Excel → patients",
)
async def migrate_patients(
    file: UploadFile = File(...),
    db: Session = Depends(get_db),
) -> MigrateResponse:
    content = await _read_upload(file)
    try:
        return migrate_file(
            db=db,
            table_name="patients",
            filename=file.filename or "upload",
            content=content,
        )
    except ValueError as exc:
        raise HTTPException(status_code=status.HTTP_400_BAD_REQUEST, detail=str(exc))


@router.post(
    "/suppliers",
    response_model=MigrateResponse,
    summary="Migrate CSV/Excel → suppliers",
)
async def migrate_suppliers(
    file: UploadFile = File(...),
    db: Session = Depends(get_db),
) -> MigrateResponse:
    content = await _read_upload(file)
    try:
        return migrate_file(
            db=db,
            table_name="suppliers",
            filename=file.filename or "upload",
            content=content,
        )
    except ValueError as exc:
        raise HTTPException(status_code=status.HTTP_400_BAD_REQUEST, detail=str(exc))


@router.post(
    "/users",
    response_model=MigrateResponse,
    summary="Migrate CSV/Excel → users",
)
async def migrate_users(
    file: UploadFile = File(...),
    db: Session = Depends(get_db),
) -> MigrateResponse:
    content = await _read_upload(file)
    try:
        return migrate_file(
            db=db,
            table_name="users",
            filename=file.filename or "upload",
            content=content,
        )
    except ValueError as exc:
        raise HTTPException(status_code=status.HTTP_400_BAD_REQUEST, detail=str(exc))


# ── Utility: list supported tables ───────────────────────────────────────────
@router.get(
    "/tables",
    summary="List all supported target tables",
)
def list_tables() -> dict:
    return {"supported_tables": list(TABLE_CONFIG.keys())}
