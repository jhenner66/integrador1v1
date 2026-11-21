import { defineStore } from 'pinia'
import api from '../services/api'

function leerUsuario() {
  try {
    const raw = localStorage.getItem('usuario')
    if (!raw || raw === 'undefined') return null
    return JSON.parse(raw)
  } catch {
    localStorage.removeItem('usuario')
    localStorage.removeItem('token')
    return null
  }
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('token') || null,
    usuario: leerUsuario(),
    hidratado: false,
  }),
  getters: {
    estaAutenticado: (state) => !!state.token && !!state.usuario,
    esAdministrador: (state) => state.usuario?.rol === 'administrador',
    esVendedor: (state) => state.usuario?.rol === 'vendedor',
    esAlmacen: (state) => state.usuario?.rol === 'almacen',
    esCliente: (state) => state.usuario?.rol === 'cliente',
  },
  actions: {
    setSesion(token, usuario) {
      this.token = token
      this.usuario = usuario
      this.hidratado = true
      localStorage.setItem('token', token)
      localStorage.setItem('usuario', JSON.stringify(usuario))
      api.defaults.headers.common.Authorization = `Bearer ${token}`
    },
    limpiarLocal() {
      this.token = null
      this.usuario = null
      this.hidratado = false
      localStorage.removeItem('token')
      localStorage.removeItem('usuario')
      delete api.defaults.headers.common.Authorization
    },
    async hidratarSesion() {
      if (!this.token) return null
      try {
        const { data } = await api.get('/me')
        this.usuario = data
        this.hidratado = true
        localStorage.setItem('usuario', JSON.stringify(data))
      } catch (e) {
        if (e.response && (e.response.status === 401 || e.response.status === 403)) {
          this.limpiarLocal()
        } else {
          // Error de red temporal: evita bloquear la app si ya había sesión guardada
          this.hidratado = true
        }
      }
      if (!this.usuario || !this.usuario.rol) {
        this.limpiarLocal()
        return null
      }
      return this.usuario
    },
    async login(credenciales) {
      const { data } = await api.post('/login', credenciales)
      this.setSesion(data.token, data.usuario)
    },
    async loginCliente(credenciales) {
      const { data } = await api.post('/login-cliente', credenciales)
      this.setSesion(data.token, data.usuario)
    },
    async registrarCliente(datos) {
      const { data } = await api.post('/registro-cliente', datos)
      this.setSesion(data.token, data.usuario)
    },
    async actualizarPerfil(datos) {
      const { data } = await api.put('/me', datos)
      this.usuario = data
      localStorage.setItem('usuario', JSON.stringify(data))
      return data
    },
    async cambiarPassword(datos) {
      const { data } = await api.put('/me/password', datos)
      return data
    },
    async logout() {
      try {
        if (this.token) {
          await api.post('/logout')
        }
      } catch {
        // Ignoramos errores de red/token expirado al cerrar sesión
      } finally {
        this.limpiarLocal()
      }
    },
  },
})
