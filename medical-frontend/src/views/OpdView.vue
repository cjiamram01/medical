<template>
  <div>
    <!-- Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title">
          <span class="label-en">OPD Visits / ผู้ป่วยนอก</span>
        </h1>
        <p class="page-subtitle"><span class="label-th">รายการเข้ารับบริการผู้ป่วยนอก</span></p>
      </div>
      <button class="btn btn-primary" @click="router.push('/opd/new')">➕ New Visit</button>
    </div>

    <!-- Filters -->
    <div class="search-bar">
      <div class="search-input-wrap" style="flex:1">
        <span class="search-icon">🔍</span>
        <input v-model="filterCode" class="form-control" placeholder="ค้นหาตามรหัสผู้ป่วย..." @input="debouncedLoad" />
      </div>
      <div class="date-range">
        <input v-model="dateFrom" type="date" class="form-control" @change="load" />
        <span class="date-sep">—</span>
        <input v-model="dateTo" type="date" class="form-control" @change="load" />
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">ผู้ป่วย</span></th>
              <th><span class="label-th">วันที่ / เวลา</span></th>
              <th><span class="label-th">กะ</span></th>
              <th><span class="label-th">BP</span></th>
              <th><span class="label-th">อุณหภูมิ</span></th>
              <th><span class="label-th">ชีพจร</span></th>
              <th><span class="label-th">ส่งตัว</span></th>
              <th><span class="label-th">ใบรับรอง</span></th>
              <th><span class="label-th">จัดการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="10" class="empty-state"><p>กำลังโหลด...</p></td>
            </tr>
            <tr v-else-if="items.length === 0">
              <td colspan="10">
                <div class="empty-state"><div class="empty-icon">🏨</div><p><span class="label-th">ไม่พบข้อมูลการเข้ารับบริการ</span></p></div>
              </td>
            </tr>
            <tr v-for="(o, i) in items" :key="o.id">
              <td><span class="row-index">{{ (page - 1) * 15 + i + 1 }}</span></td>
              <td>
                <div class="patient-cell">
                  <strong>{{ o.patient_name || '—' }}</strong>
                  <span class="code-sub">{{ o.patient_code }}</span>
                </div>
              </td>
              <td>
                <div>{{ formatDate(o.admiss_date) }}</div>
                <span class="code-sub">{{ o.admiss_time || '—' }}</span>
              </td>
              <td>
                <span v-if="o.shift_type" class="badge badge-blue">{{ shiftLabel(o.shift_type) }}</span>
                <span v-else class="text-muted">—</span>
              </td>
              <td>{{ o.bp ? o.bp + ' mmHg' : '—' }}</td>
              <td>{{ o.temperature ? o.temperature + '°C' : '—' }}</td>
              <td>{{ o.pulse ? o.pulse + ' bpm' : '—' }}</td>
              <td>
                <span class="badge" :class="o.is_transfer ? 'badge-yellow' : 'badge-gray'">
                  {{ o.is_transfer ? 'ส่งต่อ' : 'ไม่ส่ง' }}
                </span>
              </td>
              <td>
                <span class="badge" :class="o.is_issue ? 'badge-green' : 'badge-gray'">
                  {{ o.is_issue ? 'ออกใบ' : 'ไม่ออก' }}
                </span>
              </td>
              <td>
                <div class="action-btns">
                  <button class="btn btn-secondary btn-sm" @click="viewDetail(o)" title="ดูรายละเอียด">👁️</button>
                  <button class="btn btn-primary btn-sm" @click="router.push(`/opd/${o.id}/edit`)" title="แก้ไข">✏️</button>
                  <button class="btn btn-danger btn-sm" @click="confirmDelete(o)" title="ลบ">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label">{{ total }} <span class="label-th">รายการ</span></span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="changePage(page - 1)">‹</button>
          <button v-for="p in pageNumbers" :key="p" class="page-btn" :class="{ active: p === page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="page >= totalPages" @click="changePage(page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- Detail Modal -->
    <div v-if="detailItem" class="modal-overlay" @click.self="detailItem = null">
      <div class="modal" style="max-width:680px">
        <div class="modal-header">
          <h3 class="modal-title">👁️ OPD Visit <code class="mono-tag">#{{ detailItem.id }}</code></h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="detailItem = null">✕</button>
        </div>
        <div class="modal-body">
          <!-- Patient & Date -->
          <div class="detail-grid">
            <div class="detail-item">
              <span class="detail-label">ผู้ป่วย</span>
              <span>{{ detailItem.patient_name || '—' }}</span>
              <span class="code-sub">{{ detailItem.patient_code }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">วันที่ / เวลา</span>
              <span>{{ formatDate(detailItem.admiss_date) }}</span>
              <span class="code-sub">{{ detailItem.admiss_time || '—' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">กะ</span>
              <span>{{ shiftLabel(detailItem.shift_type) }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">สาเหตุ</span>
              <span>{{ detailItem.reason || '—' }}</span>
            </div>
          </div>

          <!-- Vitals -->
          <div class="detail-section-title">สัญญาณชีพ</div>
          <div class="detail-grid">
            <div class="detail-item">
              <span class="detail-label">ความดันโลหิต</span>
              <span>{{ detailItem.bp ? detailItem.bp + ' mmHg' : '—' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">อุณหภูมิ</span>
              <span>{{ detailItem.temperature ? detailItem.temperature + '°C' : '—' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">ชีพจร</span>
              <span>{{ detailItem.pulse ? detailItem.pulse + ' bpm' : '—' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">กลุ่มอาการ</span>
              <span>{{ detailItem.symtomp_group || '—' }}</span>
            </div>
          </div>

          <!-- Symptom / Suggestion -->
          <div v-if="(detailItem as any).symptom || (detailItem as any).suggestion">
            <div class="detail-section-title">อาการ / คำแนะนำ</div>
            <div class="detail-grid">
              <div class="detail-item detail-item--full" v-if="(detailItem as any).symptom">
                <span class="detail-label">อาการ</span>
                <span class="detail-text">{{ (detailItem as any).symptom }}</span>
              </div>
              <div class="detail-item detail-item--full" v-if="(detailItem as any).suggestion">
                <span class="detail-label">คำแนะนำ</span>
                <span class="detail-text">{{ (detailItem as any).suggestion }}</span>
              </div>
            </div>
          </div>

          <!-- Transfer & Sick Leave -->
          <div class="detail-section-title">การส่งต่อ / ใบรับรองแพทย์</div>
          <div class="detail-grid">
            <div class="detail-item">
              <span class="detail-label">ส่งต่อ</span>
              <span>{{ detailItem.is_transfer ? 'ใช่ → ' + (detailItem.hospital || '—') : 'ไม่ส่งต่อ' }}</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">ใบรับรองแพทย์</span>
              <span v-if="detailItem.is_issue">{{ formatDate(detailItem.issue_start ?? '') }} — {{ formatDate(detailItem.issue_end ?? '') }}</span>
              <span v-else>ไม่ออกใบ</span>
            </div>
          </div>

          <!-- Drugs -->
          <div v-if="detailItem.drugs?.length" style="margin-top:16px">
            <div class="detail-section-title">💊 ยาที่จ่าย</div>
            <div class="drug-table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>รหัสยา</th>
                    <th>ชื่อยา</th>
                    <th>จำนวน</th>
                    <th>หน่วย</th>
                  </tr>
                </thead>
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
          <button class="btn btn-secondary" @click="detailItem = null">ปิด</button>
          <button class="btn btn-primary" @click="router.push(`/opd/${detailItem!.id}/edit`); detailItem = null">✏️ แก้ไข</button>
        </div>
      </div>
    </div>

    <!-- Delete confirm -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal" style="max-width:400px">
        <div class="modal-header">
          <h3 class="modal-title">🗑️ <span class="label-th">ลบรายการ OPD</span></h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="deleteTarget = null">✕</button>
        </div>
        <div class="modal-body">
          <p>
            <span class="label-th">ลบรายการ OPD <strong>#{{ deleteTarget.id }}</strong> ของ <strong>{{ deleteTarget.patient_name }}</strong>? การกระทำนี้ไม่สามารถเลิกทำได้</span>
          </p>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="deleteTarget = null"><span class="label-th">ยกเลิก</span></button>
          <button class="btn btn-danger" @click="doDelete" :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            <span class="label-th">ลบ</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import type { Opd } from '@/types'
import config from '../assets/config.json'

const router = useRouter()

const items       = ref<Opd[]>([])
const loading     = ref(true)
const saving      = ref(false)
const filterCode  = ref('')
const dateFrom    = ref('')
const dateTo      = ref('')
const page        = ref(1)
const total       = ref(0)
const totalPages  = ref(1)
const detailItem  = ref<Opd | null>(null)
const deleteTarget = ref<Opd | null>(null)

const pageNumbers = computed(() => {
  const pages: number[] = []
  for (let i = Math.max(1, page.value - 2); i <= Math.min(totalPages.value, page.value + 2); i++) pages.push(i)
  return pages
})

function formatDate(d: string | null | undefined) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: 'numeric' })
}

const shiftMap: Record<string, string> = { S01: 'เช้า', S02: 'ดึก', S03: 'OT' }
function shiftLabel(s: string | null | undefined) { return s ? (shiftMap[s] ?? s) : '—' }

let timer: ReturnType<typeof setTimeout>
function debouncedLoad() { clearTimeout(timer); page.value = 1; timer = setTimeout(load, 400) }

async function load() {
  loading.value = true
  try {
    const res = await api.get(`${config.api_route}/opd`, {
      params: { page: page.value, limit: 15, patient_code: filterCode.value, date_from: dateFrom.value, date_to: dateTo.value }
    })
    const d = res.data.data
    items.value = d.items
    total.value = d.total
    totalPages.value = d.total_pages
  } finally { loading.value = false }
}

function changePage(p: number) { page.value = p; load() }

async function viewDetail(o: Opd) {
  const res = await api.get(`${config.api_route}/opd/${o.id}`)
  detailItem.value = res.data.data
}

function confirmDelete(o: Opd) { deleteTarget.value = o }

async function doDelete() {
  if (!deleteTarget.value) return
  saving.value = true
  try {
    await api.delete(`${config.api_route}/opd/${deleteTarget.value.id}`)
    deleteTarget.value = null
    load()
  } finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700); }
.row-index { font-size: .75rem; color: var(--text-muted); font-weight: 600; }
.action-btns { display: flex; gap: 6px; }
.table-footer { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-top: 1px solid var(--border); }
.total-label { font-size: .8rem; color: var(--text-muted); }
.label-th { font-size: .75rem; font-weight: 700; color: var(--text-primary); display: block; }
.label-en { font-weight: 600; color: var(--text-primary); font-size: .82rem; display: block; }
.text-muted { color: var(--text-muted); }

.date-range { display: flex; align-items: center; gap: 8px; }
.date-sep { color: var(--text-muted); font-size: .85rem; }

.patient-cell { display: flex; flex-direction: column; gap: 2px; }
.code-sub { font-size: .72rem; color: var(--text-muted); font-family: var(--font-mono); }

/* Detail Modal */
.detail-section-title {
  font-size: .72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .06em;
  color: var(--text-muted);
  margin: 16px 0 8px;
  padding-bottom: 4px;
  border-bottom: 1px solid var(--border);
}
.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.detail-item {
  display: flex;
  flex-direction: column;
  gap: 3px;
  background: var(--blue-50);
  padding: 10px 12px;
  border-radius: var(--radius-sm);
}
.detail-item--full { grid-column: 1 / -1; }
.detail-label { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--text-muted); }
.detail-text { font-size: .875rem; color: var(--text-primary); white-space: pre-wrap; line-height: 1.5; }

.drug-table-wrap { border-radius: var(--radius-sm); overflow: hidden; border: 1px solid var(--border); }
</style>
