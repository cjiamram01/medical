<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">
          <span class="label-en">OPD Crosstab Report</span>
          <span class="label-th">รายงานสรุป OPD ตามเพศ</span>
        </h1>
        <p class="page-subtitle">
          <span class="label-th">ยอดรวมค่าบริการ + ค่ายา แยกตามอาการและเพศ</span>
        </p>
      </div>
    </div>

    <!-- Filters -->
    <div class="card filter-bar">
      <div class="filter-group">
        <label class="filter-label"><span class="label-en">Date From</span><span class="label-th">ตั้งแต่วันที่</span></label>
        <input v-model="dateFrom" type="date" class="form-control" />
      </div>
      <div class="filter-group">
        <label class="filter-label"><span class="label-en">Date To</span><span class="label-th">ถึงวันที่</span></label>
        <input v-model="dateTo" type="date" class="form-control" />
      </div>
      <div class="filter-group">
        <label class="filter-label"><span class="label-en">Company</span><span class="label-th">บริษัท</span></label>
        <select v-model="customerCode" class="form-control">
          <option value="">— ทั้งหมด —</option>
          <option v-for="c in companies" :key="c.code" :value="c.code">
            {{ c.company_name }}
          </option>
        </select>
      </div>
      <button class="btn btn-primary" @click="load" :disabled="loading">
        <span v-if="loading" class="spinner"></span>
        <span class="label-en" style="color:white">{{ loading ? 'Loading…' : 'Search' }}</span>
      </button>
    </div>

    <!-- Error -->
    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <!-- Card with tabs -->
    <div class="card">

      <!-- Tab switcher -->
      <div class="tab-bar">
        <button class="tab-btn" :class="{ active: activeTab === 'table' }" @click="activeTab = 'table'">
          📋 <span class="label-en">Crosstab</span><span class="label-th">ตาราง</span>
        </button>
        <button class="tab-btn" :class="{ active: activeTab === 'chart' }" @click="activeTab = 'chart'">
          📊 <span class="label-en">Chart</span><span class="label-th">แผนภูมิ</span>
        </button>
      </div>

      <!-- Loading / empty -->
      <div v-if="loading" class="empty-state"><p><span class="label-en">Loading…</span></p></div>
      <div v-else-if="rawItems.length === 0" class="empty-state">
        <div class="empty-icon">📊</div>
        <p><span class="label-en">No data found</span><span class="label-th">ไม่พบข้อมูล</span></p>
      </div>

      <!-- ── TAB: Crosstab ───────────────────────────────────────────── -->
      <div v-else-if="activeTab === 'table'">
        <div class="table-meta">
          <span class="label-th">ทั้งหมด {{ rawItems.length }} รายการ</span>
          <span v-if="truncated" class="truncated-note">⚠️ แสดงสูงสุด 500 รายการแรก</span>
        </div>
        <div class="table-wrap">
          <table class="crosstab-table">
            <thead>
              <tr>
                <th class="col-symptom"><span class="label-en">Symptom</span><span class="label-th">อาการ</span></th>
                <th v-for="g in genders" :key="g" class="col-gender">
                  <span class="gender-badge" :class="g === 'M' ? 'gender-m' : 'gender-f'">
                    {{ g === 'M' ? '♂ ชาย' : '♀ หญิง' }}
                  </span>
                </th>
                <th class="col-mf"><span class="gender-badge gender-mf">♂+♀ ชาย+หญิง</span></th>
                <th class="col-total"><span class="label-en">Total</span><span class="label-th">รวม</span></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in crosstab" :key="row.symptom">
                <td class="cell-symptom">{{ row.symptom }}</td>
                <td v-for="g in genders" :key="g" class="cell-amount">
                  <template v-if="row.byGender[g]">
                    <div class="cell-count">{{ row.byGenderCount[g] }} ราย</div>
                    <div class="amount">{{ fmt(row.byGender[g]) }}</div>
                  </template>
                  <span v-else class="amount-zero">—</span>
                </td>
                <td class="cell-mf">
                  <div class="cell-count">{{ (row.byGenderCount['M'] ?? 0) + (row.byGenderCount['F'] ?? 0) }} ราย</div>
                  <div class="amount">{{ fmt((row.byGender['M'] ?? 0) + (row.byGender['F'] ?? 0)) }}</div>
                </td>
                <td class="cell-total">
                  <div class="cell-count">{{ row.totalCount }} ราย</div>
                  <div>{{ fmt(row.total) }}</div>
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr class="foot-row">
                <td class="cell-symptom"><strong><span class="label-en">Grand Total</span></strong></td>
                <td v-for="g in genders" :key="g" class="cell-total">
                  <div class="cell-count">{{ colCountTotals[g] ?? 0 }} ราย</div>
                  <div>{{ fmt(colTotals[g] ?? 0) }}</div>
                </td>
                <td class="cell-mf cell-total">
                  <div class="cell-count">{{ (colCountTotals['M'] ?? 0) + (colCountTotals['F'] ?? 0) }} ราย</div>
                  <div>{{ fmt((colTotals['M'] ?? 0) + (colTotals['F'] ?? 0)) }}</div>
                </td>
                <td class="cell-total grand">
                  <div class="cell-count">{{ grandCountTotal }} ราย</div>
                  <div>{{ fmt(grandTotal) }}</div>
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- ── TAB: Chart ─────────────────────────────────────────────── -->
      <div v-else-if="activeTab === 'chart'" class="chart-panel">
        <div class="chart-legend">
          <span class="legend-item"><span class="legend-dot dot-m"></span>♂ ชาย</span>
          <span class="legend-item"><span class="legend-dot dot-f"></span>♀ หญิง</span>
          <span class="legend-item"><span class="legend-dot dot-total"></span>รวม</span>
        </div>

        <div class="bar-chart">
          <div v-for="row in crosstab" :key="row.symptom" class="bar-row">
            <div class="bar-label" :title="row.symptom">{{ row.symptom }}</div>
            <div class="bar-tracks">
              <!-- M bar -->
              <div class="bar-track">
                <div
                  class="bar-fill bar-m"
                  :style="{ width: pct(row.byGender['M'] ?? 0) }"
                ></div>
                <span class="bar-val" v-if="row.byGender['M']">
                  {{ row.byGenderCount['M'] }} ราย · {{ fmt(row.byGender['M']) }}
                </span>
              </div>
              <!-- F bar -->
              <div class="bar-track">
                <div
                  class="bar-fill bar-f"
                  :style="{ width: pct(row.byGender['F'] ?? 0) }"
                ></div>
                <span class="bar-val" v-if="row.byGender['F']">
                  {{ row.byGenderCount['F'] }} ราย · {{ fmt(row.byGender['F']) }}
                </span>
              </div>
              <!-- Total bar -->
              <div class="bar-track">
                <div
                  class="bar-fill bar-total"
                  :style="{ width: pct(row.total) }"
                ></div>
                <span class="bar-val">{{ row.totalCount }} ราย · {{ fmt(row.total) }}</span>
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

