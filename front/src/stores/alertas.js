import { defineStore } from 'pinia'
import api from '../services/api'

export const useAlertasStore = defineStore('alertas', {
  state: () => ({
    resumen: {
      alertas_activas: 0,
      productos_vencidos: 0,
      productos_proximos_a_vencer: 0,
      total_notificaciones: 0,
    },
    cargando: false,
  }),
  actions: {
    async cargarResumen() {
      this.cargando = true
      try {
        const { data } = await api.get('/alertas/resumen')
        if (data) {
          this.resumen = {
            alertas_activas: Number(data.alertas_activas || 0),
            productos_vencidos: Number(data.productos_vencidos || 0),
            productos_proximos_a_vencer: Number(data.productos_proximos_a_vencer || 0),
            total_notificaciones: Number(data.total_notificaciones || 0),
          }
        }
      } catch {
        // Silencioso para roles sin acceso o red temporal
      } finally {
        this.cargando = false
      }
    },
    limpiar() {
      this.resumen = {
        alertas_activas: 0,
        productos_vencidos: 0,
        productos_proximos_a_vencer: 0,
        total_notificaciones: 0,
      }
    },
  },
})
