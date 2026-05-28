<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">Departments</h1>
        <p class="page-subtitle">Manage departments</p>
      </div>
      <button class="btn btn-primary" @click="openCreate">➕ Add Department</button>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">Code</span></th>
              <th><span class="label-th">Department Name</span></th>
              <th><span class="label-th">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="4" class="empty-state"><p>Loading...</p></td></tr>
            <tr v-else-if="items.length === 0">
              <td colspan="4"><div class="empty-state"><div class="empty-icon">🏢</div><p>No departments found</p></div></td>
            </tr>
            <tr v-for="(dep, i) in items" :key="dep.id">
              <td><span class="row-index">{{ (page - 1) * 20 + i + 1 }}</span></td>
              <td><code class="mono-tag">{{ dep.code }}</code></td>
              <td><strong>{{ dep.department_name }}</strong></td>
              <td>
                <div class="action-btns">
                  <button class="btn btn-secondary btn-sm" @click="openEdit(dep)">✏️</button>
                  <button class="btn btn-danger btn-sm" @click="confirmDelete(dep)">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label">{{ total }} departments</span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="changePage(page - 1)">‹</button>
          <button v-for="p in pageNumbers" :key="p" class="page-btn" :class="{ active: p === page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="page >= totalPages" @click="changePage(page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- Add / Edit Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal" style="max-width:440px">
        <div class="modal-header">
          <h3 class="modal-title">{{ editingId ? '✏️ Edit Department' : '➕ Add Department' }}</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Code *</label>
            <input v-model="form.code" class="form-control" placeholder="e.g. D01" />
          </div>
          <div class="form-group">
            <label class="form-label">Department Name *</label>
            <input v-model="form.department_name" class="form-control" placeholder="Department name" />
          </div>
          <div v-if="formError" class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">Cancel</button>
          <button class="btn btn-primary" @click="saveDepartment" :disabled="saving">
            <span v-if="saving" class="spinner"></span>{{ saving ? 'Saving...' : 'Save' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Delete Confirm -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal" style="max-width:400px">
        <div class="modal-header">
          <h3 class="modal-title">🗑️ Delete Department</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="deleteTarget = null">✕</button>
        </div>
        <div class="modal-body">
          <p>Delete <strong>{{ deleteTarget.department_name }}</strong>? This cannot be undone.</p>
        </div>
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
import type { Department, DepartmentInput } from '@/types'
import config from '../assets/config.json'

const items = ref<Department[]>([])
const loading = ref(true)
const saving = ref(false)
const page = ref(1)
const total = ref(0)
const totalPages = ref(1)
const showModal = ref(false)
const editingId = ref<number | null>(null)
const deleteTarget = ref<Department | null>(null)
const formError = ref('')
const form = ref<DepartmentInput>({ code: '', department_name: '' })

const pageNumbers = computed(() => {
  const pages = []
  for (let i = Math.max(1, page.value - 2); i <= Math.min(totalPages.value, page.value + 2); i++) pages.push(i)
  return pages
})

async function load() {
  loading.value = true
  try {
    const res = await api.get(`${config.api_route}/departments`, { params: { page: page.value, limit: 20 } })
    const d = res.data.data
    items.value = d.items; total.value = d.total; totalPages.value = d.total_pages
  } finally { loading.value = false }
}

function changePage(p: number) { page.value = p; load() }

function openCreate() {
  editingId.value = null
  form.value = { code: '', department_name: '' }
  formError.value = ''; showModal.value = true
}

function openEdit(dep: Department) {
  editingId.value = dep.id
  form.value = { code: dep.code, department_name: dep.department_name }
  formError.value = ''; showModal.value = true
}

function closeModal() { showModal.value = false }

async function saveDepartment() {
  formError.value = ''
  if (!form.value.code || !form.value.department_name) {
    formError.value = 'Code and department name are required'; return
  }
  saving.value = true
  try {
    if (editingId.value) await api.put(`${config.api_route}/departments/${editingId.value}`, form.value)
    else await api.post(`${config.api_route}/departments`, form.value)
    closeModal(); load()
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? 'Save failed'
  } finally { saving.value = false }
}

function confirmDelete(dep: Department) { deleteTarget.value = dep }

async function doDelete() {
  if (!deleteTarget.value) return
  saving.value = true
  try { await api.delete(`${config.api_route}/departments/${deleteTarget.value.id}`); deleteTarget.value = null; load() }
  finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.row-index { font-size: .75rem; color: var(--text-muted); font-weight: 600; }
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700); }
.action-btns { display: flex; gap: 6px; }
.table-footer { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-top: 1px solid var(--border); }
.total-label { font-size: .8rem; color: var(--text-muted); }
.label-th { font-size: .75rem; font-weight: 700; color: var(--text-primary); display: block; }
</style>