interface OpdCrosstabItem {
  id: number
  admiss_date: string
  symptom: string
  gender: string
  customer_code: string
  company_name: string | null
  charge: string | number | null
  drug_charge: string | number | null
}

const loading   = ref(false)
const error     = ref('')
const rawItems  = ref<OpdCrosstabItem[]>([])
const truncated = ref(false)
const activeTab = ref<'table' | 'chart'>('table')

interface Company { code: string; company_name: string }
const companies = ref<Company[]>([])

async function loadCompanies() {
  try {
    const res = await api.get(`${config.api_route}/company/list`)
    companies.value = res.data.data ?? []
  } catch {}
}

const today        = new Date().toISOString().split('T')[0]
const firstOfMonth = today.slice(0, 7) + '-01'

const dateFrom     = ref(firstOfMonth)
const dateTo       = ref(today)
const customerCode = ref('')

async function load() {
  error.value     = ''
  loading.value   = true
  rawItems.value  = []
  truncated.value = false
  try {
    const res = await api.get(`${config.api_route}/reports/opd-crosstab`, {
      params: {
        page:          1,
        limit:         500,
        date_from:     dateFrom.value     || undefined,
        date_to:       dateTo.value       || undefined,
        customer_code: customerCode.value || undefined,
      },
    })
    const d = res.data.data
    rawItems.value  = d.items ?? []
    truncated.value = d.total > 500
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Failed to load report'
  } finally {
    loading.value = false
  }
}

