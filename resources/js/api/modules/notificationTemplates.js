import axios from '../index'

export default {
  list: (params) => axios.get('/notification-templates', { params }),
  store: (data) => axios.post('/notification-templates', data),
  update: (id, data) => axios.put(`/notification-templates/${id}`, data),
  delete: (id) => axios.delete(`/notification-templates/${id}`),
}
