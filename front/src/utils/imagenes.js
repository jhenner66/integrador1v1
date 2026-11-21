// Mapeo curado de imágenes reales por producto y categoría para el minimarket.
const IMAGENES_POR_PALABRA = [
  { palabras: ['arroz', 'lenteja', 'menestra'], url: 'https://images.unsplash.com/photo-1536304993881-ff6e9eefa2a6?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['aceite', 'oliva'], url: 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['azucar', 'azúcar', 'sal '], url: 'https://images.unsplash.com/photo-1581441363689-1f3c3c414635?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['fideo', 'tallarin', 'tallarín', 'pasta'], url: 'https://images.unsplash.com/photo-1551462147-ff29053bfc14?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['atun', 'atún', 'conserva', 'filete'], url: 'https://images.unsplash.com/photo-1534483509719-3feaee7c30da?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['inca', 'coca', 'pepsi', 'gaseosa', 'kola'], url: 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['agua', 'san mateo'], url: 'https://images.unsplash.com/photo-1523362628745-0c100150b504?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['frugos', 'cifrut', 'jugo', 'nectar', 'néctar'], url: 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['leche', 'gloria azul'], url: 'https://images.unsplash.com/photo-1550583724-b2692b85b150?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['yogurt', 'yogur'], url: 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['queso', 'edam'], url: 'https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['mantequilla', 'margarina'], url: 'https://images.unsplash.com/photo-1589985270826-4b7bb135bc9d?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['huevo', 'huevos'], url: 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['papas', 'lays', 'chizito', 'snack'], url: 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['galleta', 'oreo'], url: 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['chocolate', 'sublime'], url: 'https://images.unsplash.com/photo-1549007994-cb92caebd54b?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['pan', 'bimbo', 'molde'], url: 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['cafe', 'café', 'altomayo'], url: 'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['avena', 'quaker'], url: 'https://images.unsplash.com/photo-1517673400267-0251440c45dc?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['mermelada', 'fresa'], url: 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['lejia', 'lejía', 'clorox', 'detergente', 'ayudin', 'ayudín', 'lavavajilla'], url: 'https://images.unsplash.com/photo-1585421514738-01798e348b17?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['papel', 'higienico', 'higiénico'], url: 'https://images.unsplash.com/photo-1584556812952-905ffd0c611a?auto=format&fit=crop&w=400&q=80' },
  { palabras: ['jabon', 'jabón', 'shampoo', 'pasta dental', 'colgate'], url: 'https://images.unsplash.com/photo-1556228720-195a672e8a03?auto=format&fit=crop&w=400&q=80' },
]

const IMAGENES_POR_CATEGORIA = {
  abarrotes: 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=400&q=80',
  bebidas: 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=400&q=80',
  lacteos: 'https://images.unsplash.com/photo-1550583724-b2692b85b150?auto=format&fit=crop&w=400&q=80',
  limpieza: 'https://images.unsplash.com/photo-1585421514738-01798e348b17?auto=format&fit=crop&w=400&q=80',
  snacks: 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?auto=format&fit=crop&w=400&q=80',
  cuidado: 'https://images.unsplash.com/photo-1556228720-195a672e8a03?auto=format&fit=crop&w=400&q=80',
  panaderia: 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=400&q=80',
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
  if (producto?.imagen) return producto.imagen
  const nombre = normalizar(producto?.nombre)
  for (const regla of IMAGENES_POR_PALABRA) {
    if (regla.palabras.some((p) => nombre.includes(normalizar(p)))) {
      return regla.url
    }
  }
  const cat = normalizar(producto?.categoria?.nombre || producto?.categoria)
  if (cat.includes('bebid')) return IMAGENES_POR_CATEGORIA.bebidas
  if (cat.includes('lact')) return IMAGENES_POR_CATEGORIA.lacteos
  if (cat.includes('limp')) return IMAGENES_POR_CATEGORIA.limpieza
  if (cat.includes('snack')) return IMAGENES_POR_CATEGORIA.snacks
  if (cat.includes('cuid')) return IMAGENES_POR_CATEGORIA.cuidado
  if (cat.includes('pan')) return IMAGENES_POR_CATEGORIA.panaderia
  return IMAGENES_POR_CATEGORIA.abarrotes
}

export function manejarErrorImagen(event) {
  if (event?.target && event.target.src !== IMAGEN_RESPALDO_SVG) {
    event.target.src = IMAGEN_RESPALDO_SVG
  }
}
