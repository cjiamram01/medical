<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">
          <span class="label-en">Stock In</span>
          <span class="label-th">รับยาเข้าคลัง</span>
        </h1>
        <p class="page-subtitle">
          <span class="label-th">บันทึกการรับยาเข้าคลังสินค้า</span>
        </p>
      </div>
      <button class="btn btn-primary" @click="openCreate">
        ➕ <span class="label-en" style="color:white">Add Stock In</span>
      </button>
    </div>

    <!-- Search -->
    <div class="search-bar">
      <div class="search-input-wrap">
        <span class="search-icon">🔍</span>
        <input v-model="search" class="form-control" placeholder="Search by drug code or lot... / ค้นหารหัสยาหรือล็อต..." @input="debouncedLoad" />
      </div>
      <input v-model="dateFrom" type="date" class="form-control" style="max-width:160px" @change="load" />
      <input v-model="dateTo"   type="date" class="form-control" style="max-width:160px" @change="load" />
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">รหัสยา</span></th>
              <th><span class="label-th">ชื่อยา</span></th>
              <th><span class="label-th">เลขล็อต</span></th>
              <th><span class="label-th">จำนวน</span></th>
              <th><span class="label-th">ผู้จัดจำหน่าย</span></th>
              <th><span class="label-th">วันที่รับ</span></th>
              <th><span class="label-th">จัดการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="8" class="empty-state"><p><span class="label-en">Loading...</span><span class="label-th">กำลังโหลด...</span></p></td></tr>
            <tr v-else-if="items.length === 0">
              <td colspan="8"><div class="empty-state"><div class="empty-icon">📦</div><p><span class="label-en">No stock-in records</span><span class="label-th">ไม่พบข้อมูลการรับยา</span></p></div></td>
            </tr>
            <tr v-for="(s, i) in items" :key="s.id">
              <td><span class="row-index">{{ (page - 1) * 10 + i + 1 }}</span></td>
              <td><strong>{{ s.drug_code }}</strong></td>
              <td>{{ s.drug_name || '—' }}</td>
              <td><span class="badge badge-gray">{{ s.lot_number }}</span></td>
              <td><span class="badge badge-green">+{{ s.qty }}</span></td>
              <td>{{ s.supplier || '—' }}</td>
              <td>{{ formatDate(s.created_date) }}</td>
              <td>
                <button class="btn btn-danger btn-sm" @click="confirmCancel(s)">
                  <span class="label-en">Cancel</span>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label">{{ total }} <span class="label-en">records</span><span class="label-th">รายการ</span></span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="changePage(page - 1)">‹</button>
          <button v-for="p in pageNumbers" :key="p" class="page-btn" :class="{ active: p === page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="page >= totalPages" @click="changePage(page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- Cancel Confirm Modal -->
    <div v-if="cancelTarget" class="modal-overlay" @click.self="cancelTarget = null">
      <div class="modal" style="max-width:400px">
        <div class="modal-header">
          <h3 class="modal-title">🚫 <span class="label-en">Cancel Stock In</span><span class="label-th">ยกเลิกการรับยา</span></h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="cancelTarget = null">✕</button>
        </div>
        <div class="modal-body">
          <p style="margin:0">
            <span class="label-en">Cancel stock-in record <strong>#{{ cancelTarget.id }}</strong> ({{ cancelTarget.drug_code }}, +{{ cancelTarget.qty }})?</span>
            <span class="label-th">ยืนยันยกเลิกรายการ #{{ cancelTarget.id }} ?</span>
          </p>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="cancelTarget = null"><span class="label-th">ไม่ยกเลิก</span></button>
          <button class="btn btn-danger" @click="doCancel" :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            <span class="label-en">Confirm Cancel</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Create Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal" style="max-width:480px">
        <div class="modal-header">
          <h3 class="modal-title">
            ➕ <span class="label-en">Add Stock In</span><span class="label-th">รับยาเข้าคลัง</span>
          </h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label"><span class="label-en">Supplier</span><span class="label-th">ผู้จัดจำหน่าย</span></label>
            <div class="autocomplete-wrap">
              <input
                v-model="supplierQuery"
                class="form-control"
                placeholder="Search supplier... / ค้นหาผู้จัดจำหน่าย..."
                @input="searchSuppliers"
                @focus="searchSuppliers"
                autocomplete="off"
              />
              <ul v-if="supplierSuggestions.length" class="autocomplete-list">
                <li
                  v-for="s in supplierSuggestions"
                  :key="s.code"
                  class="autocomplete-item"
                  @mousedown.prevent="selectSupplier(s)"
                >
                  <span class="ac-code">{{ s.code }}</span>
                  <span class="ac-name">{{ s.supplier_name }}</span>
                  <span class="ac-meta">{{ s.province }} · {{ s.tel_no }}</span>
                </li>
              </ul>
            </div>
            <div v-if="form.supplier" class="selected-tag">✅ {{ form.supplier }}</div>
          </div>
          <div class="form-group">
            <label class="form-label"><span class="label-en">Drug Code *</span><span class="label-th">รหัสยา *</span></label>
            <div class="autocomplete-wrap">
              <input
                v-model="drugQuery"
                class="form-control"
                placeholder="Search drug... / ค้นหายา..."
                @input="searchDrugs"
                @focus="searchDrugs"
                autocomplete="off"
              />
              <ul v-if="drugSuggestions.length" class="autocomplete-list">
                <li
                  v-for="d in drugSuggestions"
                  :key="d.drug_code"
                  class="autocomplete-item"
                  @mousedown.prevent="selectDrug(d)"
                >
                  <span class="ac-code">{{ d.drug_code }}</span>
                  <span class="ac-name">{{ d.drug_name }}</span>
                  <span class="ac-meta">{{ d.unit }} · stock {{ d.stock }}</span>
                </li>
              </ul>
            </div>
            <div v-if="form.drug_code" class="selected-tag">✅ {{ form.drug_code }} — {{ selectedDrugName }}</div>
          </div>
            <div class="grid-2">
              <div class="form-group">
                <label class="form-label"><span class="label-en">Quantity *</span><span class="label-th">จำนวน *</span></label>
                <input v-model.number="form.qty" type="number" min="1" class="form-control" placeholder="0" />
              </div>
              <div class="form-group">
                <label class="form-label"><span class="label-en">Unit Price</span><span class="label-th">ราคาต่อหน่วย</span></label>
                <input v-model.number="form.unit_price" type="number" min="0" step="0.01" class="form-control" placeholder="0.00" />
              </div>
            </div>
          
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Created Date</span><span class="label-th">วันที่บันทึก</span></label>
              <input v-model="form.created_date" type="date" class="form-control" />
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Received Date</span><span class="label-th">วันที่รับสินค้า</span></label>
              <input v-model="form.received_date" type="date" class="form-control" />
            </div>
          </div>
          <div v-if="formError" class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">
            <span class="label-th">ยกเลิก</span>
          </button>
          <button class="btn btn-primary" @click="saveStockIn" :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            <span v-if="saving"><span class="label-en">Saving...</span><span class="label-th">กำลังบันทึก...</span></span>
            <span v-else><span class="label-th" style="color:white">บันทึก</span></span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import type { StockIn, StockInInput } from '@/types'
import config from '../assets/config.json'

const items      = ref<StockIn[]>([])
const loading    = ref(true)
const saving     = ref(false)
const search     = ref('')
const dateFrom   = ref('')
const dateTo     = ref('')
const page       = ref(1)
const total      = ref(0)
const totalPages = ref(1)
const showModal       = ref(false)
const formError       = ref('')
const selectedDrugName   = ref('')
const drugQuery          = ref('')
const drugSuggestions    = ref<{ drug_code: string; drug_name: string; unit: string; stock: number }[]>([])
const supplierQuery      = ref('')
const supplierSuggestions = ref<{ id: number; code: string; supplier_name: string; province: string; tel_no: string }[]>([])

const defaultForm = (): StockInInput => ({
  drug_code: '',
  lot_number: '',
  qty: 1,
  unit_price: 0,
  supplier: '',
  created_date: new Date().toISOString().split('T')[0],
  received_date: new Date().toISOString().split('T')[0],
})
const form = ref<StockInInput>(defaultForm())

const pageNumbers = computed(() => {
  const pages: number[] = []
  for (let i = Math.max(1, page.value - 2); i <= Math.min(totalPages.value, page.value + 2); i++) pages.push(i)
  return pages
})

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

let timer: ReturnType<typeof setTimeout>
function debouncedLoad() { clearTimeout(timer); page.value = 1; timer = setTimeout(load, 400) }

async function load() {
  loading.value = true
  try {
    const res = await api.get(`${config.api_route}/stock-in`, {
      params: { page: page.value, limit: 10, search: search.value, date_from: dateFrom.value, date_to: dateTo.value }
    })
    const d = res.data.data
    items.value      = d.items
    total.value      = d.total
    totalPages.value = d.total_pages
  } finally { loading.value = false }
}

function changePage(p: number) { page.value = p; load() }

function openCreate() {
  form.value = defaultForm()
  formError.value = ''
  showModal.value = true
}

function closeModal() {
  showModal.value = false
  drugQuery.value = ''; drugSuggestions.value = []; selectedDrugName.value = ''
  supplierQuery.value = ''; supplierSuggestions.value = []
}

let drugTimer: ReturnType<typeof setTimeout>
async function searchDrugs() {
  drugSuggestions.value = []
  const q = drugQuery.value.trim()
  if (q.length < 1) return
  clearTimeout(drugTimer)
  drugTimer = setTimeout(async () => {
    try {
      const res = await api.get(`${config.api_route}/drugs/search`, { params: { q } })
      drugSuggestions.value = res.data.data
    } catch {}
  }, 250)
}

function selectDrug(d: { drug_code: string; drug_name: string; unit: string; stock: number }) {
  form.value.drug_code  = d.drug_code
  selectedDrugName.value = d.drug_name
  drugQuery.value       = `${d.drug_code} — ${d.drug_name}`
  drugSuggestions.value = []
}

let supplierTimer: ReturnType<typeof setTimeout>
async function searchSuppliers() {
  supplierSuggestions.value = []
  const q = supplierQuery.value.trim()
  if (q.length < 1) return
  clearTimeout(supplierTimer)
  supplierTimer = setTimeout(async () => {
    try {
      const res = await api.get(`${config.api_route}/suppliers/search`, { params: { q } })
      supplierSuggestions.value = res.data.data
    } catch {}
  }, 250)
}

function selectSupplier(s: { id: number; code: string; supplier_name: string; province: string; tel_no: string }) {
  form.value.supplier       = s.code
  supplierQuery.value       = `${s.code} — ${s.supplier_name}`
  supplierSuggestions.value = []
}

async function saveStockIn() {
  formError.value = ''
  if (!form.value.drug_code)  { formError.value = 'Drug code is required'; return }
  // if (!form.value.lot_number) { formError.value = 'Lot number is required'; return }
  if (!form.value.qty || form.value.qty < 1) { formError.value = 'Quantity must be at least 1'; return }

  saving.value = true
 console.log('Saving stock-in:',JSON.stringify(form.value))

  try {
    await api.post(`${config.api_route}/stock-in`, form.value)
    closeModal()
    load()
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? 'Save failed'
  } finally { saving.value = false }
}

const cancelTarget = ref<StockIn | null>(null)

function confirmCancel(s: StockIn) {
  cancelTarget.value = s
}

async function doCancel() {
  if (!cancelTarget.value) return
  saving.value = true
  try {
    await api.delete(`${config.api_route}/stock-in/${cancelTarget.value.id}`)
    cancelTarget.value = null
    load()
  } catch (e: any) {
    alert(e.response?.data?.message ?? 'Cancel failed')
  } finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.row-index { font-size: .75rem; color: var(--text-muted); font-weight: 600; }
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700); }
.action-btns { display: flex; gap: 6px; }
.table-footer { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-top: 1px solid var(--border); }
.total-label { font-size: .8rem; color: var(--text-muted); }
.label-en { font-weight: 600; color: var(--text-primary); font-size: .82rem; display: block; }
.label-th { font-size: .75rem; font-weight: 700; color: var(--text-primary); display: block; }
.autocomplete-wrap { position: relative; }
.autocomplete-list { position: absolute; top: 100%; left: 0; right: 0; z-index: 200; background: #fff; border: 1px solid var(--border); border-radius: var(--radius-sm); box-shadow: 0 4px 16px rgba(0,0,0,.1); margin-top: 2px; max-height: 220px; overflow-y: auto; padding: 4px 0; list-style: none; }
.autocomplete-item { display: flex; flex-direction: column; gap: 2px; padding: 8px 12px; cursor: pointer; transition: background .15s; }
.autocomplete-item:hover { background: var(--blue-50); }
.ac-code { font-family: var(--font-mono); font-size: .78rem; color: var(--blue-700); font-weight: 600; }
.ac-name { font-size: .85rem; font-weight: 500; color: var(--text-primary); }
.ac-meta { font-size: .72rem; color: var(--text-muted); }
.selected-tag { margin-top: 4px; font-size: .78rem; color: var(--green-700, #15803d); font-weight: 600; }
</style>
