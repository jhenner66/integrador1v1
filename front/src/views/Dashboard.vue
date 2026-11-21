<template>
  <div class="ad-page">

    <!-- Encabezado -->
    <div class="ad-head">
      <div>
        <div class="ad-eyebrow"><Icon name="lock" style="width:12px;height:12px" /> Acceso: solo Administrador</div>
        <h1 class="ad-title">Un vistazo a tu negocio</h1>
        <p class="ad-subtitle">Indicadores clave de ventas, inventario, vencimientos y abastecimiento en tiempo real.</p>
      </div>
      <div class="ad-actions">
        <router-link to="/ventas" class="ad-btn ad-btn-outline" style="text-decoration:none">
          <Icon name="cart" /> Ir a POS
        </router-link>
        <router-link to="/reportes" class="ad-btn ad-btn-outline" style="text-decoration:none">
          <Icon name="barChart" /> Reportes
        </router-link>
        <button class="ad-btn ad-btn-primary" :disabled="cargando" @click="cargarDashboard">
          <Icon name="refresh" /> {{ cargando ? 'Actualizando...' : 'Actualizar' }}
        </button>
      </div>
    </div>

    <!-- Error banner -->
    <div v-if="errorCarga" class="ad-card ad-card-pad" style="margin-bottom: 20px; border-color: #f3c4be; background: #fffafa">
      <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3">
          <Icon name="alert" style="width:20px;height:20px;color:var(--ad-danger)" />
          <div>
            <div class="ad-strong" style="color: var(--ad-danger)">No se pudo conectar con el servidor</div>
            <div class="ad-muted" style="font-size: 12px">Si el backend estuvo inactivo, puede tardar unos segundos en responder.</div>
          </div>
        </div>
        <button class="ad-btn ad-btn-outline ad-btn-sm" @click="cargarDashboard">Reintentar</button>
      </div>
    </div>

    <!-- Skeletons mientras carga inicialmente -->
    <div v-if="cargando && !yaCargo" class="ad-kpis">
      <div v-for="n in 4" :key="n" class="ad-card ad-kpi">
        <div class="ad-skeleton" style="height: 14px; width: 60%"></div>
        <div class="ad-skeleton" style="height: 30px; width: 80%; margin: 16px 0 12px"></div>
        <div class="ad-skeleton" style="height: 20px; width: 55%"></div>
      </div>
    </div>

    <!-- 4 tarjetas de métricas principales -->
    <div v-else class="ad-kpis">
      <router-link to="/reportes" class="ad-card ad-kpi ad-kpi-link">
        <div class="ad-kpi-top"><span>Ventas de {{ mesActual }}</span><Icon name="wallet" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">S/ {{ formatear(datos.ventas_del_mes) }}</div>
        <span v-if="tieneVariacion" class="ad-badge" :class="Number(datos.variacion_ventas_pct) >= 0 ? 'ok' : 'danger'">
          {{ Number(datos.variacion_ventas_pct) >= 0 ? '+' : '-' }}{{ Math.abs(Number(datos.variacion_ventas_pct)) }}% vs. mes anterior
        </span>
        <span v-else class="ad-badge neutral">Hoy: S/ {{ formatear(datos.ventas_hoy) }} ({{ datos.num_ventas_hoy ?? 0 }} vta.)</span>
      </router-link>

      <router-link to="/ventas" class="ad-card ad-kpi ad-kpi-link">
        <div class="ad-kpi-top"><span>Ventas de hoy</span><Icon name="receipt" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">S/ {{ formatear(datos.ventas_hoy) }}</div>
        <span class="ad-badge info">
          {{ datos.num_ventas_hoy ?? 0 }} {{ Number(datos.num_ventas_hoy) === 1 ? 'comprobante emitido' : 'comprobantes emitidos' }}
        </span>
      </router-link>

      <router-link to="/alertas" class="ad-card ad-kpi ad-kpi-link">
        <div class="ad-kpi-top"><span>Alertas y vencimientos</span><Icon name="alert" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ datos.alertas_stock_bajo ?? 0 }} <span style="font-size:15px;font-weight:500" class="ad-muted">stock bajo</span></div>
        <span class="ad-badge" :class="(Number(datos.productos_vencidos) + Number(datos.productos_proximos_a_vencer) + Number(datos.alertas_stock_bajo)) > 0 ? 'danger' : 'ok'">
          {{ (datos.productos_vencidos ?? 0) }} vencidos · {{ (datos.productos_proximos_a_vencer ?? 0) }} por vencer
        </span>
      </router-link>

      <router-link to="/pedidos" class="ad-card ad-kpi ad-kpi-link">
        <div class="ad-kpi-top"><span>Inventario y pedidos</span><Icon name="truck" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value sm">S/ {{ formatear(datos.valor_inventario) }}</div>
        <span class="ad-badge warn">
          {{ datos.pedidos_pendientes ?? 0 }} {{ Number(datos.pedidos_pendientes) === 1 ? 'pedido pendiente' : 'pedidos pendientes' }} · {{ datos.total_productos_activos ?? 0 }} SKUs
        </span>
      </router-link>
    </div>

    <!-- Gráfica principal: Ventas de los últimos 7 días -->
    <div class="ad-card ad-card-pad" style="margin-bottom: 20px">
      <div class="flex items-start justify-between gap-3 flex-wrap">
        <div>
          <h2 class="ad-card-title">Ventas de los últimos 7 días</h2>
          <p class="ad-card-sub">{{ rangoGrafica }}</p>
        </div>
        <span v-if="ventas7.length" class="ad-badge ok" style="font-size:11.5px; padding: 6px 10px">Total semana · S/ {{ formatear(totalSemana) }}</span>
      </div>

      <div v-if="ventas7.length" style="height: 270px; margin-top: 8px">
        <apexchart type="area" height="100%" :options="chartOpciones" :series="chartSeries"></apexchart>
      </div>
      <div v-else class="ad-empty" style="height: 180px; display:flex; align-items:center; justify-content:center">
        Sin registros de ventas en los últimos días.
      </div>
    </div>

    <!-- Segunda fila: Top 5 productos + Ventas por categoría -->
    <div class="ad-grid2" style="margin-bottom: 20px">
      <div class="ad-card ad-card-pad">
        <div class="flex items-start justify-between gap-2" style="margin-bottom: 8px">
          <div>
            <h2 class="ad-card-title">Top 5 productos más vendidos</h2>
            <p class="ad-card-sub">Por unidades vendidas acumuladas</p>
          </div>
          <router-link to="/reportes" class="ad-link ok">Ver más</router-link>
        </div>
        <div v-if="topProductos.length" style="height: 240px">
          <apexchart type="bar" height="100%" :options="topChartOpciones" :series="topChartSeries"></apexchart>
        </div>
        <div v-else class="ad-empty">Aún no hay suficientes ventas registradas.</div>
      </div>

      <div class="ad-card ad-card-pad">
        <div class="flex items-start justify-between gap-2" style="margin-bottom: 8px">
          <div>
            <h2 class="ad-card-title">Ingresos por categoría ({{ mesActual }})</h2>
            <p class="ad-card-sub">Distribución de ventas del mes actual</p>
          </div>
          <router-link to="/categorias" class="ad-link ok">Categorías</router-link>
        </div>
        <div v-if="ventasCategoria.length" style="height: 240px">
          <apexchart type="donut" height="100%" :options="catChartOpciones" :series="catChartSeries"></apexchart>
        </div>
        <div v-else class="ad-empty">Sin ventas registradas en el mes actual.</div>
      </div>
    </div>

    <!-- Stock crítico -->
    <div class="ad-card" style="overflow: hidden">
      <div class="flex items-start justify-between gap-3 flex-wrap" style="padding: 20px 22px 16px">
        <div>
          <h2 class="ad-card-title">Stock crítico</h2>
          <p class="ad-card-sub">Productos en el mínimo o por debajo. Prioriza su reposición.</p>
        </div>
        <router-link to="/inventario" class="ad-btn ad-btn-outline ad-btn-sm" style="text-decoration:none">
          <Icon name="arrowUpRight" /> Ir a inventario
        </router-link>
      </div>

      <div v-if="critico.length" class="ad-table-wrap">
        <table class="ad-table">
          <thead>
            <tr>
              <th>Código</th>
              <th>Producto</th>
              <th class="num">Stock actual</th>
              <th class="num">Mínimo</th>
              <th>Indicación</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in critico" :key="p.id_producto">
              <td class="ad-muted">{{ p.codigo || '—' }}</td>
              <td class="ad-strong">{{ p.nombre }}</td>
              <td class="num ad-danger-text">{{ p.stock }} un.</td>
              <td class="num">{{ p.stock_minimo }} un.</td>
              <td>
                <span class="ad-badge" :class="Number(p.stock) === 0 ? 'danger' : (Number(p.stock) < Number(p.stock_minimo) ? 'danger' : 'warn')">
                  {{ Number(p.stock) === 0 ? 'Agotado' : (Number(p.stock) < Number(p.stock_minimo) ? 'Bajo el mínimo' : 'En el mínimo') }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="ad-empty">No hay productos con stock bajo.</div>

      <div class="ad-foot" style="justify-content: flex-start">
        <Icon name="refresh" style="width:13px;height:13px" />
        Datos actualizados hoy a las {{ horaSync }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref, computed, defineAsyncComponent } from 'vue'
import api from '../services/api'
import Icon from '../components/Icon.vue'
import { formatearMoneda } from '../utils/format'

const apexchart = defineAsyncComponent(() => import('vue3-apexcharts'))

const datos = ref({
  ventas_del_mes: 0,
  ventas_hoy: 0,
  num_ventas_hoy: 0,
  alertas_stock_bajo: 0,
  productos_vencidos: 0,
  productos_proximos_a_vencer: 0,
  total_productos_activos: 0,
  valor_inventario: 0,
  pedidos_pendientes: 0,
  ventas_ultimos_7_dias: [],
  rotacion_inventario_top5: [],
  ventas_por_categoria: [],
  productos_stock_bajo: [],
})
const cargando = ref(true)
const yaCargo = ref(false)
const errorCarga = ref(false)
const horaSync = ref('--:--')

const ventas7 = computed(() => datos.value.ventas_ultimos_7_dias || [])
const topProductos = computed(() => datos.value.rotacion_inventario_top5 || [])
const ventasCategoria = computed(() => datos.value.ventas_por_categoria || [])
const critico = computed(() => datos.value.productos_stock_bajo || [])
const tieneVariacion = computed(() => datos.value.variacion_ventas_pct !== undefined && datos.value.variacion_ventas_pct !== null)
const totalSemana = computed(() => ventas7.value.reduce((s, v) => s + Number(v.total || 0), 0))

const mesActual = new Date().toLocaleDateString('es-PE', { month: 'long' })

function formatear(valor) {
  return formatearMoneda(valor)
}

function aFecha(dia) {
  const [y, m, d] = String(dia).slice(0, 10).split('-').map(Number)
  return new Date(y, (m || 1) - 1, d || 1)
}
function etiquetaDia(dia) {
  const f = aFecha(dia)
  const nombre = f.toLocaleDateString('es-PE', { weekday: 'short' }).replace('.', '')
  return `${nombre.charAt(0).toUpperCase()}${nombre.slice(1)} ${f.getDate()}`
}

const rangoGrafica = computed(() => {
  if (!ventas7.value.length) return 'Sin datos en el periodo'
  const a = aFecha(ventas7.value[0].dia)
  const b = aFecha(ventas7.value[ventas7.value.length - 1].dia)
  const fmt = (f, conMes) => f.toLocaleDateString('es-PE', conMes ? { day: 'numeric', month: 'long', year: 'numeric' } : { day: 'numeric' })
  return `Del ${fmt(a, false)} al ${fmt(b, true)}`
})

const chartSeries = computed(() => [{
  name: 'Ventas diarias (S/)',
  data: ventas7.value.map(v => Number(v.total || 0)),
}])

const chartOpciones = computed(() => ({
  chart: { type: 'area', toolbar: { show: false }, fontFamily: 'Inter, sans-serif', zoom: { enabled: false } },
  colors: ['#17663f'],
  fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.25, opacityTo: 0.02 } },
  dataLabels: { enabled: false },
  stroke: { curve: 'smooth', width: 2.5 },
  markers: { size: 3, hover: { size: 5 } },
  xaxis: {
    categories: ventas7.value.map(v => etiquetaDia(v.dia)),
    axisBorder: { show: false },
    axisTicks: { show: false },
    labels: { style: { colors: '#6b7a72', fontSize: '12px' } },
  },
  yaxis: { min: 0, labels: { style: { colors: '#6b7a72', fontSize: '11px' }, formatter: (v) => `S/ ${Number(v).toFixed(0)}` } },
  grid: { borderColor: '#e9eeea', xaxis: { lines: { show: false } } },
  tooltip: { theme: 'dark', y: { formatter: (v) => `S/ ${formatear(v)}` } },
}))

