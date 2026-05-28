<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">ปรับปรุงสต๊อก</h1>
        <p class="page-subtitle">Record drug stock adjustment notifications</p>
      </div>
      <button class="btn btn-primary" @click="showModal = true">📦 Adjust Stock</button>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">รหัสยา</span></th>
              <th><span class="label-th">ชื่อยา</span></th>
              <th><span class="label-th">เลขล็อต</span></th>
              <th><span class="label-th">จำนวนที่ปรับลด</span></th>
              <th><span class="label-th">สต็อกใหม่</span></th>
              <th><span class="label-th">หน่วย</span></th>
              <th><span class="label-th">วันที่</span></th>
              <th style="width:90px"><span class="label-th">จัดการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="9" class="empty-state"><p>Loading...</p></td></tr>
            <tr v-else-if="items.length === 0"><td colspan="9"><div class="empty-state"><div class="empty-icon">📦</div><p>No stock-in records</p></div></td></tr>
            <tr v-for="(n, i) in items" :key="String(n.drug_code) + n.lot_number + n.created_date">
              <td><span class="row-index">{{ i + 1 }}</span></td>
              <td><code class="mono-tag">{{ n.drug_code }}</code></td>
              <td><strong>{{ n.drug_name || '—' }}</strong></td>
              <td><span class="badge badge-gray">{{ n.lot_number }}</span></td>
              <td><span class="badge badge-red">-{{ n.qty }}</span></td>
              <td><strong>{{ n.stock }}</strong></td>
              <td>{{ n.unit || '—' }}</td>
              <td>{{ formatDate(n.created_date) }}</td>
              <td>
                <button class="btn btn-danger btn-sm" @click="confirmCancel(n)">🗑️ ยกเลิก</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Stock In Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal" style="max-width:550px">
        <div class="modal-header">
          <h3 class="modal-title">
            📦 <span class="label-th">รับยาเข้าคลัง</span>
          </h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label"><span class="label-th">รหัสยา *</span></label>
            <div class="autocomplete-wrap">
              <input
                v-model="drugQuery"
                @input="onDrugInput"
                @blur="hideSuggestions"
                class="form-control"
                placeholder="พิมพ์ชื่อยาหรือรหัสยา"
                autocomplete="off"
              />
              <ul v-if="drugSuggestions.length" class="autocomplete-list">
                <li
                  v-for="d in drugSuggestions"
                  :key="d.drug_code"
                  @mousedown.prevent="selectDrug(d)"
                  class="autocomplete-item"
                >
                  <span class="ac-code">{{ d.drug_code }}</span>
                  <span class="ac-name">{{ d.drug_name }}</span>
                  <span class="ac-stock">{{ d.stock }} {{ d.unit }}</span>
                </li>
              </ul>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label"><span class="label-th">เลขล็อต *</span></label>
            <template v-if="lots.length">
              <select class="form-control" :value="newLotMode ? '__new__' : form.lot_number" @change="onLotSelect" :disabled="lotsLoading">
                <option value="">— เลือกล็อต —</option>
                <option v-for="l in lots" :key="l.lot_number" :value="l.lot_number">
                  {{ l.lot_number }} — คงเหลือ: {{ l.qty }} — หมดอายุ: {{ formatDate(l.expired_date) }}
                </option>
                <option value="__new__">— ระบุล็อตใหม่ —</option>
              </select>
              <input v-if="newLotMode" v-model="form.lot_number" class="form-control" style="margin-top:6px" placeholder="LOT-2024-001" />
            </template>
            <template v-else>
              <input v-model="form.lot_number" class="form-control" :placeholder="lotsLoading ? 'กำลังโหลด...' : 'LOT-2024-001'" :disabled="lotsLoading" />
            </template>
          </div>
          <div class="form-group">
            <label class="form-label"><span class="label-th">เหตุผล *</span></label>
            <select v-model="form.reason" class="form-control">
              <option value="">— Select reason —</option>
              <option v-for="ca in caseAdjusts" :key="ca.code" :value="ca.code">
                {{ ca.code }} — {{ ca.reason_name_th }} / {{ ca.reason_name_en }}
              </option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label"><span class="label-th">รายละเอียด</span></label>
            <textarea v-model="form.description" rows="5" class="form-control" placeholder="Enter description"></textarea>
          </div>
          <div class="form-group">
            <label class="form-label"><span class="label-th">จำนวนที่ปรับลดสค๊อก *</span></label>
            <input v-model.number="form.qty" type="number" min="1" class="form-control" placeholder="0" />
          </div>
          <div v-if="successMsg" class="alert alert-success">{{ successMsg }}</div>
          <div v-if="formError"  class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">
            <span class="label-th">ยกเลิก</span>
          </button>
          <button class="btn btn-primary" @click="saveStockIn" :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            <span v-if="saving"><span class="label-en">Saving...</span><span class="label-th">กำลังบันทึก...</span></span>
            <span v-else><span class="label-th" style="color:white">ยืนยันรับยาเข้า</span></span>
          </button>
        </div>
      </div>
    </div>
    <!-- Delete Confirm Modal -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal" style="max-width:400px">
        <div class="modal-header">
          <h3 class="modal-title">🗑️ ยืนยันการยกเลิก</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="deleteTarget = null">✕</button>
        </div>
        <div class="modal-body">
          <p>ต้องการยกเลิกรายการนี้ใช่หรือไม่?</p>
          <p style="margin-top:8px">
            ยา <strong>{{ deleteTarget.drug_code }}</strong> ล็อต
            <strong>{{ deleteTarget.lot_number }}</strong> จำนวน
            <strong>{{ deleteTarget.qty }}</strong> หน่วย
            จะถูกคืนกลับเข้าสต็อก
          </p>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="deleteTarget = null">ยกเลิก</button>
          <button class="btn btn-danger" @click="doCancel" :disabled="deleting">
            <span v-if="deleting" class="spinner"></span>
            {{ deleting ? 'กำลังลบ...' : 'ยืนยัน' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import type { Notification, NotificationInput } from '@/types'
import config from "../assets/config.json"

interface CaseAdjust { id: number; code: string; reason_name_th: string; reason_name_en: string }
interface DrugResult  { drug_code: string; drug_name: string; unit: string; stock: number }
interface LotResult   { lot_number: string; qty: number; created_date: string, expired_date: string }

const items        = ref<Notification[]>([])
const caseAdjusts  = ref<CaseAdjust[]>([])
const loading      = ref(true)
const saving       = ref(false)
const showModal    = ref(false)
const formError    = ref('')
const successMsg   = ref('')
const form         = ref<NotificationInput>({ drug_code: '', lot_number: '', qty: 1, reason: '', description: '' })

const drugQuery       = ref('')
const drugSuggestions = ref<DrugResult[]>([])
let   drugTimer: ReturnType<typeof setTimeout> | null = null

const lots        = ref<LotResult[]>([])
const lotsLoading = ref(false)
const newLotMode  = ref(false)

const deleteTarget = ref<Notification | null>(null)
const deleting     = ref(false)

function confirmCancel(n: Notification) { deleteTarget.value = n }

async function doCancel() {
  if (!deleteTarget.value?.id) return
  deleting.value = true
  try {
    await api.delete(`${config.api_route}/notifications/${deleteTarget.value.id}`)
    deleteTarget.value = null
    load()
  } catch (e: any) {
    alert(e.response?.data?.message ?? 'ลบไม่สำเร็จ')
  } finally {
    deleting.value = false
  }
}

function onDrugInput() {
  const q = drugQuery.value.trim()
  if (drugTimer) clearTimeout(drugTimer)
  if (q.length < 1) { drugSuggestions.value = []; return }
  drugTimer = setTimeout(async () => {
    try {
      const res = await api.get(`${config.api_route}/drugs/search`, { params: { q } })
      drugSuggestions.value = res.data.data ?? []
    } catch { drugSuggestions.value = [] }
  }, 300)
}

async function selectDrug(d: DrugResult) {
  form.value.drug_code  = d.drug_code
  drugQuery.value       = d.drug_code
  drugSuggestions.value = []
  form.value.lot_number = ''
  newLotMode.value      = false
  lots.value            = []
  lotsLoading.value     = true
  try {
    const res   = await api.get(`${config.api_route}/stock-in/lots`, { params: { drug_code: d.drug_code } })
    lots.value  = res.data.data ?? []
  } catch { lots.value = [] }
  finally { lotsLoading.value = false }
}

function onLotSelect(e: Event) {
  const val = (e.target as HTMLSelectElement).value
  if (val === '__new__') { newLotMode.value = true; form.value.lot_number = '' }
  else                   { newLotMode.value = false; form.value.lot_number = val }
}

function hideSuggestions() {
  setTimeout(() => { drugSuggestions.value = [] }, 150)
}

function formatDate(d: string) { return new Date(d).toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }

async function load() {
  loading.value = true
  try { const res = await api.get(`${config.api_route}/notifications`); items.value = res.data.data }
  finally { loading.value = false }
}

async function loadCaseAdjusts() {
  try {
    const res = await api.get(`${config.api_route}/case-adjusts`, { params: { page: 1, limit: 100 } })
    caseAdjusts.value = res.data.data.items
  } catch {}
}

function closeModal() { showModal.value = false; successMsg.value = ''; formError.value = ''; drugQuery.value = ''; drugSuggestions.value = []; lots.value = []; newLotMode.value = false }

async function saveStockIn() {
  formError.value = ''; successMsg.value = ''

  if (!form.value.drug_code || !form.value.lot_number || !form.value.qty) {
    formError.value = 'All fields are required'; return
  }
  saving.value = true
  try {
    const res = await api.post(`${config.api_route}/notifications`, form.value)
    successMsg.value = `✅ Stock updated. New stock: ${res.data.data.new_stock}`
    form.value = { drug_code: '', lot_number: '', qty: 1, reason: '', description: '' }; drugQuery.value = ''; lots.value = []; newLotMode.value = false
    load()
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? 'Failed to add stock'
  } finally { saving.value = false }
}

onMounted(() => { load(); loadCaseAdjusts() })
</script>

<style scoped>
.row-index { font-size: .75rem; color: var(--text-muted); font-weight: 600; }
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700); }
.label-en { font-weight: 600; color: var(--text-primary); font-size: .82rem; display: block; }
.label-th { font-size: .82rem; font-weight: 700; color: var(--text-primary); display: block; }

.autocomplete-wrap { position: relative; }
.autocomplete-list {
  position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 200;
  background: #fff; border: 1px solid var(--border-color, #e2e8f0);
  border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,.12);
  list-style: none; margin: 0; padding: 4px 0; max-height: 220px; overflow-y: auto;
}
.autocomplete-item {
  display: flex; align-items: center; gap: 8px;
  padding: 8px 12px; cursor: pointer; font-size: .84rem;
}
.autocomplete-item:hover { background: var(--blue-50, #eff6ff); }
.ac-code { font-family: var(--font-mono, monospace); font-size: .78rem; background: var(--blue-50, #eff6ff); color: var(--blue-700, #1d4ed8); padding: 2px 6px; border-radius: 4px; white-space: nowrap; }
.ac-name { flex: 1; font-weight: 600; color: var(--text-primary, #1e293b); }
.ac-stock { font-size: .76rem; color: var(--text-muted, #64748b); white-space: nowrap; }
</style>
