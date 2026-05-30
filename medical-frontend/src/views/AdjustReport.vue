<template>
  <div>
    <!-- Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title"><span class="label-en">Adjust Stock Report</span></h1>
        <p class="page-subtitle"><span class="label-th">รายงานการปรับปรุงสต็อกยา</span></p>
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
          <label class="form-label"><span class="label-th">รหัสยา</span></label>
          <input v-model="filterDrugCode" class="form-control" placeholder="รหัสยา..." @input="debouncedLoad" />
        </div>
        <div class="form-group">
          <label class="form-label"><span class="label-th">เหตุผล</span></label>
          <select v-model="filterReason" class="form-control" @change="load">
            <option value="">— ทั้งหมด —</option>
            <option v-for="r in reasons" :key="r.code" :value="r.code">{{ r.reason_name_th }}</option>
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
      <div class="summary-card">
        <span class="summary-label">จำนวนปรับรวม</span>
        <span class="summary-value">{{ totalQty.toLocaleString() }}</span>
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
              <th><span class="label-th">รหัสยา</span></th>
              <th><span class="label-th">ชื่อยา</span></th>
              <th><span class="label-th">ประเภทยา</span></th>
              <th><span class="label-th">จำนวน</span></th>
              <th><span class="label-th">เหตุผล</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="7" class="empty-state"><p>กำลังโหลด...</p></td>
            </tr>
            <tr v-else-if="items.length === 0">
              <td colspan="7">
                <div class="empty-state"><div class="empty-icon">📋</div><p><span class="label-th">ไม่พบข้อมูล</span></p></div>
              </td>
            </tr>
            <tr v-for="(item, i) in items" :key="i">
              <td><span class="row-index">{{ (page - 1) * limit + i + 1 }}</span></td>
              <td>{{ formatDate(item.created_date) }}</td>
              <td><code class="mono-tag">{{ item.drug_code }}</code></td>
              <td><strong>{{ item.drug_name }}</strong></td>
              <td><span class="badge badge-blue">{{ item.drug_type }}</span></td>
              <td><span class="qty-badge">-{{ item.qty.toLocaleString() }}</span></td>
              <td><span class="badge badge-red">{{ item.reason }}</span></td>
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

interface AdjustReportItem {
  drug_code: string
  drug_name: string
  drug_type: string
  created_date: string
  qty: number
  reason: string
}

const items          = ref<AdjustReportItem[]>([])
const loading        = ref(false)
const page           = ref(1)
const total          = ref(0)
const totalPages     = ref(1)
const dateFrom       = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0])
const dateTo         = ref(new Date().toISOString().split('T')[0])
const filterDrugCode = ref('')
const filterReason   = ref('')
const reasons        = ref<{ code: string; reason_name_th: string }[]>([])

const totalQty = computed(() => items.value.reduce((s, r) => s + r.qty, 0))

const pageNumbers = computed(() => {
  const pages: number[] = []
  for (let i = Math.max(1, page.value - 2); i <= Math.min(totalPages.value, page.value + 2); i++) pages.push(i)
  return pages
})

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

let timer: ReturnType<typeof setTimeout>
function debouncedLoad() { clearTimeout(timer); page.value = 1; timer = setTimeout(load, 400) }

async function load() {
  loading.value = true
  try {
    const res = await api.get(`${config.api_route}/reports/notifications`, {
      params: {
        page: page.value,
        limit,
        date_from: dateFrom.value       || undefined,
        date_to:   dateTo.value         || undefined,
        drug_code: filterDrugCode.value || undefined,
        reason:    filterReason.value   || undefined,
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
  dateFrom.value       = new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0]
  dateTo.value         = new Date().toISOString().split('T')[0]
  filterDrugCode.value = ''
  filterReason.value   = ''
  page.value = 1
  load()
}

async function loadReasons() {
  try {
    const res = await api.get(`${config.api_route}/case-adjusts`, { params: { page: 1, limit: 100 } })
    reasons.value = res.data.data.items
  } catch {}
}

const exporting = ref(false)

async function exportExcel() {
  exporting.value = true
  try {
    const res = await api.get(`${config.api_route}/reports/notifications`, {
      params: {
        page: 1,
        limit: 5000,
        date_from: dateFrom.value       || undefined,
        date_to:   dateTo.value         || undefined,
        drug_code: filterDrugCode.value || undefined,
        reason:    filterReason.value   || undefined,
      }
    })
    const rows: AdjustReportItem[] = res.data.data.items

    const wsData = [
      ['วันที่', 'รหัสยา', 'ชื่อยา', 'ประเภทยา', 'จำนวน', 'เหตุผล'],
      ...rows.map(r => [
        formatDate(r.created_date),
        r.drug_code,
        r.drug_name,
        r.drug_type,
        r.qty,
        r.reason,
      ])
    ]

    const ws = XLSX.utils.aoa_to_sheet(wsData)
    ws['!cols'] = [18, 16, 28, 14, 10, 18].map(w => ({ wch: w }))
    const wb = XLSX.utils.book_new()
    XLSX.utils.book_append_sheet(wb, ws, 'Adjust Report')
    XLSX.writeFile(wb, `adjust-report_${dateFrom.value}_${dateTo.value}.xlsx`)
  } finally { exporting.value = false }
}

onMounted(() => { loadReasons(); load() })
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
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700); }
.qty-badge { font-weight: 700; color: #dc2626; font-size: .9rem; }

.table-footer { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-top: 1px solid var(--border); }
.total-label { font-size: .8rem; color: var(--text-muted); }
.label-th { font-size: .75rem; font-weight: 700; color: var(--text-primary); display: block; }
.label-en { font-weight: 600; color: var(--text-primary); font-size: .82rem; display: block; }
</style>
