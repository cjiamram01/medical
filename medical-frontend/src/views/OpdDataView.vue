<template>
  <div>
    <!-- Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title">{{ isEdit ? `Edit OPD Visit #${routeId}` : 'New OPD Visit' }}</h1>
        <p class="page-subtitle">{{ isEdit ? 'Update existing visit record' : 'Register a new out-patient visit' }}</p>
      </div>
      <button class="btn btn-secondary" @click="router.push('/opd')">← Back to list</button>
    </div>

    <div v-if="pageLoading" class="card" style="padding:48px;text-align:center">Loading...</div>

    <form v-else @submit.prevent="save">

      <!-- ── Visit Info ──────────────────────────────────────────────────────── -->
      <div class="card form-section">
        <h3 class="section-title">Visit Information</h3>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Patient Code <span class="required">*</span></label>
            <div class="autocomplete-wrap" ref="acWrap">
              <div class="ac-input-row">
                <input
                  v-model="patientQuery"
                  class="form-control"
                  placeholder="Type name or code to search..."
                  autocomplete="off"
                  @input="onPatientInput"
                  @keydown.down.prevent="acMove(1)"
                  @keydown.up.prevent="acMove(-1)"
                  @keydown.enter.prevent="acConfirm"
                  @keydown.escape="acClose"
                  @focus="acOpen"
                />
                <button
                  v-if="form.patient_code"
                  type="button"
                  class="ac-clear-btn"
                  title="Clear"
                  @click="acClear"
                >✕</button>
              </div>
              <div v-if="form.patient_code" class="ac-selected-badge">
                ✔ {{ form.patient_code }}
              </div>
              <ul v-if="acResults.length && acVisible" class="ac-dropdown">
                <li
                  v-for="(r, i) in acResults"
                  :key="r.code"
                  class="ac-item"
                  :class="{ 'ac-item--active': i === acIndex }"
                  @mousedown.prevent="acSelect(r)"
                >
                  <span class="ac-code">{{ r.code }}</span>
                  <span class="ac-name">{{ r.patient }}</span>
                </li>
              </ul>
              <div v-else-if="acSearching" class="ac-status">Searching…</div>
              <div v-else-if="acNoResult" class="ac-status">No patients found</div>
              <input type="hidden" :value="form.patient_code" required />
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Admission Date <span class="required">*</span></label>
            <input v-model="form.admiss_date" type="date" class="form-control" required />
          </div>
          <div class="form-group">
            <label class="form-label">Admission Time</label>
            <input v-model="form.admiss_time" type="time" class="form-control" />
          </div>
          <div class="form-group">
            <label class="form-label">Shift Type</label>
            <select v-model="form.shift_type" class="form-control">
              <option value="">— Select —</option>
              <option value="S01">เช้า (Day Shift)</option>
              <option value="S02">ดึก (Night Shift)</option>
              <option value="S03">ล่วงเวลา (OT)</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Reason for Visit</label>
          <select v-model="form.reason" class="form-control">
            <option value="">— Select reason —</option>
            <option v-for="r in reasons" :key="r.code" :value="r.code">
              {{ r.code }} — {{ r.reason_name }}
            </option>
          </select>
        </div>
      </div>

      <!-- ── Vitals ─────────────────────────────────────────────────────────── -->
      <div class="card form-section">
        <h3 class="section-title">Vitals</h3>
        <div class="grid-3">
          <div class="form-group">
            <label class="form-label">Blood Pressure (mmHg)</label>
            <input v-model.number="form.bp" type="number" min="0" class="form-control" placeholder="120" />
          </div>
          <div class="form-group">
            <label class="form-label">Temperature (°C)</label>
            <input v-model.number="form.temperature" type="number" step="0.1" min="0" class="form-control" placeholder="37.0" />
          </div>
          <div class="form-group">
            <label class="form-label">Pulse (bpm)</label>
            <input v-model.number="form.pulse" type="number" min="0" class="form-control" placeholder="80" />
          </div>
        </div>
      </div>

      <!-- ── Symptoms ───────────────────────────────────────────────────────── -->
      <div class="card form-section">
        <h3 class="section-title">Symptoms</h3>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Symptom Group</label>
            <select v-model="form.symtomp_group" class="form-control">
              <option value="">— Select symptom group —</option>
              <option v-for="g in symtomGroups" :key="g.code" :value="g.code">
                {{ g.code }} — {{ g.name }}
              </option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Symptom Type</label>
            <input v-model="form.symtomp_type" class="form-control" placeholder="e.g. Cough" />
          </div>
        </div>
      </div>

      <!-- ── Transfer ───────────────────────────────────────────────────────── -->
      <div class="card form-section">
        <h3 class="section-title">Transfer</h3>
        <div class="toggle-row">
          <label class="toggle-label">
            <input type="checkbox" v-model="form.is_transfer" class="toggle-check" />
            <span class="toggle-box"></span>
            Patient transferred to another hospital
          </label>
        </div>
        <div v-if="form.is_transfer" class="form-group" style="margin-top:14px">
          <label class="form-label">Hospital Name</label>
          <input v-model="form.hospital" class="form-control" placeholder="Destination hospital" />
        </div>
      </div>

      <!-- ── Issue / Leave ──────────────────────────────────────────────────── -->
      <div class="card form-section">
        <h3 class="section-title">Sick Leave / Issue</h3>
        <div class="toggle-row">
          <label class="toggle-label">
            <input type="checkbox" v-model="form.is_issue" class="toggle-check" />
            <span class="toggle-box"></span>
            Issue sick leave certificate
          </label>
        </div>
        <div v-if="form.is_issue" class="grid-2" style="margin-top:14px">
          <div class="form-group">
            <label class="form-label">Issue Start</label>
            <input v-model="form.issue_start" type="datetime-local" class="form-control" />
          </div>
          <div class="form-group">
            <label class="form-label">Issue End</label>
            <input v-model="form.issue_end" type="datetime-local" class="form-control" />
          </div>
        </div>
      </div>

      <!-- ── Drug Dispensing ────────────────────────────────────────────────── -->
      <div class="card form-section">
        <div class="section-header-row">
          <h3 class="section-title" style="margin-bottom:0">💊 Dispense Drugs</h3>
          <button type="button" class="btn btn-secondary btn-sm" @click="addDrug">+ Add Row</button>
        </div>

        <div v-if="form.drugs!.length === 0" class="drug-empty">No drugs added yet.</div>

        <div v-for="(drug, i) in form.drugs" :key="i" class="drug-row">
          <div class="form-group" style="flex:1">
            <label class="form-label">Drug Code</label>
            <input v-model="drug.drug_code" class="form-control" placeholder="e.g. DRG-001" />
          </div>
          <div class="form-group" style="width:140px">
            <label class="form-label">Quantity</label>
            <input v-model.number="drug.quantity" type="number" min="1" class="form-control" placeholder="1" />
          </div>
          <button type="button" class="btn btn-danger btn-sm btn-icon remove-btn" @click="removeDrug(i)">✕</button>
        </div>
      </div>

      <!-- ── Error & Actions ────────────────────────────────────────────────── -->
      <div v-if="error" class="alert alert-error">{{ error }}</div>

      <div class="form-actions">
        <button type="button" class="btn btn-secondary" @click="router.push('/opd')">Cancel</button>
        <button type="submit" class="btn btn-primary" :disabled="saving">
          <span v-if="saving" class="spinner"></span>
          {{ saving ? 'Saving...' : (isEdit ? 'Update Visit' : 'Create Visit') }}
        </button>
      </div>

    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import api from '@/services/api'
