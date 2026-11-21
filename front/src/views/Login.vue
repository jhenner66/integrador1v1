<template>
  <div class="min-h-screen flex bg-white font-sans text-[#234E35]">

    <!-- LADO IZQUIERDO: Banner e Imagen -->
    <div class="hidden lg:flex lg:w-1/2 bg-[#F1F6F0] p-12 flex-col justify-between rounded-r-3xl my-2 border-r border-[#E0EBE2]">
      <div class="flex items-center gap-3">
        <div class="bg-[#234E35] text-white p-2 rounded-xl">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
          </svg>
        </div>
        <div>
          <h1 class="text-xl font-bold leading-tight">D' Todo</h1>
          <p class="text-[10px] font-semibold tracking-widest text-gray-500 uppercase">Minimarket</p>
        </div>
      </div>
      <div class="mt-12 mb-8">
        <h2 class="text-5xl xl:text-6xl font-bold leading-tight mb-6">
          Tu barrio.<br>Tu tienda.<br>Como siempre.
        </h2>
        <p class="text-lg text-[#3A704F] max-w-md">
          Lo que necesitas, cerquita de ti. Con la frescura y el cariño de todos los días.
        </p>
      </div>
      <div class="relative rounded-2xl overflow-hidden shadow-lg h-64 xl:h-80 w-full max-w-lg">
        <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1000" alt="Tienda D'Todo" class="object-cover w-full h-full" />
        <div class="absolute bottom-4 left-4 right-4 bg-[#234E35]/90 backdrop-blur-sm text-white p-3 rounded-xl flex items-center gap-3">
          <div class="bg-[#D2E4D5] text-[#234E35] p-2 rounded-full">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
          </div>
          <div>
            <p class="font-bold text-sm">Fresco, rico y de aquí.</p>
            <p class="text-xs text-gray-200">Tu compra de siempre, ahora más fácil.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- LADO DERECHO: Formulario Dinámico -->
    <div class="w-full lg:w-1/2 flex flex-col relative p-6 sm:p-12">

      <!-- Marca visible en móvil + Botón alternar Cliente/Empleado -->
      <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-2.5 lg:hidden">
          <div class="bg-[#234E35] text-white p-2 rounded-xl">
            <Icon name="store" style="width:18px;height:18px" />
          </div>
          <div>
            <div class="font-bold text-base leading-tight">D' Todo</div>
            <div class="text-[9px] font-semibold tracking-widest text-gray-500 uppercase">Minimarket</div>
          </div>
        </div>

        <div class="ml-auto">
          <button
            v-if="modo !== 'empleado'"
            type="button"
            class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#3A704F] hover:text-[#234E35] transition-colors px-3 py-2 rounded-xl hover:bg-[#F1F6F0]"
            @click="cambiarModo('empleado')"
          >
            <Icon name="users" style="width:16px;height:16px" />
            SOY EMPLEADO
          </button>
          <button
            v-else
            type="button"
            class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#3A704F] hover:text-[#234E35] transition-colors px-3 py-2 rounded-xl hover:bg-[#F1F6F0]"
            @click="cambiarModo('cliente')"
          >
            <Icon name="shop" style="width:16px;height:16px" />
            SOY CLIENTE
          </button>
        </div>
      </div>

      <!-- Contenedor del Formulario -->
      <div class="flex-1 flex flex-col justify-center max-w-md mx-auto w-full mt-10 lg:mt-0">
        <div class="inline-flex items-center gap-2 bg-[#EAF2EC] text-[#234E35] px-3 py-1.5 rounded-full text-xs font-semibold w-max mb-6">
          <Icon :name="modo === 'empleado' ? 'shield' : 'store'" style="width:14px;height:14px" />
          {{ modo === 'registro' ? 'Únete a nuestra familia' : (modo === 'empleado' ? 'Acceso interno del equipo' : 'Qué bueno tenerte de vuelta') }}
        </div>

        <h2 class="text-3xl font-bold mb-2">
          {{ modo === 'registro' ? 'Crea tu cuenta' : 'Inicia sesión' }}
        </h2>
        <p class="text-gray-500 text-sm mb-8">
          {{ modo === 'empleado' ? 'Acceso exclusivo para personal autorizado.' : 'Entra con tu DNI y ten tu próxima compra a un paso.' }}
        </p>

        <form class="space-y-5" @submit.prevent="procesarFormulario">
          <!-- DNI (Cliente o Registro) -->
          <div v-if="modo !== 'empleado'">
            <div class="flex items-center justify-between mb-2">
              <label class="block text-sm font-bold text-[#234E35]">DNI (8 a 11 dígitos)</label>
              <span v-if="identidadVerificada" class="ad-badge ok">Identidad verificada</span>
            </div>
            <div class="flex gap-2">
              <input
                v-model.trim="formulario.dni"
                type="text"
                inputmode="numeric"
                maxlength="11"
                required
                placeholder="Ej: 12345678"
                class="flex-1 px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none transition-colors"
                @input="alCambiarDni"
              >
              <button
                v-if="modo === 'registro'"
                type="button"
                :disabled="consultandoDni"
                class="bg-[#EAF2EC] hover:bg-[#D2E4D5] text-[#234E35] text-xs font-bold px-4 rounded-xl border border-[#D2E4D5] transition whitespace-nowrap cursor-pointer disabled:opacity-60"
                @click="consultarDni"
              >
                {{ consultandoDni ? 'Buscando...' : 'RENIEC' }}
              </button>
            </div>
          </div>

          <!-- Correo (Empleado) -->
          <div v-if="modo === 'empleado'">
            <label class="block text-sm font-bold mb-2 text-[#234E35]">Correo Electrónico</label>
            <input
              v-model.trim="formulario.email"
              type="email"
              required
              autocomplete="email"
              placeholder="empleado@dtodo.com"
              class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none transition-colors"
            >
          </div>

          <!-- Contraseña (Empleado) -->
          <div v-if="modo === 'empleado'">
            <label class="block text-sm font-bold mb-2 text-[#234E35]">Contraseña</label>
            <div class="relative">
              <input
                v-model="formulario.password"
                :type="verPassword ? 'text' : 'password'"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                class="w-full pl-4 pr-11 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none transition-colors"
              >
              <button
                type="button"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#234E35] p-1"
                :aria-label="verPassword ? 'Ocultar contraseña' : 'Ver contraseña'"
                @click="verPassword = !verPassword"
              >
                <Icon :name="verPassword ? 'eyeOff' : 'eye'" style="width:18px;height:18px" />
              </button>
            </div>
          </div>

          <!-- Nombres (Registro) -->
          <div v-if="modo === 'registro'">
            <label class="block text-sm font-bold mb-2 text-[#234E35]">Nombres Completos</label>
            <input
              v-model.trim="formulario.nombre"
              type="text"
              required
              minlength="2"
              placeholder="Se autocompleta con RENIEC o ingrésalo manual"
              class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none transition-colors"
            >
          </div>

          <div v-if="errorMsg" class="ad-error">{{ errorMsg }}</div>

          <button
            type="submit"
            :disabled="cargando"
            class="w-full bg-[#234E35] hover:bg-[#1A3A27] text-white font-bold py-3.5 px-4 rounded-xl transition-colors flex items-center justify-center gap-2 shadow-lg shadow-[#234E35]/20 disabled:opacity-60 cursor-pointer"
          >
            {{ cargando ? 'Verificando...' : (modo === 'registro' ? 'Registrarme e ingresar' : 'Ingresar al Sistema') }}
          </button>
        </form>

        <p v-if="modo === 'cliente'" class="text-center mt-6 text-sm text-gray-500 font-medium">
          ¿Es tu primera visita?
          <button type="button" class="text-[#234E35] font-bold hover:underline" @click="cambiarModo('registro')">Crea tu cuenta</button>
        </p>
        <p v-if="modo === 'registro'" class="text-center mt-6 text-sm text-gray-500 font-medium">
          ¿Ya tienes cuenta?
          <button type="button" class="text-[#234E35] font-bold hover:underline" @click="cambiarModo('cliente')">Inicia sesión</button>
        </p>
      </div>

      <div class="mt-auto pt-8 text-center text-xs text-gray-400 flex flex-col items-center gap-2">
        <p>© 2026 D' Todo Minimarket · Hora de Lima · Plataforma segura</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { mensajeError } from '../services/errores'
