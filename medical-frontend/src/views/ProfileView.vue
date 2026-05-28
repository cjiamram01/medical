<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">โปรไฟล์ของฉัน</h1>
        <p class="page-subtitle">My Profile</p>
      </div>
    </div>

    <div v-if="loadingProfile" class="card" style="padding:40px;text-align:center">
      <p>กำลังโหลด...</p>
    </div>

    <div v-else class="profile-layout">

      <!-- Photo Card -->
      <div class="card photo-card">
        <!-- Round avatar display -->
        <div class="avatar-wrap">
          <img
            v-if="photoPreview"
            :src="photoPreview"
            class="avatar-img"
            alt="profile"
          />
          <div v-else class="avatar-placeholder">
            <!-- {{ profile.staff_name?.charAt(0).toUpperCase() ?? '?' }} -->
          </div>
        </div>

        <!-- <p class="avatar-name">{{ profile.staff_name }}</p> -->
        <p class="avatar-role">
          <span class="badge badge-blue">{{ profile.role }}</span>
        </p>
        <p class="avatar-duty">{{ profile.duty }}</p>

        <!-- Dropzone -->
        <div
          class="drop-zone"
          :class="{ 'drop-zone--active': isDragging }"
          @dragover.prevent="isDragging = true"
          @dragleave.prevent="isDragging = false"
          @drop.prevent="onDrop"
          @click="photoInput?.click()"
        >
          <input
            ref="photoInput"
            type="file"
            accept="image/*"
            style="display:none"
            @change="onPhotoChange"
          />
          <span class="drop-icon">{{ uploadingPhoto ? '⏳' : '🖼️' }}</span>
          <p class="drop-hint">{{ uploadingPhoto ? 'กำลังอัปโหลด...' : 'คลิกหรือลากรูปภาพมาวาง' }}</p>
          <p class="drop-hint" style="font-size:.72rem">JPG, PNG (สูงสุด 2 MB)</p>
        </div>
      </div>

      <!-- Form Card -->
      <div class="card form-card">
        <div class="modal-body" style="padding:0">

          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">ชื่อผู้ใช้</label>
              <input :value="profile.user_name" class="form-control" disabled />
            </div>
            <div class="form-group">
              <label class="form-label">รหัสพนักงาน</label>
              <input :value="profile.certificate_no" class="form-control" disabled />
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">ชื่อ-นามสกุล *</label>
            <input v-model="form.staff_name" class="form-control" placeholder="ชื่อ-นามสกุล" />
          </div>

          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">แผนก</label>
              <select v-model="form.department" class="form-control">
                <option value="">— เลือกแผนก —</option>
                <option v-for="d in departments" :key="d.code" :value="d.code">
                   {{ d.department_name }}
                </option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">ตำแหน่ง</label>
              <input :value="profile.duty" class="form-control" disabled />
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">คำอธิบาย / Bio</label>
            <textarea v-model="form.description" class="form-control" rows="3" placeholder="แนะนำตัวเอง..." />
          </div>

          <div class="form-group">
            <label class="form-label">รหัสผ่านใหม่</label>
            <input
              v-model="form.password"
              type="password"
              class="form-control"
              placeholder="เว้นว่างถ้าไม่ต้องการเปลี่ยน"
            />
          </div>

          <div v-if="saveError"   class="alert alert-error">{{ saveError }}</div>
          <div v-if="saveSuccess" class="alert alert-success">{{ saveSuccess }}</div>

          <div class="modal-footer" style="padding:0;margin-top:16px">
            <button class="btn btn-primary" @click="save" :disabled="saving">
              <span v-if="saving" class="spinner"></span>
              {{ saving ? 'กำลังบันทึก...' : '💾 บันทึกข้อมูล' }}
            </button>
          </div>

        </div>
      </div>

    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import config from '../assets/config.json'

interface UserProfile {
  id: number
  user_name: string
  staff_name: string
  description: string
  photo_profile: string
  department: string
  role: string
  certificate_no: string
  duty: string
}

const auth          = useAuthStore()
const loadingProfile = ref(true)
const saving        = ref(false)
const saveError     = ref('')
const saveSuccess   = ref('')
const isDragging    = ref(false)
const photoInput      = ref<HTMLInputElement | null>(null)
const photoPreview    = ref('')
const uploadingPhoto  = ref(false)
const departments   = ref<{ code: string; department_name: string }[]>([])

const profile = ref<UserProfile>({
  id: 0, user_name: '', staff_name: '', description: '',
  photo_profile: '', department: '', role: '', certificate_no: '', duty: '',
})

const form = ref({
  staff_name: '',
  description: '',
  password: '',
  department: '',
  photo_profile: '',
})

