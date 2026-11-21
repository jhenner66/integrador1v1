export function escapeHtml(valor) {
  return String(valor ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
    .replace(/`/g, '&#96;')
}

export function formatearMoneda(valor) {
  const n = Number(valor || 0)
  return (Number.isNaN(n) ? 0 : n).toLocaleString('es-PE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

export function formatearFecha(iso) {
  if (!iso) return '-'
  const f = new Date(iso)
  if (Number.isNaN(f.getTime())) return '-'
  const dia = f.toLocaleDateString('es-PE', { day: 'numeric', month: 'short', year: 'numeric' }).replace('.', '')
  const hora = f.toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', hour12: false })
  return `${dia} · ${hora}`
}

export function formatearFechaCorta(iso) {
  if (!iso) return '-'
  const parte = String(iso).slice(0, 10)
  if (/^\d{4}-\d{2}-\d{2}$/.test(parte)) {
    const [y, m, d] = parte.split('-')
    return `${d}/${m}/${y}`
  }
  const f = new Date(iso)
  if (Number.isNaN(f.getTime())) return '-'
  return f.toLocaleDateString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

export function descargarBlob(response, nombreFallback = 'reporte.csv', mimeType = null) {
  const disposition = response.headers?.['content-disposition'] || ''
  const match = disposition.match(/filename="?([^"]+)"?/i)
  const filename = match?.[1] || nombreFallback

  const headerMime = response.headers?.['content-type']
  const resolvedMime =
    mimeType ||
    headerMime ||
    (filename.toLowerCase().endsWith('.pdf') ? 'application/pdf' : 'text/csv;charset=utf-8;')

  const url = window.URL.createObjectURL(new Blob([response.data], { type: resolvedMime }))
  const link = document.createElement('a')
  link.href = url
  link.setAttribute('download', filename)
  document.body.appendChild(link)
  link.click()
  link.remove()
  setTimeout(() => window.URL.revokeObjectURL(url), 1000)
}

/**
 * Genera una matriz QR SVG 21x21 determinística como Data URI para pagos Yape / Plin.
 */
export function generarQrSvg(texto, size = 148) {
  const n = 21
  const grid = Array.from({ length: n }, () => Array(n).fill(false))

  const ponerFinder = (r0, c0) => {
    for (let r = 0; r < 7; r++) {
      for (let c = 0; c < 7; c++) {
        const borde = r === 0 || r === 6 || c === 0 || c === 6
        const centro = r >= 2 && r <= 4 && c >= 2 && c <= 4
        grid[r0 + r][c0 + c] = borde || centro
      }
    }
  }

  ponerFinder(0, 0)
  ponerFinder(0, n - 7)
  ponerFinder(n - 7, 0)

  for (let i = 8; i < n - 8; i++) {
    grid[6][i] = i % 2 === 0
    grid[i][6] = i % 2 === 0
  }

  let seed = 2166136261
  const str = String(texto || 'DTODO-YAPE')
  for (let i = 0; i < str.length; i++) {
    seed ^= str.charCodeAt(i)
    seed = Math.imul(seed, 16777619) >>> 0
  }

  const enZonaReservada = (r, c) =>
    (r < 8 && c < 8) ||
    (r < 8 && c >= n - 8) ||
    (r >= n - 8 && c < 8) ||
    r === 6 ||
    c === 6

  for (let r = 0; r < n; r++) {
    for (let c = 0; c < n; c++) {
      if (enZonaReservada(r, c)) continue
      seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0
      grid[r][c] = (seed >>> 30) >= 2
    }
  }

  const cell = 5
  const pad = 10
  const dim = n * cell + pad * 2
  let rects = ''
  for (let r = 0; r < n; r++) {
    for (let c = 0; c < n; c++) {
      if (grid[r][c]) {
        rects += `<rect x="${pad + c * cell}" y="${pad + r * cell}" width="${cell}" height="${cell}"/>`
      }
    }
  }

  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 ${dim} ${dim}"><rect width="${dim}" height="${dim}" fill="#ffffff" rx="8"/><g fill="#1c2a23">${rects}</g></svg>`
  return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`
}

/**
 * Imprime una boleta o factura electrónica formateada con desglose de Op. Gravada e IGV (18%).
 */
export function imprimirBoletaHtml(v, opciones = {}) {
  if (!v) return false
  const win = window.open('', '_blank', 'width=480,height=700')
  if (!win) return false

  const nro = escapeHtml(v.comprobante || `BOL-${String(v.id_venta || '').padStart(6, '0')}`)
  const esFactura = String(v.comprobante || '').startsWith('FAC-')
  const tipoDoc = esFactura ? 'FACTURA ELECTRÓNICA' : 'BOLETA DE VENTA ELECTRÓNICA'
  const total = Number(v.total || 0)
  const opGravada = total / 1.18
  const igv = total - opGravada
  const cliente = escapeHtml(opciones.cliente || v.usuario?.nombre || 'Cliente varios')
  const docCliente = escapeHtml(opciones.documento || v.usuario?.dni || '')
  const metodo = escapeHtml(opciones.metodoPago || v.metodo_pago || 'Efectivo / Caja')

  const filas = (v.detalles || []).map(d => `
    <tr>
      <td colspan="3" class="prod">${escapeHtml(d.producto?.nombre || 'Producto')}</td>
    </tr>
    <tr>
      <td>${escapeHtml(d.cantidad)} un.</td>
      <td class="r">S/ ${escapeHtml(formatearMoneda(d.precio_unitario))}</td>
      <td class="r b">S/ ${escapeHtml(formatearMoneda(d.subtotal ?? (d.cantidad * d.precio_unitario)))}</td>
    </tr>
  `).join('')

  win.document.open()
  win.document.write(`<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>${nro}</title>
  <style>
    body{font-family:'Courier New',monospace;width:330px;margin:0 auto;padding:14px;font-size:12px;color:#111}
    .c{text-align:center}.r{text-align:right}.b{font-weight:bold}
    .badge{display:inline-block;border:1px solid #17663f;color:#17663f;padding:2px 8px;border-radius:4px;font-weight:bold;font-size:11px;margin-top:6px}
    .l{border-bottom:1px dashed #444;margin:8px 0}
    table{width:100%;border-collapse:collapse}
    th{font-size:10px;text-transform:uppercase;border-bottom:1px solid #444;padding:3px 0;text-align:left}
    td{padding:2px 0;font-size:11px}
    .prod{padding-top:5px;font-weight:bold}
    .tot{font-size:14px;font-weight:bold;border-top:1px solid #111;padding-top:4px;margin-top:4px}
  </style></head><body>
  <div class="c">
    <div style="font-size:15px;font-weight:bold">D' TODO MINIMARKET S.A.C.</div>
    <div>RUC: 20123456789</div>
    <div>Av. Sucre 890 - Pueblo Libre, Lima</div>
    <div>Tel: (01) 555-1234</div>
    <div class="badge">${tipoDoc}</div>
    <div class="b" style="margin-top:4px;font-size:13px">${nro}</div>
  </div>
  <div class="l"></div>
  <div><b>Fecha:</b> ${escapeHtml(formatearFecha(v.fecha || v.created_at))}</div>
  <div><b>Cliente:</b> ${cliente}${docCliente ? ` (${docCliente})` : ''}</div>
  <div><b>Pago:</b> ${metodo}</div>
  <div class="l"></div>
  <table>
    <thead><tr><th>Cant.</th><th class="r">P. Unit</th><th class="r">Importe</th></tr></thead>
    <tbody>${filas}</tbody>
  </table>
  <div class="l"></div>
  <table>
    <tr><td>OP. GRAVADA</td><td class="r">S/ ${escapeHtml(formatearMoneda(opGravada))}</td></tr>
    <tr><td>I.G.V. (18%)</td><td class="r">S/ ${escapeHtml(formatearMoneda(igv))}</td></tr>
    <tr class="tot"><td>TOTAL A PAGAR</td><td class="r">S/ ${escapeHtml(formatearMoneda(total))}</td></tr>
  </table>
  <div class="l"></div>
  <div class="c" style="font-size:11px;margin-top:8px">Representación impresa de comprobante electrónico.<br><b>¡Gracias por su preferencia!</b></div>
  <script>window.onload=function(){window.print()}<\/script>
  </body></html>`)
  win.document.close()
  return true
}
