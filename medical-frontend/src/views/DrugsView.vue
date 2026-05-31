<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">
          <span class="label-en">Drugs Inventory</span>
          <span class="label-th">คลังยา</span>
        </h1>
        <p class="page-subtitle">
          <span class="label-th">จัดการข้อมูลยาและสต็อก</span>
        </p>
      </div>
      <button class="btn btn-primary" @click="openCreate">
        ➕ <span class="label-en" style="color: white">Add Drug</span>
      </button>
    </div>

    <div class="search-bar">
      <div class="search-input-wrap">
        <span class="search-icon">🔍</span>
        <input
          v-model="search"
          class="form-control"
          placeholder="Search drugs... / ค้นหายา..."
          @input="debouncedLoad"
        />
      </div>
      <label class="low-stock-toggle">
        <input
          type="checkbox"
          v-model="lowStock"
          @change="
            () => {
              page = 1;
              load();
            }
          "
        />
        ⚠️ <span class="label-en">Low stock only</span
        ><span class="label-th">สต็อกต่ำเท่านั้น</span>
      </label>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><span class="label-th">#</span></th>
              <th><span class="label-th">รหัส</span></th>
              <th><span class="label-th">ชื่อยา</span></th>
              <th><span class="label-th">ประเภท</span></th>
              <th><span class="label-th">หน่วย</span></th>
              <th><span class="label-th">สต็อก</span></th>
              <th><span class="label-th">สต็อกขั้นต่ำ</span></th>
              <th><span class="label-th">ราคาต่อหน่วย</span></th>
              <th><span class="label-th">สถานะ</span></th>
              <th><span class="label-th">จัดการ</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="10" class="empty-state">
                <p>
                  <span class="label-en">Loading...</span
                  ><span class="label-th">กำลังโหลด...</span>
                </p>
              </td>
            </tr>
            <tr v-else-if="items.length === 0">
              <td colspan="10">
                <div class="empty-state">
                  <div class="empty-icon">💊</div>
                  <p>
                    <span class="label-en">No drugs found</span
                    ><span class="label-th">ไม่พบข้อมูลยา</span>
                  </p>
                </div>
              </td>
            </tr>
            <tr v-for="(d, i) in items" :key="d.id">
              <td><span class="row-index">{{ (page - 1) * 10 + i + 1 }}</span></td>
              <td>
                <code class="mono-tag">{{ d.drug_code }}</code>
              </td>
              <td>
                <strong>{{ d.drug_name }}</strong>
              </td>
              <td>

                <span>{{ d.drug_type_name }}</span>
              </td>
              <td>{{ d.unit }}</td>
              <td>
                <strong>{{ d.stock }}</strong>
              </td>
              <td>{{ d.min_stock }}</td>
              <td>{{ d.unit_price }}</td>
              <td>
                <span
                  class="badge"
                  :class="d.stock <= d.min_stock ? 'badge-red' : 'badge-green'"
                >
                  {{ d.stock <= d.min_stock ? "⚠️ Low" : "✅ OK" }}
                </span>
              </td>
              <td>
                <div class="action-btns">
                  <button class="btn btn-secondary btn-sm" @click="openEdit(d)">
                    ✏️
                  </button>
                  <button
                    class="btn btn-danger btn-sm"
                    @click="confirmDelete(d)"
                  >
                    🗑️
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="table-footer" v-if="totalPages > 1">
        <span class="total-label"
          >{{ total }} <span class="label-en">drugs</span
          ><span class="label-th">รายการ</span></span
        >
        <div class="pagination">
          <button
            class="page-btn"
            :disabled="page <= 1"
            @click="changePage(page - 1)"
          >
            ‹
          </button>
          <button
            v-for="p in pageNumbers"
            :key="p"
            class="page-btn"
            :class="{ active: p === page }"
            @click="changePage(p)"
          >
            {{ p }}
          </button>
          <button
            class="page-btn"
            :disabled="page >= totalPages"
            @click="changePage(page + 1)"
          >
            ›
          </button>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <div class="modal-header">
          <h3 class="modal-title">
            {{ editingId ? "✏️" : "➕" }}
            <span class="label-en">{{
              editingId ? "Edit Drug" : "New Drug"
            }}</span>
            <span class="label-th">{{
              editingId ? "แก้ไขยา" : "เพิ่มยาใหม่"
            }}</span>
          </h3>
          <button class="btn btn-secondary btn-sm btn-icon" @click="closeModal">
            ✕
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label"
              ><span class="label-en">Drug Name *</span
              ><span class="label-th">ชื่อยา *</span></label
            >
            <input
              v-model="form.drug_name"
              class="form-control"
              placeholder="Drug name / ชื่อยา"
            />
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"
                ><span class="label-en">Type *</span
                ><span class="label-th">ประเภท *</span></label
              >
              <select v-model="form.drug_type" class="form-control">
                <option value="" disabled>-- Select type --</option>
                <option v-for="dt in drugTypes" :key="dt.id" :value="dt.code">
                  {{ dt.code }} — {{ dt.drug_type }}
                </option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label"
                ><span class="label-en">Unit *</span
                ><span class="label-th">หน่วย *</span></label
              >
              <input
                v-model="form.unit"
                class="form-control"
                placeholder="e.g. box / เช่น กล่อง"
              />
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"
                ><span class="label-en">Stock</span
                ><span class="label-th">สต็อก</span></label
              >
              <input
                v-model.number="form.stock"
                type="number"
                min="0"
                class="form-control"
              />
            </div>
            <div class="form-group">
              <label class="form-label"
                ><span class="label-en">Min Stock</span
                ><span class="label-th">สต็อกขั้นต่ำ</span></label
              >
              <input
                v-model.number="form.min_stock"
                type="number"
                min="0"
                class="form-control"
              />
            </div>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label"
                ><span class="label-en">Shelf Life (Days)</span
                ><span class="label-th">ระยะเวลาหมดอายุ เวชภัณฑ์(วัน)</span></label
              >
              <input
                v-model.number="form.expire_day"
                type="number"
                min="0"
                class="form-control"
              />
            </div>
            <div class="form-group">
              <label class="form-label"
                ><span class="label-en">Unit Price</span
                ><span class="label-th">ราคาต่อหน่วย</span></label
              >
              <input
                v-model.number="form.unit_price"
                type="number"
                min="0"
                step="0.01"
                class="form-control"
              />
            </div>
          </div>

          <div class="form-group">
            <label class="form-label"
              ><span class="label-en">Barcode</span
              ><span class="label-th">บาร์โค้ด</span></label
            >
            <input
              v-model="form.bar_code"
              class="form-control"
              placeholder="Barcode / บาร์โค้ด"
            />
            <div v-if="form.bar_code" class="qr-preview">
              <canvas ref="qrCanvas"></canvas>
              <button
                type="button"
                class="btn btn-secondary btn-sm qr-dl"
                @click="downloadQr"
              >
                ⬇ Download QR
              </button>
            </div>
          </div>
          <div v-if="formError" class="alert alert-error">{{ formError }}</div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeModal">
            <span class="label-en">Cancel</span
            ><span class="label-th">ยกเลิก</span>
          </button>
          <button class="btn btn-primary" @click="saveDrug" :disabled="saving">
            <span v-if="saving" class="spinner"></span>
            <span v-if="saving"
              ><span class="label-en">Saving...</span
              ><span class="label-th">กำลังบันทึก...</span></span
            >
            <span v-else
              ><span class="label-th" style="color: white">บันทึก</span></span
            >
          </button>
        </div>
      </div>
    </div>

    <!-- Delete confirm -->
    <div
      v-if="deleteTarget"
      class="modal-overlay"
      @click.self="deleteTarget = null"
    >
      <div class="modal" style="max-width: 400px">
        <div class="modal-header">
          <h3 class="modal-title">
            🗑️ <span class="label-en">Delete Drug</span
            ><span class="label-th">ลบข้อมูลยา</span>
          </h3>
          <button
            class="btn btn-secondary btn-sm btn-icon"
            @click="deleteTarget = null"
          >
            ✕
          </button>
        </div>
        <div class="modal-body">
          <p>
            <span class="label-en"
              >Delete <strong>{{ deleteTarget.drug_name }}</strong
              >? This cannot be undone.</span
            >
            <span class="label-th"
              >ลบข้อมูล <strong>{{ deleteTarget.drug_name }}</strong
              >? การกระทำนี้ไม่สามารถเลิกทำได้</span
            >
          </p>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="deleteTarget = null">
            <span class="label-en">Cancel</span
            ><span class="label-th">ยกเลิก</span>
          </button>
          <button class="btn btn-danger" @click="doDelete" :disabled="saving">
            <span class="label-en">Delete</span><span class="label-th">ลบ</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch, nextTick } from "vue";
