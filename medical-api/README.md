# Medical System REST API

PHP REST API for **db_medical** with integrated Swagger UI.

## Stack

| Layer      | Tech                        |
|------------|-----------------------------|
| Language   | PHP 8.1+                    |
| Database   | MySQL / MariaDB             |
| Docs       | OpenAPI 3.0 + Swagger UI 5  |
| Server     | Apache (mod_rewrite)        |

---

## Project Structure

```
medical-api/
├── index.php                  ← Entry point / router
├── .htaccess                  ← URL rewriting (Apache)
├── swagger-ui.html            ← Swagger UI browser
├── swagger/
│   └── openapi.json           ← OpenAPI 3.0 spec
├── config/
│   ├── database.php           ← PDO connection
│   └── response.php           ← JSON response helpers
└── controllers/
    ├── PatientsController.php
    ├── DrugsController.php
    ├── OpdController.php
    ├── SuppliersController.php
    └── NotificationsController.php
```

---

## Setup

### 1. Import the database
```sql
mysql -u root -p < medical.sql
```

### 2. Configure DB credentials
Edit **`config/database.php`** and set your host/user/password.

### 3. Place files on server
Copy the entire `medical-api/` folder into your Apache web root (e.g. `/var/www/html/`).

Enable `mod_rewrite` and `AllowOverride All`:
```apache
<Directory /var/www/html/medical-api>
    AllowOverride All
</Directory>
```

### 4. Open Swagger UI
```
http://localhost/medical-api/swagger-ui.html
```

---

## API Endpoints

### Patients
| Method | Endpoint           | Description                         |
|--------|--------------------|-------------------------------------|
| GET    | /patients          | List with pagination + search       |
| POST   | /patients          | Create patient (auto-generates code)|
| GET    | /patients/{id}     | Get single patient                  |
| PUT    | /patients/{id}     | Partial update                      |
| DELETE | /patients/{id}     | Delete patient                      |

### Drugs
| Method | Endpoint           | Description                         |
|--------|--------------------|-------------------------------------|
| GET    | /drugs             | List + `?low_stock=1` filter        |
| POST   | /drugs             | Add drug                            |
| GET    | /drugs/{id}        | Get drug                            |
| PUT    | /drugs/{id}        | Update drug                         |
| DELETE | /drugs/{id}        | Delete drug                         |

### OPD
| Method | Endpoint       | Description                                      |
|--------|----------------|--------------------------------------------------|
| GET    | /opd           | List with date range + patient_code filters      |
| POST   | /opd           | Create visit + dispense drugs (deducts stock)    |
| GET    | /opd/{id}      | Get visit with drugs list (joined)               |
| DELETE | /opd/{id}      | Delete visit + drug transactions                 |

### Suppliers
| Method | Endpoint            | Description  |
|--------|---------------------|--------------|
| GET    | /suppliers          | List         |
| POST   | /suppliers          | Create       |
| GET    | /suppliers/{id}     | Get          |
| PUT    | /suppliers/{id}     | Update       |
| DELETE | /suppliers/{id}     | Delete       |

### Notifications (Stock-in)
| Method | Endpoint        | Description                          |
|--------|-----------------|--------------------------------------|
| GET    | /notifications  | List all stock-in records            |
| POST   | /notifications  | Add stock → updates drugs_store.stock|

---

## Response Format

**Success**
```json
{
  "success": true,
  "message": "Success",
  "data": { ... }
}
```

**Paginated**
```json
{
  "success": true,
  "data": {
    "items": [...],
    "total": 100,
    "page": 1,
    "limit": 20,
    "total_pages": 5
  }
}
```

**Error**
```json
{
  "success": false,
  "message": "Field 'first_name' is required"
}
```

---

## Best-Practice Notes

- All queries use **prepared statements** (no SQL injection risk).
- OPD creation is wrapped in a **transaction** — drug stock deduction rolls back on failure.
- Stock-in (notifications) also uses a **transaction** to keep `notifications` and `drugs_store` in sync.
- Pagination is enforced on all list endpoints (max 100 per page).
- `COALESCE` on PUT routes allows **partial updates** without overwriting unset fields.
