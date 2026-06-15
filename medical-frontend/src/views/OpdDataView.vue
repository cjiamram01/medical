<template>
  <div>
    <!-- Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title">{{ isEdit ? `แก้ไขการเข้ารับบริการ OPD #${routeId}` : 'บันทึกการเข้ารับบริการ OPD' }}</h1>
        <p class="page-subtitle">{{ isEdit ? 'Update existing visit record · แก้ไขข้อมูลการเข้ารับบริการ' : 'Register a new out-patient visit · ลงทะเบียนผู้ป่วยนอก' }}</p>
      </div>
      <button class="btn btn-secondary" @click="router.push('/opd')">← Back to list</button>
    </div>

    <div v-if="pageLoading" class="card" style="padding:48px;text-align:center">Loading...</div>

    <form v-else @submit.prevent="save">

      <div class="single-col">

        <!-- Visit Info -->
        <div class="card form-section">
          <h3 class="section-title">Visit Information <span class="section-title-th">ข้อมูลการเข้ารับบริการ</span></h3>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Patient Code</span><span class="label-th">รหัสผู้ป่วย</span> <span class="required">*</span></label>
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
                  <button v-if="form.patient_code" type="button" class="ac-clear-btn" title="Clear" @click="acClear">✕</button>
                </div>
                <div v-if="form.patient_code" class="ac-selected-badge">✔ {{ form.patient_code }}</div>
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
              <label class="form-label"><span class="label-en">Admission Date</span><span class="label-th">วันที่เข้ารับบริการ</span> <span class="required">*</span></label>
              <input v-model="form.admiss_date" type="date" class="form-control" required />
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Admission Time</span><span class="label-th">เวลาเข้ารับบริการ</span></label>
              <input v-model="form.admiss_time" type="time" class="form-control" />
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Shift Type</span><span class="label-th">ประเภทกะ</span></label>
              <select v-model="form.shift_type" class="form-control">
                <option value="">— Select —</option>
                <option value="S01">เช้า (Day Shift)</option>
                <option value="S02">ดึก (Night Shift)</option>
                <option value="S03">ล่วงเวลา (OT)</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label"><span class="label-en">Reason for Visit</span><span class="label-th">สาเหตุการเข้ารับบริการ</span></label>
            <select v-model="form.reason" class="form-control">
              <option value="">— Select reason —</option>
              <option v-for="r in reasons" :key="r.code" :value="r.code">
                {{ r.code }} — {{ r.reason_name }}
              </option>
            </select>
          </div>
        </div>

        <div class="grid-2">
        <!-- Vitals -->
        <div class="card form-section">
          <h3 class="section-title">Vitals <span class="section-title-th">สัญญาณชีพ</span></h3>
          <div class="grid-3">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Blood Pressure <span class="label-unit">(mmHg)</span></span><span class="label-th">ความดันโลหิต</span></label>
              <input v-model.number="form.bp" type="number" min="0" class="form-control" placeholder="120" />
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Temperature <span class="label-unit">(°C)</span></span><span class="label-th">อุณหภูมิ</span></label>
              <input v-model.number="form.temperature" type="number" step="0.1" min="0" class="form-control" placeholder="37.0" />
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Pulse <span class="label-unit">(bpm)</span></span><span class="label-th">ชีพจร</span></label>
              <input v-model.number="form.pulse" type="number" min="0" class="form-control" placeholder="80" />
            </div>
          </div>
        </div>

        <!-- Symptoms -->
        <div class="card form-section">
          <h3 class="section-title">Symptoms <span class="section-title-th">อาการ</span></h3>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Symptom Group</span><span class="label-th">กลุ่มอาการ</span></label>
              <div class="autocomplete-wrap" ref="sgWrap">
                <div class="ac-input-row">
                  <input
                    v-model="sgFilter"
                    class="form-control"
                    :placeholder="form.symtomp_group ? sgSelectedLabel : '— Select symptom group —'"
                    autocomplete="off"
                    @focus="sgOpen = true"
                    @input="sgOpen = true"
                    @keydown.escape="sgOpen = false"
                  />
                  <button v-if="form.symtomp_group" type="button" class="ac-clear-btn" @click="sgClear">✕</button>
                </div>
                <ul v-if="sgOpen && sgFiltered.length" class="ac-dropdown">
                  <li v-for="g in sgFiltered" :key="g.code" class="ac-item" @mousedown.prevent="sgPick(g)">
                    <span class="ac-code">{{ g.code }}</span>
                    <span class="ac-name">{{ g.name }}</span>
                  </li>
                </ul>
                <div v-else-if="sgOpen && sgFilter && !sgFiltered.length" class="ac-status">No results</div>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Symptom Type</span><span class="label-th">ประเภทการเจ็บป่วย</span></label>
              <select v-model="form.symtomp_type" class="form-control">
                <option value="">— Select —</option>
                <option value="T01">นอกเวลาทำงาน</option>
                <option value="T02">ในเวลาทำงาน</option>
                <option value="T03">อุบัติเหตุ</option>
              </select>
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Symptom Detail</span><span class="label-th">อาการ / รายละเอียด</span></label>
              <textarea v-model="form.symptom" class="form-control" rows="3" placeholder="ระบุอาการเบื้องต้น..." />
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Doctor Note</span><span class="label-th">คำแนะนำ / การรักษา</span></label>
              <textarea v-model="form.suggestion" class="form-control" rows="3" placeholder="คำแนะนำสำหรับผู้ป่วย..." />
            </div>
          </div>

        </div>
        </div><!-- /grid-2 vitals+symptoms -->

        <div class="grid-2">
        <!-- Transfer -->
        <div class="card form-section">
          <h3 class="section-title">Transfer <span class="section-title-th">การส่งต่อ</span></h3>
          <div class="toggle-row">
            <label class="toggle-label">
              <input type="checkbox" v-model="form.is_transfer" class="toggle-check" />
              <span class="toggle-box"></span>
              <span class="label-en">Patient transferred to another hospital</span><span class="label-th">ส่งต่อผู้ป่วยไปยังโรงพยาบาลอื่น</span>
            </label>
          </div>
          <div v-if="form.is_transfer" class="form-group" style="margin-top:14px">
            <label class="form-label"><span class="label-en">Hospital Name</span><span class="label-th">ชื่อโรงพยาบาล</span></label>
            <input v-model="form.hospital" class="form-control" placeholder="ชื่อโรงพยาบาลที่ส่งต่อ" />
          </div>
        </div>

        <!-- Sick Leave -->
        <div class="card form-section">
          <h3 class="section-title">Sick Leave <span class="section-title-th">ใบรับรองแพทย์</span></h3>
          <div class="toggle-row">
            <label class="toggle-label">
              <input type="checkbox" v-model="form.is_issue" class="toggle-check" />
              <span class="toggle-box"></span>
              <span class="label-en">Issue sick leave certificate</span><span class="label-th">ออกใบรับรองแพทย์</span>
            </label>
          </div>
          <div v-if="form.is_issue" class="grid-2" style="margin-top:14px">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Issue Start</span><span class="label-th">วันที่เริ่มหยุด</span></label>
              <input v-model="form.issue_start" type="datetime-local" class="form-control" />
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Issue End</span><span class="label-th">วันที่สิ้นสุด</span></label>
              <input v-model="form.issue_end" type="datetime-local" class="form-control" />
            </div>
          </div>
          <div class="form-group" style="margin-top:14px">
            <label class="form-label"><span class="label-en">Charge</span><span class="label-th">ค่าบริการ</span></label>
            <input
              v-model.number="form.charge"
              type="number"
              min="0"
              step="0.01"
              class="form-control"
              placeholder="0.00"
            />
          </div>
        </div>
        </div><!-- /grid-2 transfer+sick-leave -->

        <div class="grid-2">
        <!-- Drug Dispensing -->
        <div class="card form-section">
          <div class="section-header-row">
            <h3 class="section-title" style="margin-bottom:0">💊 Dispense Drugs <span class="section-title-th">จ่ายยา</span></h3>
            <button type="button" class="btn btn-secondary btn-sm" @click="openDrugPopup">+ Add Drug</button>
          </div>

          <div v-if="form.drugs!.length === 0" class="drug-empty">No drugs added yet.</div>

          <table v-else class="drug-list-table">
            <thead>
              <tr>
                <th>#</th>
                <th><span class="label-en">Code</span></th>
                <th><span class="label-en">Drug Name</span><span class="label-th">ชื่อยา</span></th>
                <th><span class="label-en">Qty</span><span class="label-th">จำนวน</span></th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(drug, i) in form.drugs" :key="i">
                <td class="drug-num">{{ i + 1 }}</td>
                <td><code class="mono-tag">{{ drug.drug_code }}</code></td>
                <td>{{ drug.drug_name || '—' }}</td>
                <td>{{ drug.quantity }}</td>
                <td>
                  <button type="button" class="btn btn-danger btn-sm btn-icon" @click="removeDrug(i)">✕</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Document -->
        <div class="card form-section">
          <div class="section-header-row">
            <h3 class="section-title" style="margin-bottom:0">📎 Document <span class="section-title-th">เอกสารแนบ</span></h3>
            <button type="button" class="btn btn-secondary btn-sm" @click="openDocModal">
              {{ existingDoc ? '🔄 Replace' : '⬆ Upload' }}
            </button>
          </div>
          <div v-if="existingDoc" class="doc-preview">
            <a :href="`${config.api_route}${existingDoc}`" target="_blank" class="doc-link">
              📄 {{ existingDoc.split('/').pop() }}
            </a>
            <button type="button" class="btn btn-danger btn-sm" @click="deleteDoc">Remove</button>
          </div>
          <div v-else-if="docFile" class="doc-preview">
            <span class="doc-link">📎 {{ docFile.name }}</span>
            <span style="font-size:.75rem;color:var(--text-muted)">{{ (docFile.size/1024).toFixed(1) }} KB</span>
           
            <button type="button" class="btn btn-secondary btn-sm" @click="docFile = null">✕</button>
          </div>
          <div v-else class="drug-empty">No document attached / ไม่มีเอกสารแนบ</div>
        </div>

      </div>
      </div>
      
      <!-- /single-col -->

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

    <!-- Drug Popup Modal -->
    <div v-if="drugPopup" class="modal-overlay" @click.self="closeDrugPopup">
      <div class="modal drug-modal">
        <div class="modal-header">
          <h3 class="modal-title">💊 <span class="label-en">Add Drug</span><span class="label-th">เพิ่มยา</span></h3>
          <button type="button" class="btn btn-secondary btn-sm btn-icon" @click="closeDrugPopup">✕</button>
        </div>
        <div class="modal-body">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"><span class="label-en">Drug</span><span class="label-th">ยา</span></label>
              <div class="autocomplete-wrap" ref="popupWrap">
                <div class="ac-input-row">
                  <input
                    v-model="popupQuery"
                    class="form-control"
                    placeholder="Search drug code or name..."
                    autocomplete="off"
                    @input="onPopupInput"
                    @keydown.down.prevent="popupMove(1)"
                    @keydown.up.prevent="popupMove(-1)"
                    @keydown.enter.prevent="popupConfirm"
                    @keydown.escape="popupVisible = false"
                  />
                  <button v-if="popupSelected" type="button" class="ac-clear-btn" @click="popupClear">✕</button>
                </div>
                <div v-if="popupSelected" class="ac-selected-badge">✔ {{ popupSelected.drug_code }} — {{ popupSelected.drug_name }}</div>
                <ul v-if="popupVisible && popupResults.length" class="ac-dropdown">
                  <li
                    v-for="(r, j) in popupResults"
                    :key="r.drug_code"
                    class="ac-item"
                    :class="{ 'ac-item--active': j === popupNavIndex }"
                    @mousedown.prevent="popupDrugSelect(r)"
                  >
                    <span class="ac-code">{{ r.drug_code }}</span>
                    <span class="ac-name">{{ r.drug_name }}</span>
                    <span class="ac-stock">Stk: {{ r.stock }}</span>
                  </li>
                </ul>
                <div v-else-if="popupSearching" class="ac-status">Searching…</div>
                <div v-else-if="popupNoResult" class="ac-status">No drugs found</div>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label"><span class="label-en">Quantity</span><span class="label-th">จำนวน</span></label>
              <input v-model.number="popupQty" type="number" min="1" class="form-control" placeholder="1" />
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" @click="closeDrugPopup">Cancel</button>
          <button type="button" class="btn btn-primary" :disabled="!popupSelected" @click="confirmAddDrug">Add Drug</button>
        </div>
      </div>
    </div>
  <!-- Document Upload Modal -->
  <div v-if="docModal" class="modal-overlay" @click.self="closeDocModal">
    <div class="modal doc-modal">
      <div class="modal-header">
        <h3 class="modal-title">📎 <span class="label-en">Upload Document</span><span class="label-th">แนบเอกสาร</span></h3>
        <button type="button" class="btn btn-secondary btn-sm btn-icon" @click="closeDocModal">✕</button>
      </div>
      <div class="modal-body">
        <!-- Drop zone -->
        <div
          class="drop-zone"
          :class="{ 'drop-zone--over': docDragging, 'drop-zone--has-file': docFile }"
          @dragover.prevent="docDragging = true"
          @dragleave.prevent="docDragging = false"
          @drop.prevent="onDocDrop"
          @click="docFileInput?.click()"
        >
          <input
            ref="docFileInput"
            type="file"
            accept=".pdf,image/*"
            style="display:none"
            @change="onDocFileChange"
          />
            <div class="drop-icon">{{ docFile ? '📄' : '⬆' }}</div>
            <p class="drop-hint">
              <span class="label-en">{{ docFile ? 'Click or drop to replace' : 'Drag & drop or click to select' }}</span>
            </p>
            <p class="drop-sub"><span class="label-th">PDF, JPEG, PNG, WEBP (สูงสุด 10 MB)</span></p>
          </div>

          <!-- Selected file row -->
          <div v-if="docFile" class="doc-selected-file">
            <span class="doc-file-icon">📎</span>
            <span class="doc-file-name">{{ docFile.name }}</span>
            <span class="doc-file-size">{{ (docFile.size / 1024).toFixed(1) }} KB</span>
            <button type="button" class="doc-file-remove" @click.stop="docFile = null" title="Remove">✕</button>
          </div>

        <div v-if="docError" class="alert alert-error" style="margin-top:10px">{{ docError }}</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" @click="closeDocModal">Cancel</button>
        <button type="button" class="btn btn-primary" :disabled="!docFile" @click="docModal = false">
          <span style="color:white">📎 Attach</span>
        </button>
      </div>
    </div>
  </div>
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
  if (sgWrap.value && !sgWrap.value.contains(e.target as Node)) {
    sgOpen.value = false
    sgFilter.value = ''
  }
  if (popupWrap.value && !popupWrap.value.contains(e.target as Node)) {
    popupVisible.value = false
  }
}