import api from '../services/api'
import Icon from '../components/Icon.vue'

const auth = useAuthStore()
const router = useRouter()

const cargando = ref(false)
const consultandoDni = ref(false)
const identidadVerificada = ref(false)
const errorMsg = ref('')
const verPassword = ref(false)
const modo = ref('cliente')

const formulario = ref({
  dni: '',
  email: '',
  password: '',
  nombre: '',
})

const cambiarModo = (nuevoModo) => {
  modo.value = nuevoModo
  errorMsg.value = ''
  verPassword.value = false
  identidadVerificada.value = false
  formulario.value = { dni: '', email: '', password: '', nombre: '' }
}

const validarDni = (dni) => /^\d{8,11}$/.test(dni)

const alCambiarDni = () => {
  if (identidadVerificada.value) {
    formulario.value.nombre = ''
  }
  identidadVerificada.value = false
  if (modo.value === 'registro' && /^\d{8}$/.test(formulario.value.dni) && !formulario.value.nombre) {
    consultarDni()
  }
}

const consultarDni = async () => {
  errorMsg.value = ''
  if (!/^\d{8}$/.test(formulario.value.dni)) {
    errorMsg.value = 'Ingresa un DNI de 8 dígitos para consultar RENIEC.'
    return
  }
  consultandoDni.value = true
  try {
    const { data } = await api.get(`/consultas/documento/${formulario.value.dni}`)
    if (data?.nombre_completo) {
      formulario.value.nombre = data.nombre_completo
      identidadVerificada.value = true
    }
  } catch (e) {
    errorMsg.value = mensajeError(e, 'No se pudo consultar el DNI en este momento.')
  } finally {
    consultandoDni.value = false
  }
}

const procesarFormulario = async () => {
  errorMsg.value = ''

  if (modo.value !== 'empleado' && !validarDni(formulario.value.dni)) {
    errorMsg.value = 'El DNI debe contener entre 8 y 11 dígitos numéricos.'
    return
  }

  cargando.value = true
  try {
    if (modo.value === 'cliente') {
      await auth.loginCliente({ dni: formulario.value.dni })
      router.push('/catalogo')
    } else if (modo.value === 'empleado') {
      await auth.login({ email: formulario.value.email, password: formulario.value.password })
      router.push('/')
    } else if (modo.value === 'registro') {
      await auth.registrarCliente({
        dni: formulario.value.dni,
        nombre: formulario.value.nombre,
      })
      router.push('/catalogo')
    }
  } catch (error) {
    errorMsg.value = mensajeError(error, 'Error al iniciar sesión. Verifica tus datos.')
  } finally {
    cargando.value = false
  }
}

onMounted(() => {
  if (auth.estaAutenticado) {
    router.replace(auth.esCliente ? '/catalogo' : '/')
  }
})
</script>
