<template>
  <div class="ad-page">

    <!-- Encabezado -->
    <div class="ad-head">
      <div>
        <div class="ad-eyebrow"><Icon name="lock" style="width:12px;height:12px" /> Acceso: Administrador y Almacén</div>
        <h1 class="ad-title">Pedidos a proveedores</h1>
        <p class="ad-subtitle">Organiza la reposición, consulta órdenes detalladas y confirma entregas al almacén.</p>
      </div>
      <div class="ad-actions">
        <button class="ad-btn ad-btn-outline" @click="exportarPedidosCsv">
          <Icon name="download" /> Exportar CSV
        </button>
        <button v-if="auth.esAdministrador || auth.esAlmacen" class="ad-btn ad-btn-primary" @click="abrirModalNuevoPedido">
          <Icon name="plus" /> Nuevo pedido
        </button>
      </div>
    </div>

    <!-- 4 tarjetas de estado -->
    <div class="ad-kpis">
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>Pendientes</span><Icon name="clock" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ resumen.pendientes ?? 0 }}</div>
        <span class="ad-badge warn">Por confirmar</span>
      </div>
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>En camino</span><Icon name="truck" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ resumen.en_camino ?? 0 }}</div>
        <span class="ad-badge info">Entrega en curso</span>
      </div>
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>Recibidos</span><Icon name="box" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ resumen.recibidos ?? 0 }}</div>
        <span class="ad-badge ok">Ingreso registrado</span>
      </div>
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>Cancelados</span><Icon name="xCircle" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ resumen.cancelados ?? 0 }}</div>
        <span class="ad-badge neutral">Sin entrega</span>
      </div>
    </div>

    <!-- Tabla de pedidos -->
    <div class="ad-card" style="overflow: visible">
      <div class="flex items-start justify-between gap-3 flex-wrap" style="padding: 20px 22px 16px">
        <div>
          <h2 class="ad-card-title">{{ filtroEstado ? 'Pedidos ' + etiquetaEstado(filtroEstado).toLowerCase() + 's' : 'Todos los pedidos' }}</h2>
          <p class="ad-card-sub">{{ pedidosFiltrados.length }} pedidos mostrados</p>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
          <div class="ad-input-icon" style="width: 240px">
            <Icon name="search" />
            <input v-model="busqueda" type="text" class="ad-input" placeholder="Buscar por orden o proveedor" />
          </div>
          <select v-model="filtroEstado" class="ad-select" style="width: 170px" @change="cambiarFiltro">
            <option value="">Todos los estados</option>
            <option value="pendiente">Pendiente</option>
            <option value="en_camino">En camino</option>
            <option value="recibido">Recibido</option>
            <option value="cancelado">Cancelado</option>
          </select>
        </div>
      </div>

      <div v-if="cargando" class="ad-empty">Cargando pedidos...</div>
      <div v-else-if="pedidosFiltrados.length" class="ad-table-wrap" style="overflow: visible">
        <table class="ad-table">
          <thead>
            <tr>
              <th>Número</th>
              <th>Proveedor</th>
              <th>Fecha</th>
              <th>Entrega est.</th>
              <th>Estado</th>
              <th class="num">Total</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in pedidosPagina" :key="p.id_pedido">
              <td class="ad-strong">{{ numeroPedido(p.id_pedido) }}</td>
              <td>{{ p.proveedor?.nombre || 'Proveedor' }}</td>
              <td>{{ formatearFecha(p.fecha) }}</td>
              <td class="ad-muted">{{ p.fecha_estimada_entrega ? formatearFecha(p.fecha_estimada_entrega) : '—' }}</td>
              <td><span class="ad-badge" :class="claseEstado(p.estado)">{{ etiquetaEstado(p.estado) }}</span></td>
              <td class="num ad-strong">S/ {{ formatear(p.total) }}</td>
              <td style="white-space: nowrap">
                <div class="flex items-center gap-2">
                  <button class="ad-btn ad-btn-outline ad-btn-sm" @click="verDetallePedido(p)">
                    <Icon name="eye" style="width:14px;height:14px" /> Detalle
                  </button>
                  <div v-if="(auth.esAdministrador || auth.esAlmacen) && p.estado !== 'recibido' && p.estado !== 'cancelado'" style="position: relative; display: inline-block">
                    <button class="ad-btn ad-btn-outline ad-btn-sm" @click.stop="menuAbierto = menuAbierto === p.id_pedido ? null : p.id_pedido">
                      <Icon name="chevronDown" style="width:14px;height:14px" /> Estado
                    </button>
                    <div v-if="menuAbierto === p.id_pedido" class="ad-menu">
                      <button v-if="p.estado !== 'en_camino'" @click="solicitarCambioEstado(p, 'en_camino')">En camino</button>
                      <button @click="solicitarCambioEstado(p, 'recibido')">Recibido (sumar stock)</button>
                      <button class="danger" @click="solicitarCambioEstado(p, 'cancelado')">Cancelar pedido</button>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="ad-empty">No hay pedidos registrados.</div>

      <div class="ad-foot">
        <span>Mostrando {{ pedidosPagina.length }} de {{ pedidosFiltrados.length }} pedidos</span>
        <div class="ad-pager">
          <button class="ad-btn ad-btn-outline ad-btn-sm" :disabled="pagina <= 1" @click="pagina--">Anterior</button>
          <span class="cur">{{ pagina }} / {{ totalPaginas }}</span>
          <button class="ad-btn ad-btn-outline ad-btn-sm" :disabled="pagina >= totalPaginas" @click="pagina++">Siguiente</button>
        </div>
      </div>
    </div>

    <div class="ad-callout info">
      <Icon name="info" /> Al marcar un pedido como <strong>Recibido</strong>, el sistema suma automáticamente las cantidades al stock y registra el movimiento en el Kardex.
    </div>

    <!-- ============ MODAL: NUEVO PEDIDO ============ -->
    <div v-if="modalNuevo" class="ad-overlay" @click.self="modalNuevo = false">
      <form class="ad-modal xl" @submit.prevent="guardarPedido">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Pedidos / Nuevo pedido</div>
          <h2 class="ad-modal-title">Nuevo pedido a proveedor</h2>
          <p class="ad-modal-sub">Prepara la reposición. El pedido se creará como pendiente.</p>
          <button type="button" class="ad-modal-x" @click="modalNuevo = false"><Icon name="x" /></button>
        </div>

        <div class="ad-modal-body">
          <div v-if="errorModal" class="ad-error">{{ errorModal }}</div>

          <div>
            <label class="ad-label">Proveedor *</label>
            <select v-model="nuevoPedido.id_proveedor" class="ad-select" required>
              <option disabled value="">Seleccione un proveedor</option>
              <option v-for="pr in proveedores" :key="pr.id_proveedor" :value="pr.id_proveedor">{{ pr.nombre }}</option>
            </select>
          </div>

          <div class="ad-grid2">
            <div>
              <label class="ad-label">Fecha del pedido *</label>
              <input v-model="nuevoPedido.fecha" type="date" class="ad-input" required />
            </div>
            <div>
              <label class="ad-label">Entrega estimada *</label>
              <input v-model="nuevoPedido.fecha_estimada_entrega" type="date" :min="nuevoPedido.fecha" class="ad-input" required />
            </div>
          </div>

          <div class="flex items-center justify-between" style="margin-top: 4px">
            <h3 class="ad-strong" style="font-size: 14px">Productos del pedido</h3>
            <button type="button" class="ad-btn ad-btn-outline ad-btn-sm" @click="agregarLinea"><Icon name="plus" /> Añadir producto</button>
          </div>

          <div class="ad-table-wrap" style="border: 1px solid var(--ad-border); border-radius: 10px">
            <table class="ad-table">
              <thead>
                <tr>
                  <th>Producto</th>
                  <th style="width: 100px">Cantidad</th>
                  <th style="width: 120px">P. unitario</th>
                  <th class="num" style="width: 100px">Importe</th>
                  <th style="width: 40px"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(d, idx) in nuevoPedido.detalles" :key="idx">
                  <td>
                    <select v-model="d.id_producto" class="ad-select" required style="height: 36px" @change="autocompletarPrecio(d)">
                      <option disabled value="">Seleccione producto</option>
                      <option v-for="pr in productos" :key="pr.id_producto" :value="pr.id_producto">{{ pr.nombre }}{{ pr.codigo ? ' · ' + pr.codigo : '' }}</option>
                    </select>
                  </td>
                  <td><input v-model.number="d.cantidad" type="number" min="1" class="ad-input" style="height: 36px" required /></td>
                  <td><input v-model.number="d.precio_unitario" type="number" min="0" step="0.01" class="ad-input" style="height: 36px" required /></td>
                  <td class="num ad-strong" style="white-space: nowrap">S/ {{ formatear(importeLinea(d)) }}</td>
                  <td>
                    <button type="button" class="ad-modal-x" style="position: static" title="Quitar" @click="quitarLinea(idx)"><Icon name="trash" /></button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="ad-panel flex items-center justify-between gap-3">
            <span class="ad-muted" style="font-size: 12px">{{ nuevoPedido.detalles.length }} {{ nuevoPedido.detalles.length === 1 ? 'producto' : 'productos' }} · {{ totalUnidades }} unidades · Importes en soles</span>
            <div style="text-align: right">
              <div class="ad-muted" style="font-size: 10.5px; letter-spacing: .05em">TOTAL DEL PEDIDO</div>
              <div class="ad-num" style="font-size: 24px; font-weight: 600">S/ {{ formatear(totalPedido) }}</div>
            </div>
          </div>
          <p class="ad-muted" style="font-size: 12px">La creación del pedido no modifica el stock hasta que se marque como Recibido.</p>
        </div>

        <div class="ad-modal-foot">
          <span>Los campos marcados con * son obligatorios</span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-outline" @click="modalNuevo = false">Cancelar</button>
            <button type="submit" class="ad-btn ad-btn-primary" :disabled="guardando">{{ guardando ? 'Guardando...' : 'Crear pedido' }}</button>
          </div>
        </div>
      </form>
    </div>

    <!-- ============ MODAL: DETALLE DEL PEDIDO ============ -->
    <div v-if="pedidoDetalle" class="ad-overlay" @click.self="pedidoDetalle = null">
      <div class="ad-modal wide">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Orden de compra</div>
          <h2 class="ad-modal-title">{{ numeroPedido(pedidoDetalle.id_pedido) }} · {{ pedidoDetalle.proveedor?.nombre }}</h2>
          <p class="ad-modal-sub">
            Fecha: {{ formatearFecha(pedidoDetalle.fecha) }} · Responsable: {{ pedidoDetalle.usuario?.nombre || 'Sistema' }}
          </p>
          <button type="button" class="ad-modal-x" @click="pedidoDetalle = null"><Icon name="x" /></button>
        </div>

        <div class="ad-modal-body">
          <div class="ad-panel flex items-center justify-between gap-4 flex-wrap">
            <div>
              <div class="ad-muted" style="font-size: 11px">ESTADO ACTUAL</div>
              <span class="ad-badge" style="margin-top: 4px" :class="claseEstado(pedidoDetalle.estado)">
                {{ etiquetaEstado(pedidoDetalle.estado) }}
              </span>
            </div>
            <div>
              <div class="ad-muted" style="font-size: 11px">ENTREGA ESTIMADA</div>
              <div class="ad-strong" style="font-size: 13px; margin-top: 4px">
                {{ pedidoDetalle.fecha_estimada_entrega ? formatearFecha(pedidoDetalle.fecha_estimada_entrega) : 'No definida' }}
              </div>
            </div>
            <div style="text-align: right">
              <div class="ad-muted" style="font-size: 11px">TOTAL ORDEN</div>
              <div class="ad-strong ad-num" style="font-size: 20px">S/ {{ formatear(pedidoDetalle.total) }}</div>
            </div>
          </div>

          <div class="ad-table-wrap" style="border: 1px solid var(--ad-border); border-radius: 10px">
            <table class="ad-table">
              <thead>
                <tr>
                  <th>Código</th>
                  <th>Producto</th>
                  <th class="num">Cantidad</th>
                  <th class="num">P. Unitario</th>
                  <th class="num">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="det in pedidoDetalle.detalles || []" :key="det.id_detalle">
                  <td class="ad-muted">{{ det.producto?.codigo || '—' }}</td>
                  <td class="ad-strong">{{ det.producto?.nombre || 'Producto' }}</td>
                  <td class="num">{{ det.cantidad }} un.</td>
                  <td class="num">S/ {{ formatear(det.precio_unitario) }}</td>
                  <td class="num ad-strong">S/ {{ formatear(det.subtotal ?? (det.cantidad * det.precio_unitario)) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="ad-modal-foot">
          <span>{{ (pedidoDetalle.detalles || []).length }} líneas registradas</span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-outline" @click="descargarOrdenPdf(pedidoDetalle)">
              <Icon name="file" /> Descargar PDF
            </button>
            <button type="button" class="ad-btn ad-btn-outline" @click="imprimirOrden(pedidoDetalle)">
              <Icon name="printer" /> Imprimir orden
            </button>
            <button type="button" class="ad-btn ad-btn-primary" @click="pedidoDetalle = null">Cerrar</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ============ MODAL: CONFIRMAR CAMBIO DE ESTADO ============ -->
    <div v-if="confirmacionEstado" class="ad-overlay" @click.self="confirmacionEstado = null">
      <div class="ad-modal" style="max-width: 450px">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Pedidos / Confirmar acción</div>
          <h2 class="ad-modal-title">
            {{ confirmacionEstado.estado === 'recibido' ? 'Confirmar recepción de pedido' : 'Cancelar pedido' }}
          </h2>
          <p class="ad-modal-sub">
            <template v-if="confirmacionEstado.estado === 'recibido'">
              Al confirmar el pedido <strong>{{ numeroPedido(confirmacionEstado.pedido.id_pedido) }}</strong> como recibido, las unidades de todos sus productos se sumarán al inventario y no podrá revertirse.
            </template>
            <template v-else>
              ¿Deseas cancelar el pedido <strong>{{ numeroPedido(confirmacionEstado.pedido.id_pedido) }}</strong>? Esta acción es definitiva.
            </template>
          </p>
          <button type="button" class="ad-modal-x" @click="confirmacionEstado = null"><Icon name="x" /></button>
        </div>
        <div class="ad-modal-body" style="padding-top: 12px"></div>
        <div class="ad-modal-foot">
          <span>Estado final</span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-outline" @click="confirmacionEstado = null">Volver</button>
            <button
              type="button"
              class="ad-btn"
              :class="confirmacionEstado.estado === 'cancelado' ? 'ad-btn-danger' : 'ad-btn-primary'"
              :disabled="guardando"
              @click="confirmarCambioEstado"
            >
              {{ guardando ? 'Procesando...' : 'Confirmar' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Cierra el menú de estado al hacer clic fuera -->
    <div v-if="menuAbierto !== null" style="position: fixed; inset: 0; z-index: 5" @click="menuAbierto = null"></div>
  </div>
</template>

<script setup>
import { onMounted, ref, computed, watch } from 'vue'
import api from '../services/api'
import { mensajeError } from '../services/errores'
import { useAuthStore } from '../stores/auth'
import { useAlertasStore } from '../stores/alertas'
import { useToastStore } from '../stores/toast'
import { escapeHtml, formatearMoneda, formatearFechaCorta, descargarBlob } from '../utils/format'
import Icon from '../components/Icon.vue'

const auth = useAuthStore()
const alertasStore = useAlertasStore()
const toast = useToastStore()

const pedidos = ref([])
const resumen = ref({})
const filtroEstado = ref('')
const busqueda = ref('')
const proveedores = ref([])
const productos = ref([])
const cargando = ref(true)
const guardando = ref(false)
const pagina = ref(1)
const POR_PAGINA = 10
const menuAbierto = ref(null)

const modalNuevo = ref(false)
const errorModal = ref('')
const nuevoPedido = ref({ id_proveedor: '', fecha: '', fecha_estimada_entrega: '', detalles: [] })
const pedidoDetalle = ref(null)
const confirmacionEstado = ref(null)

const etiquetas = { pendiente: 'Pendiente', en_camino: 'En camino', recibido: 'Recibido', cancelado: 'Cancelado' }
function etiquetaEstado(e) { return etiquetas[e] || e }

function claseEstado(estado) {
  const e = (estado || '').toLowerCase()
  if (e === 'en_camino') return 'info'
  if (e === 'pendiente') return 'warn'
  if (e === 'recibido') return 'ok'
  return 'neutral'
}

function numeroPedido(id) {
  return 'OC-' + String(id).padStart(4, '0')
}

function formatear(val) {
  return formatearMoneda(val)
}

function formatearFecha(f) {
  return formatearFechaCorta(f)
}

const pedidosFiltrados = computed(() => {
  const t = busqueda.value.trim().toLowerCase()
  if (!t) return pedidos.value
  return pedidos.value.filter(p =>
    numeroPedido(p.id_pedido).toLowerCase().includes(t) ||
    (p.proveedor?.nombre || '').toLowerCase().includes(t)
  )
})

const totalPaginas = computed(() => Math.max(1, Math.ceil(pedidosFiltrados.value.length / POR_PAGINA)))
const pedidosPagina = computed(() => {
  const ini = (pagina.value - 1) * POR_PAGINA
  return pedidosFiltrados.value.slice(ini, ini + POR_PAGINA)
})
watch(busqueda, () => { pagina.value = 1 })

async function cargarPedidos() {
  cargando.value = true
  try {
    const { data } = await api.get('/pedidos', {
      params: { estado: filtroEstado.value || undefined, per_page: 200 },
    })
    pedidos.value = data.pedidos.data ?? data.pedidos
    resumen.value = data.resumen_estados || {}
    if (pagina.value > totalPaginas.value) pagina.value = totalPaginas.value
  } catch (error) {
    toast.error(mensajeError(error, 'Error al cargar los pedidos.'))
  } finally {
    cargando.value = false
  }
}

function cambiarFiltro() {
  pagina.value = 1
  cargarPedidos()
}

async function cargarProveedores() {
  try {
    const { data } = await api.get('/proveedores')
    proveedores.value = data
  } catch (error) {
    console.error('Error al cargar proveedores:', error)
  }
}

async function cargarProductosBase() {
  try {
    const { data } = await api.get('/productos', { params: { per_page: 200 } })
    productos.value = data.data ?? data
  } catch (error) {
    console.error('Error al cargar productos base:', error)
  }
}

function abrirModalNuevoPedido() {
  nuevoPedido.value = { id_proveedor: '', fecha: new Date().toISOString().slice(0, 10), fecha_estimada_entrega: '', detalles: [] }
  agregarLinea()
  errorModal.value = ''
  modalNuevo.value = true
}

function agregarLinea() {
  nuevoPedido.value.detalles.push({ id_producto: '', cantidad: 1, precio_unitario: 0 })
}

function quitarLinea(idx) {
  nuevoPedido.value.detalles.splice(idx, 1)
}

function autocompletarPrecio(detalle) {
  if (Number(detalle.precio_unitario) > 0) return
  const prod = productos.value.find(p => p.id_producto === detalle.id_producto)
  if (prod) {
    detalle.precio_unitario = Number((Number(prod.precio) * 0.75).toFixed(2))
  }
}

function importeLinea(d) {
  return Number(d.cantidad || 0) * Number(d.precio_unitario || 0)
}

const totalPedido = computed(() => nuevoPedido.value.detalles.reduce((s, d) => s + importeLinea(d), 0))
const totalUnidades = computed(() => nuevoPedido.value.detalles.reduce((s, d) => s + Number(d.cantidad || 0), 0))

async function guardarPedido() {
  errorModal.value = ''
  if (!nuevoPedido.value.detalles.length) {
    errorModal.value = 'Agrega al menos un producto al pedido.'
    return
  }
  guardando.value = true
  try {
    await api.post('/pedidos', nuevoPedido.value)
    toast.success('Orden de compra registrada correctamente.')
    modalNuevo.value = false
    await cargarPedidos()
  } catch (e) {
    errorModal.value = mensajeError(e, 'Error al registrar el pedido.')
  } finally {
    guardando.value = false
  }
}

async function verDetallePedido(p) {
  try {
    const { data } = await api.get(`/pedidos/${p.id_pedido}`)
    pedidoDetalle.value = data
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo cargar el detalle del pedido.'))
  }
}

function solicitarCambioEstado(pedido, nuevoEstado) {
  menuAbierto.value = null
  if (nuevoEstado === 'en_camino') {
    cambiarEstado(pedido, nuevoEstado)
  } else {
    confirmacionEstado.value = { pedido, estado: nuevoEstado }
  }
}

async function confirmarCambioEstado() {
  if (!confirmacionEstado.value) return
  const { pedido, estado } = confirmacionEstado.value
  await cambiarEstado(pedido, estado)
  confirmacionEstado.value = null
}

async function cambiarEstado(pedido, nuevoEstado) {
  guardando.value = true
  try {
    await api.patch(`/pedidos/${pedido.id_pedido}/estado`, { estado: nuevoEstado })
    toast.success(
      nuevoEstado === 'recibido'
        ? `Pedido ${numeroPedido(pedido.id_pedido)} recibido e inventario actualizado.`
        : `Estado actualizado a "${etiquetaEstado(nuevoEstado)}".`
    )
    await cargarPedidos()
    if (nuevoEstado === 'recibido') {
      alertasStore.cargarResumen()
    }
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo actualizar el estado del pedido.'))
  } finally {
    guardando.value = false
  }
}

async function exportarPedidosCsv() {
  try {
    const response = await api.get('/pedidos/exportar', {
      params: { estado: filtroEstado.value || undefined },
      responseType: 'blob',
    })
    descargarBlob(response, 'reporte_pedidos.csv')
    toast.success('Listado de pedidos exportado.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo exportar los pedidos.'))
  }
}

async function descargarOrdenPdf(p) {
  if (!p?.id_pedido) return
  try {
    const response = await api.get(`/pedidos/${p.id_pedido}/pdf`, { responseType: 'blob' })
    descargarBlob(response, `orden_${numeroPedido(p.id_pedido)}.pdf`, 'application/pdf')
    toast.success('Orden de compra en PDF descargada.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo descargar el PDF de la orden.'))
  }
}

function imprimirOrden(p) {
  const win = window.open('', '_blank', 'width=720,height=700')
  if (!win) {
    toast.warning('Permite las ventanas emergentes para imprimir la orden.')
    return
  }

  const filas = (p.detalles || []).map(d => `
    <tr>
      <td>${escapeHtml(d.producto?.codigo || '—')}</td>
      <td>${escapeHtml(d.producto?.nombre || 'Producto')}</td>
      <td style="text-align:right">${escapeHtml(d.cantidad)}</td>
      <td style="text-align:right">S/ ${escapeHtml(formatear(d.precio_unitario))}</td>
      <td style="text-align:right"><b>S/ ${escapeHtml(formatear(d.subtotal ?? (d.cantidad * d.precio_unitario)))}</b></td>
    </tr>
  `).join('')

  win.document.open()
  win.document.write(`
    <!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>${escapeHtml(numeroPedido(p.id_pedido))}</title>
    <style>
      body{font-family:Arial,sans-serif;padding:28px;color:#1c2a23;font-size:13px}
      h1{margin:0 0 4px;font-size:20px}
      table{width:100%;border-collapse:collapse;margin-top:18px}
      th,td{border-bottom:1px solid #ddd;padding:8px;text-align:left}
      th{background:#f1f4f2;font-size:11px;text-transform:uppercase}
    </style></head><body>
    <h1>D' Todo Minimarket · Orden de Compra ${escapeHtml(numeroPedido(p.id_pedido))}</h1>
    <p><strong>Proveedor:</strong> ${escapeHtml(p.proveedor?.nombre || '')} · <strong>Estado:</strong> ${escapeHtml(etiquetaEstado(p.estado))}</p>
    <p><strong>Fecha:</strong> ${escapeHtml(formatearFecha(p.fecha))} · <strong>Entrega estimada:</strong> ${escapeHtml(p.fecha_estimada_entrega ? formatearFecha(p.fecha_estimada_entrega) : '—')}</p>
    <table><thead><tr><th>Código</th><th>Producto</th><th style="text-align:right">Cant.</th><th style="text-align:right">P. Unit</th><th style="text-align:right">Subtotal</th></tr></thead>
    <tbody>${filas}</tbody></table>
    <p style="text-align:right;font-size:16px;margin-top:16px"><strong>TOTAL: S/ ${escapeHtml(formatear(p.total))}</strong></p>
    <script>window.onload=function(){window.print()}<\/script>
    </body></html>
  `)
  win.document.close()
}

onMounted(() => {
  cargarPedidos()
  cargarProveedores()
  cargarProductosBase()
})
</script>

<style scoped>
.ad-menu {
  position: absolute; z-index: 10; top: calc(100% + 4px); right: 0; min-width: 190px; background: #fff;
  border: 1px solid var(--ad-border); border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,.12); padding: 4px;
}
.ad-menu button {
  display: block; width: 100%; text-align: left; background: none; border: 0; cursor: pointer;
  padding: 8px 12px; border-radius: 6px; font-size: 13px; color: var(--ad-text);
}
.ad-menu button:hover { background: var(--ad-head); }
.ad-menu button.danger { color: var(--ad-danger); }
</style>
