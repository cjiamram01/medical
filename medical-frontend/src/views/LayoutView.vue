<template>
  <div class="layout">
    <!-- Sidebar -->
    <aside class="sidebar" :class="{ collapsed: sidebarCollapsed }">
      <div class="sidebar-header">
        <div class="sidebar-logo">
          <div class="logo-box">🏥</div>
          <transition name="fade">
            <span v-if="!sidebarCollapsed" class="logo-text">
              <span class="logo-main">MEDICAL</span>
              <span class="logo-sub">SERVICE</span>
            </span>
          </transition>
        </div>
        <button class="collapse-btn" @click="sidebarCollapsed = !sidebarCollapsed">
          {{ sidebarCollapsed ? '▶' : '◀' }}
        </button>
      </div>

      <nav class="sidebar-nav">
        <template v-for="item in filteredNavItems" :key="'group' in item ? item.group : item.to">
          <!-- Group -->
          <template v-if="'group' in item">
            <button
              class="nav-item nav-group-btn"
              @click="toggleGroup(item.group)"
              :title="sidebarCollapsed ? item.labelTh : ''"
            >
              <span class="nav-icon">{{ item.icon }}</span>
              <transition name="fade">
                <span v-if="!sidebarCollapsed" class="nav-label">
                  <span class="nav-label-th">{{ item.labelTh }}</span>
                </span>
              </transition>
              <transition name="fade">
                <span v-if="!sidebarCollapsed" class="nav-chevron">{{ expandedGroups.has(item.group) ? '▾' : '▸' }}</span>
              </transition>
            </button>
            <div v-if="expandedGroups.has(item.group)" class="nav-children">
              <router-link
                v-for="child in item.children"
                :key="child.to"
                :to="child.to"
                class="nav-item nav-child"
                :title="sidebarCollapsed ? child.labelTh : ''"
              >
                <span class="nav-icon">{{ child.icon }}</span>
                <transition name="fade">
                  <span v-if="!sidebarCollapsed" class="nav-label">
                    <span class="nav-label-th">{{ child.labelTh }}</span>
                  </span>
                </transition>
              </router-link>
            </div>
          </template>
          <!-- Flat item -->
          <router-link
            v-else
            :to="item.to"
            class="nav-item"
            :title="sidebarCollapsed ? item.labelTh : ''"
          >
            <span class="nav-icon">{{ item.icon }}</span>
            <transition name="fade">
              <span v-if="!sidebarCollapsed" class="nav-label">
                <span class="nav-label-th">{{ item.labelTh }}</span>
              </span>
            </transition>
          </router-link>
        </template>
      </nav>

      <div class="sidebar-footer">
        <div class="user-info" v-if="!sidebarCollapsed">
          <div class="user-avatar">{{ auth.user?.staff_name?.charAt(0).toUpperCase() }}</div>
          <div>
            <div class="user-name">{{ auth.user?.user_name }}</div>
            <div class="user-role">{{ auth.user?.staff_name }}</div>
          </div>
        </div>
        <router-link to="/profile" class="btn btn-secondary btn-sm" :title="sidebarCollapsed ? 'My Profile' : ''">
          <span>👤</span>
          <transition name="fade">
            <span v-if="!sidebarCollapsed">โปรไฟล์</span>
          </transition>
        </router-link>
        <button class="btn btn-danger btn-sm" @click="handleLogout" :title="sidebarCollapsed ? 'Logout' : ''">
          <span>🚪</span>
          <transition name="fade">
            <span v-if="!sidebarCollapsed">Logout</span>
          </transition>
        </button>
      </div>
    </aside>

    <!-- Main content -->
    <div class="main-wrap">
      <!-- Top bar -->
      <header class="topbar">
        <div class="topbar-left">
          <h2 class="current-page">{{ currentPageTitle }}</h2>
          <p class="breadcrumb">Medical System / {{ currentPageTitle }}</p>
        </div>
        <div class="topbar-right">
          <button class="company-btn" @click="openCompanyModal">
            <span class="company-btn-icon">🏢</span>
            <span v-if="auth.companyName" class="company-btn-name">{{ auth.companyName }}</span>
            <span v-else class="company-btn-placeholder">เลือกบริษัท</span>
          </button>
          <div class="topbar-date">{{ today }}</div>
        </div>
      </header>

      <!-- Company Popup Modal -->
      <div v-if="companyModal" class="modal-overlay" @click.self="companyModal = false">
        <div class="modal company-modal">
          <div class="modal-header">
            <h3 class="modal-title">🏢 เลือกบริษัท</h3>
            <button class="btn btn-secondary btn-sm btn-icon" @click="companyModal = false">✕</button>
          </div>
          <div class="modal-body ct-modal-body">
            <!-- Search bar -->
            <div class="ct-search-bar">
              <span class="ct-search-icon">🔍</span>
              <input
                v-model="companyQuery"
                class="ct-search-input"
                placeholder="ค้นหารหัสหรือชื่อบริษัท..."
                autocomplete="off"
              />
              <button v-if="companyQuery" type="button" class="ct-search-clear" @click="companyQuery = ''">✕</button>
            </div>

            <!-- Company table -->
            <div class="ct-table-wrap">
              <table class="ct-table">
                <thead>
                  <tr>
                    <th style="width:32px"></th>
                    <th>Code</th>
                    <th>Company Name / ชื่อบริษัท</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="c in companyFiltered"
                    :key="c.code"
                    class="ct-row"
                    :class="{ 'ct-row--selected': companySelected?.code === c.code }"
                    @click="companyPick(c)"
                  >
                    <td class="ct-check">
                      <span v-if="companySelected?.code === c.code">✔</span>
                    </td>
                    <td><code class="ct-code">{{ c.code }}</code></td>
                    <td class="ct-name">{{ c.company_name }}</td>
                  </tr>
                  <tr v-if="!companyFiltered.length">
                    <td colspan="3" class="ct-empty">ไม่พบบริษัท</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Selected indicator -->
            <div v-if="companySelected" class="ct-selected-bar">
              ✅ เลือกแล้ว: <strong>{{ companySelected.company_name }}</strong>
              <span class="ct-selected-code">{{ companySelected.code }}</span>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" @click="companyModal = false">Cancel</button>
            <button class="btn btn-primary" :disabled="!companySelected" @click="confirmCompany">
              <span style="color:white">✔ ยืนยัน</span>
            </button>
          </div>
        </div>
      </div>

      <main class="main-content">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import config from '../assets/config.json'


