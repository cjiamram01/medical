<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">
          <span class="label-en">Department Crosstab</span>
          <span class="label-th">รายงานสรุปตามแผนก</span>
        </h1>
        <p class="page-subtitle"><span class="label-th">จำนวนเคสและยอดรวมค่าบริการ แยกตามแผนกและวันที่</span></p>
      </div>
    </div>

    <!-- Filters -->
    <div class="card filter-bar">
      <div class="filter-group">
        <label class="filter-label"><span class="label-en">Date From</span><span class="label-th">ตั้งแต่</span></label>
        <input v-model="dateFrom" type="date" class="form-control" />
      </div>
      <div class="filter-group">
        <label class="filter-label"><span class="label-en">Date To</span><span class="label-th">ถึง</span></label>
        <input v-model="dateTo" type="date" class="form-control" />
      </div>
      <div class="filter-group">
        <label class="filter-label"><span class="label-en">Company</span><span class="label-th">บริษัท</span></label>
        <select v-model="companyCode" class="form-control">
          <option value="">— ทั้งหมด —</option>
          <option v-for="c in companies" :key="c.code" :value="c.code">
            {{ c.company_name }}
          </option>
        </select>
      </div>
      <button class="btn btn-primary" @click="load" :disabled="loading">
        <span v-if="loading" class="spinner"></span>
        <span style="color:white">{{ loading ? 'Loading…' : 'Search' }}</span>
      </button>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div class="card">
      <!-- Tabs -->
      <div class="tab-bar">
        <button class="tab-btn" :class="{ active: tab === 'table' }" @click="tab = 'table'">
          📋 <span class="label-en">Crosstab</span><span class="label-th">ตาราง</span>
        </button>
        <button class="tab-btn" :class="{ active: tab === 'chart' }" @click="tab = 'chart'">
          📊 <span class="label-en">Chart</span><span class="label-th">แผนภูมิ</span>
        </button>
      </div>

      <div v-if="loading" class="empty-state"><p>Loading…</p></div>
      <div v-else-if="rawItems.length === 0" class="empty-state">
        <div class="empty-icon">📋</div>
        <p><span class="label-en">No data found</span><span class="label-th">ไม่พบข้อมูล</span></p>
      </div>

      <!-- ── Crosstab ── -->
      <div v-else-if="tab === 'table'">
        <div class="table-meta">
          <span class="label-th">ทั้งหมด {{ rawItems.length }} รายการ</span>
        </div>
        <div class="table-wrap">
          <table class="crosstab-table">
            <thead>
              <tr>
                <th class="col-dept"><span class="label-en">Department</span><span class="label-th">แผนก</span></th>
                <th v-for="d in dates" :key="d" class="col-date">{{ fmtDate(d) }}</th>
                <th class="col-total"><span class="label-en">Total</span><span class="label-th">รวม</span></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in crosstab" :key="row.dept">
                <td class="cell-dept">{{ row.dept }}</td>
                <td v-for="d in dates" :key="d" class="cell-val">
                  <template v-if="row.byDate[d]">
                    <div class="cell-count">{{ row.byDate[d].count }} ราย</div>
                    <div class="amount">{{ fmt(row.byDate[d].amount) }}</div>
                  </template>
                  <span v-else class="amount-zero">—</span>
                </td>
                <td class="cell-total">
                  <div class="cell-count">{{ row.totalCount }} ราย</div>
                  <div>{{ fmt(row.totalAmount) }}</div>
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr class="foot-row">
                <td class="cell-dept"><strong>Grand Total</strong></td>
                <td v-for="d in dates" :key="d" class="cell-total">
                  <div class="cell-count">{{ colCountTotals[d] ?? 0 }} ราย</div>
                  <div>{{ fmt(colAmountTotals[d] ?? 0) }}</div>
                </td>
                <td class="cell-total grand">
                  <div class="cell-count">{{ grandCount }} ราย</div>
                  <div>{{ fmt(grandAmount) }}</div>
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- ── Chart ── -->
      <div v-else-if="tab === 'chart'" class="chart-panel">
        <div class="chart-legend">
          <span class="legend-item"><span class="legend-dot dot-amount"></span>ยอดรวม (charge + drug_charge)</span>
          <span class="legend-item"><span class="legend-dot dot-count"></span>จำนวนเคส</span>
        </div>
        <div class="bar-chart">
          <div v-for="row in crosstab" :key="row.dept" class="bar-row">
            <div class="bar-label" :title="row.dept">{{ row.dept }}</div>
            <div class="bar-tracks">
              <div class="bar-track">
                <div class="bar-fill bar-amount" :style="{ width: pct(row.totalAmount) }"></div>
                <span class="bar-val">{{ fmt(row.totalAmount) }}</span>
              </div>
              <div class="bar-track">
                <div class="bar-fill bar-count" :style="{ width: pctCount(row.totalCount) }"></div>
                <span class="bar-val">{{ row.totalCount }} ราย</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import api from '@/services/api'
