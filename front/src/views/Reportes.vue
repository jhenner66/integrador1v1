<template>
  <div class="ad-page">

    <!-- Encabezado -->
    <div class="ad-head">
      <div>
        <div class="ad-eyebrow"><Icon name="barChart" style="width:12px;height:12px" /> Analítica y exportaciones</div>
        <h1 class="ad-title">Centro de Reportes</h1>
        <p class="ad-subtitle">Reportes detallados de ventas, inventario valorizado, Kardex y compras a proveedores.</p>
      </div>
      <div class="ad-actions no-print">
        <button type="button" class="ad-btn ad-btn-outline" @click="imprimirReporte">
          <Icon name="printer" /> Imprimir / PDF
        </button>
        <button
          v-if="tabActiva === 'resumen' || tabActiva === 'ventas' || tabActiva === 'inventario'"
          type="button"
          class="ad-btn ad-btn-outline"
          :disabled="exportandoPdf"
          @click="exportarPdfActual"
        >
          <Icon name="file" /> {{ exportandoPdf ? 'Generando PDF...' : 'Descargar PDF' }}
        </button>
        <button type="button" class="ad-btn ad-btn-primary" :disabled="exportando" @click="exportarActual">
          <Icon name="download" /> {{ exportando ? 'Exportando...' : 'Exportar CSV' }}
        </button>
      </div>
    </div>

    <!-- Pestañas según rol -->
    <div class="no-print" style="margin-bottom: 20px">
      <div class="ad-tabs">
        <button
          v-for="tab in tabsDisponibles"
          :key="tab.id"
          type="button"
          class="ad-tab"
          :class="{ active: tabActiva === tab.id }"
          @click="seleccionarTab(tab.id)"
        >
          <Icon :name="tab.icon" style="width:15px;height:15px" />
          {{ tab.label }}
        </button>
      </div>
    </div>

    <!-- ============================================================
         TAB 1: REPORTE DE VENTAS
         ============================================================ -->
    <template v-if="tabActiva === 'ventas'">
      <!-- Filtro de fechas -->
      <div class="ad-card ad-card-pad no-print" style="margin-bottom: 20px">
        <div class="flex items-end justify-between gap-4 flex-wrap">
          <div class="ad-chips">
            <button type="button" class="ad-chip" @click="setRangoDias(0)">Hoy</button>
            <button type="button" class="ad-chip" @click="setRangoDias(6)">Últimos 7 días</button>
            <button type="button" class="ad-chip" @click="setRangoMes">Este mes</button>
            <button type="button" class="ad-chip" @click="setRangoDias(29)">Últimos 30 días</button>
          </div>
          <div class="flex items-end gap-3 flex-wrap">
            <div>
              <label class="ad-label">Desde</label>
              <input v-model="ventasFiltro.inicio" type="date" class="ad-input" style="width: 150px" />
            </div>
            <div>
              <label class="ad-label">Hasta</label>
              <input v-model="ventasFiltro.fin" type="date" class="ad-input" style="width: 150px" />
            </div>
            <button type="button" class="ad-btn ad-btn-primary" @click="cargarReporteVentas">
              <Icon name="filter" /> Consultar
            </button>
          </div>
        </div>
      </div>

      <!-- Resumen Ejecutivo (solo Admin) -->
      <div v-if="auth.esAdministrador && resumenEjecutivo" class="ad-card ad-card-pad" style="margin-bottom: 20px; background: #f8fbf9">
        <div class="flex items-center justify-between flex-wrap gap-4">
          <div>
            <div class="ad-eyebrow" style="margin-bottom: 2px">BALANCE OPERATIVO DEL PERIODO</div>
            <div class="ad-strong" style="font-size: 15px">Ingresos por ventas vs. Compras recibidas a proveedores</div>
          </div>
          <div class="flex items-center gap-6 flex-wrap">
            <div>
              <div class="ad-muted" style="font-size: 11px">Ventas</div>
              <div class="ad-strong ad-num" style="font-size: 16px; color: var(--ad-brand)">S/ {{ formatear(resumenEjecutivo.ventas?.total) }}</div>
            </div>
            <div>
              <div class="ad-muted" style="font-size: 11px">Compras recibidas</div>
              <div class="ad-strong ad-num" style="font-size: 16px">S/ {{ formatear(resumenEjecutivo.compras_recibidas?.total) }}</div>
            </div>
            <div>
              <div class="ad-muted" style="font-size: 11px">Balance neto</div>
              <div class="ad-strong ad-num" style="font-size: 18px" :style="{ color: Number(resumenEjecutivo.balance_operativo) >= 0 ? 'var(--ad-brand)' : 'var(--ad-danger)' }">
                S/ {{ formatear(resumenEjecutivo.balance_operativo) }}
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 4 KPIs Ventas -->
      <div class="ad-kpis">
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Total recaudado</span><Icon name="wallet" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">S/ {{ formatear(repVentas.total_general) }}</div>
          <span class="ad-badge ok">{{ repVentas.fecha_inicio }} al {{ repVentas.fecha_fin }}</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>N.º de ventas</span><Icon name="receipt" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ repVentas.total_ventas ?? 0 }}</div>
          <span class="ad-badge info">Boletas: {{ repVentas.resumen_comprobantes?.boletas?.cantidad ?? 0 }} · Facturas: {{ repVentas.resumen_comprobantes?.facturas?.cantidad ?? 0 }}</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Ticket promedio</span><Icon name="barChart" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">S/ {{ formatear(repVentas.ticket_promedio) }}</div>
          <span class="ad-badge neutral">Por comprobante emitido</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Unidades vendidas</span><Icon name="box" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ repVentas.unidades_vendidas ?? 0 }}</div>
          <span class="ad-badge neutral">Total ítems despachados</span>
        </div>
      </div>

      <!-- Gráficas ventas -->
      <div class="ad-grid2" style="margin-bottom: 20px">
        <div class="ad-card ad-card-pad">
          <h2 class="ad-card-title">Evolución diaria de ingresos</h2>
          <p class="ad-card-sub">Recaudación por día en el rango elegido</p>
          <div v-if="(repVentas.ventas_por_dia || []).length" style="height: 260px; margin-top: 8px">
            <apexchart type="area" height="100%" :options="ventasChartOpt" :series="ventasChartSeries"></apexchart>
          </div>
          <div v-else class="ad-empty">Sin ventas en este periodo.</div>
        </div>

        <div class="ad-card ad-card-pad">
          <h2 class="ad-card-title">Ventas por categoría</h2>
          <p class="ad-card-sub">Participación por grupo de productos</p>
          <div v-if="(repVentas.ventas_por_categoria || []).length" style="height: 260px; margin-top: 8px">
            <apexchart type="donut" height="100%" :options="ventasCatOpt" :series="ventasCatSeries"></apexchart>
          </div>
          <div v-else class="ad-empty">Sin datos por categoría en este periodo.</div>
        </div>
      </div>

      <!-- Tablas Top productos + Vendedores -->
      <div class="ad-grid2">
        <div class="ad-card" style="overflow: hidden">
          <div style="padding: 18px 22px 14px">
            <h2 class="ad-card-title">Top 10 productos más vendidos</h2>
            <p class="ad-card-sub">Ordenados por ingresos generados</p>
          </div>
          <div v-if="(repVentas.top_productos || []).length" class="ad-table-wrap">
            <table class="ad-table">
              <thead>
                <tr>
                  <th>Producto</th>
                  <th class="num">Unidades</th>
                  <th class="num">Ingresos</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="tp in repVentas.top_productos" :key="tp.id_producto">
                  <td>
                    <div class="ad-strong">{{ tp.nombre }}</div>
                    <div class="ad-muted" style="font-size: 11px">{{ tp.codigo }}</div>
                  </td>
                  <td class="num">{{ tp.unidades }} un.</td>
                  <td class="num ad-strong">S/ {{ formatear(tp.ingresos) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="ad-empty">Sin productos vendidos en este rango.</div>
        </div>

        <div class="ad-card" style="overflow: hidden">
          <div style="padding: 18px 22px 14px">
            <h2 class="ad-card-title">Ventas por usuario / canal</h2>
            <p class="ad-card-sub">Desglose por vendedor o cliente web</p>
          </div>
          <div v-if="(repVentas.ventas_por_vendedor || []).length" class="ad-table-wrap">
            <table class="ad-table">
              <thead>
                <tr>
                  <th>Usuario</th>
                  <th>Rol</th>
                  <th class="num">Ventas</th>
                  <th class="num">Total</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="vv in repVentas.ventas_por_vendedor" :key="vv.id_usuario">
                  <td class="ad-strong">{{ vv.nombre }}</td>
                  <td><span class="ad-badge neutral" style="text-transform: capitalize">{{ vv.rol }}</span></td>
                  <td class="num">{{ vv.num_ventas }}</td>
                  <td class="num ad-strong">S/ {{ formatear(vv.total) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="ad-empty">Sin ventas en el periodo.</div>
        </div>
      </div>

      <!-- Listado compra por compra (ver boleta, imprimir, PDF) -->
      <div class="ad-card" style="overflow: hidden; margin-top: 20px">
        <div style="padding: 18px 22px 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap">
          <div>
            <h2 class="ad-card-title">Detalle compra por compra (Boletas y Facturas)</h2>
            <p class="ad-muted" style="font-size: 12px; margin-top: 2px">Consulta, imprime o descarga el PDF de cada comprobante emitido en el periodo.</p>
          </div>
          <span class="ad-badge neutral">{{ ventasLista.length }} comprobantes</span>
        </div>
        <div v-if="ventasLista.length" class="ad-table-wrap">
          <table class="ad-table">
            <thead>
              <tr>
                <th>Comprobante</th>
                <th>Fecha</th>
                <th>Cliente / Usuario</th>
                <th class="num">Ítems</th>
                <th class="num">Total (S/)</th>
                <th class="no-print" style="text-align: right">Boleta / PDF</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="v in ventasLista" :key="v.id_venta">
                <td class="ad-strong">{{ v.comprobante || `BOL-${String(v.id_venta).padStart(6, '0')}` }}</td>
                <td class="ad-muted">{{ formatearFechaHora(v.fecha || v.created_at) }}</td>
                <td>{{ v.usuario?.nombre || 'Cliente varios' }}</td>
                <td class="num">{{ v.detalles_count ?? (v.detalles ? v.detalles.length : '—') }}</td>
                <td class="num ad-strong">S/ {{ formatear(v.total) }}</td>
                <td class="no-print" style="text-align: right">
                  <div class="inline-flex items-center gap-2">
                    <button type="button" class="ad-btn ad-btn-outline ad-btn-sm" @click="verBoleta(v)">
                      <Icon name="eye" style="width:14px;height:14px" /> Boleta
                    </button>
                    <button type="button" class="ad-btn ad-btn-outline ad-btn-sm" @click="imprimirBoletaVenta(v)">
                      <Icon name="printer" style="width:14px;height:14px" />
                    </button>
                    <button type="button" class="ad-btn ad-btn-outline ad-btn-sm" @click="descargarBoletaPdf(v)">
                      <Icon name="file" style="width:14px;height:14px" /> PDF
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="ad-empty">No hay comprobantes individuales en el rango seleccionado.</div>
      </div>
    </template>

    <!-- ============================================================
         TAB 0: RESUMEN GENERAL (SOLO ADMIN)
         ============================================================ -->
    <template v-else-if="tabActiva === 'resumen'">
      <div class="ad-card ad-card-pad no-print" style="margin-bottom: 20px">
        <div class="flex items-end justify-between gap-4 flex-wrap">
          <div class="ad-chips">
            <button type="button" class="ad-chip" @click="setRangoDias(0)">Hoy</button>
            <button type="button" class="ad-chip" @click="setRangoDias(6)">Últimos 7 días</button>
            <button type="button" class="ad-chip" @click="setRangoMes">Este mes</button>
            <button type="button" class="ad-chip" @click="setRangoDias(29)">Últimos 30 días</button>
          </div>
          <div class="flex items-end gap-3 flex-wrap">
            <div>
              <label class="ad-label">Desde</label>
              <input v-model="ventasFiltro.inicio" type="date" class="ad-input" style="width: 150px" />
            </div>
            <div>
              <label class="ad-label">Hasta</label>
              <input v-model="ventasFiltro.fin" type="date" class="ad-input" style="width: 150px" />
            </div>
            <button type="button" class="ad-btn ad-btn-primary" @click="cargarResumenGeneral">
              <Icon name="filter" /> Actualizar resumen
            </button>
          </div>
        </div>
      </div>

      <div class="ad-kpis">
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Ingresos por ventas</span><Icon name="wallet" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">S/ {{ formatear(resumenEjecutivo?.ventas?.total) }}</div>
          <span class="ad-badge ok">{{ resumenEjecutivo?.ventas?.cantidad ?? 0 }} comprobantes</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Compras recibidas</span><Icon name="truck" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">S/ {{ formatear(resumenEjecutivo?.compras_recibidas?.total) }}</div>
          <span class="ad-badge info">{{ resumenEjecutivo?.compras_recibidas?.cantidad ?? 0 }} órdenes ingresadas</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Balance operativo</span><Icon name="barChart" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value" :style="{ color: Number(resumenEjecutivo?.balance_operativo || 0) >= 0 ? 'var(--ad-brand)' : 'var(--ad-danger)' }">
            S/ {{ formatear(resumenEjecutivo?.balance_operativo) }}
          </div>
          <span class="ad-badge neutral">Ventas − Compras recibidas</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Valorización de almacén</span><Icon name="box" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">S/ {{ formatear(repInv.kpis?.valor_total) }}</div>
          <span class="ad-badge neutral">{{ repInv.kpis?.total_unidades ?? 0 }} un. en stock</span>
        </div>
      </div>

      <div class="ad-grid-2" style="margin-top: 20px">
        <div class="ad-card" style="overflow: hidden">
          <div style="padding: 18px 22px 14px"><h2 class="ad-card-title">Comprobantes emitidos</h2></div>
          <div class="ad-table-wrap">
            <table class="ad-table">
              <thead><tr><th>Tipo</th><th class="num">Cantidad</th><th class="num">Total (S/)</th></tr></thead>
              <tbody>
                <tr>
                  <td class="ad-strong">Boletas de venta</td>
                  <td class="num">{{ repVentas.resumen_comprobantes?.boletas?.cantidad ?? 0 }}</td>
                  <td class="num ad-strong">S/ {{ formatear(repVentas.resumen_comprobantes?.boletas?.total) }}</td>
                </tr>
                <tr>
                  <td class="ad-strong">Facturas electrónicas</td>
                  <td class="num">{{ repVentas.resumen_comprobantes?.facturas?.cantidad ?? 0 }}</td>
                  <td class="num ad-strong">S/ {{ formatear(repVentas.resumen_comprobantes?.facturas?.total) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="ad-card" style="overflow: hidden">
          <div style="padding: 18px 22px 14px"><h2 class="ad-card-title">Movimientos de inventario del periodo</h2></div>
          <div class="ad-table-wrap">
            <table class="ad-table">
              <thead><tr><th>Concepto</th><th class="num">Cantidad</th></tr></thead>
              <tbody>
                <tr>
                  <td class="ad-strong">Entradas registradas</td>
                  <td class="num"><span class="ad-badge ok">+{{ resumenEjecutivo?.movimientos?.entradas ?? 0 }} un.</span></td>
                </tr>
                <tr>
                  <td class="ad-strong">Salidas registradas</td>
                  <td class="num"><span class="ad-badge warn">−{{ resumenEjecutivo?.movimientos?.salidas ?? 0 }} un.</span></td>
                </tr>
                <tr>
                  <td class="ad-strong">Stock crítico / Agotados</td>
                  <td class="num"><span class="ad-badge danger">{{ repInv.kpis?.stock_critico ?? 0 }} prod.</span></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </template>

    <!-- ============================================================
         TAB 2: INVENTARIO VALORIZADO
         ============================================================ -->
    <template v-if="tabActiva === 'inventario'">
      <div class="ad-card ad-card-pad no-print" style="margin-bottom: 20px">
        <div class="flex items-end gap-3 flex-wrap">
          <div>
            <label class="ad-label">Categoría</label>
            <select v-model="invFiltro.id_categoria" class="ad-select" style="width: 200px" @change="cargarReporteInventario">
              <option value="">Todas</option>
              <option v-for="c in categorias" :key="c.id_categoria" :value="c.id_categoria">{{ c.nombre }}</option>
            </select>
          </div>
          <div>
            <label class="ad-label">Condición de stock</label>
            <select v-model="invFiltro.estado_stock" class="ad-select" style="width: 190px" @change="cargarReporteInventario">
              <option value="">Todos los activos</option>
              <option value="critico">Stock crítico</option>
              <option value="agotado">Agotados (0)</option>
              <option value="por_vencer">Por vencer (30 d)</option>
              <option value="vencido">Vencidos</option>
            </select>
          </div>
          <div>
            <label class="ad-label">Ordenar por</label>
            <select v-model="invFiltro.orden" class="ad-select" style="width: 180px" @change="cargarReporteInventario">
              <option value="nombre">Nombre (A-Z)</option>
              <option value="valor_desc">Mayor valorización</option>
              <option value="stock_asc">Menor stock</option>
              <option value="stock_desc">Mayor stock</option>
            </select>
          </div>
        </div>
      </div>

      <div class="ad-kpis">
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Valorización total</span><Icon name="wallet" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">S/ {{ formatear(repInv.kpis?.valor_total) }}</div>
          <span class="ad-badge ok">{{ repInv.kpis?.total_productos ?? 0 }} productos activos</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Existencias totales</span><Icon name="box" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ repInv.kpis?.total_unidades ?? 0 }}</div>
          <span class="ad-badge info">Unidades en almacén</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Stock crítico / agotado</span><Icon name="alert" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ repInv.kpis?.stock_critico ?? 0 }}</div>
          <span class="ad-badge" :class="(repInv.kpis?.stock_critico || 0) > 0 ? 'danger' : 'ok'">{{ repInv.kpis?.sin_stock ?? 0 }} agotados</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Vencimientos</span><Icon name="clock" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ (repInv.kpis?.vencidos || 0) + (repInv.kpis?.proximos_a_vencer || 0) }}</div>
          <span class="ad-badge warn">{{ repInv.kpis?.vencidos ?? 0 }} vencidos · {{ repInv.kpis?.proximos_a_vencer ?? 0 }} por vencer</span>
        </div>
      </div>

      <!-- Valorización por categoría -->
      <div class="ad-card" style="margin-bottom: 20px; overflow: hidden">
        <div style="padding: 18px 22px 14px">
          <h2 class="ad-card-title">Valorización por categoría</h2>
          <p class="ad-card-sub">Capital invertido por línea de producto</p>
        </div>
        <div v-if="(repInv.por_categoria || []).length" class="ad-table-wrap">
          <table class="ad-table">
            <thead>
              <tr>
                <th>Categoría</th>
                <th class="num">SKUs</th>
                <th class="num">Unidades</th>
                <th class="num">Valorizado (S/)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="c in repInv.por_categoria" :key="c.categoria">
                <td class="ad-strong">{{ c.categoria }}</td>
                <td class="num">{{ c.productos }}</td>
                <td class="num">{{ c.unidades }} un.</td>
                <td class="num ad-strong">S/ {{ formatear(c.valor_total) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Listado valorizado -->
      <div class="ad-card" style="overflow: hidden">
        <div style="padding: 18px 22px 14px">
          <h2 class="ad-card-title">Detalle de productos valorizado</h2>
          <p class="ad-card-sub">{{ (repInv.productos || []).length }} productos mostrados</p>
        </div>
        <div v-if="(repInv.productos || []).length" class="ad-table-wrap">
          <table class="ad-table">
            <thead>
              <tr>
                <th>Código</th>
                <th>Producto</th>
                <th>Categoría</th>
                <th class="num">P. Unit</th>
                <th class="num">Stock</th>
                <th class="num">Valorizado</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in repInv.productos" :key="p.id_producto">
                <td class="ad-muted">{{ p.codigo }}</td>
                <td class="ad-strong">{{ p.nombre }}</td>
                <td>{{ p.categoria }}</td>
                <td class="num">S/ {{ formatear(p.precio) }}</td>
                <td class="num">{{ p.stock }} / {{ p.stock_minimo }}</td>
                <td class="num ad-strong">S/ {{ formatear(p.valor_stock) }}</td>
                <td>
                  <span class="ad-badge" :class="p.estado_stock === 'agotado' || p.vencido ? 'danger' : (p.estado_stock === 'critico' || p.proximo_vencer ? 'warn' : 'ok')">
                    {{ p.vencido ? 'Vencido' : (p.estado_stock === 'agotado' ? 'Agotado' : (p.estado_stock === 'critico' ? 'Stock bajo' : 'Óptimo')) }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="ad-empty">No hay productos para el filtro seleccionado.</div>
      </div>
    </template>

    <!-- ============================================================
         TAB 3: KARDEX / MOVIMIENTOS
         ============================================================ -->
    <template v-if="tabActiva === 'kardex'">
      <div class="ad-card ad-card-pad no-print" style="margin-bottom: 20px">
        <div class="flex items-end gap-3 flex-wrap">
          <div class="ad-input-icon" style="flex: 1; min-width: 220px">
            <Icon name="search" />
            <input v-model="kardexFiltro.buscar" type="text" class="ad-input" placeholder="Buscar producto, código o motivo" />
          </div>
          <div>
            <label class="ad-label">Tipo</label>
            <select v-model="kardexFiltro.tipo" class="ad-select" style="width: 140px">
              <option value="">Todos</option>
              <option value="entrada">Entradas</option>
              <option value="salida">Salidas</option>
            </select>
          </div>
          <div>
            <label class="ad-label">Desde</label>
            <input v-model="kardexFiltro.inicio" type="date" class="ad-input" style="width: 145px" />
          </div>
          <div>
            <label class="ad-label">Hasta</label>
            <input v-model="kardexFiltro.fin" type="date" class="ad-input" style="width: 145px" />
          </div>
          <button type="button" class="ad-btn ad-btn-primary" @click="cargarKardex">
            <Icon name="filter" /> Filtrar
          </button>
        </div>
      </div>

      <div class="ad-card" style="overflow: hidden">
        <div style="padding: 18px 22px 14px">
          <h2 class="ad-card-title">Movimientos de inventario</h2>
          <p class="ad-card-sub">{{ kardexLista.length }} movimientos encontrados</p>
        </div>
        <div v-if="kardexLista.length" class="ad-table-wrap">
          <table class="ad-table">
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Producto</th>
                <th>Tipo</th>
                <th class="num">Cantidad</th>
                <th>Referencia</th>
                <th>Responsable</th>
                <th>Motivo</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="m in kardexLista" :key="m.id_movimiento">
                <td style="white-space: nowrap">{{ formatearFechaHora(m.fecha || m.created_at) }}</td>
                <td>
                  <div class="ad-strong">{{ m.producto?.nombre || 'Producto eliminado' }}</div>
                  <div class="ad-muted" style="font-size: 11px">{{ m.producto?.codigo || '' }}</div>
                </td>
                <td><span class="ad-badge" :class="m.tipo_movimiento === 'entrada' ? 'info' : 'warn'">{{ m.tipo_movimiento }}</span></td>
                <td class="num ad-strong">{{ m.tipo_movimiento === 'entrada' ? '+' : '−' }}{{ m.cantidad }} un.</td>
                <td class="ad-muted" style="text-transform: capitalize">{{ m.referencia_tipo || '—' }}</td>
                <td>{{ m.usuario?.nombre || 'Sistema' }}</td>
                <td>{{ m.motivo || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="ad-empty">No se encontraron movimientos con los filtros aplicados.</div>
      </div>
    </template>

    <!-- ============================================================
         TAB 4: COMPRAS A PROVEEDORES
         ============================================================ -->
    <template v-if="tabActiva === 'compras'">
      <div class="ad-card ad-card-pad no-print" style="margin-bottom: 20px">
        <div class="flex items-end gap-3 flex-wrap">
          <div>
            <label class="ad-label">Estado</label>
            <select v-model="comprasFiltro.estado" class="ad-select" style="width: 170px">
              <option value="">Todos</option>
              <option value="pendiente">Pendiente</option>
              <option value="en_camino">En camino</option>
              <option value="recibido">Recibido</option>
              <option value="cancelado">Cancelado</option>
            </select>
          </div>
          <div>
            <label class="ad-label">Desde</label>
            <input v-model="comprasFiltro.inicio" type="date" class="ad-input" style="width: 150px" />
          </div>
          <div>
            <label class="ad-label">Hasta</label>
            <input v-model="comprasFiltro.fin" type="date" class="ad-input" style="width: 150px" />
          </div>
          <button type="button" class="ad-btn ad-btn-primary" @click="cargarCompras">
            <Icon name="filter" /> Filtrar
          </button>
        </div>
      </div>

      <div class="ad-kpis">
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Pendientes</span><Icon name="clock" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ comprasResumen.pendientes ?? 0 }}</div>
          <span class="ad-badge warn">Por confirmar</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>En camino</span><Icon name="truck" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ comprasResumen.en_camino ?? 0 }}</div>
          <span class="ad-badge info">En tránsito</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Recibidos</span><Icon name="checkCircle" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">{{ comprasResumen.recibidos ?? 0 }}</div>
          <span class="ad-badge ok">Ingresados</span>
        </div>
        <div class="ad-card ad-kpi">
          <div class="ad-kpi-top"><span>Monto listado</span><Icon name="wallet" style="width:16px;height:16px" /></div>
          <div class="ad-kpi-value">S/ {{ formatear(totalComprasListado) }}</div>
          <span class="ad-badge neutral">{{ comprasLista.length }} órdenes</span>
        </div>
      </div>

      <div class="ad-card" style="overflow: hidden">
        <div style="padding: 18px 22px 14px">
          <h2 class="ad-card-title">Detalle de órdenes de compra</h2>
        </div>
        <div v-if="comprasLista.length" class="ad-table-wrap">
          <table class="ad-table">
            <thead>
              <tr>
                <th>Orden</th>
                <th>Fecha</th>
                <th>Proveedor</th>
                <th>Estado</th>
                <th class="num">Ítems</th>
                <th class="num">Total (S/)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in comprasLista" :key="p.id_pedido">
                <td class="ad-strong">OC-{{ String(p.id_pedido).padStart(4, '0') }}</td>
                <td>{{ formatearFechaCorta(p.fecha) }}</td>
                <td>{{ p.proveedor?.nombre || 'Proveedor' }}</td>
                <td><span class="ad-badge" :class="p.estado === 'recibido' ? 'ok' : (p.estado === 'pendiente' ? 'warn' : (p.estado === 'en_camino' ? 'info' : 'neutral'))">{{ p.estado }}</span></td>
                <td class="num">{{ p.detalles_count ?? 0 }}</td>
                <td class="num ad-strong">S/ {{ formatear(p.total) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="ad-empty">No hay pedidos para el filtro indicado.</div>
      </div>
    </template>

    <!-- ============ MODAL: BOLETA / FACTURA COMPRA POR COMPRA ============ -->
    <div v-if="boletaModal" class="ad-overlay" @click.self="boletaModal = null">
      <div class="ad-modal">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">{{ String(boletaModal.comprobante || '').startsWith('FAC-') ? 'Factura electrónica' : 'Boleta electrónica' }}</div>
          <h2 class="ad-modal-title">{{ boletaModal.comprobante || `BOL-${String(boletaModal.id_venta).padStart(6, '0')}` }}</h2>
          <p class="ad-modal-sub">
            Emitido el {{ formatearFechaHora(boletaModal.fecha || boletaModal.created_at) }} ·
            {{ boletaModal.usuario?.nombre || 'Cliente varios' }}
          </p>
          <button type="button" class="ad-modal-x" @click="boletaModal = null"><Icon name="x" /></button>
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
                <tr v-for="d in boletaModal.detalles || []" :key="d.id_detalle">
                  <td class="ad-strong">{{ d.producto?.nombre || 'Producto' }}</td>
                  <td class="num">{{ d.cantidad }}</td>
                  <td class="num">S/ {{ formatear(d.precio_unitario) }}</td>
                  <td class="num ad-strong">S/ {{ formatear(d.subtotal ?? (d.cantidad * d.precio_unitario)) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="ad-panel" style="display: grid; gap: 6px">
            <div class="flex items-center justify-between text-xs ad-muted">
              <span>Op. Gravada</span>
              <span class="ad-num">S/ {{ formatear(Number(boletaModal.total || 0) / 1.18) }}</span>
            </div>
            <div class="flex items-center justify-between text-xs ad-muted">
              <span>I.G.V. (18%)</span>
              <span class="ad-num">S/ {{ formatear(Number(boletaModal.total || 0) - (Number(boletaModal.total || 0) / 1.18)) }}</span>
            </div>
            <div class="flex items-center justify-between pt-2 border-t border-gray-200">
              <span class="ad-strong">Total cobrado</span>
              <span class="ad-strong ad-num" style="font-size: 18px; color: var(--ad-brand)">S/ {{ formatear(boletaModal.total) }}</span>
            </div>
          </div>
        </div>

        <div class="ad-modal-foot">
          <span>D' Todo Minimarket</span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-outline" @click="descargarBoletaPdf(boletaModal)">
              <Icon name="file" /> Descargar PDF
            </button>
            <button type="button" class="ad-btn ad-btn-outline" @click="imprimirBoletaVenta(boletaModal)">
              <Icon name="printer" /> Imprimir boleta
            </button>
            <button type="button" class="ad-btn ad-btn-primary" @click="boletaModal = null">Cerrar</button>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, onMounted, defineAsyncComponent } from 'vue'
import api from '../services/api'
import { mensajeError } from '../services/errores'
import { useAuthStore } from '../stores/auth'
import { useToastStore } from '../stores/toast'
import { formatearMoneda, formatearFecha, formatearFechaCorta, descargarBlob, imprimirBoletaHtml } from '../utils/format'
import Icon from '../components/Icon.vue'

const apexchart = defineAsyncComponent(() => import('vue3-apexcharts'))
const auth = useAuthStore()
const toast = useToastStore()

const exportando = ref(false)
const exportandoPdf = ref(false)

const tabsDisponibles = computed(() => {
  const tabs = []
  if (auth.esAdministrador) {
    tabs.push({ id: 'resumen', label: 'Resumen general', icon: 'barChart' })
  }
  if (auth.esAdministrador || auth.esVendedor) {
    tabs.push({ id: 'ventas', label: 'Ventas', icon: 'receipt' })
  }
  if (auth.esAdministrador || auth.esAlmacen) {
    tabs.push({ id: 'inventario', label: 'Inventario valorizado', icon: 'box' })
    tabs.push({ id: 'kardex', label: 'Kardex', icon: 'history' })
    tabs.push({ id: 'compras', label: 'Compras a proveedores', icon: 'truck' })
  }
  return tabs
})

const tabActiva = ref(auth.esAlmacen ? 'inventario' : (auth.esAdministrador ? 'resumen' : 'ventas'))

function formatear(v) {
  return formatearMoneda(v)
}
function formatearFechaHora(f) {
  return formatearFecha(f)
}

// ---------- Ventas ----------
const ventasFiltro = ref({
  inicio: new Date(Date.now() - 29 * 86400000).toISOString().slice(0, 10),
  fin: new Date().toISOString().slice(0, 10),
})
const repVentas = ref({})
const ventasLista = ref([])
const boletaModal = ref(null)
const resumenEjecutivo = ref(null)

function setRangoDias(dias) {
  const hoy = new Date()
  const ini = new Date(hoy.getTime() - dias * 86400000)
  ventasFiltro.value.inicio = ini.toISOString().slice(0, 10)
  ventasFiltro.value.fin = hoy.toISOString().slice(0, 10)
  cargarReporteVentas()
}

function setRangoMes() {
  const hoy = new Date()
  ventasFiltro.value.inicio = new Date(hoy.getFullYear(), hoy.getMonth(), 1).toISOString().slice(0, 10)
  ventasFiltro.value.fin = hoy.toISOString().slice(0, 10)
  cargarReporteVentas()
}

async function cargarReporteVentas(incluirLista = tabActiva.value === 'ventas') {
  try {
    const params = { fecha_inicio: ventasFiltro.value.inicio, fecha_fin: ventasFiltro.value.fin }
    const reqs = [
      api.get('/ventas/reporte', { params }),
      incluirLista ? api.get('/ventas', { params: { ...params, per_page: 100 } }) : Promise.resolve(null),
    ]
    if (auth.esAdministrador) {
      reqs.push(api.get('/reportes/resumen', { params }))
    }
    const [resV, resLista, resEj] = await Promise.all(reqs)
    repVentas.value = resV.data
    if (resLista) ventasLista.value = resLista.data?.data || resLista.data || []
    if (resEj) resumenEjecutivo.value = resEj.data
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo cargar el reporte de ventas.'))
  }
}

async function cargarResumenGeneral() {
  await Promise.all([cargarReporteVentas(false), cargarReporteInventario()])
}

async function obtenerDetalleVenta(v) {
  if (v?.detalles?.length) return v
  const { data } = await api.get(`/ventas/${v.id_venta}`)
  return data
}

async function verBoleta(v) {
  try {
    boletaModal.value = await obtenerDetalleVenta(v)
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo abrir la boleta.'))
  }
}

async function imprimirBoletaVenta(v) {
  try {
    const detalle = await obtenerDetalleVenta(v)
    if (!imprimirBoletaHtml(detalle)) {
      toast.warning('Permite las ventanas emergentes para imprimir.')
    }
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo imprimir la boleta.'))
  }
}

async function descargarBoletaPdf(v) {
  if (!v?.id_venta) return
  try {
    const response = await api.get(`/ventas/${v.id_venta}/pdf`, { responseType: 'blob' })
    const nombre = `${v.comprobante || `comprobante_${v.id_venta}`}.pdf`
    descargarBlob(response, nombre, 'application/pdf')
    toast.success('Comprobante PDF descargado.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo descargar el PDF del comprobante.'))
  }
}

const ventasChartSeries = computed(() => [{
  name: 'Ventas (S/)',
  data: (repVentas.value.ventas_por_dia || []).map(v => Number(v.total || 0)),
}])
const ventasChartOpt = computed(() => ({
  chart: { type: 'area', toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
  colors: ['#17663f'],
  fill: { type: 'gradient', gradient: { opacityFrom: 0.25, opacityTo: 0.02 } },
  stroke: { curve: 'smooth', width: 2 },
  dataLabels: { enabled: false },
  xaxis: { categories: (repVentas.value.ventas_por_dia || []).map(v => formatearFechaCorta(v.dia)) },
  yaxis: { min: 0, labels: { formatter: v => `S/ ${Number(v).toFixed(0)}` } },
  tooltip: { y: { formatter: v => `S/ ${formatear(v)}` } },
}))

const ventasCatSeries = computed(() => (repVentas.value.ventas_por_categoria || []).map(c => Number(c.total || 0)))
const ventasCatOpt = computed(() => ({
  chart: { type: 'donut', fontFamily: 'Inter, sans-serif' },
  labels: (repVentas.value.ventas_por_categoria || []).map(c => c.categoria),
  colors: ['#17663f', '#2a5d9f', '#0d9488', '#d97706', '#6b7a72', '#475569'],
  legend: { position: 'bottom', fontSize: '12px' },
  dataLabels: { enabled: false },
  tooltip: { y: { formatter: v => `S/ ${formatear(v)}` } },
}))

// ---------- Inventario ----------
const categorias = ref([])
const invFiltro = ref({ id_categoria: '', estado_stock: '', orden: 'nombre' })
const repInv = ref({ kpis: {}, por_categoria: [], productos: [] })

async function cargarReporteInventario() {
  try {
    const [resInv, resCat] = await Promise.all([
      api.get('/reportes/inventario', {
        params: {
          id_categoria: invFiltro.value.id_categoria || undefined,
          estado_stock: invFiltro.value.estado_stock || undefined,
          orden: invFiltro.value.orden,
        },
      }),
      categorias.value.length ? Promise.resolve({ data: categorias.value }) : api.get('/categorias'),
    ])
    repInv.value = resInv.data
    categorias.value = resCat.data
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo cargar el reporte de inventario.'))
  }
}

// ---------- Kardex ----------
const kardexFiltro = ref({ buscar: '', tipo: '', inicio: '', fin: '' })
const kardexLista = ref([])

async function cargarKardex() {
  try {
    const { data } = await api.get('/movimientos', {
      params: {
        buscar: kardexFiltro.value.buscar || undefined,
        tipo_movimiento: kardexFiltro.value.tipo || undefined,
        fecha_inicio: kardexFiltro.value.inicio || undefined,
        fecha_fin: kardexFiltro.value.fin || undefined,
        per_page: 200,
      },
    })
    kardexLista.value = data.data || data
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo cargar el Kardex.'))
  }
}

// ---------- Compras ----------
const comprasFiltro = ref({ estado: '', inicio: '', fin: '' })
const comprasLista = ref([])
const comprasResumen = ref({})

const totalComprasListado = computed(() => comprasLista.value.reduce((s, p) => s + Number(p.total || 0), 0))

async function cargarCompras() {
  try {
    const { data } = await api.get('/pedidos', {
      params: {
        estado: comprasFiltro.value.estado || undefined,
        fecha_inicio: comprasFiltro.value.inicio || undefined,
        fecha_fin: comprasFiltro.value.fin || undefined,
        per_page: 200,
      },
    })
    comprasLista.value = data.pedidos?.data ?? data.pedidos ?? []
    comprasResumen.value = data.resumen_estados || {}
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo cargar el reporte de compras.'))
  }
}

function seleccionarTab(id) {
  tabActiva.value = id
  if (id === 'resumen') cargarResumenGeneral()
  else if (id === 'ventas') cargarReporteVentas()
  else if (id === 'inventario') cargarReporteInventario()
  else if (id === 'kardex') cargarKardex()
  else if (id === 'compras') cargarCompras()
}

async function exportarActual() {
  exportando.value = true
  try {
    let response
    let fallback = 'reporte.csv'
    if (tabActiva.value === 'ventas' || tabActiva.value === 'resumen') {
      response = await api.get('/ventas/exportar/excel', {
        params: { fecha_inicio: ventasFiltro.value.inicio, fecha_fin: ventasFiltro.value.fin },
        responseType: 'blob',
      })
      fallback = 'reporte_ventas.csv'
    } else if (tabActiva.value === 'inventario') {
      response = await api.get('/reportes/inventario/exportar', {
        params: {
          id_categoria: invFiltro.value.id_categoria || undefined,
          estado_stock: invFiltro.value.estado_stock || undefined,
          orden: invFiltro.value.orden,
        },
        responseType: 'blob',
      })
      fallback = 'reporte_inventario.csv'
    } else if (tabActiva.value === 'kardex') {
      response = await api.get('/movimientos/exportar', {
        params: {
          buscar: kardexFiltro.value.buscar || undefined,
          tipo_movimiento: kardexFiltro.value.tipo || undefined,
          fecha_inicio: kardexFiltro.value.inicio || undefined,
          fecha_fin: kardexFiltro.value.fin || undefined,
        },
        responseType: 'blob',
      })
      fallback = 'kardex_movimientos.csv'
    } else {
      response = await api.get('/pedidos/exportar', {
        params: {
          estado: comprasFiltro.value.estado || undefined,
          fecha_inicio: comprasFiltro.value.inicio || undefined,
          fecha_fin: comprasFiltro.value.fin || undefined,
        },
        responseType: 'blob',
      })
      fallback = 'reporte_pedidos.csv'
    }
    descargarBlob(response, fallback)
    toast.success('Archivo CSV exportado correctamente.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo exportar el reporte.'))
  } finally {
    exportando.value = false
  }
}

async function exportarPdfActual() {
  if (tabActiva.value !== 'resumen' && tabActiva.value !== 'ventas' && tabActiva.value !== 'inventario') return
  exportandoPdf.value = true
  try {
    let response
    let fallback = 'reporte.pdf'
    if (tabActiva.value === 'ventas' || tabActiva.value === 'resumen') {
      response = await api.get('/ventas/exportar/pdf', {
        params: { fecha_inicio: ventasFiltro.value.inicio, fecha_fin: ventasFiltro.value.fin },
        responseType: 'blob',
      })
      fallback = 'reporte_ventas.pdf'
    } else {
      response = await api.get('/reportes/inventario/exportar/pdf', {
        params: {
          id_categoria: invFiltro.value.id_categoria || undefined,
          estado_stock: invFiltro.value.estado_stock || undefined,
          orden: invFiltro.value.orden,
        },
        responseType: 'blob',
      })
      fallback = 'inventario_valorizado.pdf'
    }
    descargarBlob(response, fallback, 'application/pdf')
    toast.success('Archivo PDF generado correctamente.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo generar el archivo PDF.'))
  } finally {
    exportandoPdf.value = false
  }
}

function imprimirReporte() {
  window.print()
}

onMounted(() => {
  seleccionarTab(tabActiva.value)
})
</script>