const router = useRouter()
const route  = useRoute()
const auth   = useAuthStore()

type NavLeaf  = { to: string; icon: string; label: string; labelTh: string }
type NavGroup = { group: string; icon: string; label: string; labelTh: string; children: NavLeaf[] }
type NavEntry = NavLeaf | NavGroup

const sidebarCollapsed = ref(false)
const expandedGroups   = ref<Set<string>>(new Set(['medical']))

const navItems: NavEntry[] = [
  { to: '/', icon: '📊', label: 'Dashboard', labelTh: 'แดชบอร์ด' },
  {
    group: 'medical', icon: '🏥', label: 'Medical Service', labelTh: 'รักษา/บริการ',
    children: [
      { to: '/patients',      icon: '👥', label: 'Patients',     labelTh: 'ผู้ป่วย' },
      { to: '/opd',           icon: '🏨', label: 'OPD Visits',   labelTh: 'บันทึก OPD' },
      { to: '/stock-in',      icon: '📥', label: 'Stock In',     labelTh: 'รับยาเข้าคลัง' },
      { to: '/notifications', icon: '📦', label: 'Adjust Stock', labelTh: 'ปรับปรุงสต็อก' },
    ],
  },
  {
    group: 'admin', icon: '⚙️', label: 'Administration', labelTh: 'ผู้ดูแลระบบ',
    children: [
      { to: '/users', icon: '👤', label: 'Users', labelTh: 'ผู้ใช้งาน' },
      { to: '/drugs',         icon: '💊', label: 'Drugs',        labelTh: 'คลังยา' },
      { to: '/suppliers',     icon: '🚚', label: 'Suppliers',    labelTh: 'ผู้จัดจำหน่าย' },
      { to: '/departments',   icon: '🏢', label: 'Departments',  labelTh: 'แผนก' },
      { to: '/symptoms',      icon: '🩺', label: 'Symptoms',     labelTh: 'กลุ่มอาการ' },
      { to: '/migrate',       icon: '📤', label: 'Migrate',      labelTh: 'นำเข้าข้อมูล' },
      { to: '/company',       icon: '🏢', label: 'Company',      labelTh: 'ข้อมูลบริษัท' },
    ],
  },
  {
    group: 'reports', icon: '📈', label: 'Reports', labelTh: 'รายงาน',
    children: [
      { to: '/reports/drug-expense', icon: '💊', label: 'Drug Expense', labelTh: 'เบิกจ่ายยา' },
      { to: '/reports/opd',      icon: '🏨', label: 'OPD Report',     labelTh: 'รายงาน OPD' },
      { to: '/reports/stock-in', icon: '📥', label: 'Stock-In Report', labelTh: 'รายงานรับยา' },
      { to: '/reports/adjust',        icon: '📋', label: 'Adjust Report',  labelTh: 'รายงานปรับสต็อก' },
      { to: '/reports/opd-crosstab',        icon: '📊', label: 'OPD Crosstab',        labelTh: 'รายงานสรุป OPD' },
      { to: '/reports/department-crosstab', icon: '🏥', label: 'Dept Crosstab',       labelTh: 'รายงานสรุปแผนก' },
    ],
  },
]

