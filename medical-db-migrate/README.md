# db_medical Migration API

FastAPI service for migrating **CSV / Excel** data into the `db_medical` MySQL database.

---

## Project structure

```
db_medical_migrate/
├── main.py                        # FastAPI app entry point
├── requirements.txt
├── .env.example                   # Copy to .env and fill in credentials
├── csv_templates/                 # Ready-to-use import templates
│   ├── template_drugs_store.csv
│   ├── template_patients.csv
│   ├── template_suppliers.csv
│   └── template_users.csv
└── app/
    ├── config.py                  # Pydantic settings (reads .env)
    ├── database.py                # SQLAlchemy engine + session
    ├── schemas.py                 # Pydantic row validators
    ├── migrate_service.py         # Core parse → validate → insert logic
    └── routers/
        ├── migrate.py             # POST /migrate/* endpoints
        └── templates.py           # GET /templates/* endpoints
```

---

## Quick start

```bash
# 1. Clone / copy project
cd db_medical_migrate

# 2. Create virtual environment
python -m venv .venv
source .venv/bin/activate        # Windows: .venv\Scripts\activate

# 3. Install dependencies
pip install -r requirements.txt

# 4. Configure database
cp .env.example .env
# Edit .env — set DB_HOST, DB_USER, DB_PASSWORD, DB_NAME

# 5. Run
uvicorn main:app --reload
```

API docs at **http://localhost:8000/docs**

---

## API endpoints

### Migration (POST)

| Endpoint | Table |
|---|---|
| `POST /migrate/drugs-store` | `drugs_store` |
| `POST /migrate/patients` | `patients` |
| `POST /migrate/suppliers` | `suppliers` |
| `POST /migrate/users` | `users` |
| `POST /migrate/upload?table_name=<table>` | Any of the above |

**Request:** `multipart/form-data` with field `file` (`.csv`, `.xlsx`, `.xls`)

**Response:**
```json
{
  "table": "drugs_store",
  "file_name": "drugs_jan2025.csv",
  "total_rows": 100,
  "inserted": 98,
  "skipped": 2,
  "errors": [
    { "row": 15, "error": "...", "data": { ... } }
  ],
  "message": "Migration complete. 98/100 rows inserted, 2 skipped."
}
```

### CSV Templates (GET)

| Endpoint | Downloads |
|---|---|
| `GET /templates/drugs-store` | `template_drugs_store.csv` |
| `GET /templates/patients` | `template_patients.csv` |
| `GET /templates/suppliers` | `template_suppliers.csv` |
| `GET /templates/users` | `template_users.csv` |

### System

| Endpoint | Purpose |
|---|---|
| `GET /health` | DB connectivity check |
| `GET /docs` | Swagger UI |
| `GET /redoc` | ReDoc |

---

## CSV column reference

### drugs_store
| Column | Type | Required | Notes |
|---|---|---|---|
| drug_code | varchar(20) | | |
| drug_name | varchar(200) | | |
| drug_type | varchar(10) | | e.g. TAB, CAP, SYR |
| unit | varchar(10) | | e.g. Box, Strip |
| min_stock | int | | |
| stock | int | | |
| bar_code | varchar(200) | | |
| expire_day | int | | Number of days until expiry |

### patients
| Column | Type | Required | Notes |
|---|---|---|---|
| code | varchar(50) | | |
| first_name | varchar(200) | | |
| last_name | varchar(200) | | |
| department | varchar(20) | | |
| position | varchar(20) | | |
| gender | varchar(2) | | M / F |
| birth_date | datetime | | YYYY-MM-DD or DD/MM/YYYY |
| customer_code | varchar(20) | | |

### suppliers
| Column | Type | Notes |
|---|---|---|
| code | varchar(20) | |
| supplier_name | varchar(200) | |
| address | text | |
| district | varchar(100) | |
| province | varchar(100) | |
| tel_no | varchar(100) | |
| email | varchar(100) | |

### users
| Column | Type | Required | Notes |
|---|---|---|---|
| user_name | varchar(150) | ✅ | |
| staff_name | varchar(300) | ✅ | |
| description | text | | |
| photo_profile | varchar(200) | | File path or URL |
| created_date | date | | YYYY-MM-DD |
| role | varchar(50) | ✅ | nurse / pharmacist / doctor … |
| certificate_no | varchar(50) | | |
| department | varchar(20) | | |
| duty | varchar(200) | | |

---

## Date formats accepted
- `YYYY-MM-DD` *(recommended)*
- `DD/MM/YYYY`
- `DD-MM-YYYY`
- `YYYY/MM/DD`

## cURL example

```bash
curl -X POST "http://localhost:8000/migrate/drugs-store" \
  -H "accept: application/json" \
  -F "file=@csv_templates/template_drugs_store.csv"
```