onMounted(() => document.addEventListener('mousedown', onClickOutside))
onBeforeUnmount(() => document.removeEventListener('mousedown', onClickOutside))

// ── Symptom Group searchable dropdown ─────────────────────────────────────────
interface SymtomGroup { code: string; name: string }
const symtomGroups = ref<SymtomGroup[]>([])
const sgWrap       = ref<HTMLElement | null>(null)
const sgFilter     = ref('')
const sgOpen       = ref(false)

const sgFiltered = computed(() => {
  const q = sgFilter.value.toLowerCase()
  if (!q) return symtomGroups.value
  return symtomGroups.value.filter(
    g => g.code.toLowerCase().includes(q) || g.name.toLowerCase().includes(q)
  )
})

const sgSelectedLabel = computed(() =>
  symtomGroups.value.find(g => g.code === form.value.symtomp_group)?.name ?? ''
)

function sgPick(g: SymtomGroup) {
  form.value.symtomp_group = g.code
  sgFilter.value = ''
  sgOpen.value   = false
}

function sgClear() {
  form.value.symtomp_group = ''
  sgFilter.value = ''
  sgOpen.value   = false
}

async function loadSymtomGroups() {
  try {
    const res = await api.get(`${config.api_route}/symtom-groups`, { params: { page: 1, limit: 200 } })
    symtomGroups.value = res.data.data.items
  } catch {}
}