import api from "@/services/api";
import config from "../assets/config.json";
import QRCode from "qrcode";

import type { Drug, DrugInput } from "@/types";

const items = ref<Drug[]>([]);
const loading = ref(true);
const saving = ref(false);
const search = ref("");
const lowStock = ref(false);
const page = ref(1);
const total = ref(0);
const totalPages = ref(1);
const showModal = ref(false);
const editingId = ref<number | null>(null);
const deleteTarget = ref<Drug | null>(null);
const formError = ref("");
const form = ref<DrugInput>({
  drug_name: "",
  drug_type: "",
  unit: "",
  stock: 0,
  min_stock: 0,
  unit_price: 0,
  expire_day: 0,
});

const drugTypes = ref<{ id: number; code: string; drug_type: string }[]>([]);
// const drugTypeMap = computed(() =>
//   Object.fromEntries(drugTypes.value.map(dt => [dt.drug_type, dt]))
// )
async function loadDrugTypes() {
  const res = await api.get(`${config.api_route}/drug-types`, {
    params: { page: 1, limit: 100 },
  });
  drugTypes.value = res.data.data.items;
}

const pageNumbers = computed(() => {
  const pages = [];
  for (
    let i = Math.max(1, page.value - 2);
    i <= Math.min(totalPages.value, page.value + 2);
    i++
  )
    pages.push(i);
  return pages;
});

