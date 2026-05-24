<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">OPD Visits</h1>
        <p class="page-subtitle">Out-patient department records</p>
      </div>
      <button class="btn btn-primary" @click="router.push('/opd/new')">➕ New Visit</button>
    </div>

    <div class="search-bar">
      <div class="search-input-wrap">
        <span class="search-icon">👤</span>
        <input v-model="filterCode" class="form-control" placeholder="Filter by patient code..." @input="debouncedLoad" />
      </div>
      <input v-model="dateFrom" type="date" class="form-control" style="max-width:160px" @change="load" />
      <input v-model="dateTo"   type="date" class="form-control" style="max-width:160px" @change="load" />
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">ผู้ป่วย</span></th>
              <th><span class="label-th">วันที่</span></th>
              <th><span class="label-th">เวลา</span></th>
              <th><span class="label-th">กะ</span></th>
              <th><span class="label-th">ความดัน</span></th>
              <th><span class="label-th">อุณหภูมิ</span></th>
              <th><span class="label-th">ชีพจร</span></th>
              <th><span class="label-th">ส่งตัว</span></th>
              <th><span class="label-th">จัดการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="10" class="empty-state"><p>Loading...</p></td></tr>
            <tr v-else-if="items.length === 0"><td colspan="10"><div class="empty-state"><div class="empty-icon">🏨</div><p>No OPD records</p></div></td></tr>
            <tr v-for="o in items" :key="o.id">
              <td><code class="mono-tag">{{ o.id }}</code></td>
              <td>
                <div><strong>{{ o.patient_name || '—' }}</strong></div>
                <div style="font-size:.75rem;color:var(--text-muted)">{{ o.patient_code }}</div>
              </td>
              <td>{{ formatDate(o.admiss_date) }}</td>
              <td>{{ o.admiss_time || '—' }}</td>
              <td><span class="badge badge-blue">{{ o.shift_type || '—' }}</span></td>
              <td>{{ o.bp || '—' }}</td>
              <td>{{ o.temperature ? o.temperature + '°C' : '—' }}</td>
              <td>{{ o.pulse || '—' }}</td>
              <td><span class="badge" :class="o.is_transfer ? 'badge-yellow' : 'badge-gray'">{{ o.is_transfer ? 'Yes' : 'No' }}</span></td>
              <td>
                <div class="action-btns">
                  <button class="btn btn-secondary btn-sm" @click="viewDetail(o)" title="View detail">👁️</button>
                  <button class="btn btn-primary btn-sm" @click="router.push(`/opd/${o.id}/edit`)" title="Edit">✏️</button>
                  <button class="btn btn-danger btn-sm" @click="confirmDelete(o)" title="Delete">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label">{{ total }} records</span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="changePage(page-1)">‹</button>
          <button v-for="p in pageNumbers" :key="p" class="page-btn" :class="{ active: p === page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="page >= totalPages" @click="changePage(page+1)">›</button>
        </div>
      </div>
    </div>

    <!-- Create Modal -->
    <div v-if="showCreate" class="modal-overlay" @click.self="showCreate = false">
      <div class="modal" style="max-width:640px">
        <div class="modal-header">
          <h3 class="modal-title">➕ New OPD Visit</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="showCreate = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Patient Code *</label>
              <input v-model="form.patient_code" class="form-control" placeholder="PAT-XXXX" />
            </div>
            <div class="form-group">
              <label class="form-label">Admission Date *</label>
              <input v-model="form.admiss_date" type="date" class="form-control" />
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Time</label>
              <input v-model="form.admiss_time" type="time" class="form-control" />
            </div>
            <div class="form-group">
              <label class="form-label">Shift Type</label>
              <select v-model="form.shift_type" class="form-control">
                <option value="">Select</option>
                <option>AM</option><option>PM</option><option>NIGHT</option>
              </select>
            </div>
          </div>
          <div class="grid-3">
            <div class="form-group">
              <label class="form-label">BP (mmHg)</label>
              <input v-model.number="form.bp" type="number" class="form-control" placeholder="120" />
            </div>
            <div class="form-group">
              <label class="form-label">Temperature (°C)</label>
              <input v-model.number="form.temperature" type="number" step="0.1" class="form-control" placeholder="37.0" />
            </div>
            <div class="form-group">
              <label class="form-label">Pulse</label>
              <input v-model.number="form.pulse" type="number" class="form-control" placeholder="80" />
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Reason</label>
            <select v-model="form.reason" class="form-control">
              <option value="">— Select reason —</option>
              <option v-for="r in reasons" :key="r.code" :value="r.code">
                {{ r.code }} — {{ r.reason_name }}
              </option>
            </select>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Transfer?</label>
              <select v-model="form.is_transfer" class="form-control">
                <option :value="false">No</option>
                <option :value="true">Yes</option>
              </select>
            </div>
            <div class="form-group" v-if="form.is_transfer">
              <label class="form-label">Hospital</label>
              <input v-model="form.hospital" class="form-control" placeholder="Hospital name" />
            </div>
          </div>

          <!-- Drug dispensing -->
          <div class="drug-section">
            <div class="drug-section-header">
              <label class="form-label">💊 Dispense Drugs</label>
              <button type="button" class="btn btn-secondary btn-sm" @click="addDrug">+ Add Drug</button>
            </div>
            <div v-for="(d, i) in form.drugs" :key="i" class="drug-line">
              <input v-model="d.drug_code" class="form-control" placeholder="Drug code" />
              <input v-model.number="d.quantity" type="number" min="1" class="form-control" placeholder="Qty" style="max-width:100px" />
              <button type="button" class="btn btn-danger btn-sm btn-icon" @click="removeDrug(i)">✕</button>
            </div>
          </div>

          <div v-if="formError" class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="showCreate = false">Cancel</button>
          <button class="btn btn-primary" @click="saveVisit" :disabled="saving">
            <span v-if="saving" class="spinner"></span>{{ saving ? 'Saving...' : 'Save Visit' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Detail Modal -->
    <div v-if="detailItem" class="modal-overlay" @click.self="detailItem = null">
      <div class="modal" style="max-width:600px">
        <div class="modal-header">
          <h3 class="modal-title">👁️ OPD Visit #{{ detailItem.id }}</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="detailItem = null">✕</button>
        </div>
        <div class="modal-body">
          <div class="detail-grid">
            <div class="detail-item"><span class="detail-label">Patient</span><span>{{ detailItem.patient_name }}</span></div>
            <div class="detail-item"><span class="detail-label">Date</span><span>{{ formatDate(detailItem.admiss_date) }}</span></div>
            <div class="detail-item"><span class="detail-label">Time</span><span>{{ detailItem.admiss_time || '—' }}</span></div>
            <div class="detail-item"><span class="detail-label">Shift</span><span>{{ detailItem.shift_type || '—' }}</span></div>
            <div class="detail-item"><span class="detail-label">BP</span><span>{{ detailItem.bp || '—' }} mmHg</span></div>
            <div class="detail-item"><span class="detail-label">Temperature</span><span>{{ detailItem.temperature || '—' }}°C</span></div>
            <div class="detail-item"><span class="detail-label">Pulse</span><span>{{ detailItem.pulse || '—' }}</span></div>
            <div class="detail-item"><span class="detail-label">Transfer</span><span>{{ detailItem.is_transfer ? 'Yes → ' + detailItem.hospital : 'No' }}</span></div>
          </div>
          <div v-if="detailItem.drugs?.length" style="margin-top:16px">
            <label class="form-label" style="margin-bottom:8px;display:block">💊 Drugs Dispensed</label>
            <div class="drug-table-wrap">
              <table>
                <thead><tr><th>Drug Code</th><th>Drug Name</th><th>Qty</th><th>Unit</th></tr></thead>
                <tbody>
                  <tr v-for="d in detailItem.drugs" :key="d.drug_code">
                    <td><code class="mono-tag">{{ d.drug_code }}</code></td>
                    <td>{{ d.drug_name || '—' }}</td>
                    <td>{{ d.quantity }}</td>
                    <td>{{ d.unit || '—' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="detailItem = null">Close</button>
        </div>
      </div>
    </div>

    <!-- Delete confirm -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal" style="max-width:400px">
        <div class="modal-header">
          <h3 class="modal-title">🗑️ Delete OPD Record</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="deleteTarget = null">✕</button>
        </div>
        <div class="modal-body"><p>Delete OPD visit #{{ deleteTarget.id }}? This cannot be undone.</p></div>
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
import { useRouter } from 'vue-router'
import api from '@/services/api'
import type { Opd, OpdInput } from '@/types'
import config from "../assets/config.json"

const router = useRouter()

interface Reason { code: string; reason_name: string }
const reasons     = ref<Reason[]>([])

const items       = ref<Opd[]>([])
const loading     = ref(true)
const saving      = ref(false)
const filterCode  = ref('')
const dateFrom    = ref('')
const dateTo      = ref('')
const page        = ref(1)
const total       = ref(0)
const totalPages  = ref(1)
const showCreate  = ref(false)
const detailItem  = ref<Opd | null>(null)
const deleteTarget= ref<Opd | null>(null)
const formError   = ref('')

const defaultForm = (): OpdInput => ({
  patient_code: '', admiss_date: new Date().toISOString().split('T')[0],
  admiss_time: '', shift_type: '', reason: '', bp: undefined, temperature: undefined, pulse: undefined,
  is_transfer: false, hospital: '', is_issue: false, drugs: []
})
const form = ref<OpdInput>(defaultForm())

const pageNumbers = computed(() => {
  const pages = []
  for (let i = Math.max(1, page.value - 2); i <= Math.min(totalPages.value, page.value + 2); i++) pages.push(i)
  return pages
})

function formatDate(d: string) { return new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) }

let timer: ReturnType<typeof setTimeout>
function debouncedLoad() { clearTimeout(timer); page.value = 1; timer = setTimeout(load, 400) }

async function load() {
  loading.value = true
  try {
    const res = await api.get(`${config.api_route}/opd`, { params: { page: page.value, limit: 15, patient_code: filterCode.value, date_from: dateFrom.value, date_to: dateTo.value } })
    const d = res.data.data
    items.value = d.items; total.value = d.total; totalPages.value = d.total_pages
  } finally { loading.value = false }
}

function changePage(p: number) { page.value = p; load() }
function addDrug() { form.value.drugs!.push({ drug_code: '', quantity: 1 }) }
function removeDrug(i: number) { form.value.drugs!.splice(i, 1) }

async function viewDetail(o: Opd) {
  const res = await api.get(`${config.api_route}/opd/${o.id}`)
  detailItem.value = res.data.data
}

async function saveVisit() {
  formError.value = ''
  if (!form.value.patient_code || !form.value.admiss_date) { formError.value = 'Patient code and date are required'; return }
  saving.value = true
  try {
    await api.post(`${config.api_route}/opd`, form.value)
    showCreate.value = false; load()
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? 'Save failed'
  } finally { saving.value = false }
}

function confirmDelete(o: Opd) { deleteTarget.value = o }

async function doDelete() {
  if (!deleteTarget.value) return
  saving.value = true
  try { await api.delete(`${config.api_route}/opd/${deleteTarget.value.id}`); deleteTarget.value = null; load() }
  finally { saving.value = false }
}

async function loadReasons() {
  try {
    const res = await api.get(`${config.api_route}/reasons`, { params: { page: 1, limit: 100 } })
    reasons.value = res.data.data.items
  } catch {}
}

onMounted(() => { load(); loadReasons() })
</script>

<style scoped>
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700); }
.action-btns { display: flex; gap: 6px; }
.table-footer { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-top: 1px solid var(--border); }
.total-label { font-size: .8rem; color: var(--text-muted); }

.drug-section { border: 1.5px dashed var(--blue-200); border-radius: var(--radius-md); padding: 16px; }
.drug-section-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
.drug-line { display: flex; gap: 8px; margin-bottom: 8px; align-items: center; }

.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.detail-item { display: flex; flex-direction: column; gap: 2px; background: var(--blue-50); padding: 10px 12px; border-radius: var(--radius-sm); }
.detail-label { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--text-muted); }

.drug-table-wrap { border-radius: var(--radius-sm); overflow: hidden; border: 1px solid var(--border); }
.label-th { font-size: .75rem; font-weight: 700; color: var(--text-primary); display: block; }
</style>
