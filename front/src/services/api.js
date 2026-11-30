import axios from 'axios'
import { useToastStore } from '../stores/toast'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api',
  timeout: 30000,
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => {
    if (response?.headers?.['x-xss-neutralized'] === '1') {
      try {
        const toast = useToastStore()
        toast.warning('Protección XSS: El contenido se muestra como texto seguro, sin ejecutar código malicioso.')
      } catch {
        // Ignorar si Pinia aún no está inicializado
      }
    }
    return response
  },
  (error) => {
    const status = error.response?.status
    const msg = String(error.response?.data?.message || '').toLowerCase()

    if (status === 401 || (status === 403 && msg.includes('deshabilitada'))) {
      localStorage.removeItem('token')
      localStorage.removeItem('usuario')
      if (window.location.pathname !== '/login') {
        window.location.href = '/login'
      }
    }
    return Promise.reject(error)
  }
)

export default api
