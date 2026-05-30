<template>
  <div>
    <!-- Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title"><span class="label-en">OPD Report</span></h1>
        <p class="page-subtitle"><span class="label-th">รายงานการเข้ารับบริการผู้ป่วยนอก</span></p>
      </div>
      <button class="btn btn-success" @click="exportExcel" :disabled="exporting || items.length === 0">
        <span v-if="exporting" class="spinner"></span>
        {{ exporting ? 'กำลังส่งออก...' : '📥 Export Excel' }}
      </button>
    </div>

    <!-- Filters -->
    <div class="card filter-card">
      <div class="filter-row">
        <div class="form-group">
          <label class="form-label"><span class="label-th">วันที่เริ่มต้น</span></label>
          <input v-model="dateFrom" type="date" class="form-control" @change="load" />
        </div>
        <div class="form-group">
          <label class="form-label"><span class="label-th">วันที่สิ้นสุด</span></label>
          <input v-model="dateTo" type="date" class="form-control" @change="load" />
        </div>
        <div class="form-group">
          <label class="form-label"><span class="label-th">แผนก</span></label>
          <select v-model="filterDept" class="form-control" @change="load">
            <option value="">— ทั้งหมด —</option>
            <option v-for="d in departments" :key="d.code" :value="d.code">{{ d.department_name }}</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label"><span class="label-th">กะ</span></label>
          <select v-model="filterShift" class="form-control" @change="load">
            <option value="">— ทั้งหมด —</option>
            <option v-for="s in shiftTypes" :key="s.code" :value="s.code">{{ s.shift_name }}</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label"><span class="label-th">กลุ่มอาการ</span></label>
          <select v-model="filterSymtomp" class="form-control" @change="load">
            <option value="">— ทั้งหมด —</option>
            <option v-for="g in symtomGroups" :key="g.code" :value="g.code">{{ g.name }}</option>
          </select>
        </div>
        <div class="form-group filter-action">
          <button class="btn btn-primary" @click="load">🔍 ค้นหา</button>
          <button class="btn btn-secondary" @click="resetFilters">↺ รีเซ็ต</button>
        </div>
      </div>
    </div>

    <!-- Summary -->
    <div class="summary-row" v-if="!loading && items.length">
      <div class="summary-card">
        <span class="summary-label">รายการทั้งหมด</span>
        <span class="summary-value">{{ total }}</span>
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">วันที่</span></th>
              <th><span class="label-th">แผนก</span></th>
              <th><span class="label-th">กะ</span></th>
              <th><span class="label-th">กลุ่มอาการ</span></th>
              <th><span class="label-th">สาเหตุ</span></th>
              <th><span class="label-th">อาการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="7" class="empty-state"><p>กำลังโหลด...</p></td>
            </tr>
            <tr v-else-if="items.length === 0">
              <td colspan="7">
                <div class="empty-state"><div class="empty-icon">🏨</div><p><span class="label-th">ไม่พบข้อมูล</span></p></div>
              </td>
            </tr>
            <tr v-for="(item, i) in items" :key="i">
              <td><span class="row-index">{{ (page - 1) * limit + i + 1 }}</span></td>
              <td>{{ formatDate(item.admiss_date) }}</td>
              <td><span class="dept-tag">{{ item.department_name || '—' }}</span></td>
              <td><span class="badge badge-blue">{{ item.shift_name || '—' }}</span></td>
              <td><span class="badge badge-green">{{ item.symptom_group || '—' }}</span></td>
              <td>{{ item.reason || '—' }}</td>
              <td class="symptom-cell">{{ item.symptom || '—' }}</td>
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
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import config from '../assets/config.json'
import * as XLSX from 'xlsx'

const limit = 20

interface OpdReportItem {
  admiss_date: string
  symptom_group: string
  reason: string
  symptom: string | null
  department_name: string
  shift_name: string
}

const items       = ref<OpdReportItem[]>([])
const loading     = ref(false)
const page        = ref(1)
const total       = ref(0)
const totalPages  = ref(1)
const dateFrom    = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0])
const dateTo      = ref(new Date().toISOString().split('T')[0])
const filterDept  = ref('')
const filterShift = ref('')
const filterSymtomp = ref('')

const departments  = ref<{ code: string; department_name: string }[]>([])
const shiftTypes   = ref<{ code: string; shift_name: string }[]>([])
const symtomGroups = ref<{ code: string; name: string }[]>([])

