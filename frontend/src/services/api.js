import axios from 'axios'

const API_BASE_URL = 'http://localhost:8080/api'

const apiClient = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  }
})

apiClient.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token')
      localStorage.removeItem('user')
      window.location.href = '/login'
    }
    return Promise.reject(error)
  }
)

export const authApi = {
  register(data) {
    return apiClient.post('/register', data)
  },

  login(data) {
    return apiClient.post('/login', data)
  },

  logout() {
    return apiClient.post('/logout')
  },

  me() {
    return apiClient.get('/user')
  }
}

export const invoiceApi = {
  getAll() {
    return apiClient.get('/invoices')
  },

  get(id) {
    return apiClient.get(`/invoices/${id}`)
  },

  create(data) {
    return apiClient.post('/invoices', data)
  },

  update(id, data) {
    return apiClient.put(`/invoices/${id}`, data)
  },

  delete(id) {
    return apiClient.delete(`/invoices/${id}`)
  },

  updateStatus(id, status) {
    return apiClient.patch(`/invoices/${id}/status`, { status })
  }
}