import type { OpdInput } from '@/types'
import config from '../assets/config.json'

const router = useRouter()
const route  = useRoute()

const routeId = computed(() => route.params.id ? Number(route.params.id) : null)
const isEdit  = computed(() => routeId.value !== null)

const pageLoading = ref(false)
const saving      = ref(false)
const error       = ref('')

// ── Patient autocomplete ──────────────────────────────────────────────────────
interface PatientResult { code: string; patient: string }

const acWrap      = ref<HTMLElement | null>(null)
const patientQuery = ref('')
const acResults   = ref<PatientResult[]>([])
const acVisible   = ref(false)
const acSearching = ref(false)
const acNoResult  = ref(false)
const acIndex     = ref(-1)
let   acTimer: ReturnType<typeof setTimeout>

function onPatientInput() {
  acNoResult.value = false
  acIndex.value    = -1
  clearTimeout(acTimer)
  const q = patientQuery.value.trim()
  if (!q) { acResults.value = []; acVisible.value = false; return }
  acTimer = setTimeout(() => fetchPatients(q), 300)
}

async function fetchPatients(q: string) {
  acSearching.value = true
  acVisible.value   = true
  try {
    const res = await api.get(`${config.api_route}/patients/search`, { params: { q } })
    acResults.value  = res.data.data ?? []
    acNoResult.value = acResults.value.length === 0
    acVisible.value  = true
  } catch {
    acResults.value  = []
    acNoResult.value = true
  } finally {
    acSearching.value = false
  }
}

