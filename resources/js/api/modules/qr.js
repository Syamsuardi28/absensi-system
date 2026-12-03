import axios from '../index'

export default {
  my: () => axios.get('/qr/my'),
  show: (userId) => axios.get(`/qr/${userId}`),
  regenerate: (userId) => axios.post(`/qr/regenerate/${userId}`),
}
