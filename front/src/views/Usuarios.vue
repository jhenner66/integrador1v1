<template>
  <div class="ad-page">

    <!-- Encabezado -->
    <div class="ad-head">
      <div>
        <div class="ad-eyebrow"><Icon name="lock" style="width:12px;height:12px" /> Acceso: Administrador</div>
        <h1 class="ad-title">Usuarios y roles</h1>
        <p class="ad-subtitle">Crea cuentas del personal, gestiona clientes, asigna roles y desactiva accesos sin perder trazabilidad.</p>
      </div>
      <button class="ad-btn ad-btn-primary" @click="abrirNuevo"><Icon name="plus" /> Nuevo usuario</button>
    </div>

    <!-- Resumen -->
    <div class="ad-kpis">
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>Cuentas activas</span><Icon name="userCheck" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ activos.length }}</div>
        <span class="ad-badge ok">Con acceso al sistema</span>
      </div>
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>Administradores</span><Icon name="shield" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ contarRol('administrador') }}</div>
        <span class="ad-badge neutral">Acceso total</span>
      </div>
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>Vendedores / Almacén</span><Icon name="cart" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ contarRol('vendedor') + contarRol('almacen') }}</div>
        <span class="ad-badge info">{{ contarRol('vendedor') }} vend. · {{ contarRol('almacen') }} alm.</span>
      </div>
      <div class="ad-card ad-kpi">
        <div class="ad-kpi-top"><span>Clientes registrados</span><Icon name="users" style="width:16px;height:16px" /></div>
        <div class="ad-kpi-value">{{ contarRol('cliente') }}</div>
        <span class="ad-badge neutral">Tienda en línea</span>
      </div>
    </div>

    <!-- Tabla -->
    <div class="ad-card">
      <div class="flex items-start justify-between gap-3 flex-wrap" style="padding: 20px 22px 16px">
        <div>
          <h2 class="ad-card-title">Cuentas registradas</h2>
          <p class="ad-card-sub">{{ usuarios.length }} cuentas en el sistema</p>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
          <div class="ad-input-icon" style="width: 240px">
            <Icon name="search" />
            <input v-model="busqueda" type="text" class="ad-input" placeholder="Buscar nombre, correo o DNI" />
          </div>
          <select v-model="filtroRol" class="ad-select" style="width: 165px">
            <option value="">Todos los roles</option>
            <option value="administrador">Administrador</option>
            <option value="vendedor">Vendedor</option>
            <option value="almacen">Almacén</option>
            <option value="cliente">Cliente</option>
          </select>
          <select v-model="filtroEstado" class="ad-select" style="width: 140px">
            <option value="">Todos</option>
            <option value="activo">Activos</option>
            <option value="inactivo">Inactivos</option>
          </select>
        </div>
      </div>

      <div v-if="cargando" class="ad-empty">Cargando usuarios...</div>
      <div v-else-if="errorCarga" class="ad-empty">No se pudo cargar la lista de usuarios.</div>
      <div v-else-if="filtrados.length" class="ad-table-wrap">
        <table class="ad-table">
          <thead>
            <tr>
              <th>Usuario</th>
              <th>Correo / DNI</th>
              <th>Rol</th>
              <th>Estado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="u in paginaItems" :key="u.id_usuario">
              <td>
                <div class="flex items-center gap-3">
                  <span class="ad-avatar" style="width: 32px; height: 32px; font-size: 12px">{{ iniciales(u.nombre) }}</span>
                  <span class="ad-strong">{{ u.nombre }}<span v-if="esYo(u)" class="ad-muted" style="font-weight: 400"> (tú)</span></span>
                </div>
              </td>
              <td>
                <div>{{ u.email }}</div>
                <div v-if="u.dni" class="ad-muted" style="font-size: 11px">DNI: {{ u.dni }}</div>
              </td>
              <td><span class="ad-badge" :class="claseRol(u.rol)">{{ etiquetaRol(u.rol) }}</span></td>
              <td>
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span class="ad-badge" :class="u.activo ? 'ok' : 'neutral'">{{ u.activo ? 'Activo' : 'Inactivo' }}</span>
                  <span v-if="u.bloqueado_hasta && new Date(u.bloqueado_hasta) > new Date()" class="ad-badge danger">Bloqueo temporal</span>
                  <span v-else-if="u.intentos_fallidos > 0" class="ad-badge warn">{{ u.intentos_fallidos }}/3 intentos</span>
                </div>
              </td>
              <td style="white-space: nowrap">
                <button class="ad-link ok" @click="abrirEditar(u)">Editar</button>
                <button v-if="u.activo && !esYo(u)" class="ad-link danger" @click="pedirConfirmacion(u)">Desactivar</button>
                <button v-else-if="!u.activo" class="ad-link ok" @click="reactivar(u)">Reactivar</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="ad-empty">No hay usuarios que coincidan con la búsqueda.</div>

      <div class="ad-foot">
        <span>Mostrando {{ paginaItems.length }} de {{ filtrados.length }} usuarios</span>
        <div class="ad-pager">
          <button class="ad-btn ad-btn-outline ad-btn-sm" :disabled="pagina <= 1" @click="pagina--">Anterior</button>
          <span class="cur">{{ pagina }} / {{ totalPaginas }}</span>
          <button class="ad-btn ad-btn-outline ad-btn-sm" :disabled="pagina >= totalPaginas" @click="pagina++">Siguiente</button>
        </div>
      </div>
    </div>

    <div class="ad-callout info">
      <Icon name="info" /> Al desactivar una cuenta se revocan inmediatamente todas sus sesiones activas sin eliminar su historial de ventas ni movimientos.
    </div>

    <!-- ============ MODAL: CREAR / EDITAR ============ -->
    <div v-if="modal" class="ad-overlay" @click.self="modal = false">
      <form class="ad-modal" @submit.prevent="guardar">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Usuarios / {{ editandoId ? 'Editar' : 'Nuevo' }}</div>
          <h2 class="ad-modal-title">{{ editandoId ? 'Editar usuario' : 'Nuevo usuario' }}</h2>
          <p class="ad-modal-sub">{{ editandoId ? 'Actualiza los datos o el rol de la cuenta.' : 'La cuenta quedará activa al guardarse.' }}</p>
          <button type="button" class="ad-modal-x" @click="modal = false"><Icon name="x" /></button>
        </div>

        <div class="ad-modal-body">
          <div v-if="errorModal" class="ad-error">{{ errorModal }}</div>

          <div>
            <label class="ad-label">Nombre completo *</label>
            <input v-model.trim="form.nombre" type="text" class="ad-input" maxlength="150" required />
          </div>
          <div class="ad-grid2">
            <div>
              <label class="ad-label">Correo electrónico *</label>
              <input v-model.trim="form.email" type="email" class="ad-input" placeholder="empleado@dtodo.com" required />
            </div>
            <div>
              <label class="ad-label">DNI (opcional)</label>
              <input v-model.trim="form.dni" type="text" inputmode="numeric" maxlength="11" class="ad-input" placeholder="Ej: 12345678" />
            </div>
          </div>
          <div class="ad-grid2">
            <div>
              <label class="ad-label">Rol *</label>
              <select v-model="form.rol" class="ad-select" required :disabled="editandoId === auth.usuario?.id_usuario">
                <option value="administrador">Administrador</option>
                <option value="vendedor">Vendedor</option>
                <option value="almacen">Almacén</option>
                <option v-if="editandoId" value="cliente">Cliente</option>
              </select>
            </div>
            <div>
              <label class="ad-label">{{ editandoId ? 'Nueva contraseña' : 'Contraseña *' }}</label>
              <input
                v-model="form.password"
                type="password"
                class="ad-input"
                minlength="8"
                autocomplete="new-password"
                :required="!editandoId"
                :placeholder="editandoId ? 'Dejar vacío para no cambiar' : 'Mínimo 8 caracteres'"
              />
            </div>
          </div>
          <div class="ad-note"><Icon name="info" /> El rol define exactamente a qué módulos y APIs puede acceder esta persona.</div>
        </div>

        <div class="ad-modal-foot">
          <span>Los campos marcados con * son obligatorios</span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-outline" @click="modal = false">Cancelar</button>
            <button type="submit" class="ad-btn ad-btn-primary" :disabled="guardando">{{ guardando ? 'Guardando...' : (editandoId ? 'Guardar cambios' : 'Crear usuario') }}</button>
          </div>
        </div>
      </form>
    </div>

    <!-- ============ MODAL: CONFIRMAR DESACTIVACIÓN ============ -->
    <div v-if="aDesactivar" class="ad-overlay" @click.self="aDesactivar = null">
      <div class="ad-modal" style="max-width: 440px">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Usuarios / Desactivar</div>
          <h2 class="ad-modal-title">Desactivar cuenta</h2>
          <p class="ad-modal-sub">{{ aDesactivar.nombre }} perderá el acceso inmediatamente. Podrás reactivar la cuenta cuando quieras.</p>
          <button type="button" class="ad-modal-x" @click="aDesactivar = null"><Icon name="x" /></button>
        </div>
        <div class="ad-modal-body" style="padding-top: 12px">
          <div v-if="errorModal" class="ad-error">{{ errorModal }}</div>
        </div>
        <div class="ad-modal-foot">
          <span></span>
          <div class="btns">
            <button class="ad-btn ad-btn-outline" @click="aDesactivar = null">Cancelar</button>
            <button class="ad-btn ad-btn-danger" :disabled="guardando" @click="desactivar">Desactivar</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import api from '../services/api'
