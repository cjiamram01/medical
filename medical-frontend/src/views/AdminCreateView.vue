<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">Users</h1>
        <p class="page-subtitle">Manage system users</p>
      </div>
      <button class="btn btn-primary" @click="openCreate">➕ Add User</button>
    </div>

    <div class="search-bar">
      <div class="search-input-wrap">
        <span class="search-icon">🔍</span>
        <input v-model="search" class="form-control" placeholder="Search users..." @input="debouncedLoad" />
      </div>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">ชื่อผู้ใช้</span></th>
              <th><span class="label-th">ชื่อเจ้าหน้าที่</span></th>
              <th><span class="label-th">สิทธิ์</span></th>
              <th><span class="label-th">แผนก</span></th>
              <th><span class="label-th">บริษัท</span></th>
              <th><span class="label-th">หน้าที่</span></th>
              <th><span class="label-th">วันที่สร้าง</span></th>
              <th><span class="label-th">จัดการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="9" class="empty-state"><p>Loading...</p></td></tr>
            <tr v-else-if="items.length === 0"><td colspan="9"><div class="empty-state"><div class="empty-icon">👤</div><p>No users found</p></div></td></tr>
            <tr v-for="(u, i) in items" :key="u.id">
              <td><span class="row-index">{{ (page - 1) * 20 + i + 1 }}</span></td>
              <td><code class="mono-tag">{{ u.user_name }}</code></td>
              <td><strong>{{ u.staff_name }}</strong></td>
              <td><span class="badge" :class="u.role === 'admin' ? 'badge-admin' : 'badge-staff'">{{ u.role }}</span></td>
              <td>{{ u.department || '—' }}</td>
              <td>{{ u.company_name || '—' }}</td>
              <td>{{ u.duty || '—' }}</td>
              <td style="font-size:.8rem;color:var(--text-muted)">{{ u.created_date }}</td>
              <td>
                <div class="action-btns">
                  <button class="btn btn-secondary btn-sm" @click="openEdit(u)">✏️</button>
                  <button class="btn btn-danger btn-sm" @click="confirmDelete(u)">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label">{{ total }} users</span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="changePage(page - 1)">‹</button>
          <button v-for="p in pageNumbers" :key="p" class="page-btn" :class="{ active: p === page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="page >= totalPages" @click="changePage(page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- Create Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <div class="modal-header">
          <h3 class="modal-title">{{ editingId ? '✏️ Edit User' : '➕ New User' }}</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>
        <div class="modal-body">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Username *</span><span class="label-th">ชื่อผู้ใช้ *</span></label>
              <input v-model="form.user_name" class="form-control" placeholder="e.g. jsmith" />
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Staff Name *</span><span class="label-th">ชื่อเจ้าหน้าที่ *</span></label>
              <input v-model="form.staff_name" class="form-control" placeholder="Full name" />
            </div>
          </div>
          <div class="form-group">
            <label class="form-label"><span class="label-en">Password *</span><span class="label-th">รหัสผ่าน *</span></label>
            <input v-model="form.password" type="password" class="form-control" placeholder="Password" />
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Role *</span><span class="label-th">สิทธิ์การใช้งาน *</span></label>
              <select v-model="form.role" class="form-control">
                <option value="admin">admin</option>
                <option value="staff">staff</option>
                <option value="nurse">nurse</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Certificate No</span><span class="label-th">เลขที่ใบประกอบวิชาชีพ</span></label>
              <input v-model="form.certificate_no" class="form-control" placeholder="Certificate number" />
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Department</span><span class="label-th">แผนก</span></label>
              <select v-model="form.department" class="form-control">
                <option value="">— Select department —</option>
                <option v-for="d in departments" :key="d.code" :value="d.code">{{ d.department_name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Duty</span><span class="label-th">หน้าที่ / ตำแหน่ง</span></label>
              <input v-model="form.duty" class="form-control" placeholder="Duty / position" />
            </div>
          </div>
          <div class="form-group">
            <label class="form-label"><span class="label-en">Company</span><span class="label-th">บริษัท</span></label>
            <div class="searchable-select" v-click-outside="closeCompanyDropdown">
              <input
                class="form-control"
                :value="companyDisplayName"
                placeholder="— ค้นหาบริษัท —"
                @focus="companyOpen = true"
                @input="companySearch = ($event.target as HTMLInputElement).value; companyOpen = true"
              />
              <div v-if="companyOpen" class="ss-dropdown">
                <div
                  class="ss-option ss-clear"
                  @mousedown.prevent="selectCompany('', '')"
                >— ไม่ระบุ —</div>
                <div
                  v-for="c in filteredCompanies"
                  :key="c.code"
                  class="ss-option"
                  :class="{ active: form.company === c.code }"
                  @mousedown.prevent="selectCompany(c.code, c.company_name)"
                >{{ c.company_name }}</div>
                <div v-if="filteredCompanies.length === 0" class="ss-empty">ไม่พบข้อมูล</div>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label"><span class="label-en">Description</span><span class="label-th">หมายเหตุ</span></label>
            <input v-model="form.description" class="form-control" placeholder="Optional note" />
          </div>
          <div v-if="formError" class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">Cancel</button>
          <button class="btn btn-primary" @click="saveUser" :disabled="saving">
            <span v-if="saving" class="spinner"></span>{{ saving ? 'Saving...' : 'Save' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Delete confirm -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal" style="max-width:400px">
        <div class="modal-header">
          <h3 class="modal-title">🗑️ Delete User</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="deleteTarget = null">✕</button>
        </div>
        <div class="modal-body"><p>Delete user <strong>{{ deleteTarget.user_name }}</strong>?</p></div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="deleteTarget = null">Cancel</button>
          <button class="btn btn-danger" @click="doDelete" :disabled="saving">Delete</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import type { User, UserInput } from '@/types'
import config from '../assets/config.json'

const vClickOutside = {
  mounted(el: any, binding: any) {
    el._co = (e: Event) => { if (!el.contains(e.target as Node)) binding.value() }
    document.addEventListener('mousedown', el._co)
  },
  unmounted(el: any) { document.removeEventListener('mousedown', el._co) },
}

const items      = ref<User[]>([])
const loading    = ref(true)
const saving     = ref(false)
const search     = ref('')
const page       = ref(1)
const total      = ref(0)
const totalPages = ref(1)
const showModal  = ref(false)
const editingId  = ref<number | null>(null)
const deleteTarget  = ref<User | null>(null)
const formError     = ref('')
const departments   = ref<{ code: string; department_name: string }[]>([])
const companies     = ref<{ code: string; company_name: string }[]>([])
const companyOpen   = ref(false)
const companySearch = ref('')

const companyDisplayName = computed(() =>
  companySearch.value ||
  companies.value.find(c => c.code === form.value.company)?.company_name ||
  ''
)

const filteredCompanies = computed(() => {
  const q = companySearch.value.toLowerCase()
  return q ? companies.value.filter(c => c.company_name.toLowerCase().includes(q)) : companies.value
})

function selectCompany(code: string, name: string) {
  form.value.company = code
  companySearch.value = name
  companyOpen.value   = false
}

function closeCompanyDropdown() {
  companyOpen.value   = false
  companySearch.value = companies.value.find(c => c.code === form.value.company)?.company_name ?? ''
}

const emptyForm = (): UserInput => ({ user_name: '', staff_name: '', password: '', role: 'staff', certificate_no: '', department: '', duty: '', description: '', photo_profile: '', company: '' })
const form = ref<UserInput>(emptyForm())

const pageNumbers = computed(() => {
  const p = []
  for (let i = Math.max(1, page.value - 2); i <= Math.min(totalPages.value, page.value + 2); i++) p.push(i)
  return p
})

let timer: ReturnType<typeof setTimeout>
function debouncedLoad() { clearTimeout(timer); page.value = 1; timer = setTimeout(load, 400) }

async function load() {
  loading.value = true
  try {
    const res = await api.get(`${config.api_route}/users`, { params: { page: page.value, limit: 20, search: search.value } })
    const d = res.data.data

    items.value = d.items; total.value = d.total; totalPages.value = d.total_pages
  } finally {
    loading.value = false
  }
}

function changePage(p: number) { page.value = p; load() }

function openCreate() { editingId.value = null; form.value = emptyForm(); companySearch.value = ''; formError.value = ''; showModal.value = true }
async function openEdit(u: User) {
  editingId.value = u.id
  formError.value = ''
  showModal.value = true
  try {
    const res = await api.get(`${config.api_route}/users/${u.id}`)
    const d = res.data.data
    form.value = {
      user_name: d.user_name,
      staff_name: d.staff_name,
      password: '',
      role: d.role,
      certificate_no: d.certificate_no ?? '',
      department: d.department ?? '',
      duty: d.duty ?? '',
      description: d.description ?? '',
      photo_profile: d.photo_profile ?? '',
      company: d.company ?? '',
    }
    companySearch.value = companies.value.find(c => c.code === d.company)?.company_name ?? ''
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? 'Failed to load user'
  }
}
function closeModal() { showModal.value = false }

async function saveUser() {
  formError.value = ''
  if (!form.value.user_name)  { formError.value = 'Username is required'; return }
  if (!form.value.staff_name) { formError.value = 'Staff name is required'; return }
  if (!editingId.value && !form.value.password) { formError.value = 'Password is required'; return }
  saving.value = true
  try {
    if (editingId.value) await api.put(`${config.api_route}/users/${editingId.value}`, form.value)
    else await api.post(`${config.api_route}/users`, form.value)
    closeModal(); load()
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? 'Save failed'
  } finally {
    saving.value = false
  }
}

function confirmDelete(u: User) { deleteTarget.value = u }
async function doDelete() {
  if (!deleteTarget.value) return
  saving.value = true
  try { await api.delete(`${config.api_route}/users/${deleteTarget.value.id}`); deleteTarget.value = null; load() }
  finally { saving.value = false }
}

async function loadDepartments() {
  const res = await api.get(`${config.api_route}/departments`, { params: { limit: 100 } })
  departments.value = res.data.data.items
}

async function loadCompanies() {
  const res = await api.get(`${config.api_route}/company/list`)
  companies.value = res.data.data
}

onMounted(() => { load(); loadDepartments(); loadCompanies() })
</script>

<style scoped>
.row-index { font-size: .75rem; color: var(--text-muted); font-weight: 600; }
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700) }
.action-btns { display: flex; gap: 6px }
.table-footer { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-top: 1px solid var(--border) }
.total-label { font-size: .8rem; color: var(--text-muted) }
.label-th { font-size: .75rem; font-weight: 700; color: var(--text-primary); display: block }
.badge { display: inline-block; font-size: .72rem; font-weight: 700; padding: 2px 8px; border-radius: 20px; text-transform: uppercase; letter-spacing: .04em }
.badge-admin { background: var(--blue-100, #dbeafe); color: var(--blue-700, #1d4ed8) }
.badge-staff { background: #f0fdf4; color: #15803d }
.label-en { display: block; font-size: .8rem; font-weight: 600; color: var(--text-primary) }
.label-th { display: block; font-size: .7rem; font-weight: 400; color: var(--text-muted) }

.searchable-select { position: relative; }
.ss-dropdown {
  position: absolute;
  top: calc(100% + 2px);
  left: 0; right: 0;
  background: #fff;
  border: 1px solid var(--border, #cbd5e1);
  border-radius: var(--radius-sm, 6px);
  box-shadow: 0 4px 16px rgba(0,0,0,.1);
  max-height: 220px;
  overflow-y: auto;
  z-index: 200;
}
.ss-option {
  padding: 8px 12px;
  font-size: .875rem;
  cursor: pointer;
  color: var(--text, #1e293b);
}
.ss-option:hover, .ss-option.active { background: var(--blue-50, #eff6ff); color: var(--blue-700, #1d4ed8); }
.ss-clear { color: var(--text-muted, #64748b); font-style: italic; }
.ss-empty { padding: 8px 12px; font-size: .8rem; color: var(--text-muted, #64748b); }
</style>