function acSelect(r: PatientResult) {
  form.value.patient_code = r.code
  patientQuery.value      = `${r.code} — ${r.patient}`
  acVisible.value         = false
  acResults.value         = []
  acNoResult.value        = false
}

function acClear() {
  form.value.patient_code = ''
  patientQuery.value      = ''
  acResults.value         = []
  acVisible.value         = false
  acNoResult.value        = false
}

function acOpen() {
  if (acResults.value.length) acVisible.value = true
}

function acClose() {
  acVisible.value = false
}

function acMove(dir: 1 | -1) {
  if (!acResults.value.length) return
  acIndex.value = Math.max(0, Math.min(acResults.value.length - 1, acIndex.value + dir))
}

function acConfirm() {
  if (acIndex.value >= 0 && acResults.value[acIndex.value]) {
    acSelect(acResults.value[acIndex.value])
  }
}

function onClickOutside(e: MouseEvent) {
  if (acWrap.value && !acWrap.value.contains(e.target as Node)) {
    acVisible.value = false
  }
}

onMounted(() => document.addEventListener('mousedown', onClickOutside))
onBeforeUnmount(() => document.removeEventListener('mousedown', onClickOutside))

// ── Symptom Group dropdown ────────────────────────────────────────────────────
interface SymtomGroup { code: string; name: string }
const symtomGroups = ref<SymtomGroup[]>([])

async function loadSymtomGroups() {
  try {
    const res = await api.get(`${config.api_route}/symtom-groups`, { params: { page: 1, limit: 200 } })
    symtomGroups.value = res.data.data.items
  } catch {}
}

const defaultForm = (): OpdInput => ({
  patient_code:  '',
  admiss_date:   new Date().toISOString().split('T')[0],
  admiss_time:   '',
  shift_type:    '',
  reason:        '',
  bp:            undefined,
  temperature:   undefined,
  pulse:         undefined,
  symtomp_group: '',
  symtomp_type:  '',
  is_transfer:   false,
  hospital:      '',
  is_issue:      false,
  issue_start:   '',
  issue_end:     '',
  drugs:         [],
})

const form = ref<OpdInput>(defaultForm())

function addDrug() {
  form.value.drugs!.push({ drug_code: '', quantity: 1 })
}

function removeDrug(i: number) {
  form.value.drugs!.splice(i, 1)
}

async function load() {
  if (!routeId.value) return
  pageLoading.value = true
  try {
    const res = await api.get(`${config.api_route}/opd/${routeId.value}`)
    const d   = res.data.data
    form.value = {
      patient_code:  d.patient_code  ?? '',
      admiss_date:   d.admiss_date   ?? '',
      admiss_time:   d.admiss_time   ?? '',
      shift_type:    d.shift_type    ?? '',
      reason:        d.reason        ?? '',
      bp:            d.bp            ?? undefined,
      temperature:   d.temperature   ?? undefined,
      pulse:         d.pulse         ?? undefined,
      symtomp_group: d.symtomp_group ?? '',
      symtomp_type:  d.symtomp_type  ?? '',
      is_transfer:   !!d.is_transfer,
      hospital:      d.hospital      ?? '',
      is_issue:      !!d.is_issue,
      issue_start:   d.issue_start ? d.issue_start.slice(0, 16) : '',
      issue_end:     d.issue_end   ? d.issue_end.slice(0, 16)   : '',
      drugs:         d.drugs       ?? [],
    }
  } catch {
    error.value = 'Failed to load OPD record'
  } finally {
    pageLoading.value = false
  }
}

async function save() {
  error.value = ''
  if (!form.value.patient_code || !form.value.admiss_date) {
    error.value = 'Patient code and admission date are required'
    return
  }

  const filteredDrugs = form.value.drugs!.filter(d => d.drug_code.trim() !== '')
  const payload: OpdInput = {
    ...form.value,
    patient_code: patientQuery.value.split(' — ')[0].trim(),
    drugs: filteredDrugs.length ? filteredDrugs : undefined,
  }

  saving.value = true
  try {
    if (isEdit.value) {
      await api.put(`${config.api_route}/opd/${routeId.value}`, payload)
    } else {
      await api.post(`${config.api_route}/opd`, payload)
    }
    router.push('/opd')
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Save failed'
  } finally {
    saving.value = false
  }
}

