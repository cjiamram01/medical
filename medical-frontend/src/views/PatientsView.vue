<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">
          <span class="label-en">Patients/ผู้ป่วย</span>
          <!-- <span class="label-th">ผู้ป่วย</span> -->
        </h1>
        <p class="page-subtitle">
          <!-- <span class="label-en">Manage patient records</span> -->
          <span class="label-th">จัดการข้อมูลผู้ป่วย</span>
        </p>
      </div>
      <button class="btn btn-primary" @click="openCreate">➕ Add Patient</button>
    </div>

    <!-- Search -->
    <div class="search-bar">
      <div class="search-input-wrap">
        <span class="search-icon">🔍</span>
        <input v-model="search" class="form-control" placeholder="Search by name or code... / ค้นหาชื่อหรือรหัส..." @input="debouncedLoad" />
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">รหัส</span></th>
              <th><span class="label-th">ชื่อ-นามสกุล</span></th>
              <th><span class="label-th">เพศ</span></th>
              <th><span class="label-th">แผนก</span></th>
              <th><span class="label-th">ตำแหน่ง</span></th>
              <th><span class="label-th">จัดการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="7" class="empty-state"><p><span class="label-en">Loading...</span><span class="label-th">กำลังโหลด...</span></p></td></tr>
            <tr v-else-if="items.length === 0">
              <td colspan="7">
                <div class="empty-state"><div class="empty-icon">👥</div><p><span class="label-en">No patients found</span><span class="label-th">ไม่พบข้อมูลผู้ป่วย</span></p></div>
              </td>
            </tr>
            <tr v-for="(p, i) in items" :key="p.id">
              <td><span class="row-index">{{ (page - 1) * 15 + i + 1 }}</span></td>
              <td><code class="mono-tag">{{ p.code }}</code></td>
              <td><strong>{{ p.first_name }} {{ p.last_name }}</strong></td>
              <td><span class="badge" :class="p.gender === 'M' ? 'badge-blue' : 'badge-red'">{{ p.gender === 'M' ? '♂ Male / ชาย' : '♀ Female / หญิง' }}</span></td>
              <td>{{ p.department_name || '—' }}</td>
              <td>{{ p.position   || '—' }}</td>
              <td>
                <div class="action-btns">
                  <button class="btn btn-secondary btn-sm" @click="openEdit(p)">✏️ Edit</button>
                  <button class="btn btn-danger btn-sm"    @click="confirmDelete(p)">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label">{{ total }} <span class="label-en">patients</span><span class="label-th">ราย</span></span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="changePage(page - 1)">‹</button>
          <button
            v-for="p in pageNumbers" :key="p"
            class="page-btn" :class="{ active: p === page }"
            @click="changePage(p)"
          >{{ p }}</button>
          <button class="page-btn" :disabled="page >= totalPages" @click="changePage(page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- Create/Edit Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <div class="modal-header">
          <h3 class="modal-title">
            {{ editingId ? '✏️' : '➕' }}
            <span class="label-en">{{ editingId ? 'Edit Patient' : 'New Patient' }}</span>
            <span class="label-th">{{ editingId ? 'แก้ไขผู้ป่วย' : 'เพิ่มผู้ป่วยใหม่' }}</span>
          </h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>
        <div class="modal-body">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">First Name *</span><span class="label-th">ชื่อ *</span></label>
              <input v-model="form.first_name" class="form-control" placeholder="First name / ชื่อ" />
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Last Name *</span><span class="label-th">นามสกุล *</span></label>
              <input v-model="form.last_name" class="form-control" placeholder="Last name / นามสกุล" />
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Gender *</span><span class="label-th">เพศ *</span></label>
              <select v-model="form.gender" class="form-control">
                <option value="">Select gender / เลือกเพศ</option>
                <option value="M">Male / ชาย</option>
                <option value="F">Female / หญิง</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Birth Date</span><span class="label-th">วันเกิด</span></label>
              <input v-model="form.birth_date" type="date" class="form-control" />
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Department</span><span class="label-th">แผนก</span></label>
              <select v-model="form.department" class="form-control">
                <option value="">— เลือกแผนก —</option>
                <option v-for="d in departments" :key="d.code" :value="d.code">
                 {{ d.department_name }}
                </option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Position</span><span class="label-th">ตำแหน่ง</span></label>
              <input v-model="form.position" class="form-control" placeholder="Position / ตำแหน่ง" />
            </div>
          </div>
          <div class="form-group">
            <label class="form-label"><span class="label-en">Customer Code</span><span class="label-th">รหัสลูกค้า / บริษัท</span></label>
            <div class="searchable-select" v-click-outside="closeCompanyDropdown">
              <input
                class="form-control"
                :value="companyDisplayName"
                placeholder="— ค้นหาบริษัท —"
                @focus="companyOpen = true"
                @input="companySearch = ($event.target as HTMLInputElement).value; companyOpen = true"
              />
              <div v-if="companyOpen" class="ss-dropdown">
                <div class="ss-option ss-clear" @mousedown.prevent="selectCompany('', '')">— ไม่ระบุ —</div>
                <div
                  v-for="c in filteredCompanies"
                  :key="c.code"
                  class="ss-option"
                  :class="{ active: form.customer_code === c.code }"
                  @mousedown.prevent="selectCompany(c.code, c.company_name)"
                >{{ c.company_name }}</div>
                <div v-if="filteredCompanies.length === 0" class="ss-empty">ไม่พบข้อมูล</div>
              </div>
            </div>
          </div>
          <div v-if="formError" class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">
            <span class="label-en">Cancel</span><span class="label-th">ยกเลิก</span>
          </button>
          <button class="btn btn-primary" @click="savePatient" :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            <span v-if="saving"><span class="label-en">Saving...</span><span class="label-th">กำลังบันทึก...</span></span>
            <span v-else><span class="label-th" style="color:white">บันทึก</span></span>
          </button>
        </div>
      </div>
    </div>

    <!-- Delete confirm -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal" style="max-width:400px">
        <div class="modal-header">
          <h3 class="modal-title">🗑️ <span class="label-en">Delete Patient</span><span class="label-th">ลบข้อมูลผู้ป่วย</span></h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="deleteTarget = null">✕</button>
        </div>
        <div class="modal-body">
          <p>
            <span class="label-en">Delete <strong>{{ deleteTarget.first_name }} {{ deleteTarget.last_name }}</strong>? This cannot be undone.</span>
            <span class="label-th">ลบข้อมูล <strong>{{ deleteTarget.first_name }} {{ deleteTarget.last_name }}</strong>? การกระทำนี้ไม่สามารถเลิกทำได้</span>
          </p>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="deleteTarget = null">
            <span class="label-en">Cancel</span><span class="label-th">ยกเลิก</span>
          </button>
          <button class="btn btn-danger" @click="doDelete" :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            <span class="label-en">Delete</span><span class="label-th">ลบ</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import type { Patient, PatientInput } from '@/types'