const topChartSeries = computed(() => [{
  name: 'Unidades',
  data: topProductos.value.map(p => Number(p.unidades_vendidas || 0)),
}])

const topChartOpciones = computed(() => ({
  chart: { type: 'bar', toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
  plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
  colors: ['#17663f'],
  dataLabels: { enabled: true, style: { fontSize: '11px' } },
  xaxis: {
    categories: topProductos.value.map(p => (p.nombre || '').slice(0, 24)),
    labels: { style: { colors: '#6b7a72', fontSize: '11px' } },
  },
  yaxis: { labels: { style: { colors: '#1c2a23', fontSize: '11.5px' } } },
  grid: { borderColor: '#edf1ee' },
  tooltip: { y: { formatter: (v) => `${v} un.` } },
}))

const catChartSeries = computed(() => ventasCategoria.value.map(c => Number(c.total || 0)))
const catChartOpciones = computed(() => ({
  chart: { type: 'donut', fontFamily: 'Inter, sans-serif' },
  labels: ventasCategoria.value.map(c => c.categoria),
  colors: ['#17663f', '#2a5d9f', '#0d9488', '#d97706', '#6b7a72', '#475569'],
  legend: { position: 'bottom', fontSize: '12px' },
  dataLabels: { enabled: false },
  tooltip: { y: { formatter: (v) => `S/ ${formatear(v)}` } },
}))

async function cargarDashboard() {
  cargando.value = true
  try {
    const { data } = await api.get('/dashboard')
    if (data) datos.value = data
    errorCarga.value = false
    yaCargo.value = true
    horaSync.value = new Date().toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', hour12: false })
  } catch (error) {
    errorCarga.value = true
    console.error('Error al conectar con la base de datos del dashboard:', error)
  } finally {
    cargando.value = false
  }
}

onMounted(cargarDashboard)
</script>