// ── Drug popup ────────────────────────────────────────────────────────────────
interface DrugResult { drug_code: string; drug_name: string; unit: string; stock: number }

const drugPopup      = ref(false)
const popupWrap      = ref<HTMLElement | null>(null)
const popupQuery     = ref('')
const popupResults   = ref<DrugResult[]>([])
const popupVisible   = ref(false)
const popupSearching = ref(false)
const popupNoResult  = ref(false)
const popupNavIndex  = ref(-1)
const popupSelected  = ref<DrugResult | null>(null)
const popupQty       = ref(1)
let   popupTimer: ReturnType<typeof setTimeout>

function openDrugPopup() {
  drugPopup.value    = true
  popupQuery.value   = ''
  popupResults.value = []
  popupVisible.value = false
  popupSelected.value = null
  popupQty.value     = 1
  popupNavIndex.value = -1
}

function closeDrugPopup() {
  drugPopup.value = false
}

function onPopupInput() {
  popupNoResult.value  = false
  popupNavIndex.value  = -1
  popupSelected.value  = null
  clearTimeout(popupTimer)
  const q = popupQuery.value.trim()
  if (!q) { popupResults.value = []; popupVisible.value = false; return }
  popupTimer = setTimeout(() => fetchPopupDrugs(q), 300)
}

