<template>
  <div class="ad-page">

    <!-- Encabezado -->
    <div class="ad-head">
      <div>
        <div class="ad-eyebrow"><Icon name="lock" style="width:12px;height:12px" /> Acceso: Administrador y Almacén</div>
        <h1 class="ad-title">Alertas y vencimientos</h1>
        <p class="ad-subtitle">Monitorea el stock crítico, productos vencidos y lotes próximos a caducar.</p>
      </div>
      <div class="ad-actions">
        <button class="ad-btn ad-btn-outline" :disabled="procesando" @click="sincronizar">
          <Icon name="sliders" /> Sincronizar alertas
        </button>
        <button v-if="alertasActivas.length" class="ad-btn ad-btn-outline" :disabled="procesando" @click="atenderTodas">
          <Icon name="checkAll" /> Atender todas
        </button>
        <button class="ad-btn ad-btn-primary" @click="cargarAlertas">
          <Icon name="refresh" /> Actualizar
        </button>
      </div>
    </div>

    <!-- Resumen 3 KPIs -->
    <div class="ad-kpis" style="grid-template-columns: repeat(3, minmax(0, 1fr))">
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>Alertas activas de stock</span><Icon name="alert" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ alertasActivas.length }}</div>
        <span class="ad-badge" :class="alertasActivas.length ? 'warn' : 'ok'">
          {{ alertasActivas.length ? 'Requieren reposición' : 'Todo en orden' }}
        </span>
      </div>
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>Productos vencidos</span><Icon name="xCircle" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ vencidos.length }}</div>
        <span class="ad-badge" :class="vencidos.length ? 'danger' : 'ok'">
          {{ vencidos.length ? 'Retiro inmediato' : 'Sin vencidos' }}
        </span>
      </div>
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>Próximos a vencer ({{ dias }} d)</span><Icon name="clock" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ proximos.length }}</div>
        <span class="ad-badge" :class="proximos.length ? 'warn' : 'ok'">
          {{ proximos.length ? 'Priorizar rotación' : 'Sin riesgo cercano' }}
        </span>
      </div>
    </div>

    <!-- Stock bajo -->
    <div class="ad-card" style="margin-bottom: 20px">
      <div class="flex items-center justify-between flex-wrap gap-3" style="padding: 20px 22px 16px">
        <div>
          <h2 class="ad-card-title">Alertas de stock bajo</h2>
          <p class="ad-card-sub">Productos que han alcanzado o descendido de su stock mínimo</p>
        </div>
        <label class="flex items-center gap-2 text-xs font-semibold cursor-pointer select-none ad-muted">
          <input v-model="incluirAtendidas" type="checkbox" @change="cargarAlertas" />
          Ver historial de atendidas
        </label>
      </div>

      <div v-if="cargando" class="ad-empty">Cargando alertas...</div>
      <div v-else-if="alertasLista.length" class="ad-table-wrap">
        <table class="ad-table">
          <thead>
            <tr>
              <th>Producto</th>
              <th>Mensaje</th>
              <th>Estado</th>
              <th>Fecha y hora</th>
              <th>Acción</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="a in alertasLista" :key="a.id_alerta">
              <td class="ad-strong">{{ a.producto?.nombre || 'Producto general' }}</td>
              <td>{{ a.mensaje }}</td>
              <td>
                <span class="ad-badge" :class="a.atendida ? 'neutral' : 'warn'">
                  {{ a.atendida ? 'Atendida' : 'Pendiente' }}
                </span>
              </td>
              <td class="ad-muted">{{ formatearFecha(a.created_at) }}</td>
              <td>
                <button v-if="!a.atendida" class="ad-btn ad-btn-outline ad-btn-sm" @click="atender(a)">
                  <Icon name="check" style="width:14px;height:14px" /> Marcar atendida
                </button>
                <span v-else class="ad-muted" style="font-size: 12px">—</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="ad-empty">No hay alertas de stock bajo para mostrar.</div>
    </div>

    <!-- Productos ya vencidos -->
    <div v-if="vencidos.length" class="ad-card" style="margin-bottom: 20px; border-color: #f3c4be">
      <div class="flex items-center justify-between flex-wrap gap-3" style="padding: 20px 22px 16px">
        <div>
          <h2 class="ad-card-title" style="color: var(--ad-danger)">Productos vencidos</h2>
          <p class="ad-card-sub">Artículos activos cuya fecha de caducidad ya expiró</p>
        </div>
        <router-link to="/inventario" class="ad-btn ad-btn-outline ad-btn-sm" style="text-decoration:none">
          Gestionar en inventario
        </router-link>
      </div>
      <div class="ad-table-wrap">
        <table class="ad-table">
          <thead>
            <tr>
              <th>Código</th>
              <th>Producto</th>
              <th class="num">Stock</th>
              <th class="num">Venció el</th>
              <th class="num">Estado</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in vencidos" :key="p.id_producto">
              <td class="ad-muted">{{ p.codigo }}</td>
              <td class="ad-strong">{{ p.nombre }}</td>
              <td class="num ad-danger-text">{{ p.stock }} un.</td>
              <td class="num">{{ formatearFechaCorta(p.fecha_vencimiento) }}</td>
              <td class="num"><span class="ad-badge danger">Vencido hace {{ Math.abs(p.dias_restantes) }} d</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Próximos a vencer -->
    <div class="ad-card">
      <div class="flex items-center justify-between flex-wrap gap-3" style="padding: 20px 22px 16px">
        <div>
          <h2 class="ad-card-title">Productos próximos a vencer</h2>
          <p class="ad-card-sub">Artículos con caducidad dentro de los próximos {{ dias }} días</p>
        </div>
        <div class="ad-chips">
          <button v-for="d in [15, 30, 60]" :key="d" type="button" class="ad-chip" :class="{ active: dias === d }" @click="cambiarDias(d)">
            {{ d }} días
          </button>
        </div>
      </div>

      <div v-if="proximos.length" class="ad-table-wrap">
        <table class="ad-table">
          <thead>
            <tr>
              <th>Código</th>
              <th>Producto</th>
              <th class="num">Stock actual</th>
              <th class="num">Fecha vencimiento</th>
              <th class="num">Días restantes</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in proximos" :key="p.id_producto">
              <td class="ad-muted">{{ p.codigo }}</td>
              <td class="ad-strong">{{ p.nombre }}</td>
              <td class="num ad-num">{{ p.stock }} un.</td>
              <td class="num">{{ formatearFechaCorta(p.fecha_vencimiento) }}</td>
              <td class="num">
                <span class="ad-badge" :class="Number(p.dias_restantes) <= 7 ? 'danger' : 'warn'">
                  {{ Number(p.dias_restantes) === 0 ? 'Vence hoy' : `${p.dias_restantes} días` }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="ad-empty">No hay productos próximos a vencer en los siguientes {{ dias }} días.</div>

      <div class="ad-foot" style="justify-content: flex-start">
        <Icon name="refresh" style="width:13px;height:13px" />
        Datos actualizados hoy a las {{ horaSync }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref, computed } from 'vue'
import api from '../services/api'
import { mensajeError } from '../services/errores'
import { useAlertasStore } from '../stores/alertas'
import { useToastStore } from '../stores/toast'
import { formatearFecha, formatearFechaCorta } from '../utils/format'
import Icon from '../components/Icon.vue'

const alertasStore = useAlertasStore()
const toast = useToastStore()

const datos = ref({ alertas: [], productos_vencidos: [], productos_proximos_a_vencer: [] })
const cargando = ref(true)
const procesando = ref(false)
const incluirAtendidas = ref(false)
const dias = ref(30)
const horaSync = ref('--:--')

const alertasLista = computed(() => datos.value.alertas || [])
const alertasActivas = computed(() => alertasLista.value.filter(a => !a.atendida))
const vencidos = computed(() => datos.value.productos_vencidos || [])
const proximos = computed(() => datos.value.productos_proximos_a_vencer || [])

async function cargarAlertas() {
  cargando.value = true
  try {
    const { data } = await api.get('/alertas', {
      params: {
        dias: dias.value,
        incluir_atendidas: incluirAtendidas.value ? 1 : 0,
      },
    })
    datos.value = data
    horaSync.value = new Date().toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', hour12: false })
  } catch (error) {
    toast.error(mensajeError(error, 'Error al cargar las alertas.'))
  } finally {
    cargando.value = false
  }
}

function cambiarDias(d) {
  dias.value = d
  cargarAlertas()
}

async function atender(alerta) {
  try {
    await api.patch(`/alertas/${alerta.id_alerta}/atender`)
    toast.success('Alerta marcada como atendida.')
    await cargarAlertas()
    alertasStore.cargarResumen()
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo actualizar el estado de la alerta.'))
  }
}

async function atenderTodas() {
  procesando.value = true
  try {
    const { data } = await api.patch('/alertas/atender-todas')
    toast.success(`${data.actualizadas ?? 0} alertas marcadas como atendidas.`)
    await cargarAlertas()
    alertasStore.cargarResumen()
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudieron atender todas las alertas.'))
  } finally {
    procesando.value = false
  }
}

async function sincronizar() {
  procesando.value = true
  try {
    const { data } = await api.post('/alertas/sincronizar')
    toast.success(`Sincronización completa: ${data.creadas} creadas, ${data.resueltas} resueltas.`)
    await cargarAlertas()
    alertasStore.cargarResumen()
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo sincronizar las alertas.'))
  } finally {
    procesando.value = false
  }
}

onMounted(cargarAlertas)
</script>