import config from '../assets/config.json'

interface DeptRow {
  id: number
  admiss_date: string
  department_name: string
  charge: string | number | null
  company_name: string | null
  company_code: string | null
  drug_charge: string | number | null
  count_no: number
}

const loading  = ref(false)
const error    = ref('')
const rawItems = ref<DeptRow[]>([])
const tab      = ref<'table' | 'chart'>('table')

const today        = new Date().toISOString().split('T')[0]
const firstOfMonth = today.slice(0, 7) + '-01'
const dateFrom    = ref(firstOfMonth)
const dateTo      = ref(today)
const companyCode = ref('')

interface Company { code: string; company_name: string }
const companies = ref<Company[]>([])

async function loadCompanies() {
  try {
    const res = await api.get(`${config.api_route}/company/list`)
    companies.value = res.data.data ?? []
  } catch {}
}

async function load() {
  error.value    = ''
  loading.value  = true
  rawItems.value = []
  try {
    const res = await api.get(`${config.api_route}/reports/department-crosstab`, {
      params: {
        date_from:    dateFrom.value    || undefined,
        date_to:      dateTo.value      || undefined,
        company_code: companyCode.value || undefined,
      },
    })
    rawItems.value = res.data.data ?? []
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Failed to load report'
  } finally {
    loading.value = false
  }
}

// ── Pivot ─────────────────────────────────────────────────────────────────────

const dates = computed(() =>
  [...new Set(rawItems.value.map(r => r.admiss_date))].sort()
)

interface CrosstabRow {
  dept: string
  byDate: Record<string, { count: number; amount: number }>
  totalCount: number
  totalAmount: number
}

const crosstab = computed((): CrosstabRow[] => {
  const map = new Map<string, Record<string, { count: number; amount: number }>>()
  for (const item of rawItems.value) {
    const amount = (parseInt(item.charge as string) || 0) + (parseInt(item.drug_charge as string) || 0)
    if (!map.has(item.department_name)) map.set(item.department_name, {})
    const row = map.get(item.department_name)!
    if (!row[item.admiss_date]) row[item.admiss_date] = { count: 0, amount: 0 }
    row[item.admiss_date].count  += 1
    row[item.admiss_date].amount += amount
  }
  return [...map.entries()]
    .map(([dept, byDate]) => ({
      dept,
      byDate,
      totalCount:  Object.values(byDate).reduce((s, v) => s + v.count,  0),
      totalAmount: Object.values(byDate).reduce((s, v) => s + v.amount, 0),
    }))
    .sort((a, b) => b.totalAmount - a.totalAmount)
})

const colCountTotals = computed(() => {
  const t: Record<string, number> = {}
  for (const row of crosstab.value)
    for (const [d, v] of Object.entries(row.byDate))
      t[d] = (t[d] || 0) + v.count
  return t
})

const colAmountTotals = computed(() => {
  const t: Record<string, number> = {}
  for (const row of crosstab.value)
    for (const [d, v] of Object.entries(row.byDate))
      t[d] = (t[d] || 0) + v.amount
  return t
})

const grandCount  = computed(() => Object.values(colCountTotals.value).reduce((s, v) => s + v, 0))
const grandAmount = computed(() => Object.values(colAmountTotals.value).reduce((s, v) => s + v, 0))

const maxAmount = computed(() => Math.max(...crosstab.value.map(r => r.totalAmount), 1))
const maxCount  = computed(() => Math.max(...crosstab.value.map(r => r.totalCount),  1))

function pct(v: number)      { return Math.round((v / maxAmount.value) * 100) + '%' }
function pctCount(v: number) { return Math.round((v / maxCount.value)  * 100) + '%' }