async function fetchPopupDrugs(q: string) {
  popupSearching.value = true
  popupVisible.value   = true
  try {
    const res = await api.get(`${config.api_route}/drugs/search`, { params: { q } })
    popupResults.value  = res.data.data ?? []
    popupNoResult.value = popupResults.value.length === 0
  } catch {
    popupResults.value  = []
    popupNoResult.value = true
  } finally {
    popupSearching.value = false
  }
}

function popupDrugSelect(r: DrugResult) {
  popupSelected.value  = r
  popupQuery.value     = `${r.drug_code} — ${r.drug_name}`
  popupVisible.value   = false
  popupResults.value   = []
  popupNoResult.value  = false
}

function popupClear() {
  popupSelected.value  = null
  popupQuery.value     = ''
  popupResults.value   = []
  popupVisible.value   = false
  popupNoResult.value  = false
}

function popupMove(dir: 1 | -1) {
  if (!popupResults.value.length) return
  popupNavIndex.value = Math.max(0, Math.min(popupResults.value.length - 1, popupNavIndex.value + dir))
}

function popupConfirm() {
  if (popupNavIndex.value >= 0 && popupResults.value[popupNavIndex.value]) {
    popupDrugSelect(popupResults.value[popupNavIndex.value])
  }
}

function confirmAddDrug() {
  if (!popupSelected.value) return
  form.value.drugs!.push({
    drug_code: popupSelected.value.drug_code,
    drug_name: popupSelected.value.drug_name,
    unit:      popupSelected.value.unit,
    quantity:  popupQty.value || 1,
  })
  closeDrugPopup()
}