import config from "../assets/config.json"

const vClickOutside = {
  mounted(el: any, binding: any) {
    el._co = (e: Event) => { if (!el.contains(e.target as Node)) binding.value() }
    document.addEventListener('mousedown', el._co)
  },
  unmounted(el: any) { document.removeEventListener('mousedown', el._co) },
}

const items       = ref<Patient[]>([])
const loading     = ref(true)
const saving      = ref(false)
const search      = ref('')
const page        = ref(1)
const total       = ref(0)
const totalPages  = ref(1)
const showModal   = ref(false)
const editingId   = ref<number | null>(null)
const deleteTarget= ref<Patient | null>(null)
const formError   = ref('')

const form        = ref<PatientInput>({ first_name: '', last_name: '', gender: 'M' })
const departments   = ref<{ code: string; department_name: string }[]>([])
const companies     = ref<{ code: string; company_name: string }[]>([])
const companyOpen   = ref(false)
const companySearch = ref('')

const companyDisplayName = computed(() =>
  companySearch.value ||
  companies.value.find(c => c.code === form.value.customer_code)?.company_name || ''
)
const filteredCompanies = computed(() => {
  const q = companySearch.value.toLowerCase()
  return q ? companies.value.filter(c => c.company_name.toLowerCase().includes(q)) : companies.value
})

function selectCompany(code: string, name: string) {
  form.value.customer_code = code
  companySearch.value      = name
  companyOpen.value        = false
}
function closeCompanyDropdown() {
  companyOpen.value   = false
  companySearch.value = companies.value.find(c => c.code === form.value.customer_code)?.company_name ?? ''
}

