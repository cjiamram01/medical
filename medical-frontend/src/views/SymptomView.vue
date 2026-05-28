<template>
  <div>
    <!-- Page Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title">กลุ่มอาการ</h1>
        <p class="page-subtitle">Symptom Groups</p>
      </div>
      <button class="btn btn-primary" @click="openCreate">➕ เพิ่มกลุ่มอาการ</button>
    </div>

    <!-- Search Bar -->
    <div class="search-bar">
      <div class="search-input-wrap">
        <span class="search-icon">🔍</span>
        <input
          v-model="search"
          @input="debouncedLoad"
          class="form-control"
          placeholder="ค้นหากลุ่มอาการ..."
        />
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:48px"><span class="label-th">#</span></th>
              <th style="width:90px"><span class="label-th">รหัส</span></th>
              <th><span class="label-th">ชื่อภาษาไทย</span></th>
              <th><span class="label-th">ชื่อภาษาอังกฤษ</span></th>
              <th style="width:100px"><span class="label-th">สถานะ</span></th>
              <th style="width:110px"><span class="label-th">จัดการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="6" class="empty-state">
                <p>กำลังโหลด...</p>
              </td>
            </tr>
            <tr v-else-if="items.length === 0">
              <td colspan="6">
                <div class="empty-state">
                  <div class="empty-icon">🩺</div>
                  <p>ไม่พบข้อมูลกลุ่มอาการ</p>
                </div>
              </td>
            </tr>
            <tr v-for="(item, idx) in items" :key="item.id">
              <td>{{ (page - 1) * limit + idx + 1 }}</td>
              <td><code class="mono-tag">{{ item.code }}</code></td>
              <td><strong>{{ item.name_th }}</strong></td>
              <td>{{ item.name_en }}</td>
              <td>
                <span
                  class="badge"
                  :class="item.status === 'active' ? 'badge-green' : item.status === 'inactive' ? 'badge-red' : ''"
                >
                  {{ item.status ?? '-' }}
                </span>
              </td>
              <td>
                <div class="action-btns">
                  <button class="btn btn-secondary btn-sm" @click="openEdit(item)">✏️ แก้ไข</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label">ทั้งหมด {{ total }} รายการ</span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="changePage(page - 1)">‹</button>
          <button
            v-for="p in pageNumbers"
            :key="p"
            class="page-btn"
            :class="{ active: p === page }"
            @click="changePage(p)"
          >{{ p }}</button>
          <button class="page-btn" :disabled="page >= totalPages" @click="changePage(page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- Create / Edit Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <div class="modal-header">
          <h3 class="modal-title">
            {{ editingId ? '✏️ แก้ไขกลุ่มอาการ' : '➕ เพิ่มกลุ่มอาการ' }}
          </h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>

        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">รหัส (Code) *</label>
            <input v-model="form.code" class="form-control" placeholder="เช่น A01, J00" />
          </div>
          <div class="form-group">
            <label class="form-label">ชื่อภาษาไทย *</label>
            <input v-model="form.name_th" class="form-control" placeholder="ชื่อกลุ่มอาการภาษาไทย" />
          </div>
          <div class="form-group">
            <label class="form-label">ชื่อภาษาอังกฤษ</label>
            <input v-model="form.name_en" class="form-control" placeholder="Symptom group name in English" />
          </div>
          <div class="form-group">
            <label class="form-label">คำอธิบาย</label>
            <textarea
              v-model="form.description"
              class="form-control"
              rows="3"
              placeholder="รายละเอียดเพิ่มเติม"
            ></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">สถานะ</label>
            <label class="checkbox-label">
              <input
                type="checkbox"
                :checked="form.status === 'active'"
                @change="form.status = ($event.target as HTMLInputElement).checked ? 'active' : 'inactive'"
              />
              <span>Active</span>
            </label>
          </div>
          <div v-if="formError" class="alert alert-error">{{ formError }}</div>
        </div>

        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">ยกเลิก</button>
          <button class="btn btn-primary" @click="save" :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            {{ saving ? 'กำลังบันทึก...' : 'บันทึก' }}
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

interface SymptomGroup {
  id: number
  code: string
  name: string
  name_th: string
  name_en: string
  description: string | null
  status: string | null
}

interface SymptomGroupForm {
  code: string
  name_th: string
  name_en: string
  description: string
  status: string
}

const items = ref<SymptomGroup[]>([])
const loading = ref(true)
const page = ref(1)
const limit = 20
const total = ref(0)
const totalPages = ref(1)
const search = ref('')

const showModal = ref(false)
const editingId = ref<number | null>(null)
const saving = ref(false)
const formError = ref('')

const form = ref<SymptomGroupForm>({
  code: '',
  name_th: '',
  name_en: '',
  description: '',
  status: 'active',
})

const pageNumbers = computed(() => {
  const pages: number[] = []
  for (let i = Math.max(1, page.value - 2); i <= Math.min(totalPages.value, page.value + 2); i++)
    pages.push(i)
  return pages
})

async function load() {
  loading.value = true
  try {
    const res = await api.get(`${config.api_route}/symtom-groups`, {
      params: { page: page.value, limit, search: search.value || undefined },
    })
    const d = res.data.data
    items.value = d.items
    total.value = d.total
    totalPages.value = d.total_pages
  } finally {
    loading.value = false
  }
}

let debounceTimer: ReturnType<typeof setTimeout>
function debouncedLoad() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    page.value = 1
    load()
  }, 400)
}

function changePage(p: number) {
  page.value = p
  load()
}

function openCreate() {
  editingId.value = null
  form.value = { code: '', name_th: '', name_en: '', description: '', status: 'active' }
  formError.value = ''
  showModal.value = true
}

function openEdit(item: SymptomGroup) {
  editingId.value = item.id
  form.value = {
    code: item.code,
    name_th: item.name_th,
    name_en: item.name_en,
    description: item.description ?? '',
    status: item.status ?? 'active',
  }
  formError.value = ''
  showModal.value = true
}

function closeModal() {
  showModal.value = false
}

async function save() {
  formError.value = ''
  if (!form.value.code.trim()) { formError.value = 'กรุณากรอกรหัส'; return }
  if (!form.value.name_th.trim()) { formError.value = 'กรุณากรอกชื่อภาษาไทย'; return }

  saving.value = true
  try {
    if (editingId.value)
      await api.put(`${config.api_route}/symtom-groups/${editingId.value}`, form.value)
    else
      await api.post(`${config.api_route}/symtom-groups`, form.value)
    closeModal()
    load()
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? 'บันทึกไม่สำเร็จ'
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.checkbox-label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  font-size: .9rem;
  color: var(--text);
}

.checkbox-label input[type="checkbox"] {
  width: 16px;
  height: 16px;
  cursor: pointer;
  accent-color: var(--blue-600, #2563eb);
}
</style>