const defaultForm = (): OpdInput => ({
  patient_code:  '',
  admiss_date:   new Date().toISOString().split('T')[0],
  admiss_time:   new Date().toTimeString().slice(0, 5),
  shift_type:    '',
  reason:        '',
  bp:            120,
  temperature:   37,
  pulse:         90,
  symtomp_group: '',
  symtomp_type:  '',
  is_transfer:   false,
  hospital:      '',
  is_issue:      false,
  issue_start:   '',
  issue_end:     '',
  symptom:'',
  suggestion:'',
  drugs:         [],
})

const form = ref<OpdInput>(defaultForm())

function removeDrug(i: number) {
  form.value.drugs!.splice(i, 1)
}

async function load() {
  if (!routeId.value) return
  pageLoading.value = true
  try {
    const res = await api.get(`${config.api_route}/opd/${routeId.value}`)
    const d   = res.data.data
    patientQuery.value = d.patient_code
      ? `${d.patient_code}${d.patient_name ? ' — ' + d.patient_name : ''}`
      : ''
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
      is_transfer:   d.is_transfer ?? false,
      hospital:      d.hospital      ?? '',
      is_issue:      d.is_issue ?? false,
      issue_start:   d.issue_start ? d.issue_start.slice(0, 16) : '',
      issue_end:     d.issue_end   ? d.issue_end.slice(0, 16)   : '',
      symptom:       d.symptom     ?? '',
      suggestion:    d.suggestion  ?? '',
      drugs:         d.drugs       ?? [],
    }
    existingDoc.value = d.document_path ?? null
  } catch {
    error.value = 'Failed to load OPD record'
  } finally {
    pageLoading.value = false
  }
}