let timer: ReturnType<typeof setTimeout>;
function debouncedLoad() {
  clearTimeout(timer);
  page.value = 1;
  timer = setTimeout(load, 400);
}

async function load() {
  loading.value = true;
  try {
    const res = await api.get(`${config.api_route}/drugs`, {
      params: {
        page: page.value,
        limit: 10,
        search: search.value,
        low_stock: lowStock.value ? 1 : 0,
      },
    });
    const d = res.data.data;
    items.value = d.items;
    total.value = d.total;
    totalPages.value = d.total_pages;
    //console.log('Loaded drugs:', items.value)
  } finally {
    loading.value = false;
  }
}

function changePage(p: number) {
  page.value = p;
  load();
}

function openCreate() {
  editingId.value = null;
  form.value = {
    drug_name: "",
    drug_type: "",
    unit: "",
    stock: 0,
    min_stock: 0,
    expire_day: 0,
  };
  formError.value = "";
  showModal.value = true;
}

function openEdit(d: Drug) {
  editingId.value = d.id;
  form.value = {
    drug_name: d.drug_name,
    drug_type: d.drug_type,
    unit: d.unit,
    stock: d.stock,
    min_stock: d.min_stock,
    bar_code: d.bar_code ?? "",
    expire_day: d.expire_day ?? 0,
    unit_price: d.unit_price ?? 0,
  };
  formError.value = "";
  showModal.value = true;
}

function closeModal() {
  showModal.value = false;
}

async function saveDrug() {
  formError.value = "";
  if (!form.value.drug_name || !form.value.drug_type || !form.value.unit) {
    formError.value = "Drug name, type and unit are required";
    return;
  }
  saving.value = true;
  try {
    if (editingId.value)
      await api.put(`${config.api_route}/drugs/${editingId.value}`, form.value);
    else await api.post(`${config.api_route}/drugs`, form.value);
    closeModal();
    load();
  } catch (e: any) {
    formError.value = e.response?.data?.message ?? "Save failed";
  } finally {
    saving.value = false;
  }
}

function confirmDelete(d: Drug) {
  deleteTarget.value = d;
}

async function doDelete() {
  if (!deleteTarget.value) return;
  saving.value = true;
  try {
    await api.delete(`${config.api_route}/drugs/${deleteTarget.value.id}`);
    deleteTarget.value = null;
    load();
  } finally {
    saving.value = false;
  }
}

const qrCanvas = ref<HTMLCanvasElement | null>(null);

watch(
  () => form.value.bar_code,
  async (val) => {
    if (!val) return;
    await nextTick();
    if (qrCanvas.value)
      QRCode.toCanvas(qrCanvas.value, val, { width: 140, margin: 1 });
  },
);

function downloadQr() {
  if (!qrCanvas.value || !form.value.bar_code) return;
  const link = document.createElement("a");
  link.download = `qr-${form.value.bar_code}.png`;
  link.href = qrCanvas.value.toDataURL("image/png");
  link.click();
}

onMounted(() => {
  loadDrugTypes();
  load();
});
</script>

<style scoped>
.row-index { font-size: .75rem; color: var(--text-muted); font-weight: 600; }
.mono-tag {
  font-family: var(--font-mono);
  font-size: 0.78rem;
  background: var(--blue-50);
  padding: 2px 6px;
  border-radius: 4px;
  color: var(--blue-700);
}
.action-btns {
  display: flex;
  gap: 6px;
}
.table-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-top: 1px solid var(--border);
}
.total-label {
  font-size: 0.8rem;
  color: var(--text-muted);
}
.low-stock-toggle {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.875rem;
  font-weight: 600;
  color: var(--text-secondary);
  cursor: pointer;
  white-space: nowrap;
}
.label-en {
  font-weight: 600;
  color: var(--text-primary);
  font-size: 0.82rem;
  display: block;
}
.label-th {
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--text-primary);
  display: block;
}
.qr-preview {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
  margin-top: 10px;
}
.qr-preview canvas {
  border: 1px solid var(--border);
  border-radius: 6px;
}
.qr-dl {
  align-self: flex-start;
}
</style>
