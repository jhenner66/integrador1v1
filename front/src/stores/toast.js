import { defineStore } from 'pinia'

let siguienteId = 1

export const useToastStore = defineStore('toast', {
  state: () => ({
    items: [],
  }),
  actions: {
    push(mensaje, tipo = 'info', duracion = 4000) {
      const id = siguienteId++
      this.items.push({ id, mensaje: String(mensaje), tipo })
      if (duracion > 0) {
        setTimeout(() => {
          this.remove(id)
        }, duracion)
      }
      return id
    },
    success(mensaje, duracion = 3600) {
      return this.push(mensaje, 'success', duracion)
    },
    error(mensaje, duracion = 5200) {
      return this.push(mensaje, 'error', duracion)
    },
    warning(mensaje, duracion = 4500) {
      return this.push(mensaje, 'warning', duracion)
    },
    info(mensaje, duracion = 3600) {
      return this.push(mensaje, 'info', duracion)
    },
    remove(id) {
      this.items = this.items.filter((t) => t.id !== id)
    },
  },
})
