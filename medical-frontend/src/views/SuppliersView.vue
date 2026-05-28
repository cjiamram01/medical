<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">Suppliers</h1>
        <p class="page-subtitle">Manage drug suppliers</p>
      </div>
      <button class="btn btn-primary" @click="openCreate">➕ Add Supplier</button>
    </div>

    <div class="search-bar">
      <div class="search-input-wrap">
        <span class="search-icon">🔍</span>
        <input v-model="search" class="form-control" placeholder="Search suppliers..." @input="debouncedLoad" />
      </div>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">รหัส</span></th>
              <th><span class="label-th">ชื่อบริษัท</span></th>
              <th><span class="label-th">จังหวัด</span></th>
              <th><span class="label-th">โทรศัพท์</span></th>
              <th><span class="label-th">อีเมล</span></th>
              <th><span class="label-th">จัดการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="7" class="empty-state"><p>Loading...</p></td></tr>
            <tr v-else-if="items.length === 0"><td colspan="7"><div class="empty-state"><div class="empty-icon">🚚</div><p>No suppliers found</p></div></td></tr>
            <tr v-for="(s, i) in items" :key="s.id">
              <td><span class="row-index">{{ (page - 1) * 15 + i + 1 }}</span></td>
              <td><code class="mono-tag">{{ s.code }}</code></td>
              <td><strong>{{ s.supplier_name }}</strong><div style="font-size:.75rem;color:var(--text-muted)">{{ s.district }}</div></td>
              <td>{{ s.province || '—' }}</td>
              <td>{{ s.tel_no   || '—' }}</td>
              <td>{{ s.email    || '—' }}</td>
              <td>
                <div class="action-btns">
                  <button class="btn btn-secondary btn-sm" @click="openEdit(s)">✏️</button>
                  <button class="btn btn-danger btn-sm"    @click="confirmDelete(s)">🗑️</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label">{{ total }} suppliers</span>
        <div class="pagination">
          <button class="page-btn" :disabled="page <= 1" @click="changePage(page-1)">‹</button>
          <button v-for="p in pageNumbers" :key="p" class="page-btn" :class="{ active: p === page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="page >= totalPages" @click="changePage(page+1)">›</button>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <div class="modal-header">
          <h3 class="modal-title">{{ editingId ? '✏️ Edit Supplier' : '➕ New Supplier' }}</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Supplier Name *</label>
            <input v-model="form.supplier_name" class="form-control" placeholder="Company name" />
          </div>
          <div class="form-group">
            <label class="form-label">Address</label>
            <input v-model="form.address" class="form-control" placeholder="Address" />
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">District</label>
              <input v-model="form.district" class="form-control" placeholder="District" />
            </div>
            <div class="form-group">
              <label class="form-label">Province</label>
              <input v-model="form.province" class="form-control" placeholder="Province" />
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Tel No</label>
              <input v-model="form.tel_no" class="form-control" placeholder="02-xxx-xxxx" />
            </div>
            <div class="form-group">
              <label class="form-label">Email</label>
              <input v-model="form.email" type="email" class="form-control" placeholder="email@example.com" />
            </div>
          </div>
          <div v-if="formError" class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">Cancel</button>
          <button class="btn btn-primary" @click="saveSupplier" :disabled="saving">
            <span v-if="saving" class="spinner"></span>{{ saving ? 'Saving...' : 'Save' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Delete confirm -->
    <div v-if="deleteTarget" class="modal-overlay" @click.self="deleteTarget = null">
      <div class="modal" style="max-width:400px">
        <div class="modal-header">
          <h3 class="modal-title">🗑️ Delete Supplier</h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="deleteTarget = null">✕</button>
        </div>
        <div class="modal-body"><p>Delete <strong>{{ deleteTarget.supplier_name }}</strong>?</p></div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="deleteTarget = null">Cancel</button>
          <button class="btn btn-danger" @click="doDelete" :disabled="saving">Delete</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import type { Supplier, SupplierInput } from '@/types'
import config from "../assets/config.json"

const items = ref<Supplier[]>([]); const loading = ref(true); const saving = ref(false)
const search = ref(''); const page = ref(1); const total = ref(0); const totalPages = ref(1)
const showModal = ref(false); const editingId = ref<number|null>(null)
const deleteTarget = ref<Supplier|null>(null); const formError = ref('')
const form = ref<SupplierInput>({ supplier_name: '' })

const pageNumbers = computed(() => { const p=[]; for(let i=Math.max(1,page.value-2);i<=Math.min(totalPages.value,page.value+2);i++) p.push(i); return p })

let timer: ReturnType<typeof setTimeout>
function debouncedLoad() { clearTimeout(timer); page.value=1; timer=setTimeout(load,400) }

async function load() {
  loading.value=true
  try { const res=await api.get(`${config.api_route}/suppliers`,{params:{page:page.value,limit:15,search:search.value}}); const d=res.data.data; items.value=d.items;total.value=d.total;totalPages.value=d.total_pages }
  finally { loading.value=false }
}
function changePage(p:number){page.value=p;load()}
function openCreate(){editingId.value=null;form.value={supplier_name:''};formError.value='';showModal.value=true}
function openEdit(s:Supplier){editingId.value=s.id;form.value={supplier_name:s.supplier_name,address:s.address??'',district:s.district??'',province:s.province??'',tel_no:s.tel_no??'',email:s.email??''};formError.value='';showModal.value=true}
function closeModal(){showModal.value=false}
async function saveSupplier(){
  formError.value=''
  if(!form.value.supplier_name){formError.value='Supplier name is required';return}
  saving.value=true
  try{ if(editingId.value) await api.put(`${config.api_route}/suppliers/${editingId.value}`,form.value); else await api.post(`${config.api_route}/suppliers`,form.value); closeModal();load() }
  catch(e:any){formError.value=e.response?.data?.message??'Save failed'}
  finally{saving.value=false}
}
function confirmDelete(s:Supplier){deleteTarget.value=s}
async function doDelete(){if(!deleteTarget.value)return;saving.value=true;try{await api.delete(`${config.api_route}/suppliers/${deleteTarget.value.id}`);deleteTarget.value=null;load()}finally{saving.value=false}}
onMounted(load)
</script>

<style scoped>
.row-index{font-size:.75rem;color:var(--text-muted);font-weight:600}
.mono-tag{font-family:var(--font-mono);font-size:.78rem;background:var(--blue-50);padding:2px 6px;border-radius:4px;color:var(--blue-700)}
.action-btns{display:flex;gap:6px}
.table-footer{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-top:1px solid var(--border)}
.total-label{font-size:.8rem;color:var(--text-muted)}
.label-th { font-size: .75rem; font-weight: 700; color: var(--text-primary); display: block; }
</style>
