<template>
  <div class="min-h-screen font-sans" style="color: var(--ad-text)">
    <ToastContainer />

    <!-- ============================================================
         LAYOUT DE PERSONAL (administrador, almacén, vendedor)
         ============================================================ -->
    <div v-if="auth.estaAutenticado && !esVistaLogin && !auth.esCliente" class="ad-shell">
      <div v-if="menuLateralAbierto" class="ad-backdrop" @click="menuLateralAbierto = false"></div>

      <aside class="ad-sidebar" :class="{ open: menuLateralAbierto }">
        <div class="ad-brand" @click="irAlInicio">
          <div class="ad-brand-logo"><Icon name="store" /></div>
          <div>
            <div class="ad-brand-name">D' Todo</div>
            <div class="ad-brand-tag">MINIMARKET</div>
          </div>
        </div>

        <div class="ad-side-label">ESPACIO DE TRABAJO</div>
        <nav class="ad-side-nav">
          <router-link v-for="item in menuPrincipal" :key="item.to" :to="item.to" class="ad-side-link" @click="menuLateralAbierto = false">
            <Icon :name="item.icon" />
            <span class="flex-1 truncate">{{ item.label }}</span>
          </router-link>
        </nav>

        <template v-if="menuGestion.length">
          <div class="ad-side-label" style="margin-top: 18px">MANTENIMIENTO</div>
          <nav class="ad-side-nav">
            <router-link v-for="item in menuGestion" :key="item.to" :to="item.to" class="ad-side-link" @click="menuLateralAbierto = false">
              <Icon :name="item.icon" />
              <span class="flex-1 truncate">{{ item.label }}</span>
            </router-link>
          </nav>
        </template>

        <template v-if="menuExtra.length">
          <div class="ad-side-label" style="margin-top: 18px">OTROS MÓDULOS</div>
          <nav class="ad-side-nav">
            <router-link v-for="item in menuExtra" :key="item.to" :to="item.to" class="ad-side-link" @click="menuLateralAbierto = false">
              <Icon :name="item.icon" />
              <span class="flex-1 truncate">{{ item.label }}</span>
              <span v-if="item.badge > 0" class="ad-side-badge">{{ item.badge > 99 ? '99+' : item.badge }}</span>
            </router-link>
          </nav>
        </template>

        <div class="ad-side-info">
          <Icon name="shield" />
          <strong>Área de empleados</strong>
          <p>Acceso validado por rol y sesión segura.</p>
        </div>

        <div class="ad-side-user">
          <button class="ad-side-profile" @click="abrirMisDatos" title="Editar mis datos o contraseña">
            <span class="ad-avatar">{{ iniciales }}</span>
            <span class="ad-side-profile-text">
              <span class="ad-side-name">{{ auth.usuario?.nombre || 'Usuario' }}</span>
              <span class="ad-side-role">{{ rolLegible }}</span>
            </span>
          </button>
          <button class="ad-side-logout" @click="cerrarSesion"><Icon name="logout" /> Cerrar sesión</button>
        </div>
      </aside>

      <div class="ad-main">
        <header class="ad-topbar">
          <div class="flex items-center gap-3">
            <button class="ad-burger" @click="menuLateralAbierto = true" aria-label="Abrir menú"><Icon name="menu" /></button>
            <div class="ad-crumbs">
              <span>{{ seccionRaiz }}</span>
              <span class="sep">/</span>
              <strong>{{ tituloActual }}</strong>
            </div>
          </div>
          <div class="ad-topbar-right">
            <div id="carrito-slot"></div>
            <span class="ad-date">{{ fechaHoy }}</span>
            <span class="ad-badge ok">{{ rolEtiqueta }}</span>
            <button
              v-if="auth.esAdministrador || auth.esAlmacen"
              class="ad-bell"
              :title="totalNotificaciones > 0 ? `${totalNotificaciones} notificaciones pendientes` : 'Ver alertas'"
              @click="router.push('/alertas')"
            >
              <Icon name="bell" />
              <span v-if="totalNotificaciones > 0" class="ad-bell-count">
                {{ totalNotificaciones > 99 ? '99+' : totalNotificaciones }}
              </span>
            </button>
          </div>
        </header>

        <main class="ad-content">
          <router-view />
        </main>

        <footer class="ad-footer">
          <span>D' Todo · Gestión interna</span>
          <span>Moneda: PEN (S/) · Hora de Lima</span>
        </footer>
      </div>
    </div>

    <!-- ============================================================
         LAYOUT DE CLIENTE: cabecera de tienda en línea
         ============================================================ -->
    <header v-else-if="auth.estaAutenticado && !esVistaLogin" class="bg-white border-b border-[#E0EBE2] sticky top-0 z-50 shadow-sm no-print">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 cursor-pointer" @click="irAlInicio">
          <div class="bg-[#234E35] text-white p-2 rounded-xl">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
          </div>
          <div>
            <h1 class="text-xl font-bold leading-tight">D' Todo</h1>
            <p class="text-[9px] font-bold tracking-widest text-gray-400 uppercase">Minimarket</p>
          </div>
        </div>

        <nav class="hidden md:flex items-center gap-8 font-bold text-sm">
          <router-link to="/catalogo" class="nav-link">Tienda</router-link>
          <router-link to="/mis-compras" class="nav-link">Mis pedidos</router-link>
          <button type="button" class="nav-link" @click="abrirAyuda">Ayuda</button>
        </nav>

        <div class="flex items-center gap-3">
          <div class="relative">
            <button
              type="button"
              class="flex items-center gap-2 bg-[#F1F6F0] px-3 sm:px-4 py-2 rounded-full text-sm font-bold cursor-pointer hover:bg-[#D2E4D5] transition select-none"
              @click="menuUsuarioAbierto = !menuUsuarioAbierto"
            >
              <span class="w-6 h-6 bg-[#D2E4D5] rounded-full flex items-center justify-center text-[#234E35] text-xs">
                {{ iniciales }}
              </span>
              <span class="hidden sm:inline">Hola, {{ auth.usuario?.nombre?.split(' ')[0] || 'Cliente' }}</span>
              <svg class="w-4 h-4 text-gray-500 transition-transform duration-200" :class="{ 'rotate-180': menuUsuarioAbierto }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>

            <div v-if="menuUsuarioAbierto" class="absolute right-0 mt-2 w-64 bg-white border border-gray-100 rounded-2xl shadow-xl z-50 py-2 overflow-hidden">
              <div class="px-4 py-3 border-b border-gray-50">
                <p class="text-sm font-bold text-[#234E35] truncate">{{ auth.usuario?.nombre || 'Cliente' }}</p>
                <p class="text-xs text-gray-400 uppercase tracking-widest font-extrabold mt-1">
                  {{ auth.usuario?.dni ? `DNI ${auth.usuario.dni}` : (auth.usuario?.rol || 'Cliente') }}
                </p>
              </div>

              <router-link to="/catalogo" class="md:hidden w-full text-left px-4 py-2.5 text-sm text-gray-600 hover:bg-[#F1F6F0] hover:text-[#234E35] flex items-center gap-3 font-semibold transition" @click="menuUsuarioAbierto = false">
                <Icon name="shop" style="width:16px;height:16px" /> Tienda
              </router-link>
              <router-link to="/mis-compras" class="w-full text-left px-4 py-2.5 text-sm text-gray-600 hover:bg-[#F1F6F0] hover:text-[#234E35] flex items-center gap-3 font-semibold transition" @click="menuUsuarioAbierto = false">
                <Icon name="receipt" style="width:16px;height:16px" /> Mis pedidos
              </router-link>
              <button type="button" class="w-full text-left px-4 py-2.5 text-sm text-gray-600 hover:bg-[#F1F6F0] hover:text-[#234E35] flex items-center gap-3 font-semibold transition" @click="abrirMisDatos">
                <Icon name="users" style="width:16px;height:16px" /> Mis datos
              </button>
              <button type="button" class="w-full text-left px-4 py-2.5 text-sm text-gray-600 hover:bg-[#F1F6F0] hover:text-[#234E35] flex items-center gap-3 font-semibold transition border-b border-gray-50 pb-3 mb-1" @click="abrirAyuda">
                <Icon name="helpCircle" style="width:16px;height:16px" /> Centro de ayuda
              </button>
              <button type="button" class="w-full text-left px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 flex items-center gap-3 font-bold transition" @click="cerrarSesion">
                <Icon name="logout" style="width:16px;height:16px" /> Cerrar sesión
              </button>
            </div>
          </div>

          <div id="carrito-slot"></div>
        </div>
      </div>
    </header>

    <!-- Click fuera para cerrar menú cliente -->
    <div v-if="menuUsuarioAbierto" class="fixed inset-0 z-40" @click="menuUsuarioAbierto = false"></div>

    <!-- ============================================================
         MODAL: MIS DATOS Y CONTRASEÑA
         ============================================================ -->
    <div v-if="mostrarModalDatos" class="ad-overlay" @click.self="mostrarModalDatos = false">
      <div class="ad-modal">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Cuenta / Perfil personal</div>
          <h2 class="ad-modal-title">Mi perfil</h2>
          <p class="ad-modal-sub">Actualiza tus datos de contacto o gestiona la seguridad de tu cuenta.</p>
          <button type="button" class="ad-modal-x" @click="mostrarModalDatos = false"><Icon name="x" /></button>

          <div v-if="!auth.esCliente" class="ad-tabs" style="margin-top: 14px">
            <button type="button" class="ad-tab" :class="{ active: tabPerfil === 'datos' }" @click="tabPerfil = 'datos'">
              Datos personales
            </button>
            <button type="button" class="ad-tab" :class="{ active: tabPerfil === 'password' }" @click="tabPerfil = 'password'">
              <Icon name="key" style="width:14px;height:14px" /> Contraseña
            </button>
          </div>
        </div>

        <form v-if="tabPerfil === 'datos'" @submit.prevent="actualizarDatos">
          <div class="ad-modal-body">
            <div v-if="errorPerfil" class="ad-error">{{ errorPerfil }}</div>

            <div>
              <label class="ad-label">Nombre completo *</label>
              <input v-model.trim="datosForm.nombre" type="text" class="ad-input" maxlength="150" required />
            </div>

            <div v-if="!auth.esCliente">
              <label class="ad-label">Correo electrónico *</label>
              <input v-model.trim="datosForm.email" type="email" class="ad-input" maxlength="150" required />
            </div>

            <div class="ad-grid2">
              <div>
                <label class="ad-label">DNI {{ auth.esCliente ? '*' : '(opcional)' }}</label>
                <input
                  v-model.trim="datosForm.dni"
                  type="text"
                  maxlength="11"
                  inputmode="numeric"
                  class="ad-input"
                  :required="auth.esCliente"
                  placeholder="Ej: 12345678"
                />
              </div>
              <div>
                <label class="ad-label">Rol en el sistema</label>
                <input :value="rolEtiqueta" type="text" class="ad-input" disabled style="background: var(--ad-head)" />
              </div>
            </div>

            <div class="ad-note info">
              <Icon name="info" /> Los cambios se guardan directamente en tu cuenta del servidor.
            </div>
          </div>

          <div class="ad-modal-foot">
            <span>Los campos con * son obligatorios</span>
            <div class="btns">
              <button type="button" class="ad-btn ad-btn-outline" @click="mostrarModalDatos = false">Cancelar</button>
              <button type="submit" class="ad-btn ad-btn-primary" :disabled="guardandoPerfil">
                {{ guardandoPerfil ? 'Guardando...' : 'Guardar cambios' }}
              </button>
            </div>
          </div>
        </form>

        <form v-else @submit.prevent="guardarPassword">
          <div class="ad-modal-body">
            <div v-if="errorPerfil" class="ad-error">{{ errorPerfil }}</div>

            <div>
              <label class="ad-label">Contraseña actual *</label>
              <input v-model="passwordForm.password_actual" type="password" class="ad-input" autocomplete="current-password" required />
            </div>
            <div>
              <label class="ad-label">Nueva contraseña *</label>
              <input v-model="passwordForm.password" type="password" class="ad-input" minlength="8" autocomplete="new-password" placeholder="Mínimo 8 caracteres, letras y números" required />
            </div>
            <div>
              <label class="ad-label">Confirmar nueva contraseña *</label>
              <input v-model="passwordForm.password_confirmation" type="password" class="ad-input" minlength="8" autocomplete="new-password" required />
            </div>

            <div class="ad-note">
              <Icon name="shield" /> Por seguridad, al cambiar tu contraseña se cerrarán tus demás sesiones activas.
            </div>
          </div>

          <div class="ad-modal-foot">
            <span>Mínimo 8 caracteres (letras y números)</span>
            <div class="btns">
              <button type="button" class="ad-btn ad-btn-outline" @click="mostrarModalDatos = false">Cancelar</button>
              <button type="submit" class="ad-btn ad-btn-primary" :disabled="guardandoPerfil">
                {{ guardandoPerfil ? 'Actualizando...' : 'Cambiar contraseña' }}
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- ============================================================
         MODAL: CENTRO DE AYUDA (CLIENTE)
         ============================================================ -->
    <div v-if="mostrarModalAyuda" class="ad-overlay" @click.self="mostrarModalAyuda = false">
      <div class="ad-modal">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Atención al cliente</div>
          <h2 class="ad-modal-title">Centro de ayuda · D' Todo</h2>
          <p class="ad-modal-sub">Información de entregas, pagos y contacto directo.</p>
          <button type="button" class="ad-modal-x" @click="mostrarModalAyuda = false"><Icon name="x" /></button>
        </div>

        <div class="ad-modal-body">
          <div class="ad-panel">
            <div class="ad-strong" style="font-size: 13px; margin-bottom: 4px">Horario y tienda física</div>
            <p class="ad-muted" style="font-size: 12.5px">Abiertos todos los días de 7:00 a 22:00 · Av. Sucre 890, Pueblo Libre, Lima.</p>
          </div>
          <div class="ad-panel">
            <div class="ad-strong" style="font-size: 13px; margin-bottom: 4px">Entregas y recojo</div>
            <p class="ad-muted" style="font-size: 12.5px">Delivery en 45–60 minutos (S/ 5.00) o recojo gratis en tienda listo en 20 minutos.</p>
          </div>
          <div class="ad-panel">
            <div class="ad-strong" style="font-size: 13px; margin-bottom: 4px">Pagos y comprobantes</div>
            <p class="ad-muted" style="font-size: 12.5px">Paga contra entrega con Yape/Plin, tarjeta o efectivo. Emitimos Boleta y Factura electrónica y puedes consultar tu historial en "Mis compras".</p>
          </div>
        </div>

        <div class="ad-modal-foot">
          <span>Teléfono: (01) 555-1234</span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-primary" @click="mostrarModalAyuda = false">Entendido</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ============================================================
         MODAL: AVISO DE EXPIRACIÓN DE SESIÓN (15m + 5m de respuesta)
         ============================================================ -->
    <div
      v-if="auth.estaAutenticado && mostrarAvisoExpiracion"
      class="ad-overlay"
      style="z-index: 120; backdrop-filter: blur(2px)"
    >
      <div class="ad-modal" style="max-width: 460px">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow" style="color: #b45309">
            <Icon name="clock" style="width:13px;height:13px;display:inline;vertical-align:-2px" />
            Control de tiempo de sesión · 15 minutos cumplidos
          </div>
          <h2 class="ad-modal-title">¿Deseas continuar en tu sesión?</h2>
          <p class="ad-modal-sub">
            Tu sesión activa de 15 minutos está por finalizar. Confirma si deseas mantenerla abierta o cerrarla ahora.
          </p>
        </div>

        <div class="ad-modal-body" style="padding-top: 14px">
          <div
            class="rounded-xl border px-4 py-3.5 flex items-center justify-between gap-3"
            :class="segundosGraciaRestantes <= 60
              ? 'bg-red-50 border-red-200 text-red-800'
              : 'bg-amber-50 border-amber-200 text-amber-900'"
          >
            <div class="text-xs leading-relaxed">
              <div class="font-bold">Si no respondes, la sesión se cerrará en:</div>
              <div class="opacity-80">Serás redirigido al inicio para volver a ingresar tus credenciales.</div>
            </div>
            <div class="font-mono font-extrabold text-xl px-3 py-1.5 rounded-lg bg-white/90 border border-current/20 shrink-0">
              {{ formatoCuentaRegresivaGracia }}
            </div>
          </div>
        </div>

        <div class="ad-modal-foot">
          <span style="font-size: 11px">Protección de sesión activa</span>
          <div class="btns">
            <button
              type="button"
              class="ad-btn ad-btn-outline"
              :disabled="renovandoSesion"
              @click="cerrarSesion"
            >
              <Icon name="logout" /> Cerrar sesión
            </button>
            <button
              type="button"
              class="ad-btn ad-btn-primary"
              :disabled="renovandoSesion"
              @click="confirmarContinuarSesion"
            >
              <Icon name="check" /> {{ renovandoSesion ? 'Renovando...' : 'Sí, continuar sesión' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Vistas sin sesión (login) o de cliente -->
    <main v-if="esVistaLogin || (auth.estaAutenticado && auth.esCliente)">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from './stores/auth'
import { useAlertasStore } from './stores/alertas'
import { useToastStore } from './stores/toast'
import { mensajeError } from './services/errores'
import { useRouter, useRoute } from 'vue-router'
import Icon from './components/Icon.vue'
import ToastContainer from './components/ToastContainer.vue'

const auth = useAuthStore()
const alertasStore = useAlertasStore()
const toast = useToastStore()
const router = useRouter()
const route = useRoute()

const menuUsuarioAbierto = ref(false)
const menuLateralAbierto = ref(false)
const mostrarModalDatos = ref(false)
const mostrarModalAyuda = ref(false)

const tabPerfil = ref('datos')
const guardandoPerfil = ref(false)
const errorPerfil = ref('')
const datosForm = ref({ nombre: '', email: '', dni: '' })
const passwordForm = ref({ password_actual: '', password: '', password_confirmation: '' })

// Control de sesión (15 minutos + 5 minutos de confirmación)
const mostrarAvisoExpiracion = ref(false)
const segundosGraciaRestantes = ref(300)
const renovandoSesion = ref(false)
let intervaloSesion = null
let cerrandoPorTiempo = false

const formatoCuentaRegresivaGracia = computed(() => {
  const total = Math.max(0, Number(segundosGraciaRestantes.value) || 0)
  const min = String(Math.floor(total / 60)).padStart(2, '0')
  const seg = String(total % 60).padStart(2, '0')
  return `${min}:${seg}`
})

const esVistaLogin = computed(() => !route.name || route.name === 'login' || route.name === 'inicio' || route.path === '/login')
const rol = computed(() => (auth.usuario?.rol || '').toLowerCase())
const totalNotificaciones = computed(() => alertasStore.resumen.total_notificaciones || 0)

const menuPrincipal = computed(() => {
  const items = []
  if (auth.esAdministrador) items.push({ to: '/dashboard', label: 'Panel', icon: 'panel' })
  if (auth.esAdministrador || auth.esAlmacen) {
    items.push({ to: '/inventario', label: 'Inventario', icon: 'box' })
    items.push({ to: '/pedidos', label: 'Pedidos', icon: 'truck' })
  }
  if (auth.esAdministrador || auth.esVendedor) items.push({ to: '/ventas', label: 'Ventas y POS', icon: 'cart' })
  if (auth.esAdministrador || auth.esAlmacen || auth.esVendedor) {
    items.push({ to: '/reportes', label: 'Reportes', icon: 'barChart' })
  }
  return items
})

const menuGestion = computed(() => {
  const items = []
  if (auth.esAdministrador) {
    items.push({ to: '/usuarios', label: 'Usuarios', icon: 'users' })
  }
  if (auth.esAdministrador || auth.esAlmacen) {
    items.push({ to: '/proveedores', label: 'Proveedores', icon: 'building' })
    items.push({ to: '/categorias', label: 'Categorías', icon: 'tag' })
  }
  return items
})

const menuExtra = computed(() => {
  const items = []
  if (auth.esAdministrador || auth.esAlmacen) {
    items.push({ to: '/alertas', label: 'Alertas', icon: 'bell', badge: totalNotificaciones.value })
  }
  if (auth.esAdministrador) {
    items.push({ to: '/catalogo', label: 'Catálogo', icon: 'shop', badge: 0 })
  }
  return items
})

const titulos = {
  dashboard: 'Panel',
  inventario: 'Inventario',
  pedidos: 'Pedidos',
  ventas: 'Ventas y POS',
  reportes: 'Reportes',
  alertas: 'Alertas y vencimientos',
  catalogo: 'Catálogo',
  'mis-compras': 'Mis compras',
  usuarios: 'Usuarios y roles',
  proveedores: 'Proveedores',
  categorias: 'Categorías',
}
const tituloActual = computed(() => titulos[route.name] || 'Panel')

const rolLegible = computed(() => {
  const mapa = { administrador: 'Administrador/a', almacen: 'Almacén', vendedor: 'Vendedor/a', cliente: 'Cliente' }
  return mapa[rol.value] || auth.usuario?.rol || ''
})
const rolEtiqueta = computed(() => {
  const mapa = { administrador: 'Administrador', almacen: 'Almacén', vendedor: 'Vendedor', cliente: 'Cliente' }
  return mapa[rol.value] || auth.usuario?.rol || ''
})
const seccionRaiz = computed(() => (auth.esAdministrador ? 'Administración' : 'Mi espacio'))

const iniciales = computed(() => {
  const partes = (auth.usuario?.nombre || 'U').trim().split(/\s+/)
  return ((partes[0]?.[0] || 'U') + (partes[1]?.[0] || '')).toUpperCase()
})

const fechaHoy = computed(() => {
  const f = new Date().toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
  return f.charAt(0).toUpperCase() + f.slice(1)
})

const cerrarSesion = async () => {
  const modoLogin = auth.esCliente ? 'cliente' : 'empleado'
  menuUsuarioAbierto.value = false
  menuLateralAbierto.value = false
  mostrarAvisoExpiracion.value = false
  alertasStore.limpiar()
  await auth.logout()
  router.replace({ path: '/login', query: { modo: modoLogin } })
}

const cerrarSesionPorTiempoAgotado = async () => {
  if (cerrandoPorTiempo) return
  cerrandoPorTiempo = true
  const modoLogin = auth.esCliente ? 'cliente' : 'empleado'
  menuUsuarioAbierto.value = false
  menuLateralAbierto.value = false
  mostrarAvisoExpiracion.value = false
  alertasStore.limpiar()
  try {
    await auth.logout()
  } finally {
    cerrandoPorTiempo = false
    toast.warning('Tu sesión se cerró automáticamente por falta de confirmación.')
    router.replace({ path: '/login', query: { expirada: '1', modo: modoLogin } })
  }
}

const verificarEstadoTiempoSesion = () => {
  if (!auth.estaAutenticado) {
    mostrarAvisoExpiracion.value = false
    return
  }

  const ahora = Date.now()
  if (auth.sesionCierreAt > 0 && ahora >= auth.sesionCierreAt) {
    cerrarSesionPorTiempoAgotado()
    return
  }

  if (auth.sesionAvisoAt > 0 && ahora >= auth.sesionAvisoAt) {
    segundosGraciaRestantes.value = Math.max(1, Math.ceil((auth.sesionCierreAt - ahora) / 1000))
    mostrarAvisoExpiracion.value = true
  } else {
    mostrarAvisoExpiracion.value = false
  }
}

const confirmarContinuarSesion = async () => {
  renovandoSesion.value = true
  try {
    await auth.renovarSesion()
    mostrarAvisoExpiracion.value = false
    toast.success('Sesión renovada por 15 minutos adicionales.')
  } catch {
    await cerrarSesionPorTiempoAgotado()
  } finally {
    renovandoSesion.value = false
  }
}

const alCambiarStorage = (ev) => {
  if (['token', 'usuario', 'sesion_aviso_at', 'sesion_cierre_at'].includes(ev.key)) {
    auth.sincronizarDesdeStorage()
    if (!auth.estaAutenticado && !esVistaLogin.value) {
      router.replace('/login')
    } else {
      verificarEstadoTiempoSesion()
    }
  }
}

const alRecuperarVisibilidad = () => {
  if (!document.hidden) {
    verificarEstadoTiempoSesion()
  }
}

const irAlInicio = () => {
  menuLateralAbierto.value = false
  if (auth.esCliente) router.push('/catalogo')
  else if (auth.esAlmacen) router.push('/inventario')
  else if (auth.esVendedor) router.push('/ventas')
  else router.push('/dashboard')
}

const abrirAyuda = () => {
  menuUsuarioAbierto.value = false
  mostrarModalAyuda.value = true
}

const abrirMisDatos = () => {
  menuUsuarioAbierto.value = false
  menuLateralAbierto.value = false
  tabPerfil.value = 'datos'
  errorPerfil.value = ''
  datosForm.value = {
    nombre: auth.usuario?.nombre || '',
    email: auth.usuario?.email || '',
    dni: auth.usuario?.dni || '',
  }
  passwordForm.value = { password_actual: '', password: '', password_confirmation: '' }
  mostrarModalDatos.value = true
}

const actualizarDatos = async () => {
  errorPerfil.value = ''
  guardandoPerfil.value = true
  try {
    const payload = {
      nombre: datosForm.value.nombre,
      dni: datosForm.value.dni || null,
    }
    if (!auth.esCliente) {
      payload.email = datosForm.value.email
    }
    await auth.actualizarPerfil(payload)
    toast.success('Datos de perfil actualizados correctamente.')
    mostrarModalDatos.value = false
  } catch (e) {
    errorPerfil.value = mensajeError(e, 'No se pudieron guardar los cambios.')
  } finally {
    guardandoPerfil.value = false
  }
}

const guardarPassword = async () => {
  errorPerfil.value = ''
  if (passwordForm.value.password !== passwordForm.value.password_confirmation) {
    errorPerfil.value = 'Las contraseñas nuevas no coinciden.'
    return
  }
  guardandoPerfil.value = true
  try {
    await auth.cambiarPassword(passwordForm.value)
    toast.success('Contraseña actualizada correctamente.')
    passwordForm.value = { password_actual: '', password: '', password_confirmation: '' }
    mostrarModalDatos.value = false
  } catch (e) {
    errorPerfil.value = mensajeError(e, 'No se pudo actualizar la contraseña.')
  } finally {
    guardandoPerfil.value = false
  }
}

watch(
  () => [auth.estaAutenticado, auth.usuario?.rol],
  ([autenticado]) => {
    if (autenticado && (auth.esAdministrador || auth.esAlmacen)) {
      alertasStore.cargarResumen()
    }
    verificarEstadoTiempoSesion()
  },
  { immediate: true }
)

onMounted(() => {
  if (auth.estaAutenticado && (auth.esAdministrador || auth.esAlmacen)) {
    alertasStore.cargarResumen()
  }
  verificarEstadoTiempoSesion()
  intervaloSesion = setInterval(verificarEstadoTiempoSesion, 1000)
  window.addEventListener('storage', alCambiarStorage)
  window.addEventListener('focus', verificarEstadoTiempoSesion)
  document.addEventListener('visibilitychange', alRecuperarVisibilidad)
})

onUnmounted(() => {
  if (intervaloSesion) clearInterval(intervaloSesion)
  window.removeEventListener('storage', alCambiarStorage)
  window.removeEventListener('focus', verificarEstadoTiempoSesion)
  document.removeEventListener('visibilitychange', alRecuperarVisibilidad)
})
</script>

<style scoped>
/* ---------- Cabecera de cliente ---------- */
.nav-link {
  color: #6b7280;
  transition: color 0.15s;
}
.nav-link:hover {
  color: #234E35;
}
.router-link-active.nav-link {
  color: #234E35 !important;
  border-bottom: 2px solid #234E35;
  padding-bottom: 4px;
}

/* ---------- Layout de personal ---------- */
.ad-shell { display: flex; min-height: 100vh; background: var(--ad-bg); }

.ad-sidebar {
  width: 212px; flex: none; background: #fff; border-right: 1px solid var(--ad-border);
  display: flex; flex-direction: column; padding: 14px 15px 14px;
  position: sticky; top: 0; height: 100vh; overflow-y: auto; z-index: 60;
}
.ad-brand { display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 2px 0 22px; }
.ad-brand-logo { width: 32px; height: 32px; border-radius: 8px; background: var(--ad-brand); color: #fff; display: flex; align-items: center; justify-content: center; }
.ad-brand-logo svg { width: 18px; height: 18px; }
.ad-brand-name { font-size: 16px; font-weight: 700; line-height: 1.1; }
.ad-brand-tag { font-size: 8.5px; letter-spacing: .12em; color: var(--ad-muted); margin-top: 2px; }

.ad-side-label { font-size: 9.5px; letter-spacing: .08em; font-weight: 600; color: var(--ad-muted); margin: 0 0 8px 2px; }
.ad-side-nav { display: flex; flex-direction: column; gap: 4px; }
.ad-side-link {
  display: flex; align-items: center; gap: 11px; height: 38px; padding: 0 12px; border-radius: 8px;
  font-size: 13px; font-weight: 500; color: #4b5a52; transition: background-color .15s, color .15s; text-decoration: none;
}
.ad-side-link svg { width: 16px; height: 16px; flex: none; }
.ad-side-link:hover { background: var(--ad-head); }
.ad-side-link.router-link-active { background: var(--ad-brand); color: #fff; }
.ad-side-badge {
  min-width: 20px; height: 20px; padding: 0 6px; border-radius: 99px;
  background: var(--ad-danger); color: #fff; font-size: 10.5px; font-weight: 700;
  display: inline-flex; align-items: center; justify-content: center; font-variant-numeric: tabular-nums;
}
.ad-side-link.router-link-active .ad-side-badge {
  background: #fff; color: var(--ad-brand);
}

.ad-side-info { margin-top: 22px; background: var(--ad-head); border-radius: 10px; padding: 12px 12px 14px; font-size: 10.5px; color: var(--ad-muted); line-height: 1.5; }
.ad-side-info svg { width: 15px; height: 15px; color: var(--ad-brand); margin-bottom: 8px; display: block; }
.ad-side-info strong { display: block; color: var(--ad-text); font-size: 11px; margin-bottom: 4px; }
.ad-side-info p { margin: 0; }

.ad-side-user { margin-top: auto; padding-top: 18px; }
.ad-side-profile { display: flex; align-items: center; gap: 10px; width: 100%; background: none; border: 0; cursor: pointer; padding: 6px; border-radius: 8px; text-align: left; transition: background-color .15s; }
.ad-side-profile:hover { background: var(--ad-head); }
.ad-avatar { width: 32px; height: 32px; border-radius: 99px; background: var(--ad-brand-soft); color: var(--ad-brand); font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex: none; }
.ad-side-profile-text { display: flex; flex-direction: column; min-width: 0; }
.ad-side-name { font-size: 12px; font-weight: 600; color: var(--ad-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ad-side-role { font-size: 10px; color: var(--ad-muted); }
.ad-side-logout { display: flex; align-items: center; gap: 8px; margin-top: 10px; background: none; border: 0; cursor: pointer; font-size: 11.5px; color: var(--ad-muted); padding: 4px 6px; border-radius: 6px; }
.ad-side-logout svg { width: 14px; height: 14px; }
.ad-side-logout:hover { color: var(--ad-danger); background: var(--ad-danger-bg); }

.ad-main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.ad-topbar {
  height: 60px; background: #fff; border-bottom: 1px solid var(--ad-border); display: flex; align-items: center;
  justify-content: space-between; padding: 0 28px; position: sticky; top: 0; z-index: 40; gap: 12px;
}
.ad-crumbs { font-size: 12px; color: var(--ad-muted); display: flex; gap: 8px; }
.ad-crumbs strong { color: var(--ad-text); font-weight: 600; }
.ad-topbar-right { display: flex; align-items: center; gap: 12px; }
.ad-date { font-size: 11.5px; color: var(--ad-muted); }
.ad-bell { position: relative; background: none; border: 0; cursor: pointer; color: var(--ad-muted); display: flex; padding: 6px; border-radius: 8px; transition: background-color .15s, color .15s; }
.ad-bell svg { width: 18px; height: 18px; }
.ad-bell:hover { color: var(--ad-text); background: var(--ad-head); }
.ad-bell-count {
  position: absolute; top: 0; right: -2px; min-width: 17px; height: 17px; padding: 0 4px;
  border-radius: 99px; background: var(--ad-danger); color: #fff; font-size: 9.5px; font-weight: 700;
  display: inline-flex; align-items: center; justify-content: center; border: 2px solid #fff;
  font-variant-numeric: tabular-nums;
}
.ad-burger { display: none; background: none; border: 0; cursor: pointer; color: var(--ad-text); padding: 4px; }
.ad-burger svg { width: 22px; height: 22px; }
.ad-content { flex: 1; }
.ad-footer { display: flex; justify-content: space-between; gap: 12px; padding: 18px 28px 22px; font-size: 10.5px; color: var(--ad-muted); max-width: 1256px; width: 100%; margin: 0 auto; }
.ad-backdrop { display: none; }

@media (max-width: 900px) {
  .ad-sidebar { position: fixed; left: 0; top: 0; transform: translateX(-100%); transition: transform .2s; box-shadow: 0 0 40px rgba(0,0,0,.2); }
  .ad-sidebar.open { transform: translateX(0); }
  .ad-backdrop { display: block; position: fixed; inset: 0; background: rgba(15,30,22,.4); z-index: 55; }
  .ad-burger { display: flex; }
  .ad-date { display: none; }
  .ad-topbar { padding: 0 16px; }
  .ad-footer { padding: 16px; flex-direction: column; }
}
</style>