async function loadProfile() {
  loadingProfile.value = true
  try {

    //console.log(auth.user?.user_name );
    const uri=`${config.api_route}/users/by-username?user_name=${auth.user?.user_name }`
    // console.log(uri);
    const res = await api.get(uri);
    const u: UserProfile = res.data.data[0]
    console.log(u);
    profile.value = u
    form.value = {
      staff_name:    u.staff_name,
      description:   u.description,
      password:      '',
      department:    u.department,
      photo_profile: u.photo_profile,
    }

    console.log(form.value);
    if (u.photo_profile) {
      photoPreview.value = config.api_route+ u.photo_profile
      console.log(photoPreview.value );
    }
  } finally {
    loadingProfile.value = false
  }
}

async function readImageFile(file: File) {
  if (file.size > 2 * 1024 * 1024) { saveError.value = 'ไฟล์รูปภาพต้องไม่เกิน 2 MB'; return }

  const reader = new FileReader()
  reader.onload = (e) => { photoPreview.value = e.target?.result as string }
  reader.readAsDataURL(file)

  const formData = new FormData()
  formData.append('photo', file)

  uploadingPhoto.value = true
  try {
    const res = await api.post(
      `${config.api_route}/users/${profile.value.id}/photo`,
      formData,
      { headers: { 'Content-Type': 'multipart/form-data' } }
    )
    form.value.photo_profile = res.data.data.photo_profile
    saveError.value = ''
  } catch (e: any) {
    saveError.value = e.response?.data?.message ?? 'อัปโหลดรูปไม่สำเร็จ'
  } finally {
    uploadingPhoto.value = false
  }
}

function onPhotoChange(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (file) readImageFile(file)
}

function onDrop(e: DragEvent) {
  isDragging.value = false
  const file = e.dataTransfer?.files?.[0]
  if (file && file.type.startsWith('image/')) readImageFile(file)
}

async function save() {
  saveError.value = ''; saveSuccess.value = ''
  if (!form.value.staff_name.trim()) { saveError.value = 'กรุณากรอกชื่อ'; return }

  saving.value = true
  try {
    const payload: Record<string, string> = {
      staff_name:  form.value.staff_name,
      description: form.value.description,
      department:  form.value.department,
    }
    if (form.value.password)      payload.password      = form.value.password
    if (form.value.photo_profile) payload.photo_profile = form.value.photo_profile

    await api.put(`${config.api_route}/users/${profile.value.id}/profile`, payload)
    saveSuccess.value = '✅ บันทึกข้อมูลเรียบร้อย'
    form.value.password = ''
    await loadProfile()
  } catch (e: any) {
    saveError.value = e.response?.data?.message ?? 'บันทึกไม่สำเร็จ'
  } finally {
    saving.value = false
  }
}

async function loadDepartments() {
  try {
    const res = await api.get(`${config.api_route}/departments`, { params: { page: 1, limit: 100 } })
    departments.value = res.data.data.items
  } catch {}
}

onMounted(() => { loadProfile(); loadDepartments() })
</script>

<style scoped>
.profile-layout {
  display: grid;
  grid-template-columns: 280px 1fr;
  gap: 20px;
  align-items: start;
}

/* ── Photo card ── */
.photo-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding: 28px 20px;
  text-align: center;
}

.avatar-wrap {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  overflow: hidden;
  border: 3px solid var(--blue-200, #bfdbfe);
  box-shadow: 0 4px 16px rgba(29,78,216,.15);
  flex-shrink: 0;
}

.avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar-placeholder {
  width: 100%;
  height: 100%;
  background: var(--blue-600, #2563eb);
  color: #fff;
  font-size: 2.5rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.avatar-name { font-weight: 700; font-size: 1rem; color: var(--text, #1e293b); margin: 0; }
.avatar-role { margin: 0; }
.avatar-duty { font-size: .78rem; color: var(--text-muted, #64748b); margin: 0; }

.drop-zone {
  width: 100%;
  border: 2px dashed var(--border, #cbd5e1);
  border-radius: var(--radius-md, 8px);
  padding: 16px 10px;
  text-align: center;
  cursor: pointer;
  transition: all .2s;
  background: var(--blue-50, #eff6ff);
  margin-top: 8px;
}
.drop-zone:hover,
.drop-zone--active { border-color: var(--blue-500, #3b82f6); background: #dbeafe; }

.drop-icon { font-size: 1.5rem; display: block; margin-bottom: 4px; }
.drop-hint { font-size: .78rem; color: var(--text-muted, #64748b); margin: 0; }

/* ── Form card ── */
.form-card { padding: 28px; }

@media (max-width: 768px) {
  .profile-layout { grid-template-columns: 1fr; }
}
</style>
