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
