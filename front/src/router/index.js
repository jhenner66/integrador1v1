import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

function rutaInicioPorRol(rol) {
  const r = String(rol || '').toLowerCase()
  if (r === 'vendedor') return { name: 'ventas' }
  if (r === 'almacen') return { name: 'inventario' }
  if (r === 'cliente') return { name: 'catalogo' }
  return { name: 'dashboard' }
}

const routes = [
  {
    path: '/',
    name: 'inicio',
    meta: { title: 'Inicio' },
    component: () => import('../views/Login.vue'),
  },
  {
    path: '/login',
    name: 'login',
    component: () => import('../views/Login.vue'),
    meta: { public: true, title: 'Iniciar sesión' },
  },
  {
    path: '/dashboard',
    name: 'dashboard',
    component: () => import('../views/Dashboard.vue'),
    meta: { roles: ['administrador'], title: 'Panel principal' },
  },
  {
    path: '/inventario',
    name: 'inventario',
    component: () => import('../views/Inventario.vue'),
    meta: { roles: ['administrador', 'almacen'], title: 'Inventario' },
  },
  {
    path: '/pedidos',
    name: 'pedidos',
    component: () => import('../views/Pedidos.vue'),
    meta: { roles: ['administrador', 'almacen'], title: 'Pedidos' },
  },
  {
    path: '/ventas',
    name: 'ventas',
    component: () => import('../views/Ventas.vue'),
    meta: { roles: ['administrador', 'vendedor'], title: 'Ventas y POS' },
  },
  {
    path: '/reportes',
    name: 'reportes',
    component: () => import('../views/Reportes.vue'),
    meta: { roles: ['administrador', 'almacen', 'vendedor'], title: 'Centro de Reportes' },
  },
  {
    path: '/alertas',
    name: 'alertas',
    component: () => import('../views/Alertas.vue'),
    meta: { roles: ['administrador', 'almacen'], title: 'Alertas y vencimientos' },
  },
  {
    path: '/usuarios',
    name: 'usuarios',
    component: () => import('../views/Usuarios.vue'),
    meta: { roles: ['administrador'], title: 'Usuarios y roles' },
  },
  {
    path: '/auditoria',
    name: 'auditoria',
    component: () => import('../views/Auditoria.vue'),
    meta: { roles: ['administrador'], title: 'Auditoría del sistema' },
  },
  {
    path: '/proveedores',
    name: 'proveedores',
    component: () => import('../views/Proveedores.vue'),
    meta: { roles: ['administrador', 'almacen'], title: 'Proveedores' },
  },
  {
    path: '/categorias',
    name: 'categorias',
    component: () => import('../views/Categorias.vue'),
    meta: { roles: ['administrador', 'almacen'], title: 'Categorías' },
  },
  {
    path: '/catalogo',
    name: 'catalogo',
    component: () => import('../views/Catalogo.vue'),
    meta: { roles: ['administrador', 'cliente'], title: 'Tienda en línea' },
  },
  {
    path: '/mis-compras',
    alias: ['/mis-pedidos'],
    name: 'mis-compras',
    component: () => import('../views/MisCompras.vue'),
    meta: { roles: ['cliente', 'administrador'], title: 'Mis pedidos' },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (auth.token && (!auth.hidratado || !auth.usuario)) {
    await auth.hidratarSesion()
  }

  if (to.name === 'login' || to.name === 'inicio' || to.path === '/login') {
    if (auth.estaAutenticado) {
      return rutaInicioPorRol(auth.usuario?.rol)
    }
    return true
  }

  if (to.meta.public) {
    return true
  }

  if (!auth.estaAutenticado) {
    return { name: 'login' }
  }

  if (to.path === '/') {
    return rutaInicioPorRol(auth.usuario?.rol)
  }

  const rolesPermitidos = to.meta.roles
  if (rolesPermitidos) {
    const rolUsuario = String(auth.usuario?.rol || '').toLowerCase()
    if (!rolUsuario || !rolesPermitidos.includes(rolUsuario)) {
      return rutaInicioPorRol(rolUsuario)
    }
  }

  return true
})

router.afterEach((to) => {
  const titulo = to.meta?.title
  document.title = titulo ? `${titulo} · D' Todo Minimarket` : "D' Todo Minimarket"
  sessionStorage.removeItem('chunk_reload_once')
})

router.onError((error, to) => {
  const msg = String(error?.message || '')
  if (
    (msg.includes('Failed to fetch dynamically imported module') ||
      msg.includes('Importing a module script failed')) &&
    !sessionStorage.getItem('chunk_reload_once')
  ) {
    sessionStorage.setItem('chunk_reload_once', '1')
    window.location.assign(to?.fullPath || '/')
  }
})

export default router
