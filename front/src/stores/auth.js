import { defineStore } from 'pinia'
import api from '../services/api'

export const DURACION_SESION_MS = 15 * 60 * 1000 // 15 minutos de sesión activa
export const VENTANA_GRACIA_MS = 5 * 60 * 1000   // 5 minutos para confirmar antes del cierre automático

function leerUsuario() {
  try {
    const raw = localStorage.getItem('usuario')
    if (!raw || raw === 'undefined') return null
    return JSON.parse(raw)
  } catch {
    localStorage.removeItem('usuario')
    localStorage.removeItem('token')
    localStorage.removeItem('sesion_aviso_at')
    localStorage.removeItem('sesion_cierre_at')
    return null
  }
}

function leerMarcaTiempo(clave) {
  const val = Number(localStorage.getItem(clave))
  return Number.isFinite(val) && val > 0 ? val : 0
}

export const useAuthStore = defineStore('auth', {
  state: () => {
    const token = localStorage.getItem('token') || null
    const usuario = leerUsuario()
    let sesionAvisoAt = leerMarcaTiempo('sesion_aviso_at')
    let sesionCierreAt = leerMarcaTiempo('sesion_cierre_at')

    // Si existía sesión previa sin marcas de tiempo, inicializar ventana de 15m + 5m
    if (token && usuario && (!sesionAvisoAt || !sesionCierreAt)) {
      const ahora = Date.now()
      sesionAvisoAt = ahora + DURACION_SESION_MS
      sesionCierreAt = sesionAvisoAt + VENTANA_GRACIA_MS
      localStorage.setItem('sesion_aviso_at', String(sesionAvisoAt))
      localStorage.setItem('sesion_cierre_at', String(sesionCierreAt))
    }

    return {
      token,
      usuario,
      hidratado: false,
      sesionAvisoAt,
      sesionCierreAt,
    }
  },
  getters: {
    estaAutenticado: (state) => !!state.token && !!state.usuario,
    esAdministrador: (state) => state.usuario?.rol === 'administrador',
    esVendedor: (state) => state.usuario?.rol === 'vendedor',
    esAlmacen: (state) => state.usuario?.rol === 'almacen',
    esCliente: (state) => state.usuario?.rol === 'cliente',
  },
  actions: {
    programarTiemposSesion(metaSesion = null) {
      const ahora = Date.now()
      const avisoMs = metaSesion?.aviso_en_segundos
        ? Number(metaSesion.aviso_en_segundos) * 1000
        : DURACION_SESION_MS
      const cierreMs = metaSesion?.cierre_en_segundos
        ? Number(metaSesion.cierre_en_segundos) * 1000
        : (DURACION_SESION_MS + VENTANA_GRACIA_MS)

      this.sesionAvisoAt = ahora + avisoMs
      this.sesionCierreAt = ahora + cierreMs
      localStorage.setItem('sesion_aviso_at', String(this.sesionAvisoAt))
      localStorage.setItem('sesion_cierre_at', String(this.sesionCierreAt))
    },
    sincronizarDesdeStorage() {
      this.token = localStorage.getItem('token') || null
      this.usuario = leerUsuario()
      this.sesionAvisoAt = leerMarcaTiempo('sesion_aviso_at')
      this.sesionCierreAt = leerMarcaTiempo('sesion_cierre_at')
      if (this.token) {
        api.defaults.headers.common.Authorization = `Bearer ${this.token}`
      } else {
        delete api.defaults.headers.common.Authorization
      }
    },
    setSesion(token, usuario, metaSesion = null) {
      this.token = token
      this.usuario = usuario
      this.hidratado = true
      localStorage.setItem('token', token)
      localStorage.setItem('usuario', JSON.stringify(usuario))
      api.defaults.headers.common.Authorization = `Bearer ${token}`
      this.programarTiemposSesion(metaSesion)
    },
    limpiarLocal() {
      this.token = null
      this.usuario = null
      this.hidratado = false
      this.sesionAvisoAt = 0
      this.sesionCierreAt = 0
      localStorage.removeItem('token')
      localStorage.removeItem('usuario')
      localStorage.removeItem('sesion_aviso_at')
      localStorage.removeItem('sesion_cierre_at')
      delete api.defaults.headers.common.Authorization
    },
    async hidratarSesion() {
      if (!this.token) return null

      if (this.sesionCierreAt > 0 && Date.now() >= this.sesionCierreAt) {
        this.limpiarLocal()
        return null
      }

      try {
        const { data } = await api.get('/me')
        this.usuario = data
        this.hidratado = true
        localStorage.setItem('usuario', JSON.stringify(data))
      } catch (e) {
        if (e.response && (e.response.status === 401 || e.response.status === 403)) {
          this.limpiarLocal()
        } else {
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
      this.setSesion(data.token, data.usuario, data.sesion)
    },
    async loginCliente(credenciales) {
      const { data } = await api.post('/login-cliente', credenciales)
      this.setSesion(data.token, data.usuario, data.sesion)
    },
    async registrarCliente(datos) {
      const { data } = await api.post('/registro-cliente', datos)
      this.setSesion(data.token, data.usuario, data.sesion)
    },
    async renovarSesion() {
      const { data } = await api.post('/sesion/renovar')
      this.setSesion(data.token, data.usuario || this.usuario, data.sesion)
      return data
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
