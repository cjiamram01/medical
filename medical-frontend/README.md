# Medical Frontend — Vue 3 + TypeScript

Beautiful blue-gradient medical management UI connected to the Medical API.

## Tech Stack
- Vue 3 (Composition API + `<script setup>`)
- TypeScript
- Pinia (state management)
- Vue Router 4
- Axios
- Vite

## Modules
| Module | Route | Features |
|---|---|---|
| Login | `/login` | Animated gradient, demo credentials |
| Dashboard | `/` | Stats overview, low stock alerts, recent OPD |
| Patients | `/patients` | CRUD, search, pagination |
| Drugs | `/drugs` | CRUD, search, low-stock filter |
| OPD Visits | `/opd` | Create with drug dispensing, detail view, date filter |
| Suppliers | `/suppliers` | CRUD, search |
| Stock In | `/notifications` | Stock-in form, auto updates drug stock |

---

## Run locally (dev mode)

```bash
npm install
npm run dev
```
Open: http://localhost:5173

Login: `admin` / `admin123`

---

## Run with Docker (recommended — connects to medical-api)

Add this service to your existing `docker-compose.yml`:

```yaml
  frontend:
    build: ./medical-frontend
    container_name: medical_frontend
    ports:
      - "3000:80"
    depends_on:
      - api
    restart: unless-stopped
```

Then:
```bash
docker compose up -d --build frontend
```

Open: http://localhost:3000

---

## Project Structure

```
src/
├── main.ts
├── App.vue
├── types/index.ts          ← All TypeScript interfaces
├── services/api.ts         ← Axios instance + interceptors
├── stores/auth.ts          ← Pinia auth store
├── router/index.ts         ← Vue Router with auth guard
├── assets/css/main.css     ← Global design system
└── views/
    ├── LoginView.vue
    ├── LayoutView.vue       ← Sidebar + topbar shell
    ├── DashboardView.vue
    ├── PatientsView.vue
    ├── DrugsView.vue
    ├── OpdView.vue
    ├── SuppliersView.vue
    └── NotificationsView.vue
```