interface Reason { code: string; reason_name: string }
const reasons = ref<Reason[]>([])

async function loadReasons() {
  try {
    const res = await api.get(`${config.api_route}/reasons`, { params: { page: 1, limit: 100 } })
    reasons.value = res.data.data.items
  } catch {}
}

onMounted(() => { load(); loadReasons(); loadSymtomGroups() })
</script>

<style scoped>
.form-section {
  margin-bottom: 20px;
  padding: 24px;
}

.section-title {
  font-size: .95rem;
  font-weight: 700;
  color: var(--blue-800);
  margin-bottom: 18px;
  padding-bottom: 10px;
  border-bottom: 1.5px solid var(--blue-100);
}

.section-header-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 18px;
  padding-bottom: 10px;
  border-bottom: 1.5px solid var(--blue-100);
}

.required { color: #ef4444; }

.toggle-row { display: flex; align-items: center; }
.toggle-label {
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  font-size: .9rem;
  color: var(--text-secondary);
  user-select: none;
}
.toggle-check { display: none; }
.toggle-box {
  width: 40px; height: 22px;
  border-radius: 11px;
  background: var(--blue-200);
  position: relative;
  transition: background .2s;
  flex-shrink: 0;
}
.toggle-box::after {
  content: '';
  position: absolute;
  left: 3px; top: 3px;
  width: 16px; height: 16px;
  border-radius: 50%;
  background: #fff;
  transition: transform .2s;
  box-shadow: 0 1px 3px rgba(0,0,0,.2);
}
.toggle-check:checked ~ .toggle-box { background: var(--blue-600); }
.toggle-check:checked ~ .toggle-box::after { transform: translateX(18px); }

.drug-empty {
  text-align: center;
  padding: 20px;
  color: var(--text-muted);
  font-size: .875rem;
  border: 1.5px dashed var(--blue-200);
  border-radius: var(--radius-md);
}
.drug-row {
  display: flex;
  gap: 12px;
  align-items: flex-end;
  padding: 12px;
  background: var(--blue-50);
  border-radius: var(--radius-sm);
  margin-bottom: 8px;
}
.remove-btn { flex-shrink: 0; }

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 8px;
  margin-bottom: 32px;
}

/* ── Autocomplete ─────────────────────────────────────────────────────────── */
.autocomplete-wrap { position: relative; }

.ac-input-row { position: relative; display: flex; align-items: center; }
.ac-input-row .form-control { padding-right: 32px; }

.ac-clear-btn {
  position: absolute;
  right: 10px;
  background: none;
  border: none;
  cursor: pointer;
  color: var(--text-muted);
  font-size: .8rem;
  padding: 2px 4px;
  line-height: 1;
}
.ac-clear-btn:hover { color: var(--text-primary); }

.ac-selected-badge {
  margin-top: 6px;
  font-size: .78rem;
  font-weight: 600;
  color: var(--blue-700);
  background: var(--blue-50);
  border: 1px solid var(--blue-200);
  border-radius: var(--radius-sm);
  padding: 4px 10px;
  display: inline-block;
}

.ac-dropdown {
  position: absolute;
  top: calc(100% + 4px);
  left: 0; right: 0;
  background: #fff;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow-md);
  list-style: none;
  padding: 4px 0;
  margin: 0;
  z-index: 100;
  max-height: 220px;
  overflow-y: auto;
}

.ac-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 14px;
  cursor: pointer;
  transition: background .12s;
}
.ac-item:hover,
.ac-item--active { background: var(--blue-50); }

.ac-code {
  font-family: var(--font-mono);
  font-size: .75rem;
  color: var(--blue-700);
  background: var(--blue-100);
  padding: 2px 6px;
  border-radius: 4px;
  white-space: nowrap;
  flex-shrink: 0;
}
.ac-name { font-size: .875rem; color: var(--text-primary); }

.ac-status {
  padding: 10px 14px;
  font-size: .8rem;
  color: var(--text-muted);
  text-align: center;
}
</style>
