<template>
  <div class="ad-page">

    <!-- Encabezado -->
    <div class="ad-head">
      <div>
        <div class="ad-eyebrow"><Icon name="lock" style="width:12px;height:12px" /> Acceso: solo Administrador</div>
        <h1 class="ad-title">Auditoría y Seguridad del Sistema</h1>
        <p class="ad-subtitle">Supervisión de eventos de seguridad (accesos, intentos fallidos, bloqueos, SQLi/XSS), verificación de cifrado Bcrypt y bitácora operativa.</p>
      </div>
      <button class="ad-btn ad-btn-primary" @click="recargarVistaActual">
        <Icon name="refresh" /> Actualizar
      </button>
    </div>

    <!-- Pestañas de navegación -->
    <div class="flex items-center gap-2 flex-wrap" style="margin-bottom: 18px">
      <button
        type="button"
        class="ad-btn"
        :class="pestana === 'seguridad' ? 'ad-btn-primary' : 'ad-btn-outline'"
        @click="cambiarPestana('seguridad')"
      >
        <Icon name="shield" /> Eventos de Seguridad y Consola
      </button>
      <button
        type="button"
        class="ad-btn"
        :class="pestana === 'cifrado' ? 'ad-btn-primary' : 'ad-btn-outline'"
        @click="cambiarPestana('cifrado')"
      >
        <Icon name="key" /> Cifrado de Contraseñas y Bloqueos
      </button>
      <button
        type="button"
        class="ad-btn"
        :class="pestana === 'general' ? 'ad-btn-primary' : 'ad-btn-outline'"
        @click="cambiarPestana('general')"
      >
        <Icon name="history" /> Bitácora General
      </button>
    </div>

    <!-- =================================================================
         PESTAÑA 1: EVENTOS DE SEGURIDAD Y CONSOLA (Prueba 24)
         ================================================================= -->
    <template v-if="pestana === 'seguridad'">
      <div class="ad-kpis" style="margin-bottom: 18px">
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Total eventos</span><Icon name="activity" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ resumenSeguridad.total_eventos }}</div>
          <span class="ad-badge neutral">Trazabilidad activa</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Accesos exitosos (INFO)</span><Icon name="checkCircle" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ resumenSeguridad.info }}</div>
          <span class="ad-badge ok">Autenticados</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Advertencias (WARN)</span><Icon name="alert" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ resumenSeguridad.warn }}</div>
          <span class="ad-badge warn">Intentos fallidos / XSS</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Críticos (ERROR)</span><Icon name="shield" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ resumenSeguridad.error }}</div>
          <span class="ad-badge danger">Bloqueos / SQLi</span>
        </div>
      </div>

      <!-- Consola oscura tipo servidor / SIEM -->
      <div class="ad-card" style="margin-bottom: 20px; overflow: hidden; background: #0f172a; border-color: #1e293b">
        <div class="flex items-center justify-between gap-3 flex-wrap" style="padding: 12px 18px; background: #1e293b; border-bottom: 1px solid #334155">
          <div class="flex items-center gap-2">
            <span style="width:10px;height:10px;border-radius:99px;background:#ef4444;display:inline-block"></span>
            <span style="width:10px;height:10px;border-radius:99px;background:#f59e0b;display:inline-block"></span>
            <span style="width:10px;height:10px;border-radius:99px;background:#10b981;display:inline-block"></span>
            <span style="color:#e2e8f0;font-size:12px;font-weight:700;margin-left:6px;font-family:monospace">
              SecurityEventLogger — Registro de Eventos en Tiempo Real
            </span>
          </div>
          <span style="color:#94a3b8;font-size:11px;font-family:monospace">
            {{ consolaLogs.length }} líneas recientes
          </span>
        </div>
        <div style="padding: 14px 18px; max-height: 240px; overflow-y: auto; font-family: 'Courier New', Consolas, monospace; font-size: 12px; line-height: 1.65">
          <div v-if="cargandoSeguridad" style="color: #94a3b8">Cargando registros de consola...</div>
          <template v-else-if="consolaLogs.length">
            <div
              v-for="log in consolaLogs"
              :key="log.id_evento"
              style="white-space: pre-wrap; word-break: break-all"
              :style="{ color: colorLineaConsola(log.nivel) }"
            >{{ log.linea }}</div>
          </template>
          <div v-else style="color: #94a3b8">Sin eventos registrados aún.</div>
        </div>
      </div>

      <!-- Filtros de seguridad -->
      <div class="ad-card ad-card-pad" style="margin-bottom: 20px">
        <form class="flex items-end gap-3 flex-wrap" @submit.prevent="cargarSeguridad(1)">
          <div class="ad-input-icon" style="flex: 1; min-width: 220px">
            <Icon name="search" />
            <input v-model="buscarSeg" type="text" class="ad-input" placeholder="Buscar por tipo de actividad, correo, IP o detalle..." />
          </div>
          <div>
            <label class="ad-label">Nivel</label>
            <select v-model="nivelSeg" class="ad-select" style="width: 140px">
              <option value="">Todos</option>
              <option value="INFO">INFO</option>
              <option value="WARN">WARN</option>
              <option value="ERROR">ERROR</option>
            </select>
          </div>
          <div>
            <label class="ad-label">Desde</label>
            <input v-model="fechaInicioSeg" type="date" class="ad-input" style="width: 145px" />
          </div>
          <div>
            <label class="ad-label">Hasta</label>
            <input v-model="fechaFinSeg" type="date" class="ad-input" style="width: 145px" />
          </div>
          <button type="submit" class="ad-btn ad-btn-primary">
            <Icon name="filter" /> Filtrar
          </button>
          <button v-if="buscarSeg || nivelSeg || fechaInicioSeg || fechaFinSeg" type="button" class="ad-btn ad-btn-outline" @click="limpiarFiltrosSeguridad">
            Limpiar
          </button>
        </form>
      </div>

      <!-- Tabla estructurada de eventos de seguridad -->
      <div class="ad-card" style="overflow: hidden">
        <div style="padding: 18px 22px 14px">
          <h2 class="ad-card-title">Registro de eventos de seguridad</h2>
          <p class="ad-card-sub">{{ totalSeg }} eventos con fecha, hora, nivel, origen IP y tipo de actividad</p>
        </div>

        <div v-if="cargandoSeguridad" class="ad-empty">Cargando eventos de seguridad...</div>
        <div v-else-if="eventosSeguridad.length" class="ad-table-wrap">
          <table class="ad-table">
            <thead>
              <tr>
                <th>Fecha y hora</th>
                <th>Nivel</th>
                <th>Tipo de actividad</th>
                <th>Usuario / Referencia</th>
                <th>IP Origen</th>
                <th>Detalle</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="ev in eventosSeguridad" :key="ev.id_evento">
                <td class="ad-muted" style="white-space: nowrap">{{ formatearFecha(ev.fecha) }}</td>
                <td>
                  <span class="ad-badge" :class="claseNivel(ev.nivel)">{{ ev.nivel }}</span>
                </td>
                <td class="ad-strong">{{ ev.tipo_evento }}</td>
                <td>{{ ev.usuario?.email || ev.email_referencia || 'Anónimo' }}</td>
                <td class="font-mono text-xs">{{ ev.ip_origen || '—' }}</td>
                <td>{{ ev.detalle || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="ad-empty">No se encontraron eventos de seguridad con los filtros aplicados.</div>

        <div class="ad-foot">
          <span>Mostrando {{ eventosSeguridad.length }} de {{ totalSeg }} eventos</span>
          <div class="ad-pager">
            <button class="ad-btn ad-btn-outline ad-btn-sm" :disabled="paginaSeg <= 1" @click="cargarSeguridad(paginaSeg - 1)">Anterior</button>
            <span class="cur">{{ paginaSeg }} / {{ totalPaginasSeg }}</span>
            <button class="ad-btn ad-btn-outline ad-btn-sm" :disabled="paginaSeg >= totalPaginasSeg" @click="cargarSeguridad(paginaSeg + 1)">Siguiente</button>
          </div>
        </div>
      </div>
    </template>

    <!-- =================================================================
         PESTAÑA 2: CIFRADO DE CONTRASEÑAS Y ESTADO BD (Prueba 17)
         ================================================================= -->
    <template v-else-if="pestana === 'cifrado'">
      <div class="ad-callout" :class="resumenSeguridad.todas_cifradas_bcrypt ? 'info' : 'danger'" style="margin-bottom: 18px">
        <Icon name="shield" />
        <span v-if="resumenSeguridad.todas_cifradas_bcrypt">
          <strong>Verificación de Cifrado Superada:</strong> Todas las credenciales almacenadas en la tabla <code>usuarios</code> utilizan hash criptográfico unidireccional <strong>Bcrypt ($2y$)</strong>. Ninguna contraseña es visible ni recuperable en texto plano.
        </span>
        <span v-else>
          Se detectaron registros que requieren revisión de formato de hash.
        </span>
      </div>

      <div class="ad-card" style="overflow: hidden">
        <div style="padding: 18px 22px 14px">
          <h2 class="ad-card-title">Inspección de columnas de seguridad en Base de Datos (<code>usuarios</code>)</h2>
          <p class="ad-card-sub">Estado en vivo de <code>password_hash</code>, <code>estado_activo</code>, <code>intentos_fallidos</code> y <code>bloqueado_hasta</code></p>
        </div>

        <div v-if="cargandoSeguridad" class="ad-empty">Consultando estructura de seguridad...</div>
        <div v-else-if="verificacionCifrado.length" class="ad-table-wrap">
          <table class="ad-table">
            <thead>
              <tr>
                <th>Usuario / Correo</th>
                <th>Rol</th>
                <th>Algoritmo</th>
                <th><code>password_hash</code> (enmascarado)</th>
                <th><code>estado_activo</code></th>
                <th><code>intentos_fallidos</code></th>
                <th><code>bloqueado_hasta</code></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="u in verificacionCifrado" :key="u.id_usuario">
                <td>
                  <div class="ad-strong">{{ u.nombre }}</div>
                  <div class="ad-muted" style="font-size: 11px">{{ u.email }}</div>
                </td>
                <td><span class="ad-badge neutral" style="text-transform: capitalize">{{ u.rol }}</span></td>
                <td>
                  <span class="ad-badge ok">
                    {{ u.algoritmo_hash }}{{ u.coste_rounds ? ` (coste ${u.coste_rounds})` : '' }}
                  </span>
                </td>
                <td class="font-mono text-xs">{{ u.password_hash_muestra }}</td>
                <td>
                  <span class="ad-badge" :class="u.estado_activo ? 'ok' : 'neutral'">
                    {{ u.estado_activo ? 'true' : 'false' }}
                  </span>
                </td>
                <td>
                  <span class="ad-badge" :class="u.intentos_fallidos > 0 ? 'warn' : 'neutral'">
                    {{ u.intentos_fallidos }}
                  </span>
                </td>
                <td class="font-mono text-xs">
                  <span v-if="u.bloqueado_hasta" class="ad-badge" :class="u.bloqueo_activo ? 'danger' : 'neutral'">
                    {{ formatearFecha(u.bloqueado_hasta) }}
                  </span>
                  <span v-else class="ad-muted">NULL</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- =================================================================
         PESTAÑA 3: BITÁCORA GENERAL DEL SISTEMA
         ================================================================= -->
    <template v-else>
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

      <div class="ad-card" style="overflow: hidden">
        <div style="padding: 18px 22px 14px">
          <h2 class="ad-card-title">Bitácora general de eventos</h2>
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
    </template>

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

const pestana = ref('seguridad')

// Estado Bitácora General
const eventos = ref([])
const cargando = ref(true)
const buscar = ref('')
const fechaInicio = ref('')
const fechaFin = ref('')
const pagina = ref(1)
const totalPaginas = ref(1)
const totalRegistros = ref(0)

// Estado Eventos de Seguridad y Cifrado
const cargandoSeguridad = ref(true)
const eventosSeguridad = ref([])
const consolaLogs = ref([])
const verificacionCifrado = ref([])
const resumenSeguridad = ref({
  total_eventos: 0,
  info: 0,
  warn: 0,
  error: 0,
  cuentas_bloqueadas: 0,
  todas_cifradas_bcrypt: true,
})
const buscarSeg = ref('')
const nivelSeg = ref('')
const fechaInicioSeg = ref('')
const fechaFinSeg = ref('')
const paginaSeg = ref(1)
const totalPaginasSeg = ref(1)
const totalSeg = ref(0)

function claseNivel(nivel) {
  const n = String(nivel || '').toUpperCase()
  if (n === 'ERROR') return 'danger'
  if (n === 'WARN') return 'warn'
  return 'ok'
}

function colorLineaConsola(nivel) {
  const n = String(nivel || '').toUpperCase()
  if (n === 'ERROR') return '#fca5a5'
  if (n === 'WARN') return '#fcd34d'
  return '#86efac'
}

function claseAccion(accion) {
  const a = String(accion || '').toLowerCase()
  if (a.includes('baja') || a.includes('elimin') || a.includes('desactiv') || a.includes('bloqueo') || a.includes('sql')) return 'danger'
  if (a.includes('fallido') || a.includes('xss') || a.includes('restablecimiento')) return 'warn'
  if (a.includes('venta') || a.includes('creaci') || a.includes('registro')) return 'ok'
  if (a.includes('inicio') || a.includes('cierre') || a.includes('cambio') || a.includes('edici')) return 'info'
  return 'neutral'
}

async function cargarSeguridad(pag = 1) {
  cargandoSeguridad.value = true
  try {
    const { data } = await api.get('/auditoria/seguridad', {
      params: {
        page: pag,
        per_page: 20,
        buscar: buscarSeg.value || undefined,
        nivel: nivelSeg.value || undefined,
        fecha_inicio: fechaInicioSeg.value || undefined,
        fecha_fin: fechaFinSeg.value || undefined,
      },
    })
    resumenSeguridad.value = data.resumen || resumenSeguridad.value
    consolaLogs.value = data.consola_logs || []
    verificacionCifrado.value = data.verificacion_cifrado || []

    const ev = data.eventos || {}
    eventosSeguridad.value = ev.data || []
    paginaSeg.value = ev.current_page || 1
    totalPaginasSeg.value = ev.last_page || 1
    totalSeg.value = ev.total || eventosSeguridad.value.length
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo cargar el registro de eventos de seguridad.'))
  } finally {
    cargandoSeguridad.value = false
  }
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

function cambiarPestana(nueva) {
  pestana.value = nueva
  if (nueva === 'general') {
    cargarAuditoria(1)
  } else {
    cargarSeguridad(1)
  }
}

function recargarVistaActual() {
  if (pestana.value === 'general') {
    cargarAuditoria(pagina.value)
  } else {
    cargarSeguridad(paginaSeg.value)
  }
}

function limpiarFiltrosSeguridad() {
  buscarSeg.value = ''
  nivelSeg.value = ''
  fechaInicioSeg.value = ''
  fechaFinSeg.value = ''
  cargarSeguridad(1)
}

function limpiarFiltros() {
  buscar.value = ''
  fechaInicio.value = ''
  fechaFin.value = ''
  cargarAuditoria(1)
}

onMounted(() => {
  cargarSeguridad(1)
  cargarAuditoria(1)
})
</script>