import { mensajeError } from '../services/errores'
import { useAuthStore } from '../stores/auth'
import { useToastStore } from '../stores/toast'
import Icon from '../components/Icon.vue'

const auth = useAuthStore()
const toast = useToastStore()

const usuarios = ref([])
const cargando = ref(true)
const errorCarga = ref(false)

const busqueda = ref('')
const filtroRol = ref('')
const filtroEstado = ref('')
const pagina = ref(1)
const POR_PAGINA = 10

const modal = ref(false)
const editandoId = ref(null)
const guardando = ref(false)
const errorModal = ref('')
const aDesactivar = ref(null)
const form = ref(formVacio())

function formVacio() {
  return { nombre: '', email: '', dni: '', rol: 'vendedor', password: '' }
}

const etiquetas = { administrador: 'Administrador', vendedor: 'Vendedor', almacen: 'Almacén', cliente: 'Cliente' }
const etiquetaRol = (r) => etiquetas[r] || r
const claseRol = (r) => (r === 'administrador' ? 'ok' : r === 'vendedor' ? 'info' : r === 'almacen' ? 'warn' : 'neutral')
const esYo = (u) => u.id_usuario === auth.usuario?.id_usuario
function iniciales(nombre) {
  const partes = (nombre || 'U').trim().split(/\s+/)
  return ((partes[0]?.[0] || 'U') + (partes[1]?.[0] || '')).toUpperCase()
}

