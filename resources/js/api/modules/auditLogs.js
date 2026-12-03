import axios from '../index'

export default {
  list: (params) => axios.get('/audit-logs', { params }),
}
