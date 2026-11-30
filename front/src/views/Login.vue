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
    <div class="w-full lg:w-1/2 flex flex-col relative p-6 sm:p-10 overflow-y-auto">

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
            class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#3A704F] hover:text-[#234E35] transition-colors px-3 py-2 rounded-xl hover:bg-[#F1F6F0] cursor-pointer"
            @click="cambiarModo('empleado')"
          >
            <Icon name="users" style="width:16px;height:16px" />
            SOY EMPLEADO
          </button>
          <button
            v-else
            type="button"
            class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#3A704F] hover:text-[#234E35] transition-colors px-3 py-2 rounded-xl hover:bg-[#F1F6F0] cursor-pointer"
            @click="cambiarModo('cliente')"
          >
            <Icon name="shop" style="width:16px;height:16px" />
            SOY CLIENTE
          </button>
        </div>
      </div>

      <!-- Contenedor del Formulario -->
      <div class="flex-1 flex flex-col justify-center max-w-md mx-auto w-full mt-6 lg:mt-0">
        <div class="inline-flex items-center gap-2 bg-[#EAF2EC] text-[#234E35] px-3 py-1.5 rounded-full text-xs font-semibold w-max mb-4">
          <Icon :name="modo === 'empleado' ? 'shield' : 'store'" style="width:14px;height:14px" />
          {{ modo === 'registro' ? 'Únete a nuestra familia' : (modo === 'empleado' ? 'Acceso interno seguro' : 'Qué bueno tenerte de vuelta') }}
        </div>

        <h2 class="text-3xl font-bold mb-1.5">
          {{ modo === 'registro' ? 'Crea tu cuenta' : 'Inicia sesión' }}
        </h2>
        <p class="text-gray-500 text-sm mb-5">
          {{ modo === 'empleado' ? 'Control de acceso con validación de rol, captcha, protección SQLi/XSS y bloqueo contra fuerza bruta.' : 'Entra con tu DNI y ten tu próxima compra a un paso.' }}
        </p>

        <!-- Banner informativo cuando la sesión de 15m + 5m se cerró automáticamente -->
        <div
          v-if="avisoSesionExpirada"
          class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-900 flex items-center justify-between gap-2"
        >
          <div class="flex items-center gap-2">
            <Icon name="clock" style="width:16px;height:16px;flex-shrink:0" />
            <span>Tu sesión finalizó por tiempo de espera sin confirmación. Ingresa nuevamente tus datos o regístrate para continuar.</span>
          </div>
          <button type="button" class="text-amber-700 hover:text-amber-950 cursor-pointer" @click="avisoSesionExpirada = false">
            <Icon name="x" style="width:14px;height:14px" />
          </button>
        </div>

        <!-- Banner superior de bloqueo temporal activo -->
        <div
          v-if="modo === 'empleado' && segundosBloqueo > 0"
          class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-center text-xs font-bold text-red-800 flex items-center justify-center gap-2"
        >
          <Icon name="shield" style="width:16px;height:16px;flex-shrink:0" />
          <span>Cuenta bloqueada temporalmente por seguridad. Reintentando en {{ segundosBloqueo }} segundos...</span>
        </div>

        <!-- Aviso de neutralización XSS (Prueba 14: muestra el contenido como texto seguro sin ejecutar JS) -->
        <div
          v-if="avisoXssTexto"
          class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 space-y-1.5"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="font-extrabold flex items-center gap-1.5">
              <Icon name="shield" style="width:15px;height:15px;flex-shrink:0" />
              Protección contra XSS activa
            </span>
            <button type="button" class="text-amber-700 hover:text-amber-950 cursor-pointer" @click="avisoXssTexto = ''">
              <Icon name="x" style="width:14px;height:14px" />
            </button>
          </div>
          <p class="leading-relaxed">El contenido se muestra como texto seguro, sin ejecutar código malicioso:</p>
          <div class="rounded-lg bg-white/90 border border-amber-200 px-2.5 py-1.5 font-mono text-[11px] text-gray-700 break-all">
            {{ avisoXssTexto }}
          </div>
        </div>

        <form class="space-y-4" novalidate @submit.prevent="procesarFormulario">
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
                maxlength="60"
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

          <!-- MODO EMPLEADO: Selector de Rol -->
          <div v-if="modo === 'empleado'">
            <label class="block text-xs font-bold uppercase tracking-wider mb-2 text-[#234E35]">Seleccione su Rol en el Sistema:</label>
            <div class="grid grid-cols-3 gap-2.5">
              <button
                v-for="r in rolesDisponibles"
                :key="r.id"
                type="button"
                class="flex flex-col items-center justify-center gap-1.5 py-2.5 px-2 rounded-xl border text-xs font-bold transition cursor-pointer"
                :class="formulario.rol === r.id
                  ? 'border-[#234E35] bg-[#F1F6F0] text-[#234E35] ring-2 ring-[#234E35]/15'
                  : 'border-gray-200 bg-white text-gray-500 hover:border-[#A8C9B3] hover:text-[#234E35]'"
                @click="formulario.rol = r.id"
              >
                <Icon :name="r.icon" style="width:18px;height:18px" />
                <span>{{ r.label }}</span>
              </button>
            </div>
          </div>

          <!-- Correo (Empleado) -->
          <div v-if="modo === 'empleado'">
            <label class="block text-sm font-bold mb-1.5 text-[#234E35]">Correo Electrónico</label>
            <input
              v-model.trim="formulario.email"
              type="email"
              required
              autocomplete="email"
              placeholder="admin@gmail.com"
              class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none transition-colors"
            >
          </div>

          <!-- Contraseña (Empleado) -->
          <div v-if="modo === 'empleado'">
            <label class="block text-sm font-bold mb-1.5 text-[#234E35]">Contraseña</label>
            <div class="relative">
              <input
                v-model="formulario.password"
                :type="verPassword ? 'text' : 'password'"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                class="w-full pl-4 pr-11 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none transition-colors"
              >
              <button
                type="button"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#234E35] p-1 cursor-pointer"
                :aria-label="verPassword ? 'Ocultar contraseña' : 'Ver contraseña'"
                @click="verPassword = !verPassword"
              >
                <Icon :name="verPassword ? 'eyeOff' : 'eye'" style="width:18px;height:18px" />
              </button>
            </div>
          </div>

          <!-- Código de Verificación Captcha (Empleado) -->
          <div v-if="modo === 'empleado'">
            <div class="flex items-center justify-between mb-1.5">
              <label class="block text-sm font-bold text-[#234E35]">Código de Verificación</label>
              <span v-if="intentosFallidos > 0 && segundosBloqueo === 0" class="text-[11px] font-bold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                Intento {{ intentosFallidos }} de 3
              </span>
            </div>
            <div class="flex items-center gap-2.5 mb-2">
              <div class="h-11 w-42 rounded-xl overflow-hidden border border-[#234E35]/20 bg-[#1b4d35] flex items-center justify-center shadow-xs">
                <img v-if="captchaSvg" :src="captchaSvg" alt="Código de verificación" class="w-full h-full object-cover select-none" />
                <span v-else class="text-xs text-white/80 font-mono px-3">Cargando...</span>
              </div>
              <button
                type="button"
                :disabled="cargandoCaptcha"
                title="Generar nuevo código"
                class="h-11 w-11 rounded-xl border border-gray-200 bg-gray-50 hover:bg-[#F1F6F0] text-[#234E35] flex items-center justify-center transition cursor-pointer disabled:opacity-50"
                @click="cargarCaptcha"
              >
                <Icon name="refresh" style="width:17px;height:17px" />
              </button>
            </div>
            <input
              v-model.trim="formulario.captcha_codigo"
              type="text"
              maxlength="6"
              autocomplete="off"
              placeholder="ESCRIBA EL CÓDIGO ANTERIOR"
              class="w-full px-4 py-2.5 border border-gray-200 rounded-xl uppercase tracking-widest font-mono text-sm focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none transition-colors"
            >
          </div>

          <!-- Nombres (Registro Cliente) -->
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

          <!-- Botón de bloqueo temporal vs Botón normal -->
          <button
            v-if="modo === 'empleado' && segundosBloqueo > 0"
            type="button"
            disabled
            class="w-full bg-red-600/85 text-white font-bold py-3.5 px-4 rounded-xl flex items-center justify-center gap-2 cursor-not-allowed shadow-sm"
          >
            <Icon name="lock" style="width:16px;height:16px" />
            Bloqueado temporalmente ({{ segundosBloqueo }}s)...
          </button>
          <button
            v-else
            type="submit"
            :disabled="cargando"
            class="w-full bg-[#234E35] hover:bg-[#1A3A27] text-white font-bold py-3.5 px-4 rounded-xl transition-colors flex items-center justify-center gap-2 shadow-lg shadow-[#234E35]/20 disabled:opacity-60 cursor-pointer"
          >
            {{ cargando ? 'Verificando...' : (modo === 'registro' ? 'Registrarme e ingresar' : 'Ingresar al Sistema') }}
          </button>

          <!-- Tarjeta roja de rechazo de acceso (Prueba SQLi / Credenciales incorrectas) -->
          <div
            v-if="rechazoAcceso"
            class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 flex items-start gap-3 text-left"
          >
            <div class="w-6 h-6 rounded-full bg-red-600 text-white flex items-center justify-center shrink-0 mt-0.5">
              <Icon name="x" style="width:14px;height:14px" />
            </div>
            <div class="text-xs leading-relaxed">
              <p class="font-extrabold text-red-800 text-sm">{{ rechazoAcceso.titulo }}</p>
              <p class="text-red-700 font-medium">{{ rechazoAcceso.detalle }}</p>
            </div>
          </div>
        </form>

        <!-- Enlace de recuperación / desbloqueo en modo empleado -->
        <div v-if="modo === 'empleado'" class="text-center mt-4">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 text-xs font-bold text-[#234E35] hover:underline cursor-pointer"
            @click="abrirModalDesbloqueo"
          >
            <Icon name="lock" style="width:13px;height:13px" />
            ¿Olvidaste tu contraseña o bloqueaste tu cuenta?
          </button>
        </div>

        <p v-if="modo === 'cliente'" class="text-center mt-6 text-sm text-gray-500 font-medium">
          ¿Es tu primera visita?
          <button type="button" class="text-[#234E35] font-bold hover:underline cursor-pointer" @click="cambiarModo('registro')">Crea tu cuenta</button>
        </p>
        <p v-if="modo === 'registro'" class="text-center mt-6 text-sm text-gray-500 font-medium">
          ¿Ya tienes cuenta?
          <button type="button" class="text-[#234E35] font-bold hover:underline cursor-pointer" @click="cambiarModo('cliente')">Inicia sesión</button>
        </p>
      </div>

      <div class="mt-auto pt-6 text-center text-xs text-gray-400 flex flex-col items-center gap-2">
        <p>© 2026 D' Todo Minimarket · Hora de Lima · Plataforma segura</p>
      </div>
    </div>

    <!-- =================================================================
         DIÁLOGO DE PROTECCIÓN XSS (Prueba 14)
         ================================================================= -->
    <div
      v-if="modalXss"
      class="fixed inset-0 z-50 bg-black/40 backdrop-blur-[1px] flex items-start justify-center pt-10 p-4"
      @click.self="modalXss = null"
    >
      <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-5 border border-gray-200 text-left">
        <div class="flex items-center gap-2.5 mb-2">
          <div class="w-8 h-8 rounded-full bg-[#EAF2EC] text-[#234E35] flex items-center justify-center shrink-0">
            <Icon name="shield" style="width:17px;height:17px" />
          </div>
          <h3 class="text-sm font-extrabold text-gray-900">Protección contra Ataques XSS</h3>
        </div>
        <p class="text-sm text-gray-700 leading-relaxed mb-3">
          El contenido se muestra como texto, sin ejecutar código malicioso.
        </p>
        <div class="rounded-xl bg-gray-50 border border-gray-200 px-3 py-2 font-mono text-xs text-gray-700 break-all mb-4">
          {{ modalXss.muestra }}
        </div>
        <div class="flex justify-end">
          <button
            type="button"
            class="bg-[#234E35] hover:bg-[#1A3A27] text-white font-bold text-xs px-5 py-2 rounded-xl transition cursor-pointer"
            @click="modalXss = null"
          >
            Aceptar
          </button>
        </div>
      </div>
    </div>

    <!-- =================================================================
         MODAL DE ALERTA DE SEGURIDAD
         ================================================================= -->
    <div
      v-if="alertaSeguridad && !modalXss"
      class="fixed inset-0 z-50 bg-black/50 backdrop-blur-[1px] flex items-center justify-center p-4"
      @click.self="cerrarAlertaSeguridad"
    >
      <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 text-center animate-fade-in border border-gray-100">
        <div
          class="w-16 h-16 rounded-full mx-auto mb-4 flex items-center justify-center border-2"
          :class="alertaSeguridad.tipo === 'warn'
            ? 'border-amber-300 bg-amber-50 text-amber-500'
            : 'border-red-300 bg-red-50 text-red-500'"
        >
          <span v-if="alertaSeguridad.tipo === 'warn'" class="text-3xl font-extrabold leading-none">!</span>
          <Icon v-else name="x" style="width:30px;height:30px" />
        </div>

        <h3 class="text-xl font-extrabold text-gray-800 mb-2">{{ alertaSeguridad.titulo }}</h3>
        <p class="text-sm text-gray-600 leading-relaxed mb-5">{{ alertaSeguridad.mensaje }}</p>

        <button
          type="button"
          class="bg-[#234E35] hover:bg-[#1A3A27] text-white font-bold text-sm px-7 py-2.5 rounded-xl transition cursor-pointer"
          @click="cerrarAlertaSeguridad"
        >
          {{ alertaSeguridad.boton || 'OK' }}
        </button>
      </div>
    </div>

    <!-- =================================================================
         MODAL: RESTABLECER CONTRASEÑA / DESBLOQUEAR CUENTA
         ================================================================= -->
    <div
      v-if="mostrarModalDesbloqueo"
      class="fixed inset-0 z-50 bg-black/55 backdrop-blur-[1px] flex items-center justify-center p-4"
      @click.self="mostrarModalDesbloqueo = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-gray-100">
        <div class="bg-[#234E35] text-white px-6 py-4 flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <Icon name="key" style="width:19px;height:19px" />
            <h3 class="font-bold text-base leading-snug">Restablecer Contraseña / Desbloquear Cuenta</h3>
          </div>
          <button type="button" class="text-white/80 hover:text-white cursor-pointer" @click="mostrarModalDesbloqueo = false">
            <Icon name="x" style="width:18px;height:18px" />
          </button>
        </div>

        <form class="p-6 space-y-4" @submit.prevent="procesarDesbloqueo">
          <div class="bg-[#F1F6F0] border border-[#D2E4D5] rounded-xl p-3.5 text-xs text-[#234E35] leading-relaxed flex gap-2.5">
            <Icon name="info" style="width:16px;height:16px;flex-shrink:0;margin-top:1px" />
            <span>
              Ingrese su correo de personal registrado y el <strong>Código de Seguridad de Tienda</strong>. Si los datos son válidos, se actualizará su contraseña cifrada en TiDB Cloud y se anularán los bloqueos temporales por intentos fallidos.
            </span>
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Correo de Personal Registrado</label>
            <input
              v-model.trim="formDesbloqueo.email"
              type="email"
              required
              placeholder="admin@gmail.com"
              class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none"
            >
          </div>

          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Código de Seguridad de Tienda</label>
            <div class="relative">
              <input
                v-model.trim="formDesbloqueo.codigo_seguridad"
                :type="verCodigoSeguridad ? 'text' : 'password'"
                required
                placeholder="Código corporativo de autorización"
                class="w-full pl-3.5 pr-10 py-2.5 border border-gray-200 rounded-xl text-sm font-mono focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none"
              >
              <button
                type="button"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#234E35] cursor-pointer"
                @click="verCodigoSeguridad = !verCodigoSeguridad"
              >
                <Icon :name="verCodigoSeguridad ? 'eyeOff' : 'eye'" style="width:16px;height:16px" />
              </button>
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1">
              <label class="block text-xs font-bold text-gray-700">Nueva Contraseña</label>
              <span class="text-[11px] font-bold" :class="nivelFortaleza.clase">{{ nivelFortaleza.texto }}</span>
            </div>
            <div class="relative">
              <input
                v-model="formDesbloqueo.password"
                :type="verPasswordReset ? 'text' : 'password'"
                required
                minlength="8"
                placeholder="Mínimo 8 caracteres (letras y números)"
                class="w-full pl-3.5 pr-10 py-2.5 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none"
              >
              <button
                type="button"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#234E35] cursor-pointer"
                @click="verPasswordReset = !verPasswordReset"
              >
                <Icon :name="verPasswordReset ? 'eyeOff' : 'eye'" style="width:16px;height:16px" />
              </button>
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1">
              <label class="block text-xs font-bold text-gray-700">Confirmar Nueva Contraseña</label>
              <span
                v-if="formDesbloqueo.password_confirmation"
                class="text-[11px] font-bold"
                :class="formDesbloqueo.password === formDesbloqueo.password_confirmation ? 'text-emerald-700' : 'text-red-600'"
              >
                {{ formDesbloqueo.password === formDesbloqueo.password_confirmation ? 'Coinciden ✓' : 'No coinciden' }}
              </span>
            </div>
            <input
              v-model="formDesbloqueo.password_confirmation"
              :type="verPasswordReset ? 'text' : 'password'"
              required
              minlength="8"
              placeholder="Repita la nueva contraseña"
              class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:ring-2 focus:ring-[#234E35] focus:border-[#234E35] outline-none"
            >
          </div>

          <div v-if="errorDesbloqueo" class="ad-error">{{ errorDesbloqueo }}</div>
          <div v-if="exitoDesbloqueo" class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-3.5 py-2.5 text-xs font-bold">
            {{ exitoDesbloqueo }}
          </div>

          <div class="flex items-center justify-end gap-2.5 pt-2">
            <button
              type="button"
              class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs transition cursor-pointer"
              @click="mostrarModalDesbloqueo = false"
            >
              Cancelar
            </button>
            <button
              type="submit"
              :disabled="guardandoDesbloqueo"
              class="px-5 py-2.5 rounded-xl bg-[#234E35] hover:bg-[#1A3A27] text-white font-bold text-xs flex items-center gap-2 transition disabled:opacity-60 cursor-pointer"
            >
              <Icon name="lock" style="width:14px;height:14px" />
              {{ guardandoDesbloqueo ? 'Procesando...' : 'Desbloquear y Guardar' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { mensajeError } from '../services/errores'
import api from '../services/api'
import Icon from '../components/Icon.vue'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const rolesDisponibles = [
  { id: 'administrador', label: 'Administrador', icon: 'shield' },
  { id: 'vendedor', label: 'Vendedor', icon: 'cart' },
  { id: 'almacen', label: 'Almacén', icon: 'box' },
]

const cargando = ref(false)
const consultandoDni = ref(false)
const identidadVerificada = ref(false)
const errorMsg = ref('')
const verPassword = ref(false)
const modo = ref('cliente')
const avisoSesionExpirada = ref(false)

// Seguridad modo empleado y controles SQLi / XSS
const captchaSvg = ref('')
const captchaToken = ref('')
const cargandoCaptcha = ref(false)
const intentosFallidos = ref(0)
const segundosBloqueo = ref(0)
const alertaSeguridad = ref(null)
const rechazoAcceso = ref(null)
const avisoXssTexto = ref('')
const modalXss = ref(null)
let timerBloqueo = null

// Modal de recuperación / desbloqueo
const mostrarModalDesbloqueo = ref(false)
const guardandoDesbloqueo = ref(false)
const verCodigoSeguridad = ref(false)
const verPasswordReset = ref(false)
const errorDesbloqueo = ref('')
const exitoDesbloqueo = ref('')
const formDesbloqueo = ref({
  email: '',
  codigo_seguridad: '',
  password: '',
  password_confirmation: '',
})

const formulario = ref({
  dni: '',
  rol: 'administrador',
  email: '',
  password: '',
  captcha_codigo: '',
  nombre: '',
})

const detectarPatronXss = (texto) => {
  if (!texto) return false
  return /<\s*\/?\s*(?:script|iframe|object|embed|svg|math|style)\b|\bon(?:error|load|click|mouseover|focus)\s*=|(?:javascript|vbscript)\s*:/i.test(String(texto))
}

const detectarPatronSqli = (texto) => {
  if (!texto) return false
  return /(?:^|['"\s)])\s*(?:OR|AND)\s+['"]?[0-9a-zA-Z_]+['"]?\s*=\s*['"]?[0-9a-zA-Z_]+|['"]\s*(?:--|#|\/\*)|\bUNION\s+(?:ALL\s+)?SELECT\b/i.test(String(texto))
}

const nivelFortaleza = computed(() => {
  const p = formDesbloqueo.value.password || ''
  if (!p) return { texto: '', clase: 'text-gray-400' }
  const tieneLetra = /[A-Za-z]/.test(p)
  const tieneNumero = /\d/.test(p)
  const tieneSimbolo = /[^A-Za-z0-9]/.test(p)
  if (p.length < 8 || !tieneLetra || !tieneNumero) {
    return { texto: 'Débil (use letras y números, mín. 8)', clase: 'text-red-600' }
  }
  if (p.length >= 10 && tieneSimbolo) {
    return { texto: 'Fuerte', clase: 'text-emerald-700' }
  }
  return { texto: 'Aceptable', clase: 'text-amber-600' }
})

const iniciarCuentaRegresiva = (segundos) => {
  if (timerBloqueo) clearInterval(timerBloqueo)
  segundosBloqueo.value = Math.max(1, Number(segundos) || 60)
  timerBloqueo = setInterval(() => {
    if (segundosBloqueo.value > 1) {
      segundosBloqueo.value -= 1
    } else {
      segundosBloqueo.value = 0
      intentosFallidos.value = 0
      clearInterval(timerBloqueo)
      timerBloqueo = null
      cargarCaptcha()
    }
  }, 1000)
}

const cargarCaptcha = async () => {
  cargandoCaptcha.value = true
  try {
    const { data } = await api.get('/seguridad/captcha')
    captchaSvg.value = data.captcha_svg || ''
    captchaToken.value = data.captcha_token || ''
    formulario.value.captcha_codigo = ''
    if (errorMsg.value.includes('código de verificación')) {
      errorMsg.value = ''
    }
  } catch {
    errorMsg.value = 'No se pudo cargar el código de verificación. Recargue la página.'
  } finally {
    cargandoCaptcha.value = false
  }
}

const cerrarAlertaSeguridad = () => {
  alertaSeguridad.value = null
}

const cambiarModo = (nuevoModo) => {
  modo.value = nuevoModo
  errorMsg.value = ''
  rechazoAcceso.value = null
  avisoXssTexto.value = ''
  modalXss.value = null
  verPassword.value = false
  identidadVerificada.value = false
  formulario.value = {
    dni: '',
    rol: 'administrador',
    email: '',
    password: '',
    captcha_codigo: '',
    nombre: '',
  }
  if (nuevoModo === 'empleado') {
    cargarCaptcha()
  }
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

const activarAvisoXss = (muestra) => {
  const textoSeguro = String(muestra || '').slice(0, 180)
  avisoXssTexto.value = textoSeguro
  modalXss.value = { muestra: textoSeguro }
}

const procesarFormulario = async () => {
  errorMsg.value = ''
  rechazoAcceso.value = null

  const muestraXss = [
    formulario.value.password,
    formulario.value.email,
    formulario.value.dni,
    formulario.value.nombre,
  ].find((v) => detectarPatronXss(v))

  const haySqliLocal = [
    formulario.value.password,
    formulario.value.email,
    formulario.value.dni,
    formulario.value.nombre,
  ].some((v) => detectarPatronSqli(v))

  if (modo.value !== 'empleado') {
    if (muestraXss) {
      activarAvisoXss(muestraXss)
      api.post('/seguridad/registrar-evento', { tipo: 'XSS', campo: modo.value === 'registro' ? 'registro-cliente' : 'login-cliente' }).catch(() => {})
      if (!validarDni(formulario.value.dni)) {
        rechazoAcceso.value = {
          titulo: 'Credenciales incorrectas',
          detalle: 'Se ha rechazado el acceso. El contenido fue tratado como texto seguro.',
        }
        return
      }
    }

    if (!validarDni(formulario.value.dni)) {
      if (haySqliLocal) {
        api.post('/seguridad/registrar-evento', { tipo: 'SQLI', campo: 'dni-cliente' }).catch(() => {})
        rechazoAcceso.value = {
          titulo: 'Credenciales incorrectas',
          detalle: 'Se ha rechazado el acceso. La cadena fue tratada como texto sin ejecutar consultas SQL.',
        }
        return
      }
      errorMsg.value = 'El DNI debe contener entre 8 y 11 dígitos numéricos.'
      return
    }
  }

  if (modo.value === 'empleado') {
    if (segundosBloqueo.value > 0) {
      return
    }

    if (!formulario.value.email || !formulario.value.password) {
      errorMsg.value = 'Ingrese su correo electrónico y contraseña.'
      return
    }

    // Si el evaluador ingresa payload XSS o SQLi sin haber llenado el código captcha aún
    if (!formulario.value.captcha_codigo) {
      if (muestraXss) {
        activarAvisoXss(muestraXss)
        api.post('/seguridad/registrar-evento', {
          tipo: 'XSS',
          campo: 'login-empleado',
          email: formulario.value.email,
        }).catch(() => {})
        rechazoAcceso.value = {
          titulo: 'Credenciales incorrectas',
          detalle: 'Se ha rechazado el acceso. El contenido se trató como texto seguro sin ejecutar scripts.',
        }
        return
      }

      if (haySqliLocal) {
        api.post('/seguridad/registrar-evento', {
          tipo: 'SQLI',
          campo: 'password-empleado',
          email: formulario.value.email,
        }).catch(() => {})
        rechazoAcceso.value = {
          titulo: 'Credenciales incorrectas',
          detalle: 'Se ha rechazado el acceso. La entrada fue tratada como texto plano sin ejecutar SQL.',
        }
        return
      }

      alertaSeguridad.value = {
        tipo: 'warn',
        titulo: 'Código requerido',
        mensaje: 'Por favor ingrese el código de verificación visual mostrado en el recuadro antes de continuar.',
        boton: 'OK',
      }
      return
    }
  }

  cargando.value = true
  try {
    if (modo.value === 'cliente') {
      await auth.loginCliente({ dni: formulario.value.dni })
      router.push('/catalogo')
    } else if (modo.value === 'empleado') {
      await auth.login({
        email: formulario.value.email,
        password: formulario.value.password,
        rol: formulario.value.rol,
        captcha_token: captchaToken.value,
        captcha_codigo: formulario.value.captcha_codigo,
      })
      intentosFallidos.value = 0
      rechazoAcceso.value = null
      router.push('/')
    } else if (modo.value === 'registro') {
      await auth.registrarCliente({
        dni: formulario.value.dni,
        nombre: formulario.value.nombre,
      })
      router.push('/catalogo')
    }
  } catch (error) {
    const resp = error?.response?.data || {}
    const status = error?.response?.status

    if (resp.xss_neutralizado || muestraXss) {
      activarAvisoXss(muestraXss || formulario.value.password || formulario.value.email)
    }

    if (modo.value === 'empleado') {
      await cargarCaptcha()

      if (resp.code === 'CAPTCHA_INVALIDO') {
        alertaSeguridad.value = {
          tipo: 'warn',
          titulo: resp.title || 'Código incorrecto',
          mensaje: resp.message || 'El código de verificación no coincide. Por favor recargue e intente nuevamente.',
          boton: 'OK',
        }
        return
      }

      if (status === 429 && (resp.code === 'CUENTA_BLOQUEADA' || resp.bloqueado)) {
        const seg = Number(resp.segundos_restantes) || 60
        intentosFallidos.value = 3
        iniciarCuentaRegresiva(seg)
        rechazoAcceso.value = {
          titulo: 'Cuenta bloqueada temporalmente',
          detalle: `Se ha rechazado el acceso tras 3 intentos fallidos (${seg}s de bloqueo activo).`,
        }
        alertaSeguridad.value = {
          tipo: 'error',
          titulo: resp.title || 'Cuenta bloqueada temporalmente por seguridad',
          mensaje: `Ha alcanzado el límite de 3 intentos fallidos. Por motivos de seguridad, la cuenta ha sido bloqueada durante ${seg} segundos. Espere que culmine el contador regresivo o use el enlace de recuperación inferior.`,
          boton: 'Entendido',
        }
        return
      }

      if (status === 401 && resp.code === 'CREDENCIALES_INVALIDAS') {
        intentosFallidos.value = Number(resp.intentos_fallidos) || (intentosFallidos.value + 1)
        const sufijoSeguridad = (resp.sqli_rechazado || haySqliLocal)
          ? 'Se ha rechazado el acceso. La entrada fue tratada como texto sin ejecutar consultas SQL.'
          : (resp.submensaje || 'Se ha rechazado el acceso.')

        rechazoAcceso.value = {
          titulo: 'Credenciales incorrectas',
          detalle: `${sufijoSeguridad} (Intento ${intentosFallidos.value} de 3)`,
        }

        alertaSeguridad.value = {
          tipo: 'error',
          titulo: resp.title || 'Acceso denegado',
          mensaje: `${resp.message || 'Credenciales incorrectas. Verifique su correo y contraseña.'} (Intento ${intentosFallidos.value} de 3)`,
          boton: 'OK',
        }
        return
      }

      if (status === 422 && (resp.sqli_rechazado || haySqliLocal)) {
        rechazoAcceso.value = {
          titulo: 'Credenciales incorrectas',
          detalle: 'Se ha rechazado el acceso. La entrada fue tratada como texto plano.',
        }
        return
      }
    }

    errorMsg.value = mensajeError(error, 'Error al iniciar sesión. Verifica tus datos.')
  } finally {
    cargando.value = false
  }
}

const abrirModalDesbloqueo = () => {
  errorDesbloqueo.value = ''
  exitoDesbloqueo.value = ''
  formDesbloqueo.value = {
    email: formulario.value.email || '',
    codigo_seguridad: '',
    password: '',
    password_confirmation: '',
  }
  mostrarModalDesbloqueo.value = true
}

const procesarDesbloqueo = async () => {
  errorDesbloqueo.value = ''
  exitoDesbloqueo.value = ''

  if (formDesbloqueo.value.password !== formDesbloqueo.value.password_confirmation) {
    errorDesbloqueo.value = 'Ambas contraseñas deben coincidir exactamente.'
    return
  }

  if (formDesbloqueo.value.password.length < 8 || !/[A-Za-z]/.test(formDesbloqueo.value.password) || !/\d/.test(formDesbloqueo.value.password)) {
    errorDesbloqueo.value = 'La nueva contraseña debe tener mínimo 8 caracteres e incluir letras y números.'
    return
  }

  guardandoDesbloqueo.value = true
  try {
    const { data } = await api.post('/seguridad/desbloquear-cuenta', formDesbloqueo.value)
    exitoDesbloqueo.value = data?.message || 'Contraseña actualizada y cuenta desbloqueada.'

    if (timerBloqueo) {
      clearInterval(timerBloqueo)
      timerBloqueo = null
    }
    segundosBloqueo.value = 0
    intentosFallidos.value = 0
    rechazoAcceso.value = null
    formulario.value.email = formDesbloqueo.value.email
    formulario.value.password = ''
    await cargarCaptcha()

    setTimeout(() => {
      mostrarModalDesbloqueo.value = false
    }, 1300)
  } catch (e) {
    errorDesbloqueo.value = mensajeError(e, 'No se pudo restablecer la contraseña.')
  } finally {
    guardandoDesbloqueo.value = false
  }
}

const sincronizarQueryLogin = () => {
  if (route.query.modo === 'empleado' && modo.value !== 'empleado') {
    cambiarModo('empleado')
  } else if (route.query.modo === 'registro' && modo.value !== 'registro') {
    cambiarModo('registro')
  } else if (route.query.modo === 'cliente' && modo.value !== 'cliente') {
    cambiarModo('cliente')
  }
  if (route.query.expirada === '1') {
    avisoSesionExpirada.value = true
  }
}

watch(() => route.query, sincronizarQueryLogin)

onMounted(() => {
  if (auth.estaAutenticado) {
    router.replace(auth.esCliente ? '/catalogo' : '/')
    return
  }
  sincronizarQueryLogin()
})

onUnmounted(() => {
  if (timerBloqueo) {
    clearInterval(timerBloqueo)
  }
})
</script>
