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
        <template v-for="item in navItems" :key="'group' in item ? item.group : item.to">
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
          <div class="topbar-date">{{ today }}</div>
        </div>
      </header>

      <main class="main-content">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
// import config from "../assets/config.json"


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
      { to: '/reports/opd-crosstab', icon: '📊', label: 'OPD Crosstab',    labelTh: 'รายงานสรุป OPD' },
    ],
  },
]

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

.main-content { padding: 28px 32px; flex: 1; }

/* ── Fade transition ─────────────────────────────────────────────────────────── */
.fade-enter-active, .fade-leave-active { transition: opacity .2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