const pageNumbers = computed(() => {
  const pages: number[] = []
  for (let i = Math.max(1, page.value - 2); i <= Math.min(totalPages.value, page.value + 2); i++) pages.push(i)
  return pages
})

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: 'numeric' })
}

async function load() {
  loading.value = true
  try {
    const res = await api.get(`${config.api_route}/reports/opd`, {
      params: {
        page: page.value,
        limit,
        date_from:     dateFrom.value    || undefined,
        date_to:       dateTo.value      || undefined,
        department:    filterDept.value  || undefined,
        shift_type:    filterShift.value || undefined,
        symtomp_group: filterSymtomp.value || undefined,
      }
    })
    const d = res.data.data
    items.value      = d.items
    total.value      = d.total
    totalPages.value = d.total_pages
  } finally { loading.value = false }
}

function changePage(p: number) { page.value = p; load() }

function resetFilters() {
  dateFrom.value    = new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0]
  dateTo.value      = new Date().toISOString().split('T')[0]
  filterDept.value  = ''
  filterShift.value = ''
  filterSymtomp.value = ''
  page.value = 1
  load()
}

async function loadMeta() {
  try {
    const [dRes, sRes, gRes] = await Promise.all([
      api.get(`${config.api_route}/departments`,   { params: { page: 1, limit: 100 } }),
      api.get(`${config.api_route}/shift-types`,   { params: { page: 1, limit: 100 } }),
      api.get(`${config.api_route}/symtom-groups`, { params: { page: 1, limit: 100 } }),
    ])
    departments.value  = dRes.data.data.items
    shiftTypes.value   = sRes.data.data.items
    symtomGroups.value = gRes.data.data.items
  } catch {}
}

const exporting = ref(false)

async function exportExcel() {
  exporting.value = true
  try {
    const res = await api.get(`${config.api_route}/reports/opd`, {
      params: {
        page: 1,
        limit: 5000,
        date_from:     dateFrom.value    || undefined,
        date_to:       dateTo.value      || undefined,
        department:    filterDept.value  || undefined,
        shift_type:    filterShift.value || undefined,
        symtomp_group: filterSymtomp.value || undefined,
      }
    })
    const rows: OpdReportItem[] = res.data.data.items

    const wsData = [
      ['วันที่', 'แผนก', 'กะ', 'กลุ่มอาการ', 'สาเหตุ', 'อาการ'],
      ...rows.map(r => [
        formatDate(r.admiss_date),
        r.department_name,
        r.shift_name,
        r.symptom_group,
        r.reason || '',
        r.symptom || '',
      ])
    ]

    const ws = XLSX.utils.aoa_to_sheet(wsData)
    ws['!cols'] = [14, 20, 16, 24, 12, 30].map(w => ({ wch: w }))
    const wb = XLSX.utils.book_new()
    XLSX.utils.book_append_sheet(wb, ws, 'OPD Report')
    XLSX.writeFile(wb, `opd-report_${dateFrom.value}_${dateTo.value}.xlsx`)
  } finally { exporting.value = false }
}

onMounted(() => { loadMeta(); load() })
</script>

<style scoped>
.btn-success { background: #16a34a; color: #fff; border: none; }
.btn-success:hover:not(:disabled) { background: #15803d; }
.filter-card { padding: 20px; margin-bottom: 16px; }
.filter-row { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; }
.filter-row .form-group { flex: 1; min-width: 150px; margin-bottom: 0; }
.filter-action { display: flex; gap: 8px; flex: none; }

.summary-row { display: flex; gap: 12px; margin-bottom: 16px; }
.summary-card {
  background: #fff;
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 14px 20px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 160px;
}
.summary-label { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--text-muted); }
.summary-value { font-size: 1.4rem; font-weight: 700; color: var(--blue-700); }

.row-index { font-size: .75rem; color: var(--text-muted); font-weight: 600; }
.dept-tag { font-size: .8rem; color: var(--text-secondary); }
.symptom-cell { font-size: .85rem; color: var(--text-secondary); max-width: 240px; }

.table-footer { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-top: 1px solid var(--border); }
.total-label { font-size: .8rem; color: var(--text-muted); }
.label-th { font-size: .75rem; font-weight: 700; color: var(--text-primary); display: block; }
.label-en { font-weight: 600; color: var(--text-primary); font-size: .82rem; display: block; }
</style>
