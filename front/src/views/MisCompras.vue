<template>
  <div class="min-h-screen bg-[#F9FBF9] font-sans text-[#234E35] py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

      <div class="flex items-center justify-between flex-wrap gap-4 mb-8">
        <div>
          <p class="text-xs font-extrabold tracking-widest uppercase text-[#3A704F]">Historial de pedidos</p>
          <h1 class="text-3xl font-extrabold mt-1">Mis compras en D' Todo</h1>
          <p class="text-sm text-gray-500 mt-1">Consulta tus comprobantes electrónicos y vuelve a imprimirlos cuando quieras.</p>
        </div>
        <router-link to="/catalogo" class="bg-[#234E35] text-white px-5 py-2.5 rounded-xl text-sm font-bold hover:bg-[#1A3A27] transition">
          ← Ir a la tienda
        </router-link>
      </div>

      <div v-if="cargando" class="bg-white border border-gray-100 rounded-3xl p-10 text-center text-gray-500">
        Cargando tu historial de compras...
      </div>

      <div v-else-if="compras.length === 0" class="bg-white border border-gray-100 rounded-3xl p-12 text-center">
        <h2 class="text-xl font-extrabold mb-2">Aún no tienes compras registradas</h2>
        <p class="text-sm text-gray-500 mb-6">Explora nuestro catálogo y realiza tu primer pedido en línea.</p>
        <router-link to="/catalogo" class="inline-flex bg-[#234E35] text-white px-6 py-3 rounded-xl font-bold text-sm hover:bg-[#1A3A27] transition">
          Explorar catálogo
        </router-link>
      </div>

      <div v-else class="space-y-4">
        <div v-for="c in compras" :key="c.id_venta" class="bg-white border border-gray-100 rounded-2xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div class="flex items-center gap-3">
              <span class="font-extrabold text-base text-[#234E35]">{{ c.comprobante || `BOL-${String(c.id_venta).padStart(6, '0')}` }}</span>
              <span class="ad-badge ok">Confirmada</span>
            </div>
            <p class="text-xs text-gray-500 mt-1">{{ formatearFecha(c.fecha || c.created_at) }} · {{ c.detalles_count ?? (c.detalles?.length || 0) }} productos</p>
          </div>
          <div class="flex items-center justify-between sm:justify-end gap-4">
            <div class="text-right">
              <div class="text-[11px] text-gray-400 font-bold uppercase">Total</div>
              <div class="text-xl font-extrabold ad-num">S/ {{ formatearMoneda(c.total) }}</div>
            </div>
            <div class="flex items-center gap-2">
              <button type="button" class="ad-btn ad-btn-outline ad-btn-sm" @click="descargarPdfCompra(c)">
                <Icon name="file" style="width:14px;height:14px" /> PDF
              </button>
              <button type="button" class="ad-btn ad-btn-outline ad-btn-sm" @click="verComprobante(c)">
                <Icon name="eye" style="width:14px;height:14px" /> Ver detalle
              </button>
            </div>
          </div>
        </div>

        <div class="flex items-center justify-between pt-4 text-xs text-gray-500 font-semibold">
          <span>Mostrando {{ compras.length }} de {{ total }} compras</span>
          <div class="flex gap-2">
            <button type="button" class="ad-btn ad-btn-outline ad-btn-sm" :disabled="pagina <= 1" @click="cargarCompras(pagina - 1)">Anterior</button>
            <button type="button" class="ad-btn ad-btn-outline ad-btn-sm" :disabled="pagina >= totalPaginas" @click="cargarCompras(pagina + 1)">Siguiente</button>
          </div>
        </div>
      </div>

    </div>

    <!-- Modal Detalle Comprobante -->
    <div v-if="compraSeleccionada" class="ad-overlay" @click.self="compraSeleccionada = null">
      <div class="ad-modal wide">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Comprobante electrónico</div>
          <h2 class="ad-modal-title">{{ compraSeleccionada.comprobante || `BOL-${String(compraSeleccionada.id_venta).padStart(6, '0')}` }}</h2>
          <p class="ad-modal-sub">Emitido el {{ formatearFecha(compraSeleccionada.fecha || compraSeleccionada.created_at) }}</p>
          <button type="button" class="ad-modal-x" @click="compraSeleccionada = null"><Icon name="x" /></button>
        </div>

        <div class="ad-modal-body">
          <div class="ad-table-wrap" style="border: 1px solid var(--ad-border); border-radius: 10px">
            <table class="ad-table">
              <thead>
                <tr>
                  <th>Producto</th>
                  <th class="num">Cant.</th>
                  <th class="num">P. Unit</th>
                  <th class="num">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="d in compraSeleccionada.detalles || []" :key="d.id_detalle">
                  <td class="ad-strong">{{ d.producto?.nombre || 'Producto' }}</td>
                  <td class="num">{{ d.cantidad }}</td>
                  <td class="num">S/ {{ formatearMoneda(d.precio_unitario) }}</td>
                  <td class="num ad-strong">S/ {{ formatearMoneda(d.subtotal ?? (d.cantidad * d.precio_unitario)) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="ad-panel flex items-center justify-between">
            <span class="ad-muted" style="font-size: 12px">Incluye IGV (18%)</span>
            <span class="ad-strong ad-num" style="font-size: 20px">Total: S/ {{ formatearMoneda(compraSeleccionada.total) }}</span>
          </div>
        </div>

        <div class="ad-modal-foot">
          <span>D' Todo Minimarket</span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-outline" @click="descargarPdfCompra(compraSeleccionada)">
              <Icon name="file" /> Descargar PDF
            </button>
            <button type="button" class="ad-btn ad-btn-outline" @click="imprimirComprobante(compraSeleccionada)">
              <Icon name="printer" /> Imprimir
            </button>
            <button type="button" class="ad-btn ad-btn-primary" @click="compraSeleccionada = null">Cerrar</button>
          </div>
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
import { escapeHtml, formatearMoneda, formatearFecha, descargarBlob } from '../utils/format'
import Icon from '../components/Icon.vue'

const toast = useToastStore()

const compras = ref([])
const cargando = ref(true)
const pagina = ref(1)
const totalPaginas = ref(1)
const total = ref(0)
const compraSeleccionada = ref(null)

async function cargarCompras(pag = 1) {
  cargando.value = true
  try {
    const { data } = await api.get('/mis-compras', { params: { page: pag, per_page: 10 } })
    compras.value = data.data || []
    pagina.value = data.current_page || 1
    totalPaginas.value = data.last_page || 1
    total.value = data.total || compras.value.length
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo cargar tu historial de compras.'))
  } finally {
    cargando.value = false
  }
}

async function verComprobante(c) {
  try {
    const { data } = await api.get(`/ventas/${c.id_venta}`)
    compraSeleccionada.value = data
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo abrir el comprobante.'))
  }
}

async function descargarPdfCompra(c) {
  if (!c?.id_venta) return
  try {
    const response = await api.get(`/ventas/${c.id_venta}/pdf`, { responseType: 'blob' })
    const nombre = `${c.comprobante || `comprobante_${c.id_venta}`}.pdf`
    descargarBlob(response, nombre, 'application/pdf')
    toast.success('Comprobante PDF descargado.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo descargar el comprobante PDF.'))
  }
}

function imprimirComprobante(v) {
  const win = window.open('', '_blank', 'width=460,height=660')
  if (!win) {
    toast.warning('Permite las ventanas emergentes para imprimir.')
    return
  }
  const nro = escapeHtml(v.comprobante || `BOL-${String(v.id_venta).padStart(6, '0')}`)
  const filas = (v.detalles || []).map(d => `
    <tr><td colspan="2"><b>${escapeHtml(d.producto?.nombre || 'Producto')}</b></td></tr>
    <tr><td>${escapeHtml(d.cantidad)} × S/ ${escapeHtml(formatearMoneda(d.precio_unitario))}</td><td style="text-align:right">S/ ${escapeHtml(formatearMoneda(d.subtotal ?? (d.cantidad * d.precio_unitario)))}</td></tr>
  `).join('')

  win.document.open()
  win.document.write(`<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>${nro}</title>
  <style>body{font-family:'Courier New',monospace;width:320px;margin:0 auto;padding:12px;font-size:12px}.c{text-align:center}.l{border-bottom:1px dashed #000;margin:8px 0}table{width:100%;border-collapse:collapse}td{padding:3px 0;font-size:11px}</style>
  </head><body>
  <div class="c"><b>D' TODO MINIMARKET</b><br>RUC 20123456789<br>Av. Sucre 890 - Pueblo Libre</div><div class="l"></div>
  <div><b>Comprobante:</b> ${nro}</div>
  <div><b>Fecha:</b> ${escapeHtml(formatearFecha(v.fecha || v.created_at))}</div>
  <div><b>Cliente:</b> ${escapeHtml(v.usuario?.nombre || 'Cliente')}</div><div class="l"></div>
  <table><tbody>${filas}</tbody></table><div class="l"></div>
  <div style="text-align:right;font-size:13px"><b>TOTAL: S/ ${escapeHtml(formatearMoneda(v.total))}</b></div>
  <div class="c" style="margin-top:12px">¡Gracias por su compra!</div>
  <script>window.onload=function(){window.print()}<\/script></body></html>`)
  win.document.close()
}

onMounted(() => cargarCompras(1))
</script>