// ── Pivot ─────────────────────────────────────────────────────────────────────

const genders = computed(() =>
  [...new Set(rawItems.value.map(i => i.gender))].sort()
)

interface CrosstabRow {
  symptom: string
  byGender: Record<string, number>
  byGenderCount: Record<string, number>
  total: number
  totalCount: number
}

const crosstab = computed((): CrosstabRow[] => {
  const amountMap = new Map<string, Record<string, number>>()
  const countMap  = new Map<string, Record<string, number>>()
  for (const item of rawItems.value) {
    const amount = (Number(item.charge) || 0) + (Number(item.drug_charge) || 0)
    if (!amountMap.has(item.symptom)) {
      amountMap.set(item.symptom, {})
      countMap.set(item.symptom, {})
    }
    const aRow = amountMap.get(item.symptom)!
    const cRow = countMap.get(item.symptom)!
    aRow[item.gender] = (aRow[item.gender] || 0) + amount
    cRow[item.gender] = (cRow[item.gender] || 0) + 1
  }
  return [...amountMap.entries()]
    .map(([symptom, byGender]) => {
      const byGenderCount = countMap.get(symptom)!
      return {
        symptom,
        byGender,
        byGenderCount,
        total:      Object.values(byGender).reduce((a, b) => a + b, 0),
        totalCount: Object.values(byGenderCount).reduce((a, b) => a + b, 0),
      }
    })
    .sort((a, b) => b.total - a.total)
})

const colTotals = computed(() => {
  const totals: Record<string, number> = {}
  for (const row of crosstab.value) {
    for (const [g, v] of Object.entries(row.byGender)) {
      totals[g] = (totals[g] || 0) + v
    }
  }
  return totals
})

const colCountTotals = computed(() => {
  const totals: Record<string, number> = {}
  for (const row of crosstab.value) {
    for (const [g, v] of Object.entries(row.byGenderCount)) {
      totals[g] = (totals[g] || 0) + v
    }
  }
  return totals
})

const grandTotal = computed(() =>
  Object.values(colTotals.value).reduce((a, b) => a + b, 0)
)

const grandCountTotal = computed(() =>
  Object.values(colCountTotals.value).reduce((a, b) => a + b, 0)
)

const chartMax = computed(() =>
  Math.max(...crosstab.value.map(r => r.total), 1)
)

function pct(v: number): string {
  return Math.round((v / chartMax.value) * 100) + '%'
}

