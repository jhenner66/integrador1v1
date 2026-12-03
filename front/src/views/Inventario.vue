<template>
  <div class="ad-page">

    <!-- Encabezado -->
    <div class="ad-head">
      <div>
        <div class="ad-eyebrow"><Icon name="lock" style="width:12px;height:12px" /> Acceso: Administrador y Almacén</div>
        <h1 class="ad-title">Inventario</h1>
        <p class="ad-subtitle">Consulta productos, controla existencias, vencimientos y registra movimientos.</p>
      </div>
      <div class="ad-actions">
        <button class="ad-btn ad-btn-outline" :disabled="exportandoPdf" @click="exportarInventarioPdf">
          <Icon name="file" /> {{ exportandoPdf ? 'Generando PDF...' : 'Exportar PDF' }}
        </button>
        <button class="ad-btn ad-btn-outline" @click="abrirReporte"><Icon name="history" /> Kardex / Movimientos</button>
        <button class="ad-btn ad-btn-primary" @click="abrirModalNuevo"><Icon name="plus" /> Nuevo producto</button>
      </div>
    </div>

    <!-- Resumen -->
    <div class="ad-card flex items-center justify-between flex-wrap gap-3" style="padding: 14px 22px; margin-bottom: 18px; font-size: 13px">
      <div class="flex items-center gap-6 flex-wrap">
        <span class="ad-strong ad-num">{{ productosActivosCount }} productos activos</span>
        <span :class="criticos > 0 ? 'ad-danger-text' : 'ad-muted'" class="ad-num">{{ criticos }} con stock crítico</span>
        <span :class="porVencerCount > 0 ? 'ad-badge warn' : 'ad-muted'" class="ad-num">{{ porVencerCount }} por vencer / vencidos</span>
        <span class="ad-muted ad-num">{{ categorias.length }} categorías</span>
      </div>
      <span class="ad-muted flex items-center gap-2" style="font-size: 12px">
        <Icon name="cloud" style="width:14px;height:14px" /> Sincronizado · {{ horaSync }}
      </span>
    </div>

    <!-- Catálogo de productos -->
    <div class="ad-card" style="overflow: hidden">
      <div style="padding: 20px 22px 16px">
        <div class="flex items-start justify-between gap-3 flex-wrap">
          <div>
            <h2 class="ad-card-title">Catálogo de productos</h2>
            <p class="ad-card-sub">Precios de venta en soles · stock en unidades</p>
          </div>
          <div class="ad-chips">
            <button
              v-for="chip in chipsFiltro"
              :key="chip.id"
              type="button"
              class="ad-chip"
              :class="{ active: chipActivo === chip.id }"
              @click="seleccionarChip(chip.id)"
            >
              {{ chip.label }}
            </button>
          </div>
        </div>

        <form class="flex gap-3 flex-wrap" style="margin-top: 16px" @submit.prevent="aplicarBusqueda">
          <div class="ad-input-icon" style="flex: 1; min-width: 220px">
            <Icon name="search" />
            <input v-model="busqueda" type="text" class="ad-input" placeholder="Buscar por nombre, código o código de barras" />
          </div>
          <select v-model="categoriaFiltro" class="ad-select" style="width: 200px">
            <option value="">Todas las categorías</option>
            <option v-for="cat in categorias" :key="cat.id_categoria" :value="cat.id_categoria">{{ cat.nombre }}</option>
          </select>
          <select v-model="orden" class="ad-select" style="width: 170px">
            <option value="nombre_asc">Nombre (A-Z)</option>
            <option value="stock_asc">Menor stock</option>
            <option value="precio_asc">Menor precio</option>
            <option value="precio_desc">Mayor precio</option>
          </select>
          <button type="submit" class="ad-btn ad-btn-outline">Buscar</button>
        </form>
      </div>

      <div v-if="cargando" class="ad-empty">Cargando inventario...</div>
      <div v-else class="ad-table-wrap">
        <table class="ad-table">
          <thead>
            <tr>
              <th>Código</th>
              <th>Producto</th>
              <th>Categoría</th>
              <th class="num">Precio</th>
              <th>Stock</th>
              <th>Vencimiento</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="productosFiltrados.length === 0">
              <td colspan="7" class="ad-empty">No se encontraron productos con los filtros actuales.</td>
            </tr>
            <tr v-for="p in productosPagina" :key="p.id_producto">
              <td class="ad-muted">
                <div>{{ p.codigo }}</div>
                <div v-if="p.codigo_barras" style="font-size: 10.5px">{{ p.codigo_barras }}</div>
              </td>
              <td>
                <div class="flex items-center gap-3">
                  <img
                    :src="obtenerImagenProducto(p)"
                    :alt="p.nombre"
                    referrerpolicy="no-referrer"
                    loading="lazy"
                    style="width:38px;height:38px;object-fit:contain;background:#fff;border:1px solid var(--ad-border);border-radius:8px;padding:3px;flex:none"
                    @error="manejarErrorImagen"
                  />
                  <div>
                    <div class="ad-strong">{{ p.nombre }}</div>
                    <div v-if="p.descripcion" class="ad-muted" style="font-size: 11px">{{ p.descripcion }}</div>
                    <div v-if="!p.activo" class="ad-badge neutral" style="margin-top: 3px">Dado de baja</div>
                  </div>
                </div>
              </td>
              <td>{{ obtenerNombreCategoria(p.id_categoria) }}</td>
              <td class="num ad-strong">S/ {{ formatear(p.precio) }}</td>
              <td>
                <span :class="esCritico(p) ? 'ad-danger-text' : ''" class="ad-num">{{ p.stock }} un.</span>
                <span v-if="p.activo && esCritico(p)" class="ad-badge danger" style="margin-left: 6px">
                  {{ Number(p.stock) === 0 ? 'Agotado' : (Number(p.stock) < Number(p.stock_minimo) ? 'Bajo mínimo' : 'En mínimo') }}
                </span>
              </td>
              <td>
                <span v-if="!p.fecha_vencimiento" class="ad-muted">—</span>
                <span v-else class="ad-badge" :class="claseVencimiento(p.fecha_vencimiento)">
                  {{ formatearFechaCorta(p.fecha_vencimiento) }}
                </span>
              </td>
              <td style="white-space: nowrap">
                <template v-if="p.activo">
                  <button class="ad-btn ad-btn-outline ad-btn-sm" title="Ajustar stock" @click="abrirModalMovimiento(p)">± Stock</button>
                  <button class="ad-link ok" style="margin-left: 6px" @click="editarProducto(p)">Editar</button>
                  <button v-if="auth.esAdministrador" class="ad-link danger" @click="pedirBaja(p)">Baja</button>
                </template>
                <template v-else>
                  <button class="ad-btn ad-btn-outline ad-btn-sm" @click="reactivarProducto(p)">
                    <Icon name="rotateCcw" style="width:13px;height:13px" /> Reactivar
                  </button>
                </template>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="ad-foot">
        <span>Mostrando {{ productosPagina.length }} de {{ productosFiltrados.length }} productos</span>
        <div class="ad-pager">
          <button class="ad-btn ad-btn-outline ad-btn-sm" :disabled="pagina <= 1" @click="pagina--">Anterior</button>
          <span class="cur">{{ pagina }} / {{ totalPaginas }}</span>
          <button class="ad-btn ad-btn-outline ad-btn-sm" :disabled="pagina >= totalPaginas" @click="pagina++">Siguiente</button>
        </div>
      </div>
    </div>

    <div class="ad-callout danger">
      <Icon name="alert" /> Stock crítico: igual o inferior al mínimo configurado. Los productos dados de baja conservan su trazabilidad y pueden reactivarse cuando sea necesario.
    </div>

    <!-- ============ MODAL: HISTORIAL DE MOVIMIENTOS (KARDEX) ============ -->
    <div v-if="modalReporte" class="ad-overlay" @click.self="modalReporte = false">
      <div class="ad-modal wide">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Inventario / Kardex</div>
          <h2 class="ad-modal-title">Historial de movimientos</h2>
          <p class="ad-modal-sub">Trazabilidad de entradas, salidas, recepciones y ventas.</p>
          <button class="ad-modal-x" @click="modalReporte = false"><Icon name="x" /></button>
        </div>

        <div class="ad-modal-body">
          <div class="flex gap-3 flex-wrap items-center">
            <select v-model="histProducto" class="ad-select" style="flex: 1; min-width: 180px">
              <option value="">Todos los productos</option>
              <option v-for="n in productosEnHistorial" :key="n" :value="n">{{ n }}</option>
            </select>
            <select v-model="histTipo" class="ad-select" style="width: 140px">
              <option value="">Todos tipos</option>
              <option value="entrada">Entradas</option>
              <option value="salida">Salidas</option>
            </select>
            <div class="flex items-center gap-2">
              <input v-model="histDesde" type="date" class="ad-input" style="width: 145px" />
              <span class="ad-muted">—</span>
              <input v-model="histHasta" type="date" class="ad-input" style="width: 145px" />
            </div>
          </div>

          <div class="ad-table-wrap" style="border: 1px solid var(--ad-border); border-radius: 10px">
            <table class="ad-table">
              <thead>
                <tr>
                  <th>Fecha y hora</th>
                  <th>Producto</th>
                  <th>Tipo</th>
                  <th class="num">Cantidad</th>
                  <th>Responsable</th>
                  <th>Motivo</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="historialFiltrado.length === 0">
                  <td colspan="6" class="ad-empty">No hay movimientos registrados con estos filtros.</td>
                </tr>
                <tr v-for="h in historialFiltrado" :key="h.id_movimiento">
                  <td style="white-space: nowrap">{{ formatearFechaHora(h.fecha || h.created_at) }}</td>
                  <td>{{ nombreMovimiento(h) }}</td>
                  <td><span class="ad-badge" :class="claseTipoMovimiento(h.tipo_movimiento)">{{ etiquetaTipo(h.tipo_movimiento) }}</span></td>
                  <td class="num ad-strong" style="white-space: nowrap">{{ cantidadConSigno(h) }}</td>
                  <td class="ad-muted">{{ h.usuario?.nombre || 'Sistema' }}</td>
                  <td>{{ h.motivo || 'Sin detalle' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p class="ad-muted" style="font-size: 12px">{{ historialFiltrado.length }} movimientos mostrados · Las cantidades indican unidades.</p>
        </div>

        <div class="ad-modal-foot">
          <span>Consulta de registros</span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-outline" @click="exportarKardexCsv">
              <Icon name="download" /> Exportar CSV
            </button>
            <button type="button" class="ad-btn ad-btn-primary" @click="modalReporte = false">Cerrar</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ============ MODAL: NUEVO / EDITAR PRODUCTO ============ -->
    <div v-if="modalProducto" class="ad-overlay" @click.self="modalProducto = false">
      <form class="ad-modal" @submit.prevent="guardarProducto">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Inventario / Ficha de producto</div>
          <h2 class="ad-modal-title">{{ productoEditando.id_producto ? 'Editar producto' : 'Nuevo producto' }}</h2>
          <p class="ad-modal-sub">
            {{ productoEditando.id_producto ? 'Actualiza la ficha de ' + productoEditando.nombre + '.' : 'Completa la ficha para agregar un producto al inventario.' }}
          </p>
          <button type="button" class="ad-modal-x" @click="modalProducto = false"><Icon name="x" /></button>
        </div>

        <div class="ad-modal-body">
          <div v-if="errorModal" class="ad-error">{{ errorModal }}</div>

          <div>
            <label class="ad-label">Nombre del producto *</label>
            <input v-model.trim="productoEditando.nombre" type="text" class="ad-input" maxlength="150" required />
          </div>
          <div class="ad-grid2">
            <div>
              <label class="ad-label">Código interno *</label>
              <input v-model.trim="productoEditando.codigo" type="text" class="ad-input" maxlength="50" required />
            </div>
            <div>
              <label class="ad-label">Código de barras</label>
              <input v-model.trim="productoEditando.codigo_barras" type="text" class="ad-input" maxlength="50" placeholder="Opcional (EAN)" />
            </div>
          </div>
          <div class="ad-grid2">
            <div>
              <label class="ad-label">Categoría *</label>
              <select v-model="productoEditando.id_categoria" class="ad-select" required>
                <option value="" disabled>Selecciona…</option>
                <option v-for="cat in categorias" :key="cat.id_categoria" :value="cat.id_categoria">{{ cat.nombre }}</option>
              </select>
            </div>
            <div>
              <label class="ad-label">Fecha de vencimiento</label>
              <input v-model="productoEditando.fecha_vencimiento" type="date" class="ad-input" />
            </div>
          </div>
          <div>
            <label class="ad-label">Descripción / Presentación</label>
            <input v-model.trim="productoEditando.descripcion" type="text" class="ad-input" maxlength="255" placeholder="Ej: Bolsa 1 kg, Botella 500 ml…" />
          </div>
          <div>
            <label class="ad-label">URL de imagen del producto (opcional)</label>
            <div class="flex items-center gap-2.5">
              <input v-model.trim="productoEditando.imagen_url" type="url" class="ad-input" style="flex:1" maxlength="500" placeholder="https://..." />
              <img
                v-if="productoEditando.imagen_url || productoEditando.nombre"
                :src="obtenerImagenProducto(productoEditando)"
                alt="Vista previa"
                referrerpolicy="no-referrer"
                style="width:40px;height:40px;object-fit:contain;background:#fff;border:1px solid var(--ad-border);border-radius:8px;padding:3px;flex:none"
                @error="manejarErrorImagen"
              />
            </div>
          </div>
          <div class="ad-grid2" style="grid-template-columns: repeat(3, minmax(0, 1fr))">
            <div>
              <label class="ad-label">Precio (S/) *</label>
              <input v-model.number="productoEditando.precio" type="number" step="0.01" min="0" class="ad-input" required />
            </div>
            <div>
              <label class="ad-label">{{ productoEditando.id_producto ? 'Stock actual *' : 'Stock inicial *' }}</label>
              <input v-model.number="productoEditando.stock" type="number" min="0" class="ad-input" required />
            </div>
            <div>
              <label class="ad-label">Stock mínimo *</label>
              <input v-model.number="productoEditando.stock_minimo" type="number" min="0" class="ad-input" required />
            </div>
          </div>
          <div class="ad-note">
            <Icon name="info" />
            {{ productoEditando.id_producto ? 'Si modificas el stock directamente, se registrará el ajuste en el Kardex.' : 'Se mostrará una alerta automática cuando el stock sea igual o inferior al mínimo.' }}
          </div>
        </div>

        <div class="ad-modal-foot">
          <span>Los campos marcados con * son obligatorios</span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-outline" @click="modalProducto = false">Cancelar</button>
            <button type="submit" class="ad-btn ad-btn-primary" :disabled="guardando">
              {{ guardando ? 'Guardando...' : (productoEditando.id_producto ? 'Guardar cambios' : 'Crear producto') }}
            </button>
          </div>
        </div>
      </form>
    </div>

    <!-- ============ MODAL: AJUSTAR STOCK ============ -->
    <div v-if="modalMovimiento" class="ad-overlay" @click.self="modalMovimiento = false">
      <form class="ad-modal" @submit.prevent="guardarMovimiento">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Inventario / Ajuste</div>
          <h2 class="ad-modal-title">Ajustar stock</h2>
          <p class="ad-modal-sub">Registra un movimiento manual y su motivo.</p>
          <button type="button" class="ad-modal-x" @click="modalMovimiento = false"><Icon name="x" /></button>
        </div>

        <div class="ad-modal-body">
          <div v-if="errorModal" class="ad-error">{{ errorModal }}</div>

          <div class="ad-panel flex items-center justify-between gap-3">
            <div>
              <div class="ad-strong" style="font-size: 14px">{{ productoMovimiento?.nombre }}</div>
              <div class="ad-muted" style="font-size: 12px; margin-top: 4px">{{ productoMovimiento?.codigo }} · {{ obtenerNombreCategoria(productoMovimiento?.id_categoria) }}</div>
            </div>
            <span class="ad-badge" :class="productoMovimiento && esCritico(productoMovimiento) ? 'danger' : 'neutral'">
              Stock actual: {{ productoMovimiento?.stock }} un.
            </span>
          </div>

          <div>
            <label class="ad-label">Tipo de movimiento *</label>
            <div class="ad-seg" style="grid-template-columns: 1fr 1fr">
              <button type="button" :class="{ on: movimiento.tipo_movimiento === 'entrada' }" @click="movimiento.tipo_movimiento = 'entrada'">Entrada</button>
              <button type="button" :class="{ on: movimiento.tipo_movimiento === 'salida' }" @click="movimiento.tipo_movimiento = 'salida'">Salida</button>
            </div>
          </div>
          <div>
            <label class="ad-label">Cantidad *</label>
            <input v-model.number="movimiento.cantidad" type="number" min="1" class="ad-input" required />
          </div>
          <div>
            <label class="ad-label">Motivo *</label>
            <input v-model.trim="movimiento.motivo" type="text" class="ad-input" maxlength="150" placeholder="Ej: Compra directa, Merma, Conteo físico…" required />
          </div>

          <div class="ad-panel info flex items-center justify-between gap-3" style="font-size: 13px">
            <span>
              {{ productoMovimiento?.stock }} actuales
              {{ movimiento.tipo_movimiento === 'entrada' ? '+' : '−' }}
              {{ Number(movimiento.cantidad) || 0 }} de {{ movimiento.tipo_movimiento }}
            </span>
            <strong style="font-size: 15px">Nuevo stock: {{ nuevoStock }} un.</strong>
          </div>
          <p class="ad-muted" style="font-size: 12px">El movimiento quedará asociado a {{ auth.usuario?.nombre || 'tu usuario' }} en el Kardex.</p>
        </div>

        <div class="ad-modal-foot">
          <span>Los campos marcados con * son obligatorios</span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-outline" @click="modalMovimiento = false">Cancelar</button>
            <button type="submit" class="ad-btn ad-btn-primary" :disabled="guardando">{{ guardando ? 'Guardando...' : 'Guardar ajuste' }}</button>
          </div>
        </div>
      </form>
    </div>

    <!-- ============ MODAL: CONFIRMAR BAJA ============ -->
    <div v-if="productoBaja" class="ad-overlay" @click.self="productoBaja = null">
      <div class="ad-modal" style="max-width: 440px">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Inventario / Dar de baja</div>
          <h2 class="ad-modal-title">Dar de baja producto</h2>
          <p class="ad-modal-sub">¿Deseas dar de baja "{{ productoBaja.nombre }}"? Dejará de aparecer en catálogo y POS, conservando su historial.</p>
          <button type="button" class="ad-modal-x" @click="productoBaja = null"><Icon name="x" /></button>
        </div>
        <div class="ad-modal-body" style="padding-top: 12px">
          <div v-if="errorModal" class="ad-error">{{ errorModal }}</div>
        </div>
        <div class="ad-modal-foot">
          <span>Se puede reactivar luego</span>
          <div class="btns">
            <button class="ad-btn ad-btn-outline" @click="productoBaja = null">Cancelar</button>
            <button class="ad-btn ad-btn-danger" :disabled="guardando" @click="confirmarBaja">
              {{ guardando ? 'Procesando...' : 'Dar de baja' }}
            </button>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { onMounted, ref, computed, watch } from 'vue'
import api from '../services/api'
import { mensajeError } from '../services/errores'
import { useAuthStore } from '../stores/auth'
import { useAlertasStore } from '../stores/alertas'
import { useToastStore } from '../stores/toast'
import { formatearMoneda, formatearFecha, formatearFechaCorta, descargarBlob } from '../utils/format'
import { obtenerImagenProducto, manejarErrorImagen } from '../utils/imagenes'
import Icon from '../components/Icon.vue'

const auth = useAuthStore()
const alertasStore = useAlertasStore()
const toast = useToastStore()

const productos = ref([])
const categorias = ref([])
const cargando = ref(true)
const guardando = ref(false)
const exportandoPdf = ref(false)
const busqueda = ref('')
const terminoAplicado = ref('')
const categoriaFiltro = ref('')
const chipActivo = ref('todos')
const orden = ref('nombre_asc')
const pagina = ref(1)
const POR_PAGINA = 10
const horaSync = ref('--:--')

const modalProducto = ref(false)
const productoEditando = ref({})
const errorModal = ref('')

const modalMovimiento = ref(false)
const productoMovimiento = ref(null)
const movimiento = ref({ tipo_movimiento: 'entrada', cantidad: 1, motivo: '' })

const productoBaja = ref(null)

const modalReporte = ref(false)
const historial = ref([])
const histProducto = ref('')
const histTipo = ref('')
const histDesde = ref('')
const histHasta = ref('')

const chipsFiltro = [
  { id: 'todos', label: 'Activos' },
  { id: 'critico', label: 'Stock crítico' },
  { id: 'vencimiento', label: 'Por vencer / vencidos' },
  { id: 'inactivos', label: 'Dados de baja' },
]

function formatear(valor) {
  return formatearMoneda(valor)
}

function formatearFechaHora(fechaString) {
  return formatearFecha(fechaString)
}

function esCritico(p) {
  return Number(p.stock) <= Number(p.stock_minimo)
}

function diasHastaVencimiento(fecha) {
  if (!fecha) return null
  const hoy = new Date()
  hoy.setHours(0, 0, 0, 0)
  const [y, m, d] = String(fecha).slice(0, 10).split('-').map(Number)
  const f = new Date(y, (m || 1) - 1, d || 1)
  return Math.round((f - hoy) / 86400000)
}

function claseVencimiento(fecha) {
  const dias = diasHastaVencimiento(fecha)
  if (dias === null) return 'neutral'
  if (dias < 0) return 'danger'
  if (dias <= 30) return 'warn'
  return 'neutral'
}

function obtenerNombreCategoria(id) {
  const cat = categorias.value.find(c => c.id_categoria === id)
  return cat ? cat.nombre : 'Sin categoría'
}

const productosActivosCount = computed(() => productos.value.filter(p => p.activo).length)
const criticos = computed(() => productos.value.filter(p => p.activo && esCritico(p)).length)
const porVencerCount = computed(() => productos.value.filter(p => {
  if (!p.activo || !p.fecha_vencimiento) return false
  const dias = diasHastaVencimiento(p.fecha_vencimiento)
  return dias !== null && dias <= 30
}).length)

function seleccionarChip(id) {
  chipActivo.value = id
  pagina.value = 1
}

function aplicarBusqueda() {
  terminoAplicado.value = busqueda.value
  pagina.value = 1
}
watch(busqueda, (v) => { if (v === '') aplicarBusqueda() })
watch([categoriaFiltro, orden], () => { pagina.value = 1 })

const productosFiltrados = computed(() => {
  const t = terminoAplicado.value.trim().toLowerCase()
  const lista = productos.value.filter(p => {
    if (chipActivo.value === 'inactivos') {
      if (p.activo) return false
    } else {
      if (!p.activo) return false
      if (chipActivo.value === 'critico' && !esCritico(p)) return false
      if (chipActivo.value === 'vencimiento') {
        const d = diasHastaVencimiento(p.fecha_vencimiento)
        if (d === null || d > 30) return false
      }
    }

    const coincideTexto = !t ||
      (p.nombre || '').toLowerCase().includes(t) ||
      (p.codigo || '').toLowerCase().includes(t) ||
      (p.codigo_barras || '').toLowerCase().includes(t)

    const coincideCategoria = categoriaFiltro.value === '' || p.id_categoria === categoriaFiltro.value
    return coincideTexto && coincideCategoria
  })

  const copia = [...lista]
  if (orden.value === 'stock_asc') copia.sort((a, b) => Number(a.stock) - Number(b.stock))
  else if (orden.value === 'precio_asc') copia.sort((a, b) => Number(a.precio) - Number(b.precio))
  else if (orden.value === 'precio_desc') copia.sort((a, b) => Number(b.precio) - Number(a.precio))
  else copia.sort((a, b) => (a.nombre || '').localeCompare(b.nombre || ''))

  return copia
})

const totalPaginas = computed(() => Math.max(1, Math.ceil(productosFiltrados.value.length / POR_PAGINA)))
const productosPagina = computed(() => {
  const ini = (pagina.value - 1) * POR_PAGINA
  return productosFiltrados.value.slice(ini, ini + POR_PAGINA)
})

async function cargarDatos() {
  cargando.value = true
  try {
    const [resCat, resProd] = await Promise.all([
      api.get('/categorias'),
      api.get('/productos', { params: { incluir_inactivos: 1, per_page: 200 } }),
    ])
    categorias.value = resCat.data
    productos.value = resProd.data.data ?? resProd.data
    horaSync.value = new Date().toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', hour12: false })
    if (pagina.value > totalPaginas.value) pagina.value = totalPaginas.value
  } catch (error) {
    toast.error(mensajeError(error, 'Error al cargar el inventario.'))
  } finally {
    cargando.value = false
  }
}

function abrirModalNuevo() {
  productoEditando.value = {
    id_categoria: '',
    codigo: '',
    codigo_barras: '',
    nombre: '',
    descripcion: '',
    imagen_url: '',
    precio: 0,
    stock: 0,
    stock_minimo: 5,
    fecha_vencimiento: '',
  }
  errorModal.value = ''
  modalProducto.value = true
}

function editarProducto(p) {
  productoEditando.value = {
    ...p,
    codigo_barras: p.codigo_barras || '',
    descripcion: p.descripcion || '',
    imagen_url: p.imagen_url || '',
    fecha_vencimiento: p.fecha_vencimiento ? String(p.fecha_vencimiento).slice(0, 10) : '',
  }
  errorModal.value = ''
  modalProducto.value = true
}

async function guardarProducto() {
  errorModal.value = ''
  guardando.value = true
  try {
    const payload = {
      id_categoria: productoEditando.value.id_categoria,
      codigo: productoEditando.value.codigo,
      codigo_barras: productoEditando.value.codigo_barras || null,
      nombre: productoEditando.value.nombre,
      descripcion: productoEditando.value.descripcion || null,
      imagen_url: productoEditando.value.imagen_url || null,
      precio: Number(productoEditando.value.precio),
      stock: parseInt(productoEditando.value.stock, 10),
      stock_minimo: parseInt(productoEditando.value.stock_minimo, 10),
      fecha_vencimiento: productoEditando.value.fecha_vencimiento || null,
    }

    if (productoEditando.value.id_producto) {
      await api.put(`/productos/${productoEditando.value.id_producto}`, payload)
      toast.success('Producto actualizado correctamente.')
    } else {
      await api.post('/productos', payload)
      toast.success('Producto registrado en el inventario.')
    }
    modalProducto.value = false
    await cargarDatos()
    alertasStore.cargarResumen()
  } catch (e) {
    errorModal.value = mensajeError(e, 'Error al guardar el producto.')
  } finally {
    guardando.value = false
  }
}

function pedirBaja(p) {
  errorModal.value = ''
  productoBaja.value = p
}

async function confirmarBaja() {
  guardando.value = true
  errorModal.value = ''
  try {
    await api.delete(`/productos/${productoBaja.value.id_producto}`)
    toast.success(`"${productoBaja.value.nombre}" dado de baja correctamente.`)
    productoBaja.value = null
    await cargarDatos()
    alertasStore.cargarResumen()
  } catch (e) {
    errorModal.value = mensajeError(e, 'No se pudo dar de baja el producto.')
  } finally {
    guardando.value = false
  }
}

async function reactivarProducto(p) {
  try {
    await api.patch(`/productos/${p.id_producto}/reactivar`)
    toast.success(`"${p.nombre}" reactivado correctamente.`)
    await cargarDatos()
    alertasStore.cargarResumen()
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo reactivar el producto.'))
  }
}

function abrirModalMovimiento(p) {
  productoMovimiento.value = p
  movimiento.value = { tipo_movimiento: 'entrada', cantidad: 1, motivo: '' }
  errorModal.value = ''
  modalMovimiento.value = true
}

const nuevoStock = computed(() => {
  const actual = Number(productoMovimiento.value?.stock || 0)
  const cant = Number(movimiento.value.cantidad) || 0
  return movimiento.value.tipo_movimiento === 'entrada' ? actual + cant : actual - cant
})

async function guardarMovimiento() {
  errorModal.value = ''
  if (nuevoStock.value < 0) {
    errorModal.value = 'La salida supera el stock disponible.'
    return
  }
  guardando.value = true
  try {
    await api.post(`/productos/${productoMovimiento.value.id_producto}/movimiento`, {
      tipo_movimiento: movimiento.value.tipo_movimiento,
      cantidad: parseInt(movimiento.value.cantidad, 10),
      motivo: movimiento.value.motivo,
    })
    toast.success('Ajuste de stock registrado en el Kardex.')
    modalMovimiento.value = false
    await cargarDatos()
    alertasStore.cargarResumen()
  } catch (e) {
    errorModal.value = mensajeError(e, 'Error al registrar el movimiento.')
  } finally {
    guardando.value = false
  }
}

function nombreMovimiento(h) {
  return h.producto?.nombre || h.nombre_referencia || 'Producto eliminado'
}

function etiquetaTipo(tipo) {
  const t = (tipo || '').toLowerCase()
  return t.charAt(0).toUpperCase() + t.slice(1)
}

function claseTipoMovimiento(tipo) {
  const t = (tipo || '').toLowerCase()
  if (t === 'entrada') return 'info'
  if (t === 'salida') return 'warn'
  return 'neutral'
}

function cantidadConSigno(h) {
  if (h.cantidad === null || h.cantidad === undefined || h.cantidad === '') return '-'
  const n = Math.abs(Number(h.cantidad))
  const t = (h.tipo_movimiento || '').toLowerCase()
  if (t === 'salida') return `−${n} un.`
  if (t === 'entrada') return `+${n} un.`
  return `${n} un.`
}

const productosEnHistorial = computed(() => {
  const nombres = new Set(historial.value.map(nombreMovimiento))
  return [...nombres].sort((a, b) => a.localeCompare(b))
})

const historialFiltrado = computed(() => {
  return historial.value.filter(h => {
    if (histProducto.value && nombreMovimiento(h) !== histProducto.value) return false
    if (histTipo.value && (h.tipo_movimiento || '').toLowerCase() !== histTipo.value) return false
    const dia = String(h.fecha || h.created_at || '').slice(0, 10)
    if (histDesde.value && dia && dia < histDesde.value) return false
    if (histHasta.value && dia && dia > histHasta.value) return false
    return true
  })
})

async function abrirReporte() {
  try {
    const { data } = await api.get('/movimientos', { params: { per_page: 200 } })
    historial.value = data.data || data
    histProducto.value = ''
    histTipo.value = ''
    histDesde.value = ''
    histHasta.value = ''
    modalReporte.value = true
  } catch (error) {
    toast.error(mensajeError(error, 'No se pudo cargar el historial de movimientos.'))
  }
}

async function exportarKardexCsv() {
  try {
    const response = await api.get('/movimientos/exportar', {
      params: {
        tipo_movimiento: histTipo.value || undefined,
        fecha_inicio: histDesde.value || undefined,
        fecha_fin: histHasta.value || undefined,
      },
      responseType: 'blob',
    })
    descargarBlob(response, 'kardex_movimientos.csv')
    toast.success('Kardex exportado correctamente.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo exportar el Kardex.'))
  }
}

async function exportarInventarioPdf() {
  exportandoPdf.value = true
  try {
    const response = await api.get('/reportes/inventario/exportar/pdf', {
      params: {
        id_categoria: categoriaFiltro.value || undefined,
        estado_stock: chipActivo.value === 'critico' ? 'critico' : undefined,
      },
      responseType: 'blob',
    })
    descargarBlob(response, 'inventario_valorizado.pdf', 'application/pdf')
    toast.success('Inventario valorizado en PDF descargado.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo generar el PDF de inventario.'))
  } finally {
    exportandoPdf.value = false
  }
}

onMounted(cargarDatos)
</script>
