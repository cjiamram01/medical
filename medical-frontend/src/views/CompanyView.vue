<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">ข้อมูลบริษัท</h1>
        <p class="page-subtitle">Company Information</p>
      </div>
      <button class="btn btn-primary" @click="openCreate">➕ เพิ่มข้อมูล</button>
    </div>

    <div class="search-bar">
      <div class="search-input-wrap">
        <span class="search-icon">🔍</span>
        <input v-model="search" class="form-control" placeholder="ค้นหาชื่อบริษัท, รหัส, ที่อยู่..." @input="onSearch" />
      </div>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">โลโก้</span></th>
              <th><span class="label-th">รหัสบริษัท</span></th>
              <th><span class="label-th">ชื่อบริษัท</span></th>
              <th><span class="label-th">รายละเอียด</span></th>
              <th><span class="label-th">ที่อยู่</span></th>
              <th><span class="label-th">วันที่จดทะเบียน</span></th>
              <th><span class="label-th">วันที่สร้าง</span></th>
              <!-- <th><span class="label-th">สถานะ</span></th> -->
              <th><span class="label-th">จัดการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="10" class="empty-state"><p>กำลังโหลด...</p></td>
            </tr>
            <tr v-else-if="items.length === 0">
              <td colspan="10"><div class="empty-state"><div class="empty-icon">🏢</div><p>ไม่พบข้อมูลบริษัท</p></div></td>
            </tr>
            <tr v-for="(c, i) in items" :key="c.id">
              <td><span class="row-index">{{ (page - 1) * limit + i + 1 }}</span></td>
              <td>
                <div class="logo-cell">
                  <img v-if="c.logo" :src="config.api_route + c.logo" class="logo-thumb" alt="logo" />
                  <span v-else class="logo-empty">🏢</span>
                </div>
              </td>
              <td><code class="mono-tag">{{ c.code }}</code></td>
              <td><strong>{{ c.company_name || '—' }}</strong></td>
              <td class="text-muted">{{ c.company_profile || '—' }}</td>
              <td class="text-muted">{{ c.address || '—' }}</td>
              <td>{{ formatDate(c.register_date) }}</td>
              <td>{{ formatDate(c.created_date) }}</td>
             
              <td>
                <div class="action-btns">
                  <button class="btn btn-secondary btn-sm" @click="openEdit(c)">✏️</button>
                  <button
                    class="btn btn-sm"
                    :class="c.status === 1 ? 'btn-danger' : 'btn-success'"
                    :disabled="togglingId === c.id"
                    @click="toggleStatus(c)"
                  >{{ c.status === 1 ? 'ยกเลิก' : 'เปิดใช้' }}</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label">{{ total }} รายการ</span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="changePage(page - 1)">‹</button>
          <button v-for="p in pageNumbers" :key="p" class="page-btn" :class="{ active: p === page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="page >= totalPages" @click="changePage(page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <div class="modal-header">
          <h3 class="modal-title">{{ mode === 'create' ? '➕ เพิ่มข้อมูลบริษัท' : '✏️ แก้ไขข้อมูลบริษัท' }}</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>
        <div class="modal-body">

          <div class="form-group">
            <label class="form-label">ชื่อบริษัท *</label>
            <input v-model="form.company_name" class="form-control" placeholder="ชื่อบริษัท" />
          </div>

          <div class="form-group">
            <label class="form-label">รายละเอียด</label>
            <textarea v-model="form.company_profile" class="form-control" rows="3" placeholder="รายละเอียดบริษัท" />
          </div>

          <div class="form-group">
            <label class="form-label">ที่อยู่</label>
            <input v-model="form.address" class="form-control" placeholder="ที่อยู่" />
          </div>

          <div class="form-group">
            <label class="form-label">วันที่จดทะเบียน</label>
            <input v-model="form.register_date" type="date" class="form-control" />
          </div>

          <div class="form-group">
            <label class="form-label">โลโก้บริษัท</label>
            <div
              class="drop-zone"
              :class="{ 'drop-zone--active': isDragging }"
              @dragover.prevent="isDragging = true"
              @dragleave.prevent="isDragging = false"
              @drop.prevent="onDrop"
              @click="logoInput?.click()"
            >
              <input
                ref="logoInput"
                type="file"
                accept="image/jpeg,image/png,image/webp,image/gif"
                style="display:none"
                @change="onLogoChange"
              />
              <div v-if="logoPreview" class="drop-preview">
                <img :src="logoPreview" class="drop-preview-img" alt="preview" />
                <span class="drop-hint" style="margin-top:6px">คลิกเพื่อเปลี่ยนรูป</span>
              </div>
              <div v-else>
                <span class="drop-icon">🖼️</span>
                <p class="drop-hint">คลิกหรือลากรูปภาพมาวาง</p>
                <p class="drop-hint" style="font-size:.72rem">JPG, PNG, WEBP, GIF (สูงสุด 2 MB)</p>
              </div>
            </div>
          </div>

          <div v-if="modalError"   class="alert alert-error">{{ modalError }}</div>
          <div v-if="modalSuccess" class="alert alert-success">{{ modalSuccess }}</div>

        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal" :disabled="saving">ยกเลิก</button>
          <button class="btn btn-primary"   @click="save"       :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            {{ saving ? 'กำลังบันทึก...' : '💾 บันทึก' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import config from '../assets/config.json'

interface Company {
  id: number
  code: string
  company_name: string
  company_profile: string
  address: string
  logo: string | null
  status: number
  register_date: string
  created_date: string
}

const loading    = ref(true)
const items      = ref<Company[]>([])
const total      = ref(0)
const page       = ref(1)
const limit      = ref(20)
const totalPages = ref(1)
const search     = ref('')

const togglingId   = ref<number | null>(null)

const showModal    = ref(false)
const mode         = ref<'create' | 'edit'>('create')
const editingId    = ref<number | null>(null)
const saving       = ref(false)
const isDragging   = ref(false)
const modalError   = ref('')
const modalSuccess = ref('')
const logoInput    = ref<HTMLInputElement | null>(null)
const logoPreview  = ref('')
const logoFile     = ref<File | null>(null)

const form = ref({
  company_name:    '',
  company_profile: '',
  address:         '',
  register_date:   '',
})

const pageNumbers = computed(() => {
  const pages: number[] = []
  for (let p = Math.max(1, page.value - 2); p <= Math.min(totalPages.value, page.value + 2); p++) {
    pages.push(p)
  }
  return pages
})

let searchTimer: ReturnType<typeof setTimeout>
function onSearch() {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => { page.value = 1; loadCompanies() }, 350)
}

function changePage(p: number) {
  page.value = p
  loadCompanies()
}

async function loadCompanies() {
  loading.value = true
  try {
    const res = await api.get('/company', {
      params: { page: page.value, limit: limit.value, search: search.value || undefined },
    })
    const d = res.data.data
    items.value      = d.items      ?? []
    total.value      = d.total      ?? 0
    page.value       = d.page       ?? page.value
    totalPages.value = d.total_pages ?? 1
  } finally {
    loading.value = false
  }
}

function openCreate() {
  mode.value      = 'create'
  editingId.value = null
  form.value      = { company_name: '', company_profile: '', address: '', register_date: '' }
  logoPreview.value  = ''
  logoFile.value     = null
  modalError.value   = ''
  modalSuccess.value = ''
  showModal.value    = true
}

function openEdit(c: Company) {
  mode.value      = 'edit'
  editingId.value = c.id
  form.value = {
    company_name:    c.company_name    ?? '',
    company_profile: c.company_profile ?? '',
    address:         c.address         ?? '',
    register_date:   c.register_date ? c.register_date.split(' ')[0] : '',
  }
  logoPreview.value  = c.logo ? config.api_route + c.logo : ''
  logoFile.value     = null
  modalError.value   = ''
  modalSuccess.value = ''
  showModal.value    = true
}

function closeModal() {
  if (saving.value) return
  showModal.value = false
}

function onLogoChange(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (file) setLogoFile(file)
}

function onDrop(e: DragEvent) {
  isDragging.value = false
  const file = e.dataTransfer?.files?.[0]
  if (file && file.type.startsWith('image/')) setLogoFile(file)
}

function setLogoFile(file: File) {
  if (file.size > 2 * 1024 * 1024) {
    modalError.value = 'ไฟล์รูปภาพต้องไม่เกิน 2 MB'
    return
  }
  logoFile.value = file
  const reader = new FileReader()
  reader.onload = (e) => { logoPreview.value = e.target?.result as string }
  reader.readAsDataURL(file)
  modalError.value = ''
}

async function save() {
  modalError.value   = ''
  modalSuccess.value = ''

  if (!form.value.company_name.trim()) {
    modalError.value = 'กรุณากรอกชื่อบริษัท'
    return
  }

  saving.value = true
  try {
    const payload = {
      company_name:    form.value.company_name,
      company_profile: form.value.company_profile,
      address:         form.value.address,
      register_date:   form.value.register_date || null,
    }

    let id: number
    if (mode.value === 'create') {
      const res = await api.post('/company', payload)
      id = res.data.data.id
    } else {
      id = editingId.value!
      await api.put(`/company/${id}`, payload)
    }

    if (logoFile.value) {
      const fd = new FormData()
      fd.append('logo', logoFile.value)
      await api.post(`/company/${id}/logo`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    }

    modalSuccess.value = '✅ บันทึกข้อมูลเรียบร้อย'
    await loadCompanies()
    setTimeout(() => { showModal.value = false }, 800)
  } catch (e: any) {
    modalError.value = e.response?.data?.message ?? 'บันทึกไม่สำเร็จ'
  } finally {
    saving.value = false
  }
}

async function toggleStatus(c: Company) {
  togglingId.value = c.id
  try {
    await api.get(`/company/${c.id}/status`, { params: { status: c.status === 1 ? 0 : 1 } })
    await loadCompanies()
  } finally {
    togglingId.value = null
  }
}

function formatDate(iso: string): string {
  if (!iso) return '—'
  return iso.split(' ')[0]
}

onMounted(loadCompanies)
</script>

<style scoped>
.logo-cell {
  display: flex;
  align-items: center;
  justify-content: center;
}

.logo-thumb {
  width: 48px;
  height: 48px;
  object-fit: cover;
  border-radius: 6px;
  border: 1px solid var(--border, #e2e8f0);
}

.logo-empty {
  font-size: 1.6rem;
  opacity: .4;
}

.text-muted {
  color: var(--text-muted, #64748b);
  font-size: .875rem;
  max-width: 200px;
}

.drop-zone {
  border: 2px dashed var(--border, #cbd5e1);
  border-radius: var(--radius-md, 8px);
  padding: 20px 14px;
  text-align: center;
  cursor: pointer;
  transition: all .2s;
  background: var(--blue-50, #eff6ff);
}
.drop-zone:hover,
.drop-zone--active { border-color: var(--blue-500, #3b82f6); background: #dbeafe; }

.drop-icon  { font-size: 1.6rem; display: block; margin-bottom: 6px; }
.drop-hint  { font-size: .8rem; color: var(--text-muted, #64748b); margin: 0; }

.drop-preview { display: flex; flex-direction: column; align-items: center; gap: 4px; }
.drop-preview-img { width: 100px; height: 100px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border, #cbd5e1); }
</style>
