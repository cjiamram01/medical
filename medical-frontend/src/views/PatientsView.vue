<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">Patients</h1>
        <p class="page-subtitle">Manage patient records</p>
      </div>
      <button class="btn btn-primary" @click="openCreate">➕ Add Patient</button>
    </div>

    <!-- Search -->
    <div class="search-bar">
      <div class="search-input-wrap">
        <span class="search-icon">🔍</span>
        <input v-model="search" class="form-control" placeholder="Search by name or code..." @input="debouncedLoad" />
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Code</th><th>Name</th><th>Gender</th><th>Department</th><th>Position</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="6" class="empty-state"><p>Loading...</p></td></tr>
            <tr v-else-if="items.length === 0">
              <td colspan="6">
                <div class="empty-state"><div class="empty-icon">👥</div><p>No patients found</p></div>
              </td>
            </tr>
            <tr v-for="p in items" :key="p.id">
              <td><code class="mono-tag">{{ p.code }}</code></td>
              <td><strong>{{ p.first_name }} {{ p.last_name }}</strong></td>
              <td><span class="badge" :class="p.gender === 'M' ? 'badge-blue' : 'badge-red'">{{ p.gender === 'M' ? '♂ Male' : '♀ Female' }}</span></td>
              <td>{{ p.department || '—' }}</td>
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
        <span class="total-label">{{ total }} patients</span>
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
          <h3 class="modal-title">{{ editingId ? '✏️ Edit Patient' : '➕ New Patient' }}</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>
        <div class="modal-body">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">First Name *</label>
              <input v-model="form.first_name" class="form-control" placeholder="First name" />
            </div>
            <div class="form-group">
              <label class="form-label">Last Name *</label>
              <input v-model="form.last_name" class="form-control" placeholder="Last name" />
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Gender *</label>
              <select v-model="form.gender" class="form-control">
                <option value="">Select gender</option>
                <option value="M">Male</option>
                <option value="F">Female</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Birth Date</label>
              <input v-model="form.birth_date" type="date" class="form-control" />
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Department</label>
              <input v-model="form.department" class="form-control" placeholder="Department" />
            </div>
            <div class="form-group">
              <label class="form-label">Position</label>
              <input v-model="form.position" class="form-control" placeholder="Position" />
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Customer Code</label>
            <input v-model="form.customer_code" class="form-control" placeholder="Customer code" />
          </div>
          <div v-if="formError" class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">Cancel</button>
          <button class="btn btn-primary" @click="savePatient" :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            {{ saving ? 'Saving...' : 'Save' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Delete confirm -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal" style="max-width:400px">
        <div class="modal-header">
          <h3 class="modal-title">🗑️ Delete Patient</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="deleteTarget = null">✕</button>
        </div>
        <div class="modal-body">
          <p>Delete <strong>{{ deleteTarget.first_name }} {{ deleteTarget.last_name }}</strong>? This cannot be undone.</p>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="deleteTarget = null">Cancel</button>
          <button class="btn btn-danger" @click="doDelete" :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            Delete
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

const form = ref<PatientInput>({ first_name: '', last_name: '', gender: 'M' })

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
  editingId.value = null
  form.value = { first_name: '', last_name: '', gender: 'M' }
  formError.value = ''
  showModal.value = true
}

function openEdit(p: Patient) {
  editingId.value = p.id
  form.value = { first_name: p.first_name, last_name: p.last_name, gender: p.gender, department: p.department ?? '', position: p.position ?? '', birth_date: p.birth_date?.split('T')[0] ?? '', customer_code: p.customer_code ?? '' }
  formError.value = ''
  showModal.value = true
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

onMounted(load)
</script>

<style scoped>
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700); }
.action-btns { display: flex; gap: 6px; }
.table-footer { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-top: 1px solid var(--border); }
.total-label { font-size: .8rem; color: var(--text-muted); }
</style>
