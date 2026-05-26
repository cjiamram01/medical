from pydantic import BaseModel, Field, field_validator
from typing import Optional
from datetime import datetime, date


# ─────────────────────────────────────────────
# drugs_store
# ─────────────────────────────────────────────
class DrugStoreRow(BaseModel):
    drug_code: Optional[str] = Field(None, max_length=20)
    drug_name: Optional[str] = Field(None, max_length=200)
    drug_type: Optional[str] = Field(None, max_length=10)
    unit: Optional[str] = Field(None, max_length=10)
    min_stock: Optional[int] = None
    stock: Optional[int] = None
    bar_code: Optional[str] = Field(None, max_length=200)
    expire_day: Optional[int] = None

    @field_validator("min_stock", "stock", "expire_day", mode="before")
    @classmethod
    def coerce_int(cls, v):
        if v is None or v == "":
            return None
        return int(float(str(v)))


# ─────────────────────────────────────────────
# patients
# ─────────────────────────────────────────────
class PatientRow(BaseModel):
    code: Optional[str] = Field(None, max_length=50)
    first_name: Optional[str] = Field(None, max_length=200)
    last_name: Optional[str] = Field(None, max_length=200)
    department: Optional[str] = Field(None, max_length=20)
    position: Optional[str] = Field(None, max_length=20)
    gender: Optional[str] = Field(None, max_length=2)
    birth_date: Optional[datetime] = None
    customer_code: Optional[str] = Field(None, max_length=20)

    @field_validator("birth_date", mode="before")
    @classmethod
    def parse_birth_date(cls, v):
        if v is None or v == "":
            return None
        if isinstance(v, datetime):
            return v
        for fmt in ("%Y-%m-%d", "%d/%m/%Y", "%d-%m-%Y", "%Y/%m/%d"):
            try:
                return datetime.strptime(str(v), fmt)
            except ValueError:
                continue
        raise ValueError(f"Cannot parse birth_date: {v!r}")


# ─────────────────────────────────────────────
# suppliers
# ─────────────────────────────────────────────
class SupplierRow(BaseModel):
    code: Optional[str] = Field(None, max_length=20)
    supplier_name: Optional[str] = Field(None, max_length=200)
    address: Optional[str] = None
    district: Optional[str] = Field(None, max_length=100)
    province: Optional[str] = Field(None, max_length=100)
    tel_no: Optional[str] = Field(None, max_length=100)
    email: Optional[str] = Field(None, max_length=100)


# ─────────────────────────────────────────────
# users
# ─────────────────────────────────────────────
class UserRow(BaseModel):
    user_name: str = Field(..., max_length=150)
    staff_name: str = Field(..., max_length=300)
    description: str = Field(default="")
    photo_profile: str = Field(default="", max_length=200)
    created_date: Optional[date] = None
    role: str = Field(..., max_length=50)
    certificate_no: Optional[str] = Field(None, max_length=50)
    department: Optional[str] = Field(None, max_length=20)
    duty: Optional[str] = Field(None, max_length=200)

    @field_validator("created_date", mode="before")
    @classmethod
    def parse_created_date(cls, v):
        if v is None or v == "":
            return None
        if isinstance(v, (date, datetime)):
            return v if isinstance(v, date) else v.date()
        for fmt in ("%Y-%m-%d", "%d/%m/%Y", "%d-%m-%Y", "%Y/%m/%d"):
            try:
                return datetime.strptime(str(v), fmt).date()
            except ValueError:
                continue
        raise ValueError(f"Cannot parse created_date: {v!r}")


# ─────────────────────────────────────────────
# Generic API response
# ─────────────────────────────────────────────
class MigrateResponse(BaseModel):
    table: str
    file_name: str
    total_rows: int
    inserted: int
    skipped: int
    errors: list[dict]
    message: str
