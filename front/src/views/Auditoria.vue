<template>
  <div class="ad-page">

    <!-- Encabezado -->
    <div class="ad-head">
      <div>
        <div class="ad-eyebrow"><Icon name="lock" style="width:12px;height:12px" /> Acceso: solo Administrador</div>
        <h1 class="ad-title">Auditoría del sistema</h1>
        <p class="ad-subtitle">Registro cronológico de inicios de sesión, ventas, cambios de catálogo y acciones administrativas.</p>
      </div>
      <button class="ad-btn ad-btn-primary" @click="cargarAuditoria(1)">
        <Icon name="refresh" /> Actualizar
      </button>
    </div>

    <!-- Filtros -->
    <div class="ad-card ad-card-pad" style="margin-bottom: 20px">
      <form class="flex items-end gap-3 flex-wrap" @submit.prevent="cargarAuditoria(1)">
        <div class="ad-input-icon" style="flex: 1; min-width: 240px">
          <Icon name="search" />
          <input v-model="buscar" type="text" class="ad-input" placeholder="Buscar por usuario, acción o detalle..." />
        </div>
        <div>
          <label class="ad-label">Desde</label>
          <input v-model="fechaInicio" type="date" class="ad-input" style="width: 150px" />
        </div>
        <div>
          <label class="ad-label">Hasta</label>
          <input v-model="fechaFin" type="date" class="ad-input" style="width: 150px" />
        </div>
        <button type="submit" class="ad-btn ad-btn-primary">
          <Icon name="filter" /> Filtrar
        </button>
        <button v-if="buscar || fechaInicio || fechaFin" type="button" class="ad-btn ad-btn-outline" @click="limpiarFiltros">
          Limpiar
        </button>
      </form>
    </div>

    <!-- Tabla de eventos -->
    <div class="ad-card" style="overflow: hidden">
      <div style="padding: 18px 22px 14px">
        <h2 class="ad-card-title">Bitácora de eventos</h2>
        <p class="ad-card-sub">{{ totalRegistros }} eventos registrados</p>
      </div>

      <div v-if="cargando" class="ad-empty">Cargando bitácora...</div>
      <div v-else-if="eventos.length" class="ad-table-wrap">
        <table class="ad-table">
          <thead>
            <tr>
              <th>Fecha y hora</th>
              <th>Usuario</th>
              <th>Rol</th>
              <th>Acción</th>
              <th>Detalle</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="ev in eventos" :key="ev.id_historial">
              <td class="ad-muted" style="white-space: nowrap">{{ formatearFecha(ev.fecha) }}</td>
              <td class="ad-strong">{{ ev.usuario?.nombre || 'Usuario #' + ev.id_usuario }}</td>
              <td>
                <span class="ad-badge neutral" style="text-transform: capitalize">{{ ev.usuario?.rol || '—' }}</span>
              </td>
              <td>
                <span class="ad-badge" :class="claseAccion(ev.accion)">{{ ev.accion }}</span>
              </td>
              <td>{{ ev.detalle || '—' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="ad-empty">No se encontraron eventos de auditoría con los filtros aplicados.</div>

      <div class="ad-foot">
        <span>Mostrando {{ eventos.length }} de {{ totalRegistros }} registros</span>
        <div class="ad-pager">
          <button class="ad-btn ad-btn-outline ad-btn-sm" :disabled="pagina <= 1" @click="cargarAuditoria(pagina - 1)">Anterior</button>
          <span class="cur">{{ pagina }} / {{ totalPaginas }}</span>
          <button class="ad-btn ad-btn-outline ad-btn-sm" :disabled="pagina >= totalPaginas" @click="cargarAuditoria(pagina + 1)">Siguiente</button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '../services/api'
import { mensajeError } from '../services/errores'
import { useToastStore } from '../stores/toast'
import { formatearFecha } from '../utils/format'
import Icon from '../components/Icon.vue'

const toast = useToastStore()

const eventos = ref([])
const cargando = ref(true)
const buscar = ref('')
const fechaInicio = ref('')
const fechaFin = ref('')
const pagina = ref(1)
const totalPaginas = ref(1)
const totalRegistros = ref(0)

function claseAccion(accion) {
  const a = String(accion || '').toLowerCase()
  if (a.includes('baja') || a.includes('elimin') || a.includes('desactiv')) return 'danger'
  if (a.includes('venta') || a.includes('creaci') || a.includes('registro')) return 'ok'
  if (a.includes('inicio') || a.includes('cierre') || a.includes('cambio') || a.includes('edici')) return 'info'
  return 'neutral'
}

async function cargarAuditoria(pag = 1) {
  cargando.value = true
  try {
    const { data } = await api.get('/auditoria', {
      params: {
        page: pag,
        per_page: 25,
        buscar: buscar.value || undefined,
        fecha_inicio: fechaInicio.value || undefined,
        fecha_fin: fechaFin.value || undefined,
      },
    })
    eventos.value = data.data || []
    pagina.value = data.current_page || 1
    totalPaginas.value = data.last_page || 1
    totalRegistros.value = data.total || eventos.value.length
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo cargar la bitácora de auditoría.'))
  } finally {
    cargando.value = false
  }
}

function limpiarFiltros() {
  buscar.value = ''
  fechaInicio.value = ''
  fechaFin.value = ''
  cargarAuditoria(1)
}

onMounted(() => cargarAuditoria(1))
</script>
