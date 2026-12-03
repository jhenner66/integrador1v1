// Mapeo de respaldo con imágenes oficiales de productos reales de supermercado peruano (Plaza Vea CDN).
const IMAGENES_POR_PALABRA = [
  { palabras: ['faraon', 'faraón'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/34333994-184-184/20147595.jpg?v=639195504398970000' },
  { palabras: ['arroz', 'costeno', 'costeño'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/34976130-184-184/20466651.jpg?v=639234384120530000' },
  { palabras: ['aceite', 'primor'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36303076-184-184/20281564.jpg?v=639289678681630000' },
  { palabras: ['fideo', 'spaghetti', 'linguini', 'vittorio', 'tallarin'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/35462680-184-184/20277768.jpg?v=639207697520670000' },
  { palabras: ['azucar', 'azúcar', 'dulfina', 'endulzante', 'lakanto'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/26947514-184-184/20085254.jpg?v=638236224405030000' },
  { palabras: ['atun', 'atún', 'florida', 'filete'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36124232-184-184/20711320.jpg?v=639271571945730000' },
  { palabras: ['durazno', 'almibar', 'almíbar', 'conserva'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36400170-184-184/965773.jpg?v=639293137607330000' },
  { palabras: ['aceituna'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/412974-184-184/911666.jpg?v=637365792973800000' },
  { palabras: ['oreo', 'galleta'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/34815039-184-184/20020065.jpg?v=639161190510000000' },
  { palabras: ['pastelito', 'marinela', 'pinguino', 'pingüino'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/34677975-184-184/20567252.jpg?v=639147407063100000' },
  { palabras: ['pecana', 'frutos secos', 'arandano', 'arándano', 'granuts'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/2273455-184-184/20160317.jpg?v=639311373009630000' },
  { palabras: ['leche', 'ideal', 'mezcla lactea'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/35081489-184-184/20282485.jpg?v=639177602476630000' },
  { palabras: ['yogurt', 'yogur', 'battimix', 'laive'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36583712-184-184/20652317.jpg?v=639286515915200000' },
  { palabras: ['mantequilla', 'margarina'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/16382367-184-184/20280659.jpg?v=639135122404870000' },
  { palabras: ['huevo', 'huevos', 'calera'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/35462966-184-184/20138032.jpg?v=639207698534400000' },
  { palabras: ['inca kola'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36302852-184-184/20136609.jpg?v=639264188072770000' },
  { palabras: ['coca cola', 'coca-cola', 'gaseosa', 'schweppes'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36302844-184-184/20136607.jpg?v=639264188033830000' },
  { palabras: ['powerade', 'rehidratante'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/27527035-184-184/20358275.jpg?v=638308178732300000' },
  { palabras: ['agua', 'san mateo', 'san luis', 'cielo'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36302740-184-184/20063486.jpg?v=639264187618330000' },
  { palabras: ['cafe', 'café', 'altomayo'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/34448378-184-184/20631235.jpg?v=639141130815070000' },
  { palabras: ['avena', 'quaker', 'cereal'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/34359769-184-184/20251263.jpg?v=639125043115100000' },
  { palabras: ['paneton', 'panetón', 'pan'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36154682-162-162/144726.jpg?v=639250971333700000' },
  { palabras: ['detergente', 'ariel', 'ace ', 'downy', 'suavizante'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36771020-184-184/20128351.jpg?v=639295831190300000' },
  { palabras: ['lejia', 'lejía', 'sapolio', 'clorox', 'ambientador', 'glade', 'paño'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36727082-184-184/20716409.jpg?v=639293246814700000' },
  { palabras: ['papel', 'higienico', 'higiénico', 'boreal'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36871950-184-184/20715438.jpg?v=639307164604370000' },
  { palabras: ['shampoo', 'acondicionador', 'herbal', 'gel'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/36148440-184-184/20567144.jpg?v=639250230717000000' },
  { palabras: ['pasta dental', 'oral-b', 'colgate'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/34333004-184-184/20126708.jpg?v=639124915414170000' },
  { palabras: ['toallas', 'nosotras', 'protectores'], url: 'https://plazavea.vteximg.com.br/arquivos/ids/35462999-184-184/20087552.jpg?v=639207698664570000' },
]

const IMAGENES_POR_CATEGORIA = {
  abarrotes: 'https://plazavea.vteximg.com.br/arquivos/ids/34976130-184-184/20466651.jpg?v=639234384120530000',
  conservas: 'https://plazavea.vteximg.com.br/arquivos/ids/36124232-184-184/20711320.jpg?v=639271571945730000',
  bebidas: 'https://plazavea.vteximg.com.br/arquivos/ids/36302852-184-184/20136609.jpg?v=639264188072770000',
  lacteos: 'https://plazavea.vteximg.com.br/arquivos/ids/35081489-184-184/20282485.jpg?v=639177602476630000',
  limpieza: 'https://plazavea.vteximg.com.br/arquivos/ids/36771020-184-184/20128351.jpg?v=639295831190300000',
  snacks: 'https://plazavea.vteximg.com.br/arquivos/ids/34815039-184-184/20020065.jpg?v=639161190510000000',
  cuidado: 'https://plazavea.vteximg.com.br/arquivos/ids/34333004-184-184/20126708.jpg?v=639124915414170000',
  panaderia: 'https://plazavea.vteximg.com.br/arquivos/ids/34359769-184-184/20251263.jpg?v=639125043115100000',
}

export const IMAGEN_RESPALDO_SVG =
  'data:image/svg+xml;utf8,' +
  encodeURIComponent(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120">' +
      '<rect width="120" height="120" rx="16" fill="#F1F6F0"/>' +
      '<path d="M35 48h50l-5 44H40l-5-44Z" fill="#D2E4D5" stroke="#234E35" stroke-width="3" stroke-linejoin="round"/>' +
      '<path d="M47 48v-7a13 13 0 0 1 26 0v7" fill="none" stroke="#234E35" stroke-width="3" stroke-linecap="round"/>' +
    '</svg>'
  )

function normalizar(texto) {
  return String(texto || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
}

export function obtenerImagenProducto(producto) {
  if (producto?.imagen_url) return producto.imagen_url
  if (producto?.imagen) return producto.imagen

  const nombre = normalizar(producto?.nombre)
  for (const regla of IMAGENES_POR_PALABRA) {
    if (regla.palabras.some((p) => nombre.includes(normalizar(p)))) {
      return regla.url
    }
  }

  const cat = normalizar(producto?.categoria?.nombre || producto?.categoria)
  if (cat.includes('conserv')) return IMAGENES_POR_CATEGORIA.conservas
  if (cat.includes('bebid')) return IMAGENES_POR_CATEGORIA.bebidas
  if (cat.includes('lact') || cat.includes('huev')) return IMAGENES_POR_CATEGORIA.lacteos
  if (cat.includes('limp')) return IMAGENES_POR_CATEGORIA.limpieza
  if (cat.includes('snack') || cat.includes('gallet')) return IMAGENES_POR_CATEGORIA.snacks
  if (cat.includes('cuid')) return IMAGENES_POR_CATEGORIA.cuidado
  if (cat.includes('pan') || cat.includes('desayun')) return IMAGENES_POR_CATEGORIA.panaderia
  return IMAGENES_POR_CATEGORIA.abarrotes
}

export function manejarErrorImagen(event) {
  if (event?.target && event.target.src !== IMAGEN_RESPALDO_SVG) {
    event.target.src = IMAGEN_RESPALDO_SVG
  }
}