function fmt(v: number): string {
  return v.toLocaleString('th-TH', { minimumFractionDigits: 0, maximumFractionDigits: 0 })
}
function fmtDate(d: string): string {
  return new Date(d + 'T00:00:00').toLocaleDateString('th-TH', { day: '2-digit', month: 'short' })
}

loadCompanies()
load()
</script>

<style scoped>
.filter-bar {
  display: flex; align-items: flex-end; gap: 16px;
  padding: 16px 20px; margin-bottom: 20px; flex-wrap: wrap;
}
.filter-group { display: flex; flex-direction: column; gap: 4px; min-width: 150px; }
.filter-label { display: flex; gap: 5px; align-items: baseline; }

.tab-bar {
  display: flex; border-bottom: 2px solid var(--blue-100); padding: 0 20px;
}
.tab-btn {
  padding: 10px 20px; background: none; border: none;
  border-bottom: 3px solid transparent; margin-bottom: -2px;
  cursor: pointer; font-size: .875rem; font-weight: 600;
  color: var(--text-muted); display: flex; align-items: center; gap: 6px;
  transition: color .15s, border-color .15s;
}
.tab-btn:hover  { color: var(--blue-600); }
.tab-btn.active { color: var(--blue-700); border-bottom-color: var(--blue-600); }

.table-meta {
  padding: 12px 20px 0; font-size: .8rem; color: var(--text-muted);
}

.crosstab-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
.crosstab-table th {
  background: var(--blue-50); padding: 8px 12px; text-align: center;
  border-bottom: 2px solid var(--blue-200); font-weight: 700; white-space: nowrap;
}
.col-dept  { text-align: left !important; min-width: 180px; position: sticky; left: 0; z-index: 2; }
.col-date  { min-width: 100px; }
.col-total { min-width: 120px; background: var(--blue-100) !important; }

.crosstab-table td { padding: 7px 12px; border-bottom: 1px solid var(--blue-50); }
.cell-dept  { font-weight: 600; color: var(--text-primary); background: #fff; position: sticky; left: 0; }
.cell-val   { text-align: right; }
.cell-total { text-align: right; background: var(--blue-50); font-weight: 600; }

.amount      { font-family: var(--font-mono); color: var(--text-primary); }
.amount-zero { color: var(--text-muted); }
.cell-count  { font-size: .7rem; color: var(--blue-600); font-weight: 600; margin-bottom: 1px; }

.foot-row td {
  border-top: 2px solid var(--blue-300); border-bottom: none;
  background: var(--blue-100) !important; font-weight: 700; text-align: right;
}
.foot-row .cell-dept { text-align: left; }
.grand { color: var(--blue-800); font-size: .95rem; }
.crosstab-table tbody tr:hover td { background: var(--blue-50); }

/* Chart */
.chart-panel { padding: 16px 24px 24px; }
.chart-legend { display: flex; gap: 20px; margin-bottom: 18px; font-size: .8rem; font-weight: 600; color: var(--text-secondary); }
.legend-item  { display: flex; align-items: center; gap: 6px; }
.legend-dot   { width: 12px; height: 12px; border-radius: 3px; flex-shrink: 0; }
.dot-amount   { background: #3b82f6; }
.dot-count    { background: #10b981; }

.bar-chart { display: flex; flex-direction: column; gap: 14px; }
.bar-row   { display: flex; align-items: flex-start; gap: 12px; }
.bar-label { width: 180px; flex-shrink: 0; font-size: .82rem; font-weight: 600; color: var(--text-primary); padding-top: 3px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.bar-tracks { flex: 1; display: flex; flex-direction: column; gap: 4px; }
.bar-track  { display: flex; align-items: center; gap: 8px; height: 20px; }
.bar-fill   { height: 100%; border-radius: 3px; min-width: 2px; transition: width .4s ease; }
.bar-amount { background: #3b82f6; }
.bar-count  { background: #10b981; }
.bar-val    { font-size: .72rem; color: var(--text-muted); white-space: nowrap; }

.label-en { font-weight: 600; color: var(--text-primary); font-size: .82rem; display: block; }
.label-th { font-size: .73rem; color: var(--text-muted); display: block; }
.empty-state { text-align: center; padding: 48px 20px; color: var(--text-muted); }
.empty-icon  { font-size: 2.5rem; margin-bottom: 10px; }
</style>
