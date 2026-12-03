import axios from '../index'

export default {
  login: (data) => axios.post('/auth/login', data),
  logout: () => axios.post('/auth/logout'),
  me: () => axios.get('/auth/me'),
  forgotPassword: (data) => axios.post('/auth/forgot-password', data),
  resetPassword: (data) => axios.post('/auth/reset-password', data),
}
