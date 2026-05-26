"""
routers/templates.py
Serve downloadable CSV templates for each target table.
"""
import io
import csv
from fastapi import APIRouter
from fastapi.responses import StreamingResponse

router = APIRouter(prefix="/templates", tags=["CSV Templates"])

# Column headers mirror the DB schema exactly
TEMPLATES: dict[str, list[str]] = {
    "drugs_store": [
        "drug_code", "drug_name", "drug_type", "unit",
        "min_stock", "stock", "bar_code", "expire_day",
    ],
    "patients": [
        "code", "first_name", "last_name", "department",
        "position", "gender", "birth_date", "customer_code",
    ],
    "suppliers": [
        "code", "supplier_name", "address", "district",
        "province", "tel_no", "email",
    ],
    "users": [
        "user_name", "staff_name", "description", "photo_profile",
        "created_date", "role", "certificate_no", "department", "duty",
    ],
}

# One illustrative sample row per table
SAMPLE_ROWS: dict[str, list[list[str]]] = {
    "drugs_store": [
        ["DRG001", "Amoxicillin 500mg", "TAB", "Box", "10", "50", "8850001234567", "365"],
    ],
    "patients": [
        ["P00001", "สมชาย", "ใจดี", "OPD", "Staff", "M", "1990-01-15", "CUST001"],
    ],
    "suppliers": [
        ["SUP001", "บริษัท ยาดี จำกัด", "123 ถ.สุขุมวิท", "คลองเตย", "กรุงเทพฯ", "02-123-4567", "info@yadi.co.th"],
    ],
    "users": [
        ["nurse01", "พยาบาล สมหญิง", "Registered Nurse", "", "2024-01-01", "nurse", "RN12345", "IPD", "General Nursing"],
    ],
}


def _make_csv(table: str) -> bytes:
    buf = io.StringIO()
    writer = csv.writer(buf)
    writer.writerow(TEMPLATES[table])
    writer.writerows(SAMPLE_ROWS.get(table, []))
    return buf.getvalue().encode("utf-8-sig")  # BOM for Thai Excel compatibility


def _csv_response(table: str) -> StreamingResponse:
    data = _make_csv(table)
    return StreamingResponse(
        io.BytesIO(data),
        media_type="text/csv; charset=utf-8",
        headers={"Content-Disposition": f'attachment; filename="template_{table}.csv"'},
    )


@router.get("/drugs-store", summary="Download CSV template for drugs_store")
def template_drugs_store() -> StreamingResponse:
    return _csv_response("drugs_store")


@router.get("/patients", summary="Download CSV template for patients")
def template_patients() -> StreamingResponse:
    return _csv_response("patients")


@router.get("/suppliers", summary="Download CSV template for suppliers")
def template_suppliers() -> StreamingResponse:
    return _csv_response("suppliers")


@router.get("/users", summary="Download CSV template for users")
def template_users() -> StreamingResponse:
    return _csv_response("users")


@router.get("/all", summary="List all available template endpoints")
def list_templates() -> dict:
    return {
        "templates": {
            table: f"/templates/{table.replace('_', '-')}"
            for table in TEMPLATES
        }
    }
