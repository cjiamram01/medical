<template>
  <div class="login-page">
    <!-- Animated background blobs -->
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    <div class="blob blob-3"></div>

    <div class="login-card">
      <!-- Logo -->
      <div class="login-logo">
        <div class="logo-icon">🏥</div>
        <div>
          <h1 class="login-brand">MedSystem</h1>
          <p class="login-tagline">Medical Management Platform</p>
        </div>
      </div>

      <h2 class="login-title">Welcome back</h2>
      <p class="login-subtitle">Sign in to your account to continue</p>

      <div v-if="error" class="alert alert-error" style="margin-bottom:16px">{{ error }}</div>

      <form @submit.prevent="handleLogin" class="login-form">
        <div class="form-group">
          <label class="form-label">Username</label>
          <div class="input-icon-wrap">
            <span class="input-icon">👤</span>
            <input
              v-model="form.username"
              type="text"
              class="form-control"
              placeholder="Enter username"
              autocomplete="username"
              required
            />
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-icon-wrap">
            <span class="input-icon">🔒</span>
            <input
              v-model="form.password"
              :type="showPwd ? 'text' : 'password'"
              class="form-control"
              placeholder="Enter password"
              autocomplete="current-password"
              required
            />
            <button type="button" class="pwd-toggle" @click="showPwd = !showPwd">
              {{ showPwd ? '🙈' : '👁️' }}
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary login-btn" :disabled="loading">
          <span v-if="loading" class="spinner"></span>
          <span>{{ loading ? 'Signing in...' : 'Sign In' }}</span>
        </button>
      </form>

      <p class="login-hint">Demo: <code>admin</code> / <code>admin123</code></p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
//import config from "../assets/config.json"

const router = useRouter()
const auth   = useAuthStore()

const form    = reactive({ username: '', password: '' })
const loading = ref(false)
const error   = ref('')
const showPwd = ref(false)

async function handleLogin() {
  loading.value = true
  error.value   = ''
  const ok = await auth.login(form.username, form.password)
  if (ok) {
    router.push('/')
  } else {
    error.value = 'Invalid username or password'
  }
  loading.value = false
}
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  background: var(--grad-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  position: relative;
  overflow: hidden;
}

/* Animated background blobs */
.blob {
  position: absolute;
  border-radius: 50%;
  filter: blur(80px);
  opacity: .25;
  animation: blobFloat 8s ease-in-out infinite alternate;
}
.blob-1 { width: 500px; height: 500px; background: #60a5fa; top: -100px; left: -100px; animation-delay: 0s; }
.blob-2 { width: 400px; height: 400px; background: #a78bfa; bottom: -80px; right: -80px; animation-delay: -3s; }
.blob-3 { width: 300px; height: 300px; background: #34d399; top: 50%; left: 50%; transform: translate(-50%,-50%); animation-delay: -6s; }

@keyframes blobFloat {
  0%   { transform: translate(0,0) scale(1); }
  100% { transform: translate(30px, 20px) scale(1.08); }
}
.blob-3 { animation: blobFloat3 8s ease-in-out infinite alternate; }
@keyframes blobFloat3 {
  0%   { transform: translate(-50%,-50%) scale(1); }
  100% { transform: translate(calc(-50% + 20px), calc(-50% + 30px)) scale(1.05); }
}

.login-card {
  background: rgba(255,255,255,.97);
  backdrop-filter: blur(20px);
  border-radius: 28px;
  padding: 44px 40px;
  width: 100%;
  max-width: 420px;
  box-shadow: 0 24px 64px rgba(15,31,92,.35);
  position: relative;
  z-index: 1;
  animation: slideUp .4s cubic-bezier(.34,1.56,.64,1);
}

.login-logo {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 32px;
}

.logo-icon {
  width: 52px; height: 52px;
  background: var(--grad-btn);
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.5rem;
  box-shadow: 0 4px 16px rgba(37,99,235,.4);
}

.login-brand {
  font-size: 1.4rem;
  font-weight: 800;
  color: var(--blue-900);
  line-height: 1;
}

.login-tagline {
  font-size: .75rem;
  color: var(--text-muted);
  margin-top: 2px;
}

.login-title {
  font-size: 1.6rem;
  font-weight: 800;
  color: var(--blue-950);
}

.login-subtitle {
  font-size: .875rem;
  color: var(--text-muted);
  margin-bottom: 28px;
  margin-top: 4px;
}

.login-form { display: flex; flex-direction: column; gap: 18px; }

.input-icon-wrap { position: relative; }
.input-icon {
  position: absolute;
  left: 12px; top: 50%;
  transform: translateY(-50%);
  font-size: .9rem;
  pointer-events: none;
}
.input-icon-wrap .form-control { padding-left: 38px; padding-right: 38px; }

.pwd-toggle {
  position: absolute;
  right: 10px; top: 50%;
  transform: translateY(-50%);
  background: none; border: none;
  cursor: pointer; font-size: .9rem;
  padding: 4px;
  line-height: 1;
}

.login-btn {
  width: 100%;
  justify-content: center;
  padding: 13px;
  font-size: 1rem;
  border-radius: var(--radius-md);
  margin-top: 4px;
}

.login-hint {
  text-align: center;
  font-size: .78rem;
  color: var(--text-muted);
  margin-top: 20px;
}
.login-hint code {
  font-family: var(--font-mono);
  background: var(--blue-50);
  padding: 2px 6px;
  border-radius: 4px;
  color: var(--blue-700);
}
</style>