function fmt(v: number): string {
  return v.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

loadCompanies()
load()
</script>

<style scoped>
/* ── Filter bar ────────────────────────────────────────────────────────────── */
.filter-bar {
  display: flex;
  align-items: flex-end;
  gap: 16px;
  padding: 16px 20px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}
.filter-group { display: flex; flex-direction: column; gap: 4px; min-width: 160px; }
.filter-label { display: flex; gap: 5px; align-items: baseline; }

/* ── Tabs ──────────────────────────────────────────────────────────────────── */
.tab-bar {
  display: flex;
  gap: 0;
  border-bottom: 2px solid var(--blue-100);
  padding: 0 20px;
}
.tab-btn {
  padding: 10px 20px;
  background: none;
  border: none;
  border-bottom: 3px solid transparent;
  margin-bottom: -2px;
  cursor: pointer;
  font-size: .875rem;
  font-weight: 600;
  color: var(--text-muted);
  display: flex;
  align-items: center;
  gap: 6px;
  transition: color .15s, border-color .15s;
}
.tab-btn:hover { color: var(--blue-600); }
.tab-btn.active { color: var(--blue-700); border-bottom-color: var(--blue-600); }

/* ── Table tab ─────────────────────────────────────────────────────────────── */
.table-meta {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 20px 0;
  font-size: .8rem;
  color: var(--text-muted);
}
.truncated-note { color: #f59e0b; font-weight: 600; }

.crosstab-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
.crosstab-table th {
  background: var(--blue-50);
  padding: 10px 14px;
  text-align: center;
  border-bottom: 2px solid var(--blue-200);
  font-weight: 700;
  white-space: nowrap;
}
.col-symptom { text-align: left !important; min-width: 220px; }
.col-gender  { min-width: 120px; }
.col-mf      { min-width: 130px; background: #f0fdf4 !important; }
.col-total   { min-width: 130px; background: var(--blue-100) !important; }

.crosstab-table td { padding: 9px 14px; border-bottom: 1px solid var(--blue-50); }
.cell-symptom { font-weight: 500; color: var(--text-primary); }
.cell-amount  { text-align: right; }
.cell-mf      { text-align: right; background: #f0fdf4; font-weight: 600; }
.cell-total   { text-align: right; background: var(--blue-50); font-weight: 600; }

.amount      { font-family: var(--font-mono); color: var(--text-primary); }
.amount-zero { color: var(--text-muted); }
.cell-count  { font-size: .72rem; color: var(--blue-600); font-weight: 600; margin-bottom: 2px; }

.foot-row td {
  border-top: 2px solid var(--blue-300);
  border-bottom: none;
  background: var(--blue-100) !important;
  font-weight: 700;
  text-align: right;
}
.foot-row .cell-symptom { text-align: left; }
.grand { color: var(--blue-800); font-size: 1rem; }
.crosstab-table tbody tr:hover td { background: var(--blue-50); }

.gender-badge { display: inline-block; padding: 2px 10px; border-radius: 99px; font-size: .78rem; font-weight: 700; }
.gender-m  { background: #dbeafe; color: #1d4ed8; }
.gender-f  { background: #fce7f3; color: #be185d; }
.gender-mf { background: #dcfce7; color: #15803d; }

/* ── Chart tab ─────────────────────────────────────────────────────────────── */
.chart-panel { padding: 16px 24px 24px; }

.chart-legend {
  display: flex;
  gap: 20px;
  margin-bottom: 18px;
  font-size: .8rem;
  font-weight: 600;
  color: var(--text-secondary);
}
.legend-item { display: flex; align-items: center; gap: 6px; }
.legend-dot  { width: 12px; height: 12px; border-radius: 3px; flex-shrink: 0; }
.dot-m     { background: #3b82f6; }
.dot-f     { background: #ec4899; }
.dot-total { background: #10b981; }

.bar-chart { display: flex; flex-direction: column; gap: 12px; }

.bar-row {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}
.bar-label {
  width: 200px;
  flex-shrink: 0;
  font-size: .82rem;
  font-weight: 600;
  color: var(--text-primary);
  padding-top: 4px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.bar-tracks { flex: 1; display: flex; flex-direction: column; gap: 4px; }

.bar-track {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 22px;
}
.bar-fill {
  height: 100%;
  border-radius: 3px;
  min-width: 2px;
  transition: width .4s ease;
}
.bar-m     { background: #3b82f6; }
.bar-f     { background: #ec4899; }
.bar-total { background: #10b981; }

.bar-val {
  font-size: .72rem;
  color: var(--text-muted);
  white-space: nowrap;
}

/* ── Shared ────────────────────────────────────────────────────────────────── */
.label-en { font-weight: 600; color: var(--text-primary); font-size: .82rem; display: block; }
.label-th { font-size: .73rem; color: var(--text-muted); display: block; }

.empty-state { text-align: center; padding: 48px 20px; color: var(--text-muted); }
.empty-icon  { font-size: 2.5rem; margin-bottom: 10px; }
</style>
