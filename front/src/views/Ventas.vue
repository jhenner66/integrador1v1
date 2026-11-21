<template>
  <div class="ad-page">

    <!-- Encabezado -->
    <div class="ad-head">
      <div>
        <div class="ad-eyebrow"><Icon name="lock" style="width:12px;height:12px" /> Acceso: Administrador y Vendedor</div>
        <h1 class="ad-title">Ventas y POS</h1>
        <p class="ad-subtitle">Registra ventas en caja, emite comprobantes y consulta la recaudación.</p>
      </div>
      <div class="ad-actions">
        <router-link to="/reportes" class="ad-btn ad-btn-outline" style="text-decoration:none">
          <Icon name="barChart" /> Centro de Reportes
        </router-link>
        <span class="ad-badge neutral" style="font-size: 11px; padding: 7px 12px">Caja principal · {{ auth.usuario?.nombre || 'Usuario' }}</span>
      </div>
    </div>

    <div class="ventas-grid">

      <!-- ============ REGISTRAR NUEVA VENTA ============ -->
      <section v-if="auth.esAdministrador || auth.esVendedor" class="ad-card" style="overflow: hidden">
        <div class="flex items-start justify-between gap-3" style="padding: 20px 22px 14px">
          <div>
            <h2 class="ad-card-title">Registrar nueva venta</h2>
            <p class="ad-card-sub">Busca por nombre, código o lector de barras · precios con IGV</p>
          </div>
          <span class="ad-badge" :class="lineas.length ? 'info' : 'warn'">
            {{ lineas.length ? `${totalUnidades} un. en caja` : 'Sin productos' }}
          </span>
        </div>

        <div style="padding: 0 22px 22px; display: flex; flex-direction: column; gap: 16px">

          <!-- Buscador de producto -->
          <div style="position: relative">
            <form class="flex gap-2 flex-wrap" @submit.prevent="anadirDesdeBusqueda">
              <div class="ad-input-icon" style="flex: 1; min-width: 210px">
                <Icon name="search" />
                <input
                  ref="inputBusquedaProd"
                  v-model="busquedaProducto"
                  type="text"
                  class="ad-input"
                  :placeholder="modoEscaner ? 'Escanea código de barras o ingresa SKU...' : 'Nombre, código o código de barras'"
                  autocomplete="off"
                />
              </div>
              <button
                type="button"
                class="ad-btn"
                :class="modoEscaner ? 'ad-btn-primary' : 'ad-btn-outline'"
                title="Añade automáticamente al detectar código exacto"
                @click="toggleModoEscaner"
              >
                {{ modoEscaner ? 'Escáner ON' : 'Escáner' }}
              </button>
              <button type="submit" class="ad-btn ad-btn-outline"><Icon name="plus" /> Añadir</button>
            </form>
            <div v-if="busquedaProducto.trim() && sugerencias.length" class="sugerencias">
              <button
                v-for="p in sugerencias"
                :key="p.id_producto"
                type="button"
                :disabled="Number(p.stock) <= 0"
                @click="anadirProducto(p)"
              >
                <span>
                  <strong>{{ p.nombre }}</strong>
                  <span class="ad-muted"> · {{ p.codigo }}</span>
                </span>
                <span class="flex items-center gap-2">
                  <span class="ad-num">S/ {{ formatear(p.precio) }}</span>
                  <span v-if="Number(p.stock) <= 0" class="ad-badge danger">Agotado</span>
                  <span v-else class="ad-muted ad-num">{{ p.stock }} un.</span>
                </span>
              </button>
            </div>
          </div>

          <!-- Líneas de la venta -->
          <div class="ad-table-wrap" style="border: 1px solid var(--ad-border); border-radius: 10px">
            <table class="ad-table">
              <thead>
                <tr>
                  <th>Producto</th>
                  <th class="num">Precio</th>
                  <th>Cant.</th>
                  <th class="num">Importe</th>
                  <th style="width: 30px"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="lineas.length === 0">
                  <td colspan="5" class="ad-empty" style="padding: 24px">Busca un producto para empezar la venta.</td>
                </tr>
                <tr v-for="l in lineas" :key="l.producto.id_producto">
                  <td class="ad-strong">{{ l.producto.nombre }}</td>
                  <td class="num">S/ {{ formatear(l.producto.precio) }}</td>
                  <td>
                    <div class="stepper">
                      <button type="button" aria-label="Disminuir" @click="cambiarCantidad(l, -1)">−</button>
                      <span class="ad-num">{{ l.cantidad }}</span>
                      <button type="button" aria-label="Aumentar" @click="cambiarCantidad(l, 1)">+</button>
                    </div>
                  </td>
                  <td class="num ad-strong">S/ {{ formatear(Number(l.producto.precio) * l.cantidad) }}</td>
                  <td><button type="button" class="ad-muted" style="background:none;border:0;cursor:pointer;font-size:16px" title="Quitar" @click="quitarLinea(l)">×</button></td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Comprobante -->
          <div>
            <label class="ad-label">Comprobante</label>
            <div class="ad-seg" style="grid-template-columns: 1fr 1fr">
              <button type="button" :class="{ on: nuevaVenta.tipo_comprobante === 'boleta' }" @click="nuevaVenta.tipo_comprobante = 'boleta'">Boleta</button>
              <button type="button" :class="{ on: nuevaVenta.tipo_comprobante === 'factura' }" @click="nuevaVenta.tipo_comprobante = 'factura'">Factura</button>
            </div>
          </div>

          <div v-if="nuevaVenta.tipo_comprobante === 'boleta'" class="ad-grid2" style="grid-template-columns: 1fr 1.6fr">
            <div>
              <label class="ad-label">DNI (opcional)</label>
              <div class="flex gap-2">
                <input v-model.trim="nuevaVenta.dni_ruc" type="text" inputmode="numeric" maxlength="8" class="ad-input" placeholder="Ej: 72839210" />
                <button type="button" class="ad-btn ad-btn-outline" :disabled="consultandoDoc" @click="consultarDocumentoPos('DNI')">
                  {{ consultandoDoc ? '...' : 'RENIEC' }}
                </button>
              </div>
            </div>
            <div>
              <label class="ad-label">Nombre del cliente</label>
              <input v-model.trim="nuevaVenta.nombre_cliente" type="text" class="ad-input" placeholder="Ej: Juan Pérez" />
            </div>
          </div>
          <div v-else class="ad-grid2" style="grid-template-columns: 1fr 1.6fr">
            <div>
              <label class="ad-label">RUC (11 dígitos) *</label>
              <div class="flex gap-2">
                <input v-model.trim="nuevaVenta.dni_ruc" type="text" inputmode="numeric" maxlength="11" class="ad-input" placeholder="Ej: 20601234565" />
                <button type="button" class="ad-btn ad-btn-outline" :disabled="consultandoDoc" @click="consultarDocumentoPos('RUC')">
                  {{ consultandoDoc ? '...' : 'SUNAT' }}
                </button>
              </div>
            </div>
            <div>
              <label class="ad-label">
                Razón social *
                <span v-if="estadoSunat" class="ad-badge ok" style="margin-left: 6px">{{ estadoSunat }}</span>
              </label>
              <input v-model.trim="nuevaVenta.razon_social" type="text" class="ad-input" placeholder="Ej: Minimarket SAC" />
            </div>
          </div>

          <!-- Método de pago -->
          <div>
            <label class="ad-label">Método de pago</label>
            <div class="ad-seg" style="grid-template-columns: repeat(3, 1fr)">
              <button type="button" :class="{ on: nuevaVenta.metodo_pago === 'efectivo' }" @click="nuevaVenta.metodo_pago = 'efectivo'">Efectivo</button>
              <button type="button" :class="{ on: nuevaVenta.metodo_pago === 'tarjeta' }" @click="nuevaVenta.metodo_pago = 'tarjeta'">Tarjeta</button>
              <button type="button" :class="{ on: nuevaVenta.metodo_pago === 'billetera' }" @click="nuevaVenta.metodo_pago = 'billetera'">Yape / Plin</button>
            </div>
          </div>

          <div v-if="nuevaVenta.metodo_pago === 'efectivo'" class="ad-grid2" style="grid-template-columns: 1fr 1fr; align-items: end">
            <div>
              <label class="ad-label">Importe recibido (S/) *</label>
              <input v-model.number="nuevaVenta.monto_efectivo" type="number" step="0.1" min="0" class="ad-input" placeholder="Ej: 50.00" />
            </div>
            <div class="ad-panel info" style="padding: 8px 14px">
              <div style="font-size: 11px">Vuelto a entregar</div>
              <div class="ad-num" style="font-size: 18px; font-weight: 600">S/ {{ formatear(calcularVuelto) }}</div>
            </div>
          </div>

          <div v-else-if="nuevaVenta.metodo_pago === 'billetera'" class="ad-panel flex items-center gap-4 flex-wrap">
            <img :src="qrYapePos" alt="Código QR Yape/Plin" style="width: 88px; height: 88px; border-radius: 8px; border: 1px solid var(--ad-border)" />
            <div class="flex-1 min-w-[180px]">
              <div class="ad-strong" style="font-size: 13px">Pago con Yape / Plin · S/ {{ formatear(calcularTotalVenta) }}</div>
              <div class="ad-muted" style="font-size: 11.5px; margin: 2px 0 8px">Titular: D' Todo Minimarket S.A.C. · 987 654 321</div>
              <input v-model.trim="nuevaVenta.referencia_pago" type="text" maxlength="20" class="ad-input" style="height: 34px" placeholder="N.º de operación (opcional)" />
            </div>
          </div>

          <div v-else-if="nuevaVenta.metodo_pago === 'tarjeta'" class="ad-panel flex items-center justify-between gap-4 flex-wrap">
            <div style="flex: 1; min-width: 190px">
              <label class="ad-label" style="margin-bottom: 4px">Referencia voucher POS / últimos 4 dígitos (opcional)</label>
              <input v-model.trim="nuevaVenta.referencia_pago" type="text" maxlength="20" class="ad-input" style="height: 34px" placeholder="Ej: VISA *4242 · Lote 012" />
            </div>
          </div>

          <!-- Totales -->
          <div class="ad-panel flex items-center justify-between gap-3 flex-wrap">
            <div class="ad-muted" style="font-size: 12px; line-height: 1.6">
              {{ lineas.length }} {{ lineas.length === 1 ? 'producto' : 'productos' }} · {{ totalUnidades }} unidades<br />
              Op. Gravada: S/ {{ formatear(baseImponible) }} · IGV (18%): S/ {{ formatear(igv) }}
            </div>
            <div style="text-align: right">
              <div class="ad-muted" style="font-size: 10.5px; letter-spacing: .05em">TOTAL A COBRAR</div>
              <div class="ad-num" style="font-size: 26px; font-weight: 600">S/ {{ formatear(calcularTotalVenta) }}</div>
            </div>
          </div>

          <div v-if="errorVenta" class="ad-error">{{ errorVenta }}</div>
          <div v-if="mensajeVenta" class="ad-badge ok" style="padding: 10px 14px; font-size: 12px">{{ mensajeVenta }}</div>

          <div style="display: flex; justify-content: flex-end">
            <button type="button" class="ad-btn ad-btn-primary ad-btn-lg" :disabled="registrando" @click="registrarYImprimirVenta">
              <Icon name="printer" /> {{ registrando ? 'Registrando...' : 'Registrar e imprimir comprobante' }}
            </button>
          </div>
        </div>
      </section>

      <!-- ============ REPORTE DE VENTAS ============ -->
      <div style="display: flex; flex-direction: column; gap: 16px; min-width: 0">
        <section class="ad-card" style="overflow: hidden">
          <div style="padding: 20px 22px 14px">
            <h2 class="ad-card-title">Resumen de ventas</h2>
            <p class="ad-card-sub">Recaudación agrupada por día</p>

            <div class="ad-chips" style="margin-top: 12px">
              <button type="button" class="ad-chip" @click="aplicarPresetFecha(0)">Hoy</button>
              <button type="button" class="ad-chip" @click="aplicarPresetFecha(6)">7 días</button>
              <button type="button" class="ad-chip" @click="aplicarMesActual">Este mes</button>
              <button type="button" class="ad-chip" @click="aplicarPresetFecha(29)">30 días</button>
            </div>

            <div class="ad-grid2" style="margin-top: 12px">
              <div>
                <label class="ad-label">Desde</label>
                <input v-model="fechaInicio" type="date" class="ad-input" />
              </div>
              <div>
                <label class="ad-label">Hasta</label>
                <input v-model="fechaFin" type="date" class="ad-input" />
              </div>
            </div>
            <div class="flex items-center justify-between" style="margin-top: 12px">
              <span class="ad-muted" style="font-size: 12px">{{ diasSeleccionados }} {{ diasSeleccionados === 1 ? 'día' : 'días' }} · Ticket prom. S/ {{ formatear(reporte.ticket_promedio) }}</span>
              <button class="ad-btn ad-btn-primary ad-btn-sm" @click="cargarReporte"><Icon name="filter" /> Filtrar</button>
            </div>
          </div>

          <div class="ad-panel info flex items-center justify-between" style="border-radius: 0; padding: 14px 22px">
            <div>
              <div style="font-size: 10.5px; letter-spacing: .05em">TOTAL RECAUDADO</div>
              <div class="ad-num" style="font-size: 24px; font-weight: 600">S/ {{ formatear(reporte.total_general) }}</div>
            </div>
            <div style="text-align: right">
              <div style="font-size: 10.5px; letter-spacing: .05em">VENTAS</div>
              <div class="ad-num" style="font-size: 24px; font-weight: 600">{{ totalVentas }}</div>
            </div>
          </div>

          <div v-if="ventasPorDiaDesc.length" class="ad-table-wrap">
            <table class="ad-table">
              <thead>
                <tr>
                  <th>Día</th>
                  <th class="num">N.º ventas</th>
                  <th class="num">Total recaudado</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="v in ventasPorDiaDesc" :key="v.dia">
                  <td>{{ etiquetaDia(v.dia) }}</td>
                  <td class="num">{{ v.num_ventas }}</td>
                  <td class="num ad-strong">S/ {{ formatear(v.total) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="ad-empty">No hay ventas registradas en el rango seleccionado.</div>

          <div style="padding: 14px 22px 18px; border-top: 1px solid var(--ad-border)">
            <div class="flex gap-2 flex-wrap">
              <button class="ad-btn ad-btn-outline ad-btn-sm" @click="abrirModalComprobantes"><Icon name="file" /> Comprobantes</button>
              <button class="ad-btn ad-btn-outline ad-btn-sm" @click="exportarPdf"><Icon name="fileSpreadsheet" /> Exportar PDF</button>
              <button class="ad-btn ad-btn-outline ad-btn-sm" @click="exportarExcel"><Icon name="download" /> Exportar CSV</button>
            </div>
          </div>
        </section>

        <div class="ad-callout" style="margin-top: 0; background: #fff; border: 1px solid var(--ad-border)">
          <Icon name="info" /> Los precios unitarios y totales se calculan desde el servidor para garantizar integridad contable.
        </div>
      </div>
    </div>

    <!-- ============ MODAL: COMPROBANTES EMITIDOS ============ -->
    <div v-if="modalComprobantes" class="ad-overlay" @click.self="modalComprobantes = false">
      <div class="ad-modal wide">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Ventas / Comprobantes</div>
          <h2 class="ad-modal-title">Comprobantes emitidos</h2>
          <p class="ad-modal-sub">Ventas del {{ formatearRango() }} · Consulta y reimpresión.</p>
          <button class="ad-modal-x" @click="modalComprobantes = false"><Icon name="x" /></button>
        </div>

        <div class="ad-modal-body">
          <div class="ad-input-icon">
            <Icon name="search" />
            <input v-model="busquedaComprobante" type="text" class="ad-input" placeholder="Buscar número de comprobante o usuario" />
          </div>

          <div class="ad-table-wrap" style="border: 1px solid var(--ad-border); border-radius: 10px">
            <table class="ad-table">
              <thead>
                <tr>
                  <th>Comprobante</th>
                  <th>Emitido por</th>
                  <th>Fecha y hora</th>
                  <th class="num">Ítems</th>
                  <th class="num">Total</th>
                  <th>Acción</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="comprobantesFiltrados.length === 0">
                  <td colspan="6" class="ad-empty">No hay comprobantes registrados.</td>
                </tr>
                <tr v-for="v in comprobantesVisibles" :key="v.id_venta">
                  <td>
                    <div class="ad-strong">{{ numeroComprobante(v) }}</div>
                    <div class="ad-muted" style="font-size: 11px">{{ esFactura(v) ? 'Factura' : 'Boleta' }}</div>
                  </td>
                  <td>{{ v.usuario?.nombre || 'Cliente' }}</td>
                  <td class="ad-muted">{{ formatearFecha(v.fecha || v.created_at) }}</td>
                  <td class="num">{{ v.detalles_count ?? (v.detalles?.length || '—') }}</td>
                  <td class="num ad-strong">S/ {{ formatear(v.total) }}</td>
                  <td style="white-space: nowrap">
                    <div class="flex items-center gap-2">
                      <button class="ad-btn ad-btn-outline ad-btn-sm" @click="reimprimirComprobante(v)">
                        <Icon name="printer" /> Reimprimir
                      </button>
                      <button class="ad-btn ad-btn-outline ad-btn-sm" @click="descargarComprobantePdf(v)">
                        <Icon name="download" /> PDF
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="flex items-center justify-between" style="font-size: 12px">
            <span class="ad-muted">Mostrando {{ comprobantesVisibles.length }} de {{ comprobantesFiltrados.length }} comprobantes · Total: S/ {{ formatear(totalComprobantes) }}</span>
            <button v-if="comprobantesVisibles.length < comprobantesFiltrados.length" class="ad-btn ad-btn-outline ad-btn-sm" @click="limiteComprobantes += 10">Ver más</button>
          </div>
        </div>

        <div class="ad-modal-foot">
          <span>Consulta de registros</span>
          <div class="btns"><button class="ad-btn ad-btn-primary" @click="modalComprobantes = false">Cerrar</button></div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { onMounted, ref, computed, watch, nextTick } from 'vue'
import api from '../services/api'
import { mensajeError } from '../services/errores'
import { useAuthStore } from '../stores/auth'
import { useAlertasStore } from '../stores/alertas'
import { useToastStore } from '../stores/toast'
import { escapeHtml, formatearMoneda, formatearFecha, descargarBlob, generarQrSvg } from '../utils/format'
import Icon from '../components/Icon.vue'

const auth = useAuthStore()
const alertasStore = useAlertasStore()
const toast = useToastStore()

const productos = ref([])
const busquedaProducto = ref('')
const inputBusquedaProd = ref(null)
const modoEscaner = ref(false)
const consultandoDoc = ref(false)
const estadoSunat = ref('')
const lineas = ref([])

function ventaVacia() {
  return {
    metodo_pago: 'efectivo',
    tipo_comprobante: 'boleta',
    dni_ruc: '',
    nombre_cliente: '',
    razon_social: '',
    monto_efectivo: 0,
    referencia_pago: '',
  }
}
const nuevaVenta = ref(ventaVacia())

const errorVenta = ref('')
const mensajeVenta = ref('')
const registrando = ref(false)

const fechaInicio = ref(new Date(Date.now() - 6 * 86400000).toISOString().slice(0, 10))
const fechaFin = ref(new Date().toISOString().slice(0, 10))
const reporte = ref({})

const modalComprobantes = ref(false)
const listaVentas = ref([])
const busquedaComprobante = ref('')
const limiteComprobantes = ref(10)

function formatear(val) {
  return formatearMoneda(val)
}

const sugerencias = computed(() => {
  const t = busquedaProducto.value.trim().toLowerCase()
  if (!t) return []
  return productos.value
    .filter(p =>
      (p.nombre || '').toLowerCase().includes(t) ||
      (p.codigo || '').toLowerCase().includes(t) ||
      (p.codigo_barras || '').toLowerCase().includes(t)
    )
    .slice(0, 8)
})

function anadirProducto(p) {
  if (Number(p.stock) <= 0) {
    errorVenta.value = `"${p.nombre}" está agotado.`
    return
  }
  const existente = lineas.value.find(l => l.producto.id_producto === p.id_producto)
  if (existente) {
    cambiarCantidad(existente, 1)
  } else {
    lineas.value.push({ producto: p, cantidad: 1 })
  }
  busquedaProducto.value = ''
  errorVenta.value = ''
  if (modoEscaner.value) {
    nextTick(() => inputBusquedaProd.value?.focus())
  }
}

function toggleModoEscaner() {
  modoEscaner.value = !modoEscaner.value
  if (modoEscaner.value) {
    toast.info('Modo escáner activado: los códigos exactos se añadirán automáticamente.')
    nextTick(() => inputBusquedaProd.value?.focus())
  }
}

watch(busquedaProducto, (val) => {
  if (!modoEscaner.value) return
  const t = val.trim().toLowerCase()
  if (t.length < 4) return
  const exacto = productos.value.find(
    p => Number(p.stock) > 0 && ((p.codigo_barras || '').toLowerCase() === t || (p.codigo || '').toLowerCase() === t)
  )
  if (exacto) {
    anadirProducto(exacto)
  }
})

async function consultarDocumentoPos(tipo) {
  errorVenta.value = ''
  estadoSunat.value = ''
  const doc = (nuevaVenta.value.dni_ruc || '').trim()
  if (tipo === 'DNI' && !/^\d{8}$/.test(doc)) {
    errorVenta.value = 'Ingresa un DNI de 8 dígitos para consultar RENIEC.'
    return
  }
  if (tipo === 'RUC' && !/^\d{11}$/.test(doc)) {
    errorVenta.value = 'Ingresa un RUC de 11 dígitos para consultar SUNAT.'
    return
  }
  consultandoDoc.value = true
  try {
    const { data } = await api.get(`/consultas/documento/${doc}`)
    if (tipo === 'DNI' && data.nombre_completo) {
      nuevaVenta.value.nombre_cliente = data.nombre_completo
      toast.success('Datos obtenidos desde RENIEC.')
    } else if (tipo === 'RUC' && data.razon_social) {
      nuevaVenta.value.razon_social = data.razon_social
      estadoSunat.value = `${data.estado || 'ACTIVO'} · ${data.condicion || 'HABIDO'}`
      toast.success('RUC verificado en SUNAT.')
    }
  } catch (e) {
    errorVenta.value = mensajeError(e, `No se pudo validar el ${tipo}.`)
  } finally {
    consultandoDoc.value = false
  }
}

function anadirDesdeBusqueda() {
  const t = busquedaProducto.value.trim().toLowerCase()
  if (!t) return
  const exacto = productos.value.find(
    p => (p.codigo_barras || '').toLowerCase() === t || (p.codigo || '').toLowerCase() === t
  )
  const elegido = exacto || sugerencias.value.find(p => Number(p.stock) > 0) || sugerencias.value[0]
  if (elegido) anadirProducto(elegido)
  else errorVenta.value = 'No se encontró ningún producto con ese código o nombre.'
}

function cambiarCantidad(linea, delta) {
  const nueva = linea.cantidad + delta
  if (nueva < 1) return
  const stock = Number(linea.producto.stock)
  if (!Number.isNaN(stock) && nueva > stock) {
    errorVenta.value = `Stock insuficiente de "${linea.producto.nombre}" (disponible: ${stock}).`
    return
  }
  errorVenta.value = ''
  linea.cantidad = nueva
}

function quitarLinea(linea) {
  lineas.value = lineas.value.filter(l => l !== linea)
}

const calcularTotalVenta = computed(() =>
  lineas.value.reduce((s, l) => s + Number(l.producto.precio) * l.cantidad, 0)
)
const totalUnidades = computed(() => lineas.value.reduce((s, l) => s + l.cantidad, 0))
const baseImponible = computed(() => calcularTotalVenta.value / 1.18)
const igv = computed(() => calcularTotalVenta.value - baseImponible.value)

const calcularVuelto = computed(() => {
  const efectivo = Number(nuevaVenta.value.monto_efectivo || 0)
  const total = calcularTotalVenta.value
  return efectivo > total ? efectivo - total : 0
})

const qrYapePos = computed(() =>
  generarQrSvg(`YAPE|987654321|DTODO|${calcularTotalVenta.value.toFixed(2)}`, 120)
)

async function cargarProductos() {
  try {
    const { data } = await api.get('/productos', { params: { per_page: 200 } })
    productos.value = data.data ?? data
  } catch (error) {
    toast.error(mensajeError(error, 'Error al cargar los productos.'))
  }
}

function imprimirTicket(datosVenta, itemsDetalle, total, efectivo, vuelto, nroComprobanteReal, fechaEmitida = null) {
  const ventanaImpresion = window.open('', '_blank', 'width=450,height=680')
  if (!ventanaImpresion) {
    toast.warning('Permite las ventanas emergentes (pop-ups) para imprimir el comprobante.')
    return
  }

  const tipoComp = escapeHtml((datosVenta.tipo_comprobante || 'boleta').toUpperCase())
  const metodoPago = escapeHtml((datosVenta.metodo_pago || 'efectivo').toUpperCase())
  const nroMostrar = escapeHtml(nroComprobanteReal || 'BOL-000000')
  const fechaActual = escapeHtml(fechaEmitida ? new Date(fechaEmitida).toLocaleString('es-PE') : new Date().toLocaleString('es-PE'))

  const filasProductos = itemsDetalle.map(item => `
    <tr><td colspan="2" style="font-weight:bold;">${escapeHtml(item.nombre)}</td></tr>
    <tr><td>${escapeHtml(item.cantidad)} x S/ ${escapeHtml(Number(item.precio).toFixed(2))}</td><td style="text-align:right;">S/ ${escapeHtml((Number(item.cantidad) * Number(item.precio)).toFixed(2))}</td></tr>
  `).join('')

  const totalNum = Number(total || 0)
  const opGravada = (totalNum / 1.18).toFixed(2)
  const igvCalc = (totalNum - (totalNum / 1.18)).toFixed(2)

  const nombreAMostrar = escapeHtml(
    datosVenta.tipo_comprobante === 'factura'
      ? (datosVenta.razon_social || 'SIN RAZON SOCIAL')
      : (datosVenta.nombre_cliente || 'CLIENTE VARIOS')
  )

  const documentoAMostrar = escapeHtml(
    datosVenta.tipo_comprobante === 'factura'
      ? `RUC: ${datosVenta.dni_ruc || '00000000000'}`
      : `DNI: ${datosVenta.dni_ruc || '00000000'}`
  )

  const bloqueEfectivo = datosVenta.metodo_pago === 'efectivo'
    ? `<div>Efectivo Recibido: S/ ${escapeHtml(Number(efectivo || 0).toFixed(2))}</div>
       <div>Vuelto: S/ ${escapeHtml(Number(vuelto || 0).toFixed(2))}</div>`
    : ''

  const htmlTicket = `<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Comprobante ${nroMostrar}</title>
  <style>
    body { font-family: 'Courier New', Courier, monospace; font-size: 12px; width: 320px; margin: 0 auto; padding: 10px; color: #000; background: #fff; }
    .center { text-align: center; }
    .line { border-bottom: 1px dashed #000; margin: 8px 0; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 3px 0; font-size: 11px; }
  </style>
</head>
<body>
  <div class="center" style="font-size: 14px; font-weight: bold;">MINIMARKET D'TODO</div>
  <div class="center">RUC: 20123456789</div>
  <div class="center">Av. Sucre 890 - Pueblo Libre, Lima</div>
  <div class="line"></div>
  <div class="center" style="font-size: 13px; font-weight: bold;">${tipoComp} ELECTRÓNICA</div>
  <div><b>N°: ${nroMostrar}</b></div>
  <div>Fecha: ${fechaActual}</div>
  <div>Cliente: ${nombreAMostrar}</div>
  <div>${documentoAMostrar}</div>
  <div class="line"></div>
  <table>
    <thead>
      <tr><th>Cant. / Descripción</th><th style="text-align:right;">Importe</th></tr>
    </thead>
    <tbody>
      ${filasProductos}
    </tbody>
  </table>
  <div class="line"></div>
  <table>
    <tr><td><b>OP. GRAVADA:</b></td><td style="text-align:right;">S/ ${opGravada}</td></tr>
    <tr><td><b>I.G.V. (18%):</b></td><td style="text-align:right;">S/ ${igvCalc}</td></tr>
    <tr><td><b style="font-size:13px;">TOTAL A PAGAR:</b></td><td style="text-align:right; font-weight:bold; font-size:13px;">S/ ${totalNum.toFixed(2)}</td></tr>
  </table>
  <div class="line"></div>
  <div>Método de Pago: ${metodoPago}</div>
  ${bloqueEfectivo}
  <div class="line"></div>
  <div class="center" style="margin-top: 10px;">¡Gracias por su compra!</div>
  <script>window.onload = function() { window.print(); }<\/script>
</body>
</html>`

  ventanaImpresion.document.open()
  ventanaImpresion.document.write(htmlTicket)
  ventanaImpresion.document.close()
}

async function registrarYImprimirVenta() {
  errorVenta.value = ''
  mensajeVenta.value = ''

  if (lineas.value.length === 0) {
    errorVenta.value = 'Agrega al menos un producto a la venta.'
    return
  }

  if (nuevaVenta.value.tipo_comprobante === 'boleta' && nuevaVenta.value.dni_ruc && !/^\d{8}$/.test(nuevaVenta.value.dni_ruc)) {
    errorVenta.value = 'El DNI debe tener exactamente 8 dígitos numéricos.'
    return
  }

  if (nuevaVenta.value.tipo_comprobante === 'factura') {
    if (!/^\d{11}$/.test(nuevaVenta.value.dni_ruc || '')) {
      errorVenta.value = 'Para emitir factura debe ingresar un RUC válido de 11 dígitos.'
      return
    }
    if (!nuevaVenta.value.razon_social) {
      errorVenta.value = 'Para emitir factura debe ingresar la Razón Social.'
      return
    }
  }

  if (nuevaVenta.value.metodo_pago === 'efectivo' && Number(nuevaVenta.value.monto_efectivo) < calcularTotalVenta.value) {
    errorVenta.value = 'El importe recibido en efectivo es menor al total de la venta.'
    return
  }

  registrando.value = true
  try {
    const itemsParaTicket = lineas.value.map(l => ({
      nombre: l.producto.nombre,
      cantidad: l.cantidad,
      precio: Number(l.producto.precio),
    }))

    const payload = {
      detalles: lineas.value.map(l => ({ id_producto: l.producto.id_producto, cantidad: l.cantidad })),
      tipo_comprobante: nuevaVenta.value.tipo_comprobante,
    }

    const { data } = await api.post('/ventas', payload)

    const comprobanteReal = data.comprobante || numeroComprobante(data)
    mensajeVenta.value = `¡Venta registrada! Comprobante ${comprobanteReal} emitido.`
    toast.success(`Venta ${comprobanteReal} registrada correctamente.`)

    imprimirTicket(
      nuevaVenta.value,
      itemsParaTicket,
      Number(data.total || calcularTotalVenta.value),
      nuevaVenta.value.monto_efectivo,
      calcularVuelto.value,
      comprobanteReal,
      data.fecha
    )

    lineas.value = []
    nuevaVenta.value = ventaVacia()
    estadoSunat.value = ''

    cargarProductos()
    cargarReporte()
    alertasStore.cargarResumen()
  } catch (e) {
    errorVenta.value = mensajeError(e, 'Error al registrar la venta en el servidor.')
  } finally {
    registrando.value = false
  }
}

function aFecha(dia) {
  const [y, m, d] = String(dia).slice(0, 10).split('-').map(Number)
  return new Date(y, (m || 1) - 1, d || 1)
}

function etiquetaDia(dia) {
  const f = aFecha(dia)
  const sem = f.toLocaleDateString('es-PE', { weekday: 'short' }).replace('.', '')
  const mes = f.toLocaleDateString('es-PE', { month: 'short' }).replace('.', '')
  return `${sem.charAt(0).toUpperCase()}${sem.slice(1)} ${f.getDate()} ${mes}`
}

function aplicarPresetFecha(diasAtras) {
  const hoy = new Date()
  const inicio = new Date(hoy.getTime() - diasAtras * 86400000)
  fechaInicio.value = inicio.toISOString().slice(0, 10)
  fechaFin.value = hoy.toISOString().slice(0, 10)
  cargarReporte()
}

function aplicarMesActual() {
  const hoy = new Date()
  const inicio = new Date(hoy.getFullYear(), hoy.getMonth(), 1)
  fechaInicio.value = inicio.toISOString().slice(0, 10)
  fechaFin.value = hoy.toISOString().slice(0, 10)
  cargarReporte()
}

const diasSeleccionados = computed(() => {
  if (!fechaInicio.value || !fechaFin.value) return 0
  const dias = Math.round((aFecha(fechaFin.value) - aFecha(fechaInicio.value)) / 86400000) + 1
  return Math.max(dias, 0)
})

const ventasPorDiaDesc = computed(() => [...(reporte.value.ventas_por_dia || [])].reverse())
const totalVentas = computed(() => (reporte.value.ventas_por_dia || []).reduce((s, v) => s + Number(v.num_ventas || 0), 0))

async function cargarReporte() {
  try {
    const { data } = await api.get('/ventas/reporte', {
      params: { fecha_inicio: fechaInicio.value, fecha_fin: fechaFin.value },
    })
    reporte.value = data
  } catch (error) {
    toast.error(mensajeError(error, 'Error al cargar el reporte de ventas.'))
  }
}

function formatearRango() {
  const fmt = (d) => aFecha(d).toLocaleDateString('es-PE', { day: 'numeric', month: 'long', year: 'numeric' })
  return fechaInicio.value === fechaFin.value ? fmt(fechaInicio.value) : `${fmt(fechaInicio.value)} al ${fmt(fechaFin.value)}`
}

function esFactura(v) {
  return String(v.comprobante || '').startsWith('FAC-')
}

function numeroComprobante(v) {
  if (v.comprobante) return v.comprobante
  return `BOL-${String(v.id_venta).padStart(6, '0')}`
}

const comprobantesFiltrados = computed(() => {
  const t = busquedaComprobante.value.trim().toLowerCase()
  if (!t) return listaVentas.value
  return listaVentas.value.filter(v =>
    numeroComprobante(v).toLowerCase().includes(t) ||
    String(v.usuario?.nombre || '').toLowerCase().includes(t) ||
    String(v.usuario?.dni || '').toLowerCase().includes(t)
  )
})
const comprobantesVisibles = computed(() => comprobantesFiltrados.value.slice(0, limiteComprobantes.value))
const totalComprobantes = computed(() => comprobantesFiltrados.value.reduce((s, v) => s + Number(v.total || 0), 0))
watch(busquedaComprobante, () => { limiteComprobantes.value = 10 })

async function abrirModalComprobantes() {
  try {
    const { data } = await api.get('/ventas', {
      params: { fecha_inicio: fechaInicio.value, fecha_fin: fechaFin.value, per_page: 200 },
    })
    listaVentas.value = data.data || data
    busquedaComprobante.value = ''
    limiteComprobantes.value = 10
    modalComprobantes.value = true
  } catch (error) {
    toast.error(mensajeError(error, 'No se pudo obtener el historial de comprobantes.'))
  }
}

async function reimprimirComprobante(venta) {
  try {
    const { data } = await api.get(`/ventas/${venta.id_venta}`)
    const items = (data.detalles || []).map(d => ({
      nombre: d.producto?.nombre || 'Producto',
      cantidad: d.cantidad,
      precio: Number(d.precio_unitario || 0),
    }))
    const esFac = esFactura(data)

    imprimirTicket(
      {
        tipo_comprobante: esFac ? 'factura' : 'boleta',
        dni_ruc: data.usuario?.dni || '',
        nombre_cliente: data.usuario?.nombre || 'CLIENTE VARIOS',
        razon_social: data.usuario?.nombre || 'CLIENTE',
        metodo_pago: 'registrado',
      },
      items,
      Number(data.total || 0),
      Number(data.total || 0),
      0,
      numeroComprobante(data),
      data.fecha
    )
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo cargar el detalle del comprobante.'))
  }
}

async function exportarExcel() {
  try {
    const response = await api.get('/ventas/exportar/excel', {
      params: { fecha_inicio: fechaInicio.value, fecha_fin: fechaFin.value },
      responseType: 'blob',
    })
    descargarBlob(response, 'reporte_ventas.csv')
    toast.success('Reporte CSV de ventas descargado.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo exportar el archivo.'))
  }
}

async function exportarPdf() {
  try {
    const response = await api.get('/ventas/exportar/pdf', {
      params: { fecha_inicio: fechaInicio.value, fecha_fin: fechaFin.value },
      responseType: 'blob',
    })
    descargarBlob(response, 'reporte_ventas.pdf', 'application/pdf')
    toast.success('Reporte PDF de ventas descargado.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo generar el PDF de ventas.'))
  }
}

