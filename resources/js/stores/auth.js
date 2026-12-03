import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import authApi from '../api/modules/auth'
import { ensureCsrfCookie } from '../api/csrf'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(null)
  const loading = ref(false)
  const initialized = ref(false)

  const isAuthenticated = computed(() => !!user.value)
  const isAdmin = computed(() => {
    const roles = user.value?.roles ?? []
    return roles.includes('super_admin') || roles.includes('admin')
  })
  const isTeacher = computed(() => user.value?.roles?.includes('teacher'))
  const isStudent = computed(() => user.value?.roles?.includes('student'))

  async function login(email, password) {
    loading.value = true
    try {
      await ensureCsrfCookie()
      const { data } = await authApi.login({ email, password })
      token.value = data.data.token ?? null
      user.value = data.data.user
      initialized.value = true
      return data
    } finally {
      loading.value = false
    }
  }

  async function fetchUser() {
    try {
      const { data } = await authApi.me()
      user.value = data.data.user
    } catch {
      user.value = null
      token.value = null
    } finally {
      initialized.value = true
    }
  }

  async function logout() {
    try {
      await authApi.logout()
    } finally {
      token.value = null
      user.value = null
      initialized.value = true
      try {
        await ensureCsrfCookie()
      } catch {
        // The login flow refreshes the token again when needed.
      }
    }
  }

  function clearUser() {
    token.value = null
    user.value = null
    initialized.value = true
  }

  return { user, token, loading, initialized, isAuthenticated, isAdmin, isTeacher, isStudent, login, fetchUser, logout, clearUser }
})
