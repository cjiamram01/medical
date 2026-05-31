import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'
import type { AuthUser, ApiResponse } from '@/types'

import config from "../../src/assets/config.json"
export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthUser | null>(
    JSON.parse(localStorage.getItem('auth_user') || 'null')
  )

  const companyCode = ref<string>(localStorage.getItem('auth_company_code') || '')
  const companyName = ref<string>(localStorage.getItem('auth_company_name') || '')

  const isAuthenticated = computed(() => user.value !== null)

  async function login(user_name: string, password: string): Promise<boolean> {
    try {
      const uri=`${config.api_route}/users/login`
      const { data } = await api.post<ApiResponse<AuthUser>>(uri, { user_name, password })
      if (data.success) {
        user.value = data.data
        localStorage.setItem('auth_user', JSON.stringify(data.data))
        return true
      }
      return false
    } catch {
      return false
    }
  }

  function setCompany(code: string, name: string) {
    companyCode.value = code
    companyName.value = name
    localStorage.setItem('auth_company_code', code)
    localStorage.setItem('auth_company_name', name)
  }

  function logout() {
    user.value = null
    companyCode.value = ''
    companyName.value = ''
    localStorage.removeItem('auth_user')
    localStorage.removeItem('auth_token')
    localStorage.removeItem('auth_company_code')
    localStorage.removeItem('auth_company_name')
  }

  return { user, isAuthenticated, companyCode, companyName, login, setCompany, logout }
})
