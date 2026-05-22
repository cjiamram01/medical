<template>
  <div class="layout">
    <!-- Sidebar -->
    <aside class="sidebar" :class="{ collapsed: sidebarCollapsed }">
      <div class="sidebar-header">
        <div class="sidebar-logo">
          <div class="logo-box">🏥</div>
          <transition name="fade">
            <span v-if="!sidebarCollapsed" class="logo-text">MedSystem</span>
          </transition>
        </div>
        <button class="collapse-btn" @click="sidebarCollapsed = !sidebarCollapsed">
          {{ sidebarCollapsed ? '▶' : '◀' }}
        </button>
      </div>

      <nav class="sidebar-nav">
        <router-link
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          class="nav-item"
          :title="sidebarCollapsed ? item.label : ''"
        >
          <span class="nav-icon">{{ item.icon }}</span>
          <transition name="fade">
            <span v-if="!sidebarCollapsed" class="nav-label">{{ item.label }}</span>
          </transition>
        </router-link>
      </nav>

      <div class="sidebar-footer">
        <div class="user-info" v-if="!sidebarCollapsed">
          <div class="user-avatar">{{ auth.user?.staff_name?.charAt(0).toUpperCase() }}</div>
          <div>
            <div class="user-name">{{ auth.user?.user_name }}</div>
            <div class="user-role">{{ auth.user?.staff_name }}</div>
          </div>
        </div>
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

const sidebarCollapsed = ref(false)

const navItems = [
  { to: '/',             icon: '📊', label: 'Dashboard' },
  { to: '/patients',     icon: '👥', label: 'Patients' },
  { to: '/drugs',        icon: '💊', label: 'Drugs' },
  { to: '/opd',          icon: '🏨', label: 'OPD Visits' },
  { to: '/suppliers',    icon: '🚚', label: 'Suppliers' },
  { to: '/notifications',icon: '📦', label: 'Stock In' },
]

const currentPageTitle = computed(() => {
  const item = navItems.find(n => n.to === route.path)
  return item?.label ?? 'Dashboard'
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
  font-size: 1.1rem;
  font-weight: 800;
  color: #fff;
  white-space: nowrap;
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
.nav-label { white-space: nowrap; }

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
