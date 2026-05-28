<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">นำเข้าข้อมูล</h1>
        <p class="page-subtitle">Migration Data Upload</p>
      </div>
    </div>

    <div class="card">
      <div class="modal-body">

        <!-- Table Select -->
        <div class="form-group">
          <label class="form-label">ตารางข้อมูล (Table) *</label>
          <select v-model="tableName" class="form-control">
            <option value="">— เลือกตาราง —</option>
            <option value="drugs_store">drugs_store — คลังยา</option>
            <option value="patients">patients — ผู้ป่วย</option>
            <option value="users">users — ผู้ใช้งาน</option>
          </select>
        </div>

        <!-- File Upload -->
        <div class="form-group">
          <label class="form-label">ไฟล์ข้อมูล (CSV / Excel) *</label>
          <div
            class="drop-zone"
            :class="{ 'drop-zone--active': isDragging, 'drop-zone--filled': selectedFile }"
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="onDrop"
            @click="fileInput?.click()"
          >
            <input
              ref="fileInput"
              type="file"
              accept=".csv,.xlsx,.xls"
              style="display:none"
              @change="onFileChange"
            />
            <template v-if="selectedFile">
              <span class="drop-icon">📄</span>
              <p class="drop-name">{{ selectedFile.name }}</p>
              <p class="drop-hint">{{ (selectedFile.size / 1024).toFixed(1) }} KB — คลิกเพื่อเปลี่ยนไฟล์</p>
            </template>
            <template v-else>
              <span class="drop-icon">📂</span>
              <p class="drop-name">ลากไฟล์มาวางหรือคลิกเพื่อเลือก</p>
              <p class="drop-hint">รองรับ .csv, .xlsx, .xls (สูงสุด 10 MB)</p>
            </template>
          </div>
        </div>

        <div v-if="formError" class="alert alert-error">{{ formError }}</div>

        <!-- Actions -->
        <div class="migrate-actions">
          <button
            class="btn btn-secondary"
            :disabled="!tableName"
            @click="downloadTemplate"
          >
            📥 ดาวน์โหลด Template
          </button>
          <button
            class="btn btn-primary"
            :disabled="!tableName || !selectedFile || uploading"
            @click="upload"
          >
            <span v-if="uploading" class="spinner"></span>
            {{ uploading ? 'กำลังนำเข้า...' : '🚀 นำเข้าข้อมูล' }}
          </button>
        </div>

        <!-- Result -->
        <div v-if="result" class="result-card">
          <h4 class="result-title">✅ นำเข้าสำเร็จ</h4>
          <div class="result-grid">
            <div class="result-item">
              <span class="result-label">ตาราง</span>
              <code class="mono-tag">{{ result.table }}</code>
            </div>
            <div class="result-item">
              <span class="result-label">บันทึกแล้ว</span>
              <span class="badge badge-green">{{ result.inserted }} rows</span>
            </div>
            <div class="result-item">
              <span class="result-label">ข้ามแล้ว</span>
              <span class="badge badge-gray">{{ result.skipped }} rows</span>
            </div>
            <div class="result-item">
              <span class="result-label">ทั้งหมด</span>
              <span class="badge badge-blue">{{ result.total }} rows</span>
            </div>
          </div>
          <div v-if="result.errors?.length" class="error-list">
            <p class="error-list-title">⚠️ ข้อผิดพลาดรายแถว ({{ result.errors.length }})</p>
            <ul>
              <li v-for="(e, i) in result.errors" :key="i">{{ e }}</li>
            </ul>
          </div>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import axios from 'axios'
import config from '../assets/config.json'

interface MigrateResult {
  table: string
  inserted: number
  skipped: number
  total: number
  errors?: string[]
}

const tableName   = ref('')
const selectedFile = ref<File | null>(null)
const isDragging  = ref(false)
const uploading   = ref(false)
const formError   = ref('')
const result      = ref<MigrateResult | null>(null)
const fileInput   = ref<HTMLInputElement | null>(null)

function onFileChange(e: Event) {
  const f = (e.target as HTMLInputElement).files?.[0]
  if (f) { selectedFile.value = f; formError.value = ''; result.value = null }
}

function onDrop(e: DragEvent) {
  isDragging.value = false
  const f = e.dataTransfer?.files?.[0]
  if (f) { selectedFile.value = f; formError.value = ''; result.value = null }
}

async function upload() {
  formError.value = ''
  result.value = null
  if (!tableName.value) { formError.value = 'กรุณาเลือกตาราง'; return }
  if (!selectedFile.value) { formError.value = 'กรุณาเลือกไฟล์'; return }

  const formData = new FormData()
  formData.append('file', selectedFile.value)

  uploading.value = true
  try {
    const res = await axios.post(
      `${config.api_migration}/migrate/upload`,
      formData,
      { params: { table_name: tableName.value } }
    )
    result.value = res.data
    selectedFile.value = null
    if (fileInput.value) fileInput.value.value = ''
  } catch (e: any) {
    formError.value = e.response?.data?.detail ?? 'นำเข้าข้อมูลไม่สำเร็จ'
  } finally {
    uploading.value = false
  }
}

function downloadTemplate() {
  if (!tableName.value) return
  window.open(`${config.api_migration}/templates/${tableName.value.replace(/_/g, '-')}`, '_blank')
}
</script>

<style scoped>
.migrate-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 8px;
}

.drop-zone {
  border: 2px dashed var(--border, #cbd5e1);
  border-radius: var(--radius-md, 8px);
  padding: 36px 20px;
  text-align: center;
  cursor: pointer;
  transition: all .2s;
  background: var(--blue-50, #eff6ff);
}
.drop-zone:hover,
.drop-zone--active { border-color: var(--blue-500, #3b82f6); background: #dbeafe; }
.drop-zone--filled { border-color: var(--blue-400, #60a5fa); border-style: solid; }

.drop-icon { font-size: 2rem; display: block; margin-bottom: 8px; }
.drop-name { font-weight: 600; color: var(--text, #1e293b); margin: 0 0 4px; }
.drop-hint { font-size: .78rem; color: var(--text-muted, #64748b); margin: 0; }

.result-card {
  margin-top: 20px;
  border: 1px solid #bbf7d0;
  border-radius: var(--radius-md, 8px);
  background: #f0fdf4;
  padding: 16px 20px;
}
.result-title { font-size: .95rem; font-weight: 700; color: #166534; margin: 0 0 12px; }
.result-grid { display: flex; flex-wrap: wrap; gap: 12px; }
.result-item { display: flex; flex-direction: column; gap: 4px; }
.result-label { font-size: .72rem; color: var(--text-muted, #64748b); font-weight: 600; text-transform: uppercase; }

.error-list { margin-top: 12px; }
.error-list-title { font-size: .82rem; font-weight: 700; color: #b45309; margin: 0 0 6px; }
.error-list ul { margin: 0; padding-left: 18px; font-size: .8rem; color: #92400e; }
.error-list li { margin-bottom: 2px; }

.mono-tag { font-family: var(--font-mono, monospace); font-size: .78rem; background: var(--blue-50, #eff6ff); padding: 2px 6px; border-radius: 4px; color: var(--blue-700, #1d4ed8); }
</style>