const filteredNavItems = computed(() => {
  if (auth.user?.role === 'admin') return navItems
  return navItems.filter(item =>
    ('to' in item && item.to === '/') || ('group' in item && item.group === 'medical')
  )
})

function toggleGroup(group: string) {
  if (expandedGroups.value.has(group)) expandedGroups.value.delete(group)
  else expandedGroups.value.add(group)
  expandedGroups.value = new Set(expandedGroups.value)
}

const currentPageTitle = computed(() => {
  for (const item of navItems) {
    if ('to' in item && item.to === route.path) return item.label
    if ('children' in item) {
      const child = item.children.find(c => c.to === route.path)
      if (child) return child.label
    }
  }
  return 'Dashboard'
})

const today = computed(() =>
  new Date().toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })
)

// ── Company modal ─────────────────────────────────────────────────────────────
interface Company { code: string; company_name: string }

const companyModal    = ref(false)
const companyQuery    = ref('')
const companySelected = ref<Company | null>(null)
const companyNavIndex = ref(-1)
const companyDropOpen = ref(false)
const companyAcWrap   = ref<HTMLElement | null>(null)
const companies       = ref<Company[]>([])

async function loadCompanies() {
  try {
    const res = await api.get(`${config.api_route}/company/list`)
    companies.value = res.data.data ?? []
  } catch {}
}

const companyFiltered = computed(() => {
  const q = companyQuery.value.toLowerCase().trim()
  if (!q) return companies.value
  return companies.value.filter(
    c => c.code.toLowerCase().includes(q) || c.company_name.toLowerCase().includes(q)
  )
})

function openCompanyModal() {
  companyQuery.value    = auth.companyCode ? `${auth.companyCode} — ${auth.companyName}` : ''
  companySelected.value = auth.companyCode ? { code: auth.companyCode, company_name: auth.companyName } : null
  companyNavIndex.value = -1
  companyDropOpen.value = false
  companyModal.value    = true
}

function companyPick(c: Company) {
  companySelected.value = c
  companyQuery.value    = `${c.code} — ${c.company_name}`
  companyDropOpen.value = false
  companyNavIndex.value = -1
}



function confirmCompany() {
  if (!companySelected.value) return
  auth.setCompany(companySelected.value.code, companySelected.value.company_name)
  companyModal.value = false
}

function onClickOutsideCompany(e: MouseEvent) {
  if (companyAcWrap.value && !companyAcWrap.value.contains(e.target as Node)) {
    companyDropOpen.value = false
  }
}

onMounted(() => {
  loadCompanies()
  document.addEventListener('mousedown', onClickOutsideCompany)
  if (!auth.companyCode) companyModal.value = true
})
onBeforeUnmount(() => document.removeEventListener('mousedown', onClickOutsideCompany))