const pageNumbers = computed(() => {
  const pages = []
  for (let i = Math.max(1, page.value - 2); i <= Math.min(totalPages.value, page.value + 2); i++) pages.push(i)
  return pages
})

let debounceTimer: ReturnType<typeof setTimeout>
function debouncedLoad() {
  clearTimeout(debounceTimer)
  page.value = 1
  debounceTimer = setTimeout(load, 400)
}

async function load() {
  loading.value = true
  try {
    const res = await api.get(`${config.api_route}/patients`, { params: { page: page.value, limit: 15, search: search.value } })
    const d   = res.data.data
    items.value      = d.items
    total.value      = d.total
    totalPages.value = d.total_pages
  } finally { loading.value = false }
}

function changePage(p: number) { page.value = p; load() }

function openCreate() {
  editingId.value     = null
  form.value          = { first_name: '', last_name: '', gender: 'M' }
  companySearch.value = ''
  formError.value     = ''
  showModal.value     = true
}

function openEdit(p: Patient) {
  editingId.value     = p.id
  form.value          = { first_name: p.first_name, last_name: p.last_name, gender: p.gender, department: p.department ?? '', position: p.position ?? '', birth_date: p.birth_date ? p.birth_date.split(/[T ]/)[0] : '', customer_code: p.customer_code ?? '' }
  companySearch.value = companies.value.find(c => c.code === p.customer_code)?.company_name ?? ''
  formError.value     = ''
  showModal.value     = true
}

function closeModal() { showModal.value = false }

async function savePatient() {
  formError.value = ''
  if (!form.value.first_name || !form.value.last_name || !form.value.gender) {
    formError.value = 'First name, last name and gender are required'
    return
  }
  saving.value = true
  try {
    if (editingId.value) {
      await api.put(`${config.api_route}/patients/${editingId.value}`, form.value)
    } else {
      await api.post(`${config.api_route}/patients`, form.value)
    }
    closeModal()
    load()
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? 'Save failed'
  } finally { saving.value = false }
}

function confirmDelete(p: Patient) { deleteTarget.value = p }

async function doDelete() {
  if (!deleteTarget.value) return
  saving.value = true
  try {
    await api.delete(`${config.api_route}/patients/${deleteTarget.value.id}`)
    deleteTarget.value = null
    load()
  } finally { saving.value = false }
}

async function loadDepartments() {
  try {
    const res = await api.get(`${config.api_route}/departments`, { params: { page: 1, limit: 100 } })
    departments.value = res.data.data.items
  } catch {}
}

async function loadCompanies() {
  try {
    const res = await api.get(`${config.api_route}/company/list`)
    companies.value = res.data.data
  } catch {}
}

onMounted(() => { load(); loadDepartments(); loadCompanies() })
</script>

<style scoped>
.row-index { font-size: .75rem; color: var(--text-muted); font-weight: 600; }
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700); }
.action-btns { display: flex; gap: 6px; }
.table-footer { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-top: 1px solid var(--border); }
.total-label { font-size: .8rem; color: var(--text-muted); }
.label-en { font-weight: 600; color: var(--text-primary); font-size: .82rem; display: block; }
.label-th { font-size: .75rem; font-weight: 700; color: var(--text-primary); display: block; }

.searchable-select { position: relative; }
.ss-dropdown {
  position: absolute;
  top: calc(100% + 2px); left: 0; right: 0;
  background: #fff;
  border: 1px solid var(--border, #cbd5e1);
  border-radius: var(--radius-sm, 6px);
  box-shadow: 0 4px 16px rgba(0,0,0,.1);
  max-height: 220px;
  overflow-y: auto;
  z-index: 200;
}
.ss-option { padding: 8px 12px; font-size: .875rem; cursor: pointer; color: var(--text, #1e293b); }
.ss-option:hover, .ss-option.active { background: var(--blue-50, #eff6ff); color: var(--blue-700, #1d4ed8); }
.ss-clear { color: var(--text-muted, #64748b); font-style: italic; }
.ss-empty { padding: 8px 12px; font-size: .8rem; color: var(--text-muted, #64748b); }
</style>
