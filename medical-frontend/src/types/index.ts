// ── API response wrappers ─────────────────────────────────────────────────────
export interface ApiResponse<T> {
  success: boolean
  message: string
  data: T
}

export interface PaginatedData<T> {
  items: T[]
  total: number
  page: number
  limit: number
  total_pages: number
}

// ── Auth ──────────────────────────────────────────────────────────────────────
export interface LoginCredentials {
  user_name: string
  password: string
}

export interface AuthUser {
  id: number
  user_name: string
  staff_name: string
  description: string
  photo_profile: string
  created_date: string
  role:string 
}

// ── Patient ───────────────────────────────────────────────────────────────────
export interface Patient {
  id: number
  code: string
  first_name: string
  last_name: string
  department: string | null
  department_name:string|null
  position: string | null
  gender: 'M' | 'F'
  birth_date: string | null
  customer_code: string | null
  created_date: string
}

export interface PatientInput {
  first_name: string
  last_name: string
  gender: 'M' | 'F'
  department?: string
  position?: string
  birth_date?: string
  customer_code?: string
}

// ── Drug ──────────────────────────────────────────────────────────────────────
export interface Drug {
  id: number
  drug_code: string
  drug_name: string
  drug_type: string
  drug_type_name:string 
  unit: string
  min_stock: number
  stock: number
  bar_code: string | null
  expire_day: number
  unit_price: number
  created_date: string
  updated_date: string
}

export interface DrugInput {
  drug_name: string
  drug_type: string
  unit: string
  min_stock?: number
  stock?: number
  bar_code?: string
  expire_day?: number
  unit_price?: number
}

// ── OPD ───────────────────────────────────────────────────────────────────────
export interface OpdDrug {
  drug_code: string
  quantity: number
  drug_name?: string
  unit?: string
}

export interface Opd {
  id: number
  patient_code: string
  patient_name: string
  admiss_date: string
  admiss_time: string | null
  shift_type: string | null
  reason: string | null
  bp: number | null
  temperature: number | null
  pulse: number | null
  symtomp_group: string | null
  symtomp_type: string | null
  is_transfer: boolean
  hospital: string | null
  is_issue: boolean
  issue_start: string | null
  issue_end: string | null
  charge: number | null
  drugs?: OpdDrug[]
}

export interface OpdInput {
  patient_code: string
  admiss_date: string
  admiss_time?: string
  shift_type?: string
  reason?: string
  bp?: number
  temperature?: number
  pulse?: number
  symtomp_group?: string
  symtomp_type?: string
  is_transfer: boolean | number
  hospital?: string
  is_issue?: boolean | number
  issue_start?: string
  issue_end?: string
  charge?: number
  symptom?:string
  suggestion?:string 
  drugs?: OpdDrug[]
}

// ── Supplier ──────────────────────────────────────────────────────────────────
export interface Supplier {
  id: number
  code: string
  supplier_name: string
  address: string | null
  district: string | null
  province: string | null
  tel_no: string | null
  email: string | null
  created_date: string
}

export interface SupplierInput {
  supplier_name: string
  address?: string
  district?: string
  province?: string
  tel_no?: string
  email?: string
}

// ── Notification ──────────────────────────────────────────────────────────────
export interface Notification {
  id: number | null
  drug_code: string
  drug_name?: string
  lot_number: string
  qty: number
  stock: number
  reason:string
  description:string
  created_date: string
  updated_date: string
  unit?: string
}

export interface NotificationInput {
  drug_code: string
  lot_number: string
  qty: number,
  reason:string,
  description:string
}

// ── User ──────────────────────────────────────────────────────────────────────
export interface User {
  id: number
  user_name: string
  staff_name: string
  description: string | null
  photo_profile: string | null
  role: 'admin' | 'staff'
  certificate_no: string | null
  department: string | null
  duty: string | null
  company_name: string | null
  created_date: string
}

export interface UserInput {
  user_name: string
  staff_name: string
  password: string
  description?: string
  photo_profile?: string
  role: 'admin' | 'staff'
  certificate_no?: string
  department?: string
  duty?: string
  company?: string
}

// ── Department ────────────────────────────────────────────────────────────────
export interface Department {
  id: number
  code: string
  department_name: string
}

export interface DepartmentInput {
  code: string
  department_name: string
}

// ── StockIn ───────────────────────────────────────────────────────────────────
export interface StockIn {
  id: number
  drug_code: string
  drug_name: string | null
  lot_number: string
  qty: number
  unit_price: number | null
  supplier: string | null
  created_date: string
}

export interface StockInInput {
  drug_code: string
  lot_number: string
  qty: number
  unit_price?: number
  supplier?: string
  created_date?: string
  received_date?: string
}
