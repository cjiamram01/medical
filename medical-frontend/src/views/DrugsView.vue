<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">Drugs Inventory</h1>
        <p class="page-subtitle">Manage drug stock and information</p>
      </div>
      <button class="btn btn-primary" @click="openCreate">➕ Add Drug</button>
    </div>

    <div class="search-bar">
      <div class="search-input-wrap">
        <span class="search-icon">🔍</span>
        <input v-model="search" class="form-control" placeholder="Search drugs..." @input="debouncedLoad" />
      </div>
      <label class="low-stock-toggle">
        <input type="checkbox" v-model="lowStock" @change="() => { page = 1; load() }" />
        ⚠️ Low stock only
      </label>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Code</th><th>Name</th><th>Type</th><th>Unit</th><th>Stock</th><th>Min Stock</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="8" class="empty-state"><p>Loading...</p></td></tr>
            <tr v-else-if="items.length === 0">
              <td colspan="8"><div class="empty-state"><div class="empty-icon">💊</div><p>No drugs found</p></div></td>
            </tr>
            <tr v-for="d in items" :key="d.id">
              <td><code class="mono-tag">{{ d.drug_code }}</code></td>
              <td><strong>{{ d.drug_name }}</strong></td>
              <td>{{ d.drug_type }}</td>
              <td>{{ d.unit }}</td>
              <td><strong>{{ d.stock }}</strong></td>
              <td>{{ d.min_stock }}</td>
              <td>
                <span class="badge" :class="d.stock <= d.min_stock ? 'badge-red' : 'badge-green'">
                  {{ d.stock <= d.min_stock ? '⚠️ Low' : '✅ OK' }}
                </span>
              </td>
              <td>
                <div class="action-btns">
                  <button class="btn btn-secondary btn-sm" @click="openEdit(d)">✏️</button>
                  <button class="btn btn-danger btn-sm"    @click="confirmDelete(d)">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label">{{ total }} drugs</span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="changePage(page - 1)">‹</button>
          <button v-for="p in pageNumbers" :key="p" class="page-btn" :class="{ active: p === page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="page >= totalPages" @click="changePage(page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <div class="modal-header">
          <h3 class="modal-title">{{ editingId ? '✏️ Edit Drug' : '➕ New Drug' }}</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Drug Name *</label>
            <input v-model="form.drug_name" class="form-control" placeholder="Drug name" />
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Type *</label>
              <input v-model="form.drug_type" class="form-control" placeholder="e.g. tablet" />
            </div>
            <div class="form-group">
              <label class="form-label">Unit *</label>
              <input v-model="form.unit" class="form-control" placeholder="e.g. box" />
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Stock</label>
              <input v-model.number="form.stock" type="number" min="0" class="form-control" />
            </div>
            <div class="form-group">
              <label class="form-label">Min Stock</label>
              <input v-model.number="form.min_stock" type="number" min="0" class="form-control" />
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Barcode</label>
            <input v-model="form.bar_code" class="form-control" placeholder="Barcode" />
          </div>
          <div v-if="formError" class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">Cancel</button>
          <button class="btn btn-primary" @click="saveDrug" :disabled="saving">
            <span v-if="saving" class="spinner"></span>{{ saving ? 'Saving...' : 'Save' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Delete confirm -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal" style="max-width:400px">
        <div class="modal-header">
          <h3 class="modal-title">🗑️ Delete Drug</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="deleteTarget = null">✕</button>
        </div>
        <div class="modal-body">
          <p>Delete <strong>{{ deleteTarget.drug_name }}</strong>? This cannot be undone.</p>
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
import config from "../assets/config.json"

import type { Drug, DrugInput } from '@/types'

const items       = ref<Drug[]>([])
const loading     = ref(true)
const saving      = ref(false)
const search      = ref('')
const lowStock    = ref(false)
const page        = ref(1)
const total       = ref(0)
const totalPages  = ref(1)
const showModal   = ref(false)
const editingId   = ref<number | null>(null)
const deleteTarget= ref<Drug | null>(null)
const formError   = ref('')
const form        = ref<DrugInput>({ drug_name: '', drug_type: '', unit: '', stock: 0, min_stock: 0 })

const pageNumbers = computed(() => {
  const pages = []
  for (let i = Math.max(1, page.value - 2); i <= Math.min(totalPages.value, page.value + 2); i++) pages.push(i)
  return pages
})

let timer: ReturnType<typeof setTimeout>
function debouncedLoad() { clearTimeout(timer); page.value = 1; timer = setTimeout(load, 400) }

async function load() {
  loading.value = true
  try {
    const res = await api.get(`${config.api_route}/drugs`, { params: { page: page.value, limit: 15, search: search.value, low_stock: lowStock.value ? 1 : 0 } })
    const d = res.data.data
    items.value = d.items; total.value = d.total; totalPages.value = d.total_pages
  } finally { loading.value = false }
}

function changePage(p: number) { page.value = p; load() }

function openCreate() {
  editingId.value = null
  form.value = { drug_name: '', drug_type: '', unit: '', stock: 0, min_stock: 0 }
  formError.value = ''; showModal.value = true
}

function openEdit(d: Drug) {
  editingId.value = d.id
  form.value = { drug_name: d.drug_name, drug_type: d.drug_type, unit: d.unit, stock: d.stock, min_stock: d.min_stock, bar_code: d.bar_code ?? '' }
  formError.value = ''; showModal.value = true
}

function closeModal() { showModal.value = false }

async function saveDrug() {
  formError.value = ''
  if (!form.value.drug_name || !form.value.drug_type || !form.value.unit) {
    formError.value = 'Drug name, type and unit are required'; return
  }
  saving.value = true
  try {
    if (editingId.value) await api.put(`${config.api_route}/drugs/${editingId.value}`, form.value)
    else await api.post(`${config.api_route}/drugs`, form.value)
    closeModal(); load()
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? 'Save failed'
  } finally { saving.value = false }
}

function confirmDelete(d: Drug) { deleteTarget.value = d }

async function doDelete() {
  if (!deleteTarget.value) return
  saving.value = true
  try { await api.delete(`${config.api_route}/drugs/${deleteTarget.value.id}`); deleteTarget.value = null; load() }
  finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700); }
.action-btns { display: flex; gap: 6px; }
.table-footer { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-top: 1px solid var(--border); }
.total-label { font-size: .8rem; color: var(--text-muted); }
.low-stock-toggle { display: flex; align-items: center; gap: 6px; font-size: .875rem; font-weight: 600; color: var(--text-secondary); cursor: pointer; white-space: nowrap; }
</style>