const activos = computed(() => usuarios.value.filter(u => u.activo))
const contarRol = (rol) => activos.value.filter(u => u.rol === rol).length

const filtrados = computed(() => {
  const t = busqueda.value.trim().toLowerCase()
  return usuarios.value.filter(u => {
    const texto = !t ||
      (u.nombre || '').toLowerCase().includes(t) ||
      (u.email || '').toLowerCase().includes(t) ||
      (u.dni || '').toLowerCase().includes(t)
    const rol = !filtroRol.value || u.rol === filtroRol.value
    const estado = !filtroEstado.value || (filtroEstado.value === 'activo' ? !!u.activo : !u.activo)
    return texto && rol && estado
  })
})
const totalPaginas = computed(() => Math.max(1, Math.ceil(filtrados.value.length / POR_PAGINA)))
const paginaItems = computed(() => {
  const ini = (pagina.value - 1) * POR_PAGINA
  return filtrados.value.slice(ini, ini + POR_PAGINA)
})
watch([busqueda, filtroRol, filtroEstado], () => { pagina.value = 1 })

async function cargar() {
  try {
    const { data } = await api.get('/usuarios')
    usuarios.value = Array.isArray(data) ? data : (data.data || [])
    errorCarga.value = false
    if (pagina.value > totalPaginas.value) pagina.value = totalPaginas.value
  } catch (e) {
    errorCarga.value = true
    toast.error(mensajeError(e, 'No se pudo cargar la lista de usuarios.'))
  } finally {
    cargando.value = false
  }
}

function abrirNuevo() {
  editandoId.value = null
  form.value = formVacio()
  errorModal.value = ''
  modal.value = true
}

function abrirEditar(u) {
  editandoId.value = u.id_usuario
  form.value = { nombre: u.nombre, email: u.email, dni: u.dni || '', rol: u.rol, password: '' }
  errorModal.value = ''
  modal.value = true
}

async function guardar() {
  errorModal.value = ''
  guardando.value = true
  try {
    const datos = {
      nombre: form.value.nombre,
      email: form.value.email,
      rol: form.value.rol,
      dni: form.value.dni || null,
    }
    if (form.value.password) datos.password = form.value.password
    if (editandoId.value) {
      await api.put(`/usuarios/${editandoId.value}`, datos)
      toast.success('Usuario actualizado correctamente.')
    } else {
      await api.post('/usuarios', datos)
      toast.success('Usuario creado correctamente.')
    }
    modal.value = false
    await cargar()
  } catch (e) {
    errorModal.value = mensajeError(e, 'No se pudo guardar el usuario.')
  } finally {
    guardando.value = false
  }
}

function pedirConfirmacion(u) {
  errorModal.value = ''
  aDesactivar.value = u
}

async function desactivar() {
  guardando.value = true
  errorModal.value = ''
  try {
    await api.delete(`/usuarios/${aDesactivar.value.id_usuario}`)
    toast.success(`Cuenta de "${aDesactivar.value.nombre}" desactivada.`)
    aDesactivar.value = null
    await cargar()
  } catch (e) {
    errorModal.value = mensajeError(e, 'No se pudo desactivar la cuenta.')
  } finally {
    guardando.value = false
  }
}

async function reactivar(u) {
  try {
    await api.put(`/usuarios/${u.id_usuario}`, { activo: true })
    toast.success(`Cuenta de "${u.nombre}" reactivada.`)
    await cargar()
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo reactivar la cuenta.'))
  }
}

onMounted(cargar)
</script>

<style scoped>
.ad-avatar {
  border-radius: 99px; background: var(--ad-brand-soft); color: var(--ad-brand); font-weight: 700;
  display: flex; align-items: center; justify-content: center; flex: none;
}
</style>
