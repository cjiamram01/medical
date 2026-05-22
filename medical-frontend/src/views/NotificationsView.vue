<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">Stock In</h1>
        <p class="page-subtitle">Record drug stock-in notifications</p>
      </div>
      <button class="btn btn-primary" @click="showModal = true">📦 Add Stock In</button>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Drug Code</th><th>Drug Name</th><th>Lot Number</th><th>Qty Added</th><th>New Stock</th><th>Unit</th><th>Date</th></tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="7" class="empty-state"><p>Loading...</p></td></tr>
            <tr v-else-if="items.length === 0"><td colspan="7"><div class="empty-state"><div class="empty-icon">📦</div><p>No stock-in records</p></div></td></tr>
            <tr v-for="n in items" :key="String(n.drug_code) + n.lot_number + n.created_date">
              <td><code class="mono-tag">{{ n.drug_code }}</code></td>
              <td><strong>{{ n.drug_name || '—' }}</strong></td>
              <td><span class="badge badge-gray">{{ n.lot_number }}</span></td>
              <td><span class="badge badge-green">+{{ n.qty }}</span></td>
              <td><strong>{{ n.stock }}</strong></td>
              <td>{{ n.unit || '—' }}</td>
              <td>{{ formatDate(n.created_date) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Stock In Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal" style="max-width:440px">
        <div class="modal-header">
          <h3 class="modal-title">📦 Stock In</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Drug Code *</label>
            <input v-model="form.drug_code" class="form-control" placeholder="DRG-XXXXXXXX" />
          </div>
          <div class="form-group">
            <label class="form-label">Lot Number *</label>
            <input v-model="form.lot_number" class="form-control" placeholder="LOT-2024-001" />
          </div>
          <div class="form-group">
            <label class="form-label">Quantity to Add *</label>
            <input v-model.number="form.qty" type="number" min="1" class="form-control" placeholder="0" />
          </div>
          <div v-if="successMsg" class="alert alert-success">{{ successMsg }}</div>
          <div v-if="formError"  class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">Cancel</button>
          <button class="btn btn-primary" @click="saveStockIn" :disabled="saving">
            <span v-if="saving" class="spinner"></span>{{ saving ? 'Saving...' : 'Confirm Stock In' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import type { Notification, NotificationInput } from '@/types'
import config from "../assets/config.json"

const items      = ref<Notification[]>([])
const loading    = ref(true)
const saving     = ref(false)
const showModal  = ref(false)
const formError  = ref('')
const successMsg = ref('')
const form       = ref<NotificationInput>({ drug_code: '', lot_number: '', qty: 1 })

function formatDate(d: string) { return new Date(d).toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }

async function load() {
  loading.value = true
  try { const res = await api.get(`${config.api_route}/notifications`); items.value = res.data.data }
  finally { loading.value = false }
}

function closeModal() { showModal.value = false; successMsg.value = ''; formError.value = '' }

async function saveStockIn() {
  formError.value = ''; successMsg.value = ''
  if (!form.value.drug_code || !form.value.lot_number || !form.value.qty) {
    formError.value = 'All fields are required'; return
  }
  saving.value = true
  try {
    const res = await api.post('/notifications', form.value)
    successMsg.value = `✅ Stock updated. New stock: ${res.data.data.new_stock}`
    form.value = { drug_code: '', lot_number: '', qty: 1 }
    load()
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? 'Failed to add stock'
  } finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.mono-tag { font-family: var(--font-mono); font-size: .78rem; background: var(--blue-50); padding: 2px 6px; border-radius: 4px; color: var(--blue-700); }
</style>
