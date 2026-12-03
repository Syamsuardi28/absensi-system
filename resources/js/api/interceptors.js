import axios from '.'
import { ensureCsrfCookie } from './csrf'
import { useAuthStore } from '../stores/auth'

let isRedirecting = false

axios.interceptors.response.use(
  (response) => response,
  async (error) => {
    if (error.response?.status === 419 && !error.config?._csrfRetry) {
      error.config._csrfRetry = true
      await ensureCsrfCookie()
      return axios.request(error.config)
    }

    if (error.response?.status === 401 && !isRedirecting) {
      const auth = useAuthStore()
      auth.clearUser()

      const currentPath = window.location.pathname
      if (currentPath !== '/login') {
        isRedirecting = true
        window.location.href = '/login'
      }
    }

    return Promise.reject(error)
  }
)
