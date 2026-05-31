<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">
          <span class="label-en">Choose Company</span>
          <span class="label-th">เลือกบริษัท</span>
        </h1>
        <p class="page-subtitle">
          <span class="label-th">เลือกบริษัทที่ต้องการดูข้อมูล</span>
        </p>
      </div>
    </div>

    <div class="card choose-card">
      <div class="form-group">
        <label class="form-label">
          <span class="label-en">Company</span>
          <span class="label-th">บริษัท</span>
        </label>

        <div class="autocomplete-wrap" ref="acWrap">
          <div class="ac-input-row">
            <input
              v-model="query"
              class="form-control"
              placeholder="พิมพ์เพื่อค้นหาบริษัท..."
              autocomplete="off"
              @input="onInput"
              @keydown.down.prevent="move(1)"
              @keydown.up.prevent="move(-1)"
              @keydown.enter.prevent="confirm"
              @keydown.escape="open = false"
              @focus="open = filtered.length > 0"
            />
            <button v-if="selected" type="button" class="ac-clear-btn" @click="clear">✕</button>
          </div>

          <ul v-if="open && filtered.length" class="ac-dropdown">
            <li
              v-for="(c, i) in filtered"
              :key="c.code"
              class="ac-item"
              :class="{ 'ac-item--active': i === navIndex }"
              @mousedown.prevent="pick(c)"
            >
              <span class="ac-code">{{ c.code }}</span>
              <span class="ac-name">{{ c.company_name }}</span>
            </li>
          </ul>
          <div v-else-if="open && query && !filtered.length" class="ac-status">ไม่พบบริษัท</div>
        </div>

        <!-- Selected badge -->
        <div v-if="selected" class="selected-badge">
          ✅ <strong>{{ selected.company_name }}</strong>
          <span class="selected-code">{{ selected.code }}</span>
        </div>
      </div>

      <div v-if="saved" class="alert-success">
        บันทึกเรียบร้อย — {{ auth.companyName }} ({{ auth.companyCode }})
      </div>

      <div class="action-row">
        <button
          class="btn btn-primary"
          :disabled="!selected"
          @click="save"
        >
          <span style="color:white">✔ Confirm / ยืนยัน</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import api from '@/services/api'
import config from '../assets/config.json'
import { useAuthStore } from '@/stores/auth'

interface Company { code: string; company_name: string }

const auth      = useAuthStore()
const companies = ref<Company[]>([])
const query     = ref('')
const open      = ref(false)
const navIndex  = ref(-1)
const selected  = ref<Company | null>(null)
const saved     = ref(false)
const acWrap    = ref<HTMLElement | null>(null)

async function loadCompanies() {
  try {
    const res = await api.get(`${config.api_route}/company/list`)
    companies.value = res.data.data ?? []
  } catch {}
}

const filtered = computed(() => {
  const q = query.value.toLowerCase().trim()
  if (!q) return companies.value
  return companies.value.filter(
    c => c.code.toLowerCase().includes(q) || c.company_name.toLowerCase().includes(q)
  )
})

function onInput() {
  navIndex.value = -1
  selected.value = null
  saved.value    = false
  open.value     = true
}

function move(dir: 1 | -1) {
  if (!filtered.value.length) return
  navIndex.value = Math.max(0, Math.min(filtered.value.length - 1, navIndex.value + dir))
}

function confirm() {
  if (navIndex.value >= 0 && filtered.value[navIndex.value]) {
    pick(filtered.value[navIndex.value])
  }
}

function pick(c: Company) {
  selected.value = c
  query.value    = `${c.code} — ${c.company_name}`
  open.value     = false
  navIndex.value = -1
}

function clear() {
  selected.value = null
  query.value    = ''
  open.value     = false
  saved.value    = false
}

function save() {
  if (!selected.value) return
  auth.setCompany(selected.value.code, selected.value.company_name)
  saved.value = true
}

function onClickOutside(e: MouseEvent) {
  if (acWrap.value && !acWrap.value.contains(e.target as Node)) {
    open.value = false
  }
}

onMounted(() => {
  loadCompanies()
  document.addEventListener('mousedown', onClickOutside)
  // Pre-fill if already set in store
  if (auth.companyCode) {
    query.value = `${auth.companyCode} — ${auth.companyName}`
  }
})
onBeforeUnmount(() => document.removeEventListener('mousedown', onClickOutside))
</script>

<style scoped>
.choose-card {
  max-width: 520px;
  padding: 32px;
}

.form-group { margin-bottom: 20px; }

.form-label {
  display: flex;
  gap: 6px;
  align-items: baseline;
  margin-bottom: 6px;
}
.label-en { font-weight: 600; color: var(--text-primary); font-size: .85rem; }
.label-th { font-size: .75rem; color: var(--text-muted); }

/* Autocomplete */
.autocomplete-wrap { position: relative; }
.ac-input-row { position: relative; display: flex; align-items: center; }
.ac-input-row .form-control { padding-right: 32px; }

.ac-clear-btn {
  position: absolute; right: 10px;
  background: none; border: none; cursor: pointer;
  color: var(--text-muted); font-size: .8rem; padding: 2px 4px;
}
.ac-clear-btn:hover { color: var(--text-primary); }

.ac-dropdown {
  position: absolute; top: calc(100% + 4px); left: 0; right: 0;
  background: #fff; border: 1px solid var(--border);
  border-radius: var(--radius-md); box-shadow: var(--shadow-md);
  list-style: none; padding: 4px 0; margin: 0; z-index: 100;
  max-height: 240px; overflow-y: auto;
}
.ac-item {
  display: flex; align-items: center; gap: 10px;
  padding: 9px 14px; cursor: pointer; transition: background .12s;
}
.ac-item:hover,
.ac-item--active { background: var(--blue-50); }
.ac-code {
  font-family: var(--font-mono); font-size: .75rem;
  color: var(--blue-700); background: var(--blue-100);
  padding: 2px 7px; border-radius: 4px; white-space: nowrap; flex-shrink: 0;
}
.ac-name { font-size: .875rem; color: var(--text-primary); }
.ac-status { padding: 10px 14px; font-size: .8rem; color: var(--text-muted); text-align: center; }

.selected-badge {
  margin-top: 8px;
  display: inline-flex; align-items: center; gap: 8px;
  font-size: .82rem; font-weight: 600; color: #15803d;
  background: #f0fdf4; border: 1px solid #bbf7d0;
  border-radius: var(--radius-sm); padding: 5px 12px;
}
.selected-code {
  font-family: var(--font-mono); font-size: .75rem;
  color: var(--text-muted); font-weight: 400;
}

.alert-success {
  margin-bottom: 16px; padding: 10px 14px;
  background: #f0fdf4; border: 1px solid #bbf7d0;
  border-radius: var(--radius-sm); font-size: .85rem;
  color: #15803d; font-weight: 500;
}

.action-row {
  display: flex; justify-content: flex-end;
}
</style>