// async function uploadData(id: number) {
//   try {
//     const fd = new FormData()
//     fd.append('data', JSON.stringify(form.value))
//     await api.post(`${config.api_route}/opd/${id}/upload`, fd, {
//       headers: { 'Content-Type': 'multipart/form-data' },
//     })
//   } catch (e: any) {
//     throw new Error(e.response?.data?.message ?? 'Upload failed')
//   }
// }

async function save() {
  error.value = ''
  if (form.value.is_transfer == null || (form.value.is_transfer as unknown) === '') form.value.is_transfer = false
  if (form.value.is_issue    == null || (form.value.is_issue    as unknown) === '') form.value.is_issue    = false
  if (!form.value.patient_code || !form.value.admiss_date) {
    error.value = 'Patient code and admission date are required'
    return
  }

  const filteredDrugs = form.value.drugs!.filter(d => d.drug_code.trim() !== '')
  const payload: OpdInput = {
    ...form.value,
    patient_code: patientQuery.value.split(' — ')[0].trim(),
    drugs: filteredDrugs.length ? filteredDrugs : undefined,
    is_transfer: (form.value.is_transfer == null || (form.value.is_transfer as unknown) === '') ? 0 : form.value.is_transfer,
    is_issue:    (form.value.is_issue    == null || (form.value.is_issue    as unknown) === '') ? 0 : form.value.is_issue,
  }



  //console.log(JSON.stringify(payload));

  saving.value = true
  try {
    if (isEdit.value) {
      await api.put(`${config.api_route}/opd/${routeId.value}`, payload)
      await uploadDoc()
      router.push('/opd')
    } else {
      const res = await api.post(`${config.api_route}/opd`, payload)
      savedOpdId.value = res.data.data?.id ?? null
      await uploadDoc()
      router.push('/opd')
    }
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

// ── Document upload ───────────────────────────────────────────────────────────
const docModal     = ref(false)
const docFile      = ref<File | null>(null)
const docDragging  = ref(false)
const docUploading = ref(false)
const docError     = ref('')
const existingDoc  = ref<string | null>(null)
const savedOpdId   = ref<number | null>(null)
const docFileInput = ref<HTMLInputElement | null>(null)

function openDocModal() {
  docFile.value  = null
  docError.value = ''
  docModal.value = true
}

function closeDocModal() {
  docModal.value = false
  if (savedOpdId.value && !isEdit.value) router.push('/opd')
}

function onDocDrop(e: DragEvent) {
  docDragging.value = false
  const file = e.dataTransfer?.files?.[0]
  if (file) docFile.value = file
}

function onDocFileChange(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (file) docFile.value = file
}

async function uploadDoc() {
  if (!docFile.value) return
  const opdId = savedOpdId.value ?? routeId.value
  if (!opdId) return
  docError.value     = ''
  docUploading.value = true
  try {
    const fd = new FormData()
    fd.append('document', docFile.value)
    const res = await api.post(`${config.api_route}/opd/${opdId}/document`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    existingDoc.value = res.data.data.document_path
    docFile.value     = null
    docModal.value    = false
    if (savedOpdId.value && !isEdit.value) router.push('/opd')
  } catch (e: any) {
    docError.value = e.response?.data?.message ?? 'Upload failed'
  } finally {
    docUploading.value = false
  }
}

async function deleteDoc() {
  const opdId = routeId.value
  if (!opdId || !existingDoc.value) return
  try {
    await api.delete(`${config.api_route}/opd/${opdId}/document`)
    existingDoc.value = null
  } catch (e: any) {
    alert(e.response?.data?.message ?? 'Delete failed')
  }
}

onMounted(() => { load(); loadReasons(); loadSymtomGroups() })
</script>

<style scoped>
.form-section {
  margin-bottom: 20px;
  padding: 24px;
  background: #ffffff;
  border-radius: 12px;
  border: 1px solid var(--border);
}

.section-title {
  font-size: .95rem;
  font-weight: 700;
  color: var(--blue-800);
  margin-bottom: 18px;
  padding-bottom: 10px;
  border-bottom: 1.5px solid var(--blue-100);
}
.section-title-th {
  font-size: .8rem;
  font-weight: 500;
  color: var(--text-muted);
  margin-left: 6px;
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

textarea.form-control { resize: vertical; min-height: 72px; line-height: 1.5; }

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

.drug-list-table {
  width: 100%;
  border-collapse: collapse;
  font-size: .875rem;
}
.drug-list-table th {
  text-align: left;
  padding: 6px 10px;
  border-bottom: 1.5px solid var(--blue-100);
  color: var(--text-muted);
  font-weight: 600;
  font-size: .78rem;
}
.drug-list-table td {
  padding: 8px 10px;
  border-bottom: 1px solid var(--blue-50);
}
.drug-list-table tbody tr:last-child td { border-bottom: none; }
.drug-num {
  color: var(--text-muted);
  font-size: .75rem;
  font-weight: 700;
  width: 28px;
}

.drug-modal { width: 480px; max-width: 96vw; }

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 16px 24px;
  border-top: 1px solid var(--border);
}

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
  gap: 8px;
  align-items: center;
  padding: 8px 10px;
  background: var(--blue-50);
  border-radius: var(--radius-sm);
  margin-bottom: 6px;
}
.drug-index {
  font-size: .72rem;
  font-weight: 700;
  color: var(--text-muted);
  width: 18px;
  text-align: center;
  flex-shrink: 0;
}
.drug-ac  { flex: 1; min-width: 0; }
.drug-qty { width: 80px; flex-shrink: 0; }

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
.ac-name { font-size: .875rem; color: var(--text-primary); flex: 1; }
.ac-stock { font-size: .75rem; color: var(--text-muted); white-space: nowrap; }

.ac-status {
  padding: 10px 14px;
  font-size: .8rem;
  color: var(--text-muted);
  text-align: center;
}

/* ── Dual-language labels ─────────────────────────────────────────────────── */
.form-label { display: flex; align-items: baseline; gap: 6px; flex-wrap: wrap; }

.label-en {
  font-weight: 600;
  color: var(--text-primary);
  font-size: .82rem;
}

.label-th {
  font-size: .75rem;
  font-weight: 400;
  color: var(--text-muted);
}

.label-unit {
  font-size: .72rem;
  font-weight: 400;
  color: var(--text-muted);
}

.toggle-label .label-en {
  font-weight: 500;
  font-size: .9rem;
  color: var(--text-secondary);
}

.toggle-label .label-th {
  font-size: .8rem;
}

.single-col {
  display: flex;
  flex-direction: column;
}

/* ── Document ─────────────────────────────────────────────────────────────── */
.doc-preview {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 0 2px;
  flex-wrap: wrap;
}
.doc-link {
  font-size: .875rem;
  font-weight: 600;
  color: var(--blue-700);
  text-decoration: none;
  word-break: break-all;
}
.doc-link:hover { text-decoration: underline; }

.doc-modal { width: 460px; max-width: 96vw; }

.drop-zone {
  border: 2px dashed var(--blue-300);
  border-radius: var(--radius-md);
  padding: 36px 20px;
  text-align: center;
  cursor: pointer;
  transition: background .15s, border-color .15s;
  user-select: none;
}
.drop-zone:hover,
.drop-zone--over    { background: var(--blue-50); border-color: var(--blue-500); }
.drop-zone--has-file { border-color: #16a34a; background: #f0fdf4; }

.drop-icon { font-size: 2rem; margin-bottom: 8px; }
.drop-hint { font-size: .875rem; font-weight: 600; color: var(--text-primary); margin: 0; }
.drop-sub  { font-size: .75rem; color: var(--text-muted); margin: 4px 0 0; }

.doc-selected-file {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 10px;
  padding: 8px 12px;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  border-radius: var(--radius-sm);
  font-size: .85rem;
}
.doc-file-icon { font-size: 1rem; flex-shrink: 0; }
.doc-file-name { font-weight: 600; color: #15803d; flex: 1; word-break: break-all; }
.doc-file-size { font-size: .75rem; color: var(--text-muted); white-space: nowrap; }
.doc-file-remove {
  background: none; border: none; cursor: pointer;
  color: var(--text-muted); font-size: .8rem;
  padding: 2px 5px; border-radius: 3px; flex-shrink: 0;
}
.doc-file-remove:hover { background: #fee2e2; color: #dc2626; }
</style>