async function descargarComprobantePdf(venta) {
  try {
    const response = await api.get(`/ventas/${venta.id_venta}/pdf`, {
      responseType: 'blob',
    })
    descargarBlob(response, `${numeroComprobante(venta)}.pdf`, 'application/pdf')
    toast.success(`Comprobante ${numeroComprobante(venta)}.pdf descargado.`)
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo descargar el PDF del comprobante.'))
  }
}

onMounted(() => {
  cargarProductos()
  cargarReporte()
})
</script>

<style scoped>
.ventas-grid { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); gap: 20px; align-items: start; }
.stepper { display: inline-flex; align-items: center; border: 1px solid var(--ad-border); border-radius: 6px; overflow: hidden; }
.stepper button { width: 26px; height: 28px; background: #fff; border: 0; cursor: pointer; color: var(--ad-brand); font-size: 14px; }
.stepper button:hover { background: var(--ad-head); }
.stepper span { min-width: 28px; text-align: center; font-weight: 600; font-size: 12px; }
.sugerencias {
  position: absolute; z-index: 20; left: 0; right: 0; top: calc(100% + 4px); background: #fff;
  border: 1px solid var(--ad-border); border-radius: 10px; box-shadow: 0 12px 30px rgba(0,0,0,.12); padding: 4px; max-height: 260px; overflow-y: auto;
}
.sugerencias button {
  display: flex; justify-content: space-between; align-items: center; gap: 12px; width: 100%; text-align: left; background: none; border: 0;
  cursor: pointer; padding: 9px 12px; border-radius: 6px; font-size: 13px;
}
.sugerencias button:hover:not(:disabled) { background: var(--ad-head); }
.sugerencias button:disabled { opacity: .55; cursor: not-allowed; }
@media (max-width: 1000px) {
  .ventas-grid { grid-template-columns: minmax(0, 1fr); }
}
</style>