function handleLogout() {
  auth.logout()
  router.push('/login')
}
</script>

<style scoped>
.layout {
  display: flex;
  min-height: 100vh;
}

/* ── Sidebar ─────────────────────────────────────────────────────────────────── */
.sidebar {
  width: var(--sidebar-w);
  background: var(--grad-sidebar);
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0; left: 0; bottom: 0;
  z-index: 100;
  transition: width .3s cubic-bezier(.4,0,.2,1);
  overflow: hidden;
}

.sidebar.collapsed { width: 72px; }

.sidebar-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 20px 16px 16px;
  border-bottom: 1px solid rgba(255,255,255,.1);
  min-height: 72px;
}

.sidebar-logo { display: flex; align-items: center; gap: 12px; overflow: hidden; }

.logo-box {
  width: 40px; height: 40px;
  background: rgba(255,255,255,.15);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.2rem;
  flex-shrink: 0;
  border: 1px solid rgba(255,255,255,.2);
}

.logo-text {
  display: flex;
  flex-direction: column;
  line-height: 1.1;
  white-space: nowrap;
}
.logo-main {
  font-size: .95rem;
  font-weight: 900;
  color: #fff;
  letter-spacing: .08em;
}
.logo-sub {
  font-size: .7rem;
  font-weight: 500;
  color: rgba(255,255,255,.6);
  letter-spacing: .18em;
}

.collapse-btn {
  background: rgba(255,255,255,.1);
  border: 1px solid rgba(255,255,255,.15);
  color: rgba(255,255,255,.7);
  width: 28px; height: 28px;
  border-radius: 6px;
  cursor: pointer;
  font-size: .7rem;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
  transition: background .2s;
}
.collapse-btn:hover { background: rgba(255,255,255,.2); }

/* ── Nav ─────────────────────────────────────────────────────────────────────── */
.sidebar-nav {
  flex: 1;
  padding: 16px 10px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  overflow-y: auto;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 12px;
  border-radius: var(--radius-sm);
  color: rgba(255,255,255,.7);
  text-decoration: none;
  font-size: .9rem;
  font-weight: 500;
  transition: all .2s;
  white-space: nowrap;
  overflow: hidden;
}

.nav-item:hover {
  background: rgba(255,255,255,.12);
  color: #fff;
}

.nav-item.router-link-active {
  background: rgba(255,255,255,.18);
  color: #fff;
  font-weight: 700;
  box-shadow: inset 3px 0 0 #60a5fa;
}

.nav-icon { font-size: 1.1rem; flex-shrink: 0; width: 22px; text-align: center; }
.nav-label { white-space: nowrap; display: flex; flex-direction: column; gap: 1px; flex: 1; }
.nav-label-en { font-size: .8rem; font-weight: 600; line-height: 1.2; }
.nav-label-th { font-size: .7rem; font-weight: 400; opacity: .75; line-height: 1.2; }

