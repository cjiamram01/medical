"""
migrate_service.py
Core logic: parse CSV/Excel → validate → bulk-insert into MySQL.
"""
from __future__ import annotations

import io
import math
from typing import Any

import pandas as pd
from pydantic import ValidationError
from sqlalchemy import text
from sqlalchemy.orm import Session

from app.schemas import (
    DrugStoreRow,
    MigrateResponse,
    PatientRow,
    SupplierRow,
    UserRow,
)

# ── Table registry ────────────────────────────────────────────────────────────
TABLE_CONFIG: dict[str, dict[str, Any]] = {
    "drugs_store": {
        "schema": DrugStoreRow,
        "insert_sql": text(
            """
            INSERT INTO drugs_store
                (drug_code, drug_name, drug_type, unit,
                 min_stock, stock, bar_code, expire_day)
            VALUES
                (:drug_code, :drug_name, :drug_type, :unit,
                 :min_stock, :stock, :bar_code, :expire_day)
            """
        ),
    },
    "patients": {
        "schema": PatientRow,
        "insert_sql": text(
            """
            INSERT INTO patients
                (code, first_name, last_name, department,
                 position, gender, birth_date, customer_code)
            VALUES
                (:code, :first_name, :last_name, :department,
                 :position, :gender, :birth_date, :customer_code)
            """
        ),
    },
    "suppliers": {
        "schema": SupplierRow,
        "insert_sql": text(
            """
            INSERT INTO suppliers
                (code, supplier_name, address, district,
                 province, tel_no, email)
            VALUES
                (:code, :supplier_name, :address, :district,
                 :province, :tel_no, :email)
            """
        ),
    },
    "users": {
        "schema": UserRow,
        "insert_sql": text(
            """
            INSERT INTO users
                (user_name, staff_name, description, photo_profile,
                 created_date, role, certificate_no, department, duty)
            VALUES
                (:user_name, :staff_name, :description, :photo_profile,
                 :created_date, :role, :certificate_no, :department, :duty)
            """
        ),
    },
}

SUPPORTED_EXTENSIONS = {".csv", ".xlsx", ".xls"}


# ── Helpers ───────────────────────────────────────────────────────────────────

def _read_file(filename: str, content: bytes) -> pd.DataFrame:
    """Read CSV or Excel bytes into a DataFrame."""
    ext = "." + filename.rsplit(".", 1)[-1].lower()
    if ext not in SUPPORTED_EXTENSIONS:
        raise ValueError(
            f"Unsupported file type '{ext}'. "
            f"Allowed: {', '.join(SUPPORTED_EXTENSIONS)}"
        )
    if ext == ".csv":
        return pd.read_csv(io.BytesIO(content), dtype=str, keep_default_na=False)
    return pd.read_excel(io.BytesIO(content), dtype=str, keep_default_na=False)


def _clean_nan(value: Any) -> Any:
    """Replace float NaN / 'nan' strings with None for SQL."""
    if value is None:
        return None
    if isinstance(value, float) and math.isnan(value):
        return None
    if isinstance(value, str) and value.strip().lower() in ("nan", "none", ""):
        return None
    return value


def _row_to_dict(row: pd.Series) -> dict[str, Any]:
    return {k: _clean_nan(v) for k, v in row.to_dict().items()}


# ── Main service ──────────────────────────────────────────────────────────────

def migrate_file(
    *,
    db: Session,
    table_name: str,
    filename: str,
    content: bytes,
) -> MigrateResponse:
    """
    Parse *content* (CSV/Excel) and insert valid rows into *table_name*.
    Returns a MigrateResponse summary (no exception raised on row errors).
    """
    if table_name not in TABLE_CONFIG:
        raise ValueError(
            f"Unknown table '{table_name}'. "
            f"Supported: {list(TABLE_CONFIG.keys())}"
        )

    config = TABLE_CONFIG[table_name]
    SchemaModel = config["schema"]
    insert_sql = config["insert_sql"]

    # ── 1. Parse file ─────────────────────────────────────────────────────────
    df = _read_file(filename, content)
    df.columns = [c.strip().lower().replace(" ", "_") for c in df.columns]

    total_rows = len(df)
    inserted = 0
    skipped = 0
    errors: list[dict] = []

    # ── 2. Validate & insert row-by-row ──────────────────────────────────────
    for idx, raw_row in df.iterrows():
        row_num = int(idx) + 2  # 1-based, header is row 1
        raw = _row_to_dict(raw_row)
        try:
            validated = SchemaModel(**raw)
            params = validated.model_dump()
            db.execute(insert_sql, params)
            inserted += 1
        except (ValidationError, ValueError, TypeError) as exc:
            skipped += 1
            errors.append({"row": row_num, "error": str(exc), "data": raw})

    # ── 3. Commit or rollback ────────────────────────────────────────────────
    if inserted > 0:
        db.commit()
    else:
        db.rollback()

    message = (
        f"Migration complete. {inserted}/{total_rows} rows inserted"
        + (f", {skipped} skipped." if skipped else ".")
    )

    return MigrateResponse(
        table=table_name,
        file_name=filename,
        total_rows=total_rows,
        inserted=inserted,
        skipped=skipped,
        errors=errors,
        message=message,
    )
