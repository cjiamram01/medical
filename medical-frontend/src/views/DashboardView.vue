<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Overview of your medical system</p>
      </div>
    </div>

    <!-- Stat cards -->
    <div class="grid-4" style="margin-bottom:28px">
      <div v-for="stat in stats" :key="stat.label" class="stat-card">
        <div class="stat-icon" :style="{ background: stat.bg }">{{ stat.icon }}</div>
        <div>
          <div class="stat-value">{{ stat.value ?? '—' }}</div>
          <div class="stat-label">{{ stat.label }}</div>
        </div>
      </div>
    </div>

    <div class="grid-2">
      <!-- Low stock alerts -->
      <div class="card" style="padding:24px">
        <h3 class="section-title">⚠️ Low Stock Alert</h3>
        <div v-if="loadingDrugs" class="empty-state"><p>Loading...</p></div>
        <div v-else-if="lowStockDrugs.length === 0" class="empty-state">
          <div class="empty-icon">✅</div>
          <p>All drugs have sufficient stock</p>
        </div>
        <div v-else class="drug-list">
          <div v-for="d in lowStockDrugs" :key="d.id" class="drug-row">
            <div>
              <div class="drug-name">{{ d.drug_name }}</div>
              <div class="drug-code">{{ d.drug_code }}</div>
            </div>
            <div class="stock-info">
              <span class="badge badge-red">{{ d.stock }} / {{ d.min_stock }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent OPD -->
      <div class="card" style="padding:24px">
        <h3 class="section-title">🏨 Recent OPD Visits</h3>
        <div v-if="loadingOpd" class="empty-state"><p>Loading...</p></div>
        <div v-else-if="recentOpd.length === 0" class="empty-state">
          <div class="empty-icon">📋</div>
          <p>No recent visits</p>
        </div>
        <div v-else class="opd-list">
          <div v-for="o in recentOpd" :key="o.id" class="opd-row">
            <div class="opd-date">{{ formatDate(o.admiss_date) }}</div>
            <div class="opd-patient">{{ o.patient_name || o.patient_code }}</div>
            <span class="badge badge-blue">{{ o.shift_type || 'N/A' }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import type { Drug, Opd } from '@/types'
import config from "../assets/config.json"

const stats = ref([
  { icon: '👥', label: 'Total Patients',  value: null as number|null, bg: 'linear-gradient(135deg,#dbeafe,#bfdbfe)' },
  { icon: '💊', label: 'Total Drugs',     value: null as number|null, bg: 'linear-gradient(135deg,#dcfce7,#bbf7d0)' },
  { icon: '🏨', label: 'OPD Visits',      value: null as number|null, bg: 'linear-gradient(135deg,#fef9c3,#fef08a)' },
  { icon: '🚚', label: 'Suppliers',       value: null as number|null, bg: 'linear-gradient(135deg,#fce7f3,#fbcfe8)' },
])

const lowStockDrugs = ref<Drug[]>([])
const recentOpd     = ref<Opd[]>([])
const loadingDrugs  = ref(true)
const loadingOpd    = ref(true)

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

async function loadStats() {
  const [patients, drugs, opd, suppliers] = await Promise.allSettled([
    api.get(`${config.api_route}/patients?limit=1`),
    api.get(`${config.api_route}/drugs?limit=1`),
    api.get(`${config.api_route}/opd?limit=1`),
    api.get(`${config.api_route}/suppliers?limit=1`),
  ])

  if (patients.status === 'fulfilled') stats.value[0].value = patients.value.data.data.total
  if (drugs.status    === 'fulfilled') stats.value[1].value = drugs.value.data.data.total
  if (opd.status      === 'fulfilled') stats.value[2].value = opd.value.data.data.total
  if (suppliers.status=== 'fulfilled') stats.value[3].value = suppliers.value.data.data.total
}

async function loadLowStock() {
  try {
    const res = await api.get(`${config.api_route}/drugs?low_stock=1&limit=10`)
    lowStockDrugs.value = res.data.data.items
  } finally { loadingDrugs.value = false }
}

async function loadRecentOpd() {
  try {
    const res = await api.get(`${config.api_route}/opd?limit=8`)
    recentOpd.value = res.data.data.items
  } finally { loadingOpd.value = false }
}

onMounted(() => { loadStats(); loadLowStock(); loadRecentOpd() })
</script>

<style scoped>
.grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
@media (max-width: 1024px) { .grid-4 { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px)  { .grid-4 { grid-template-columns: 1fr; } }

.section-title { font-size: 1rem; font-weight: 700; color: var(--blue-900); margin-bottom: 16px; }

.drug-list, .opd-list { display: flex; flex-direction: column; gap: 10px; }

.drug-row {
  display: flex; align-items: center; justify-content: space-between;
  padding: 10px 12px;
  background: var(--blue-50);
  border-radius: var(--radius-sm);
}
.drug-name { font-weight: 600; font-size: .875rem; color: var(--text-primary); }
.drug-code { font-size: .75rem; color: var(--text-muted); font-family: var(--font-mono); }

.opd-row {
  display: flex; align-items: center; justify-content: space-between;
  padding: 10px 12px;
  background: var(--blue-50);
  border-radius: var(--radius-sm);
  gap: 12px;
}
.opd-date    { font-size: .78rem; color: var(--text-muted); white-space: nowrap; }
.opd-patient { font-weight: 600; font-size: .875rem; flex: 1; }
</style>