.nav-group-btn {
  width: 100%; background: none; border: none; cursor: pointer; text-align: left;
}
.nav-group-btn .nav-label-th { font-size: .82rem; font-weight: 700; opacity: 1; color: #fff; }
.nav-chevron { font-size: .65rem; color: rgba(255,255,255,.5); flex-shrink: 0; }
.nav-children { display: flex; flex-direction: column; gap: 2px; padding-left: 10px; }
.nav-child { padding: 9px 10px; font-size: .85rem; }
.nav-child.router-link-active { box-shadow: inset 3px 0 0 #60a5fa; }

/* ── Sidebar footer ──────────────────────────────────────────────────────────── */
.sidebar-footer {
  padding: 14px 10px;
  border-top: 1px solid rgba(255,255,255,.1);
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 4px;
  overflow: hidden;
}

.user-avatar {
  width: 34px; height: 34px;
  background: rgba(255,255,255,.2);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-weight: 700;
  color: #fff;
  font-size: .9rem;
  flex-shrink: 0;
}

.user-name { font-size: .85rem; font-weight: 600; color: #fff; white-space: nowrap; }
.user-role { font-size: .72rem; color: rgba(255,255,255,.5); text-transform: capitalize; }

/* ── Main ────────────────────────────────────────────────────────────────────── */
.main-wrap {
  margin-left: var(--sidebar-w);
  flex: 1;
  display: flex;
  flex-direction: column;
  transition: margin-left .3s cubic-bezier(.4,0,.2,1);
  min-width: 0;
}

.sidebar.collapsed ~ .main-wrap { margin-left: 72px; }

.topbar {
  background: #fff;
  border-bottom: 1px solid var(--border);
  padding: 0 32px;
  height: 64px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: sticky;
  top: 0;
  z-index: 50;
  box-shadow: 0 1px 4px rgba(29,78,216,.06);
}

.current-page { font-size: 1.1rem; font-weight: 700; color: var(--blue-900); }
.breadcrumb   { font-size: .75rem; color: var(--text-muted); }
.topbar-date  { font-size: .8rem; color: var(--text-muted); font-weight: 500; }

.company-btn {
  display: flex; align-items: center; gap: 6px;
  background: var(--blue-50); border: 1px solid var(--blue-200);
  border-radius: var(--radius-sm); padding: 6px 12px;
  cursor: pointer; font-size: .82rem; transition: background .15s;
}
.company-btn:hover { background: var(--blue-100); }
.company-btn-icon { font-size: 1rem; }
.company-btn-name { font-weight: 600; color: var(--blue-800); }
.company-btn-placeholder { color: var(--text-muted); }

.company-modal { width: 520px; max-width: 96vw; }

/* ── Company table picker (ct-*) ─────────────────────────────────────────── */
.ct-modal-body { padding: 0 !important; }

.ct-search-bar {
  display: flex; align-items: center; gap: 8px;
  padding: 12px 16px; border-bottom: 1px solid var(--border);
}
.ct-search-icon  { font-size: .9rem; flex-shrink: 0; }
.ct-search-input {
  flex: 1; border: none; outline: none;
  font-size: .875rem; color: var(--text-primary); background: transparent;
}
.ct-search-clear {
  background: none; border: none; cursor: pointer;
  color: var(--text-muted); font-size: .8rem; padding: 2px 5px;
}
.ct-search-clear:hover { color: var(--text-primary); }

.ct-table-wrap { max-height: 320px; overflow-y: auto; }

.ct-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
.ct-table thead th {
  position: sticky; top: 0; background: var(--blue-50);
  padding: 8px 12px; text-align: left; font-size: .78rem;
  font-weight: 700; color: var(--text-muted);
  border-bottom: 1.5px solid var(--blue-200);
}
.ct-row {
  cursor: pointer; transition: background .1s;
  border-bottom: 1px solid var(--blue-50);
}
.ct-row:hover         { background: var(--blue-50); }
.ct-row--selected     { background: #eff6ff; }
.ct-row:last-child    { border-bottom: none; }

.ct-row td { padding: 10px 12px; }
.ct-check  { text-align: center; color: var(--blue-600); font-weight: 700; width: 32px; }
.ct-code   { font-family: var(--font-mono); font-size: .73rem; color: var(--blue-600); background: var(--blue-100); padding: 2px 7px; border-radius: 3px; }
.ct-name   { font-weight: 500; color: var(--text-primary); }

.ct-empty  { text-align: center; padding: 24px; color: var(--text-muted); font-size: .85rem; }

.ct-selected-bar {
  display: flex; align-items: center; gap: 8px;
  padding: 10px 16px; font-size: .82rem; font-weight: 500;
  background: #f0fdf4; border-top: 1px solid #bbf7d0; color: #15803d;
}
.ct-selected-code { font-family: var(--font-mono); font-size: .72rem; color: var(--text-muted); }
.company-selected-badge {
  margin-top: 8px; display: inline-flex; align-items: center; gap: 6px;
  font-size: .82rem; font-weight: 600; color: #15803d;
  background: #f0fdf4; border: 1px solid #bbf7d0;
  border-radius: var(--radius-sm); padding: 5px 12px;
}

/* ── Searchable select (cs-*) ────────────────────────────────────────────── */
.cs-wrap { position: relative; }

.cs-trigger {
  width: 100%; display: flex; align-items: center; gap: 8px;
  padding: 8px 12px; background: #fff;
  border: 1px solid var(--border); border-radius: var(--radius-sm);
  cursor: pointer; font-size: .875rem; text-align: left;
  transition: border-color .15s;
}
.cs-trigger:hover,
.cs-trigger:focus { border-color: var(--blue-400); outline: none; }
.cs-trigger-code  { font-family: var(--font-mono); font-size: .73rem; color: var(--blue-600); background: var(--blue-50); padding: 1px 6px; border-radius: 3px; }
.cs-trigger-name  { flex: 1; color: var(--text-primary); font-weight: 500; }
.cs-trigger-placeholder { flex: 1; color: var(--text-muted); }
.cs-trigger-arrow { font-size: .65rem; color: var(--text-muted); flex-shrink: 0; }

.cs-panel {
  position: absolute; top: calc(100% + 4px); left: 0; right: 0;
  background: #fff; border: 1px solid var(--border);
  border-radius: var(--radius-md); box-shadow: 0 8px 24px rgba(0,0,0,.13);
  z-index: 400; overflow: hidden;
}
.cs-search-wrap {
  display: flex; align-items: center; gap: 6px;
  padding: 8px 10px; border-bottom: 1px solid var(--blue-100);
}
.cs-search-icon  { font-size: .85rem; flex-shrink: 0; }
.cs-search-input {
  flex: 1; border: none; outline: none;
  font-size: .85rem; color: var(--text-primary); background: transparent;
}
.cs-search-clear {
  background: none; border: none; cursor: pointer;
  color: var(--text-muted); font-size: .75rem; padding: 2px 4px;
}
.cs-search-clear:hover { color: var(--text-primary); }

.cs-list { list-style: none; padding: 4px 0; margin: 0; max-height: 220px; overflow-y: auto; }

.cs-item {
  display: flex; align-items: center; gap: 8px;
  padding: 9px 12px; cursor: pointer; transition: background .1s;
  border-bottom: 1px solid var(--blue-50);
}
.cs-item:last-child { border-bottom: none; }
.cs-item:hover,
.cs-item--active   { background: var(--blue-50); }
.cs-item--selected { background: #eff6ff; }

.cs-item-check { width: 14px; font-size: .8rem; color: var(--blue-600); flex-shrink: 0; }
.cs-item-code  { font-family: var(--font-mono); font-size: .72rem; color: var(--blue-600); background: var(--blue-100); padding: 1px 6px; border-radius: 3px; white-space: nowrap; flex-shrink: 0; }
.cs-item-name  { font-size: .875rem; color: var(--text-primary); font-weight: 500; }

.cs-empty { padding: 12px; text-align: center; font-size: .82rem; color: var(--text-muted); }

.company-dropdown {
  position: absolute; top: calc(100% + 4px); left: 0; right: 0;
  background: #fff;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  box-shadow: 0 8px 24px rgba(0,0,0,.12);
  list-style: none; padding: 4px 0; margin: 0;
  z-index: 300; max-height: 260px; overflow-y: auto;
}
.company-dropdown-item {
  display: flex; flex-direction: column; gap: 2px;
  padding: 10px 14px; cursor: pointer;
  transition: background .12s; border-bottom: 1px solid var(--blue-50);
}
.company-dropdown-item:last-child { border-bottom: none; }
.company-dropdown-item:hover,
.company-dropdown-item--active { background: var(--blue-50); }

.company-item-code {
  font-family: var(--font-mono); font-size: .72rem;
  color: var(--blue-600); font-weight: 600;
}
.company-item-name {
  font-size: .875rem; font-weight: 500; color: var(--text-primary);
}
.company-no-result {
  padding: 12px 14px; font-size: .82rem;
  color: var(--text-muted); text-align: center;
}

.main-content { padding: 28px 32px; flex: 1; }

/* ── Fade transition ─────────────────────────────────────────────────────────── */
.fade-enter-active, .fade-leave-active { transition: opacity .2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
