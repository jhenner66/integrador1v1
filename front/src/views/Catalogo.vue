<template>
  <div>
    <!-- ============================================================== -->
    <!-- PANTALLA NORMAL DE LA APLICACIÓN (Se oculta al imprimir)       -->
    <!-- ============================================================== -->
    <div class="pantalla-normal min-h-screen bg-[#F9FBF9] font-sans text-[#234E35] pb-20">

      <!-- TOP BAR Y AVISO -->
      <div class="bg-[#EAF2EC] text-[#3A704F] text-xs font-bold text-center py-2 flex justify-center gap-2 px-4">
        <span>Tu compra de siempre, ahora más fácil.</span>
        <span class="text-gray-400">·</span>
        <span>Abiertos todos los días de 7:00 a 22:00</span>
      </div>

      <!-- BOTÓN DE CARRITO TELETRANSPORTADO A LA BARRA GLOBAL -->
      <Teleport to="#carrito-slot">
        <button type="button" class="flex items-center gap-2 bg-[#EAF2EC] text-[#234E35] px-4 py-2 rounded-full font-bold transition hover:bg-[#D2E4D5] cursor-pointer" @click="irAlCarrito">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
          <span>Carrito</span>
          <span class="bg-[#234E35] text-white text-xs px-2 py-0.5 rounded-full ad-num">{{ totalItems }}</span>
        </button>
      </Teleport>

      <!-- STEPPER (Pasos 1, 2 y 3) -->
      <div v-if="pasoActual > 0" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex items-center gap-4 text-sm font-bold border-b border-[#E0EBE2] pb-6 overflow-x-auto">
          <div class="flex items-center gap-2 whitespace-nowrap" :class="pasoActual >= 1 ? 'text-[#234E35]' : 'text-gray-300'">
            <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs text-white" :class="pasoActual >= 1 ? 'bg-[#234E35]' : 'bg-gray-200'">
              <svg v-if="pasoActual > 1" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
              <span v-else>1</span>
            </div>
            Carrito
          </div>
          <div class="w-12 h-px flex-none" :class="pasoActual >= 2 ? 'bg-[#234E35]' : 'bg-gray-200'"></div>

          <div class="flex items-center gap-2 whitespace-nowrap" :class="pasoActual >= 2 ? 'text-[#234E35]' : 'text-gray-300'">
            <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs text-white" :class="pasoActual >= 2 ? 'bg-[#234E35]' : 'bg-gray-200'">
              <svg v-if="pasoActual > 2" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
              <span v-else>2</span>
            </div>
            Finalizar compra
          </div>
          <div class="w-12 h-px flex-none" :class="pasoActual >= 3 ? 'bg-[#234E35]' : 'bg-gray-200'"></div>

          <div class="flex items-center gap-2 whitespace-nowrap" :class="pasoActual === 3 ? 'text-[#234E35]' : 'text-gray-300'">
            <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs" :class="pasoActual === 3 ? 'bg-[#234E35] text-white' : 'bg-gray-200 text-gray-400'">3</div>
            Confirmación
          </div>
        </div>
      </div>

      <!-- ========================================== -->
      <!-- PASO 0: CATÁLOGO DE PRODUCTOS              -->
      <!-- ========================================== -->
      <main v-if="pasoActual === 0" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

        <!-- Ubicación -->
        <div class="flex items-center flex-wrap gap-2 text-sm font-bold text-gray-500 mb-6">
          <svg class="w-4 h-4 text-[#3A704F]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
          <span>Entrega en {{ direccionEntregaGlobal }}</span>
          <button type="button" class="text-[#234E35] underline hover:text-[#3A704F]" @click="abrirModalDireccion">Cambiar</button>
          <span class="sm:ml-auto text-[#3A704F] bg-[#EAF2EC] px-3 py-1 rounded-full text-xs">En tu puerta en 45-60 min</span>
        </div>

        <!-- Banner Hero -->
        <div class="bg-[#EAF2EC] rounded-3xl p-8 md:p-12 flex flex-col-reverse md:flex-row items-center justify-between overflow-hidden relative mb-12">
          <div class="md:w-1/2 relative z-10">
            <span class="text-[10px] font-extrabold tracking-widest text-[#3A704F] uppercase mb-4 block">Fresco, rico y de aquí</span>
            <h2 class="text-4xl md:text-5xl font-extrabold leading-tight mb-6">Tu barrio. Tu tienda.<br>Ahora, a un clic.</h2>
            <p class="text-lg text-[#3A704F] mb-8">Hola, {{ (auth.usuario?.nombre || 'Cliente').split(' ')[0] }}. Llena tu despensa con stock verificado en tienda.</p>
            <div class="flex flex-wrap gap-3">
              <a href="#seccion-productos" class="inline-flex bg-[#234E35] text-white px-6 py-3 rounded-full font-bold shadow-lg items-center gap-2 hover:bg-[#1A3A27] transition">
                Explorar productos
              </a>
              <router-link to="/mis-compras" class="inline-flex bg-white text-[#234E35] px-6 py-3 rounded-full font-bold border border-[#D2E4D5] items-center gap-2 hover:bg-[#F9FBF9] transition">
                Mis compras
              </router-link>
            </div>
          </div>
          <div class="md:w-1/2 h-64 md:h-80 w-full relative rounded-2xl overflow-hidden mb-6 md:mb-0">
            <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1000" alt="Minimarket D'Todo" class="w-full h-full object-cover rounded-2xl">
            <div class="absolute bottom-4 right-4 bg-white/90 backdrop-blur text-[#234E35] text-xs font-bold px-4 py-2 rounded-full flex items-center gap-2 shadow-sm">
              <svg class="w-4 h-4 text-[#3A704F]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
              Stock actualizado en vivo
            </div>
          </div>
        </div>

        <!-- Buscador y Categorías -->
        <div id="seccion-productos" class="flex flex-col md:flex-row items-center justify-between gap-6 mb-8">
          <h3 class="text-2xl font-extrabold">¿Qué necesitas hoy?</h3>
          <div class="relative w-full md:w-96">
            <svg class="w-5 h-5 absolute left-4 top-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            <input v-model="busqueda" type="text" placeholder="Busca leche, arroz, bebidas..." class="w-full pl-12 pr-4 py-3 rounded-full border border-gray-200 bg-white focus:outline-none focus:border-[#234E35] focus:ring-1 focus:ring-[#234E35] shadow-sm">
          </div>
        </div>

        <div class="flex flex-wrap gap-2 mb-8">
          <button
            v-for="cat in categorias"
            :key="cat"
            type="button"
            :class="categoriaActiva === cat ? 'bg-[#234E35] text-white border-[#234E35]' : 'bg-white text-gray-500 border-gray-200 hover:border-[#3A704F] hover:text-[#3A704F]'"
            class="px-5 py-2 rounded-full text-sm font-bold border transition-colors cursor-pointer"
            @click="categoriaActiva = cat"
          >
            {{ cat }}
          </button>
        </div>

        <!-- Barra de estado y ordenamiento -->
        <div class="flex flex-wrap items-center justify-between gap-4 text-sm text-gray-500 font-bold mb-6">
          <span>Los favoritos del barrio · {{ productosOrdenados.length }} productos</span>
          <div class="flex items-center gap-2">
            <label for="orden-catalogo" class="text-xs text-gray-400">Ordenar por:</label>
            <select id="orden-catalogo" v-model="ordenCatalogo" class="bg-white border border-gray-200 rounded-xl px-3 py-1.5 text-xs font-bold text-[#234E35] outline-none">
              <option value="recomendados">Disponibles primero</option>
              <option value="precio_asc">Menor precio</option>
              <option value="precio_desc">Mayor precio</option>
              <option value="nombre_asc">Nombre (A-Z)</option>
            </select>
          </div>
        </div>

        <!-- Error o carga -->
        <div v-if="errorCargaProductos" class="bg-white border border-red-200 rounded-3xl p-8 text-center mb-12">
          <p class="text-red-600 font-bold mb-3">{{ errorCargaProductos }}</p>
          <button type="button" class="bg-[#234E35] text-white px-5 py-2.5 rounded-xl font-bold text-sm" @click="cargarProductos">Reintentar</button>
        </div>

        <div v-else-if="cargandoProductos" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 mb-24">
          <div v-for="n in 8" :key="n" class="bg-white rounded-3xl p-4 border border-gray-100">
            <div class="ad-skeleton h-40 rounded-2xl mb-4"></div>
            <div class="ad-skeleton h-4 w-1/2 mb-2"></div>
            <div class="ad-skeleton h-5 w-3/4 mb-4"></div>
            <div class="ad-skeleton h-9 w-full"></div>
          </div>
        </div>

        <div v-else-if="productosOrdenados.length === 0" class="bg-white border border-gray-100 rounded-3xl p-12 text-center text-gray-500 mb-24">
          No hay productos que coincidan con "{{ busqueda }}".
        </div>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 mb-24">
          <div v-for="prod in productosOrdenados" :key="prod.id" class="bg-white rounded-3xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition group relative flex flex-col">
            <div v-if="obtenerCantidad(prod.id) > 0" class="absolute top-6 left-6 bg-[#EAF2EC] text-[#234E35] text-[10px] font-extrabold px-2 py-1 rounded-md z-10 border border-[#D2E4D5]">
              En tu carrito
            </div>
            <div v-else-if="prod.stock <= 0" class="absolute top-6 left-6 bg-red-100 text-red-700 text-[10px] font-extrabold px-2 py-1 rounded-md z-10">
              Agotado
            </div>
            <div v-else-if="prod.stock <= 5" class="absolute top-6 left-6 bg-amber-100 text-amber-800 text-[10px] font-extrabold px-2 py-1 rounded-md z-10">
              Últimas {{ prod.stock }} un.
            </div>

            <div class="bg-[#F9FBF9] h-40 rounded-2xl mb-4 p-4 flex items-center justify-center relative overflow-hidden group-hover:bg-[#F1F6F0] transition">
              <img :src="prod.imagen" :alt="prod.nombre" class="h-full object-contain mix-blend-multiply" :class="{ 'opacity-40': prod.stock <= 0 }">
            </div>

            <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">{{ prod.categoria }}</div>
            <h4 class="font-extrabold text-base leading-tight mb-1 text-[#234E35]">{{ prod.nombre }}</h4>
            <p class="text-xs text-gray-400 font-medium mb-4">{{ prod.presentacion }}</p>

            <div class="flex items-center justify-between mt-auto">
              <span class="text-lg font-extrabold ad-num">S/ {{ formatoPrecio(prod.precio) }}</span>

              <button
                v-if="prod.stock <= 0"
                type="button"
                disabled
                class="bg-gray-100 text-gray-400 text-xs font-bold px-4 py-2 rounded-xl cursor-not-allowed"
              >
                Sin stock
              </button>
              <button
                v-else-if="obtenerCantidad(prod.id) === 0"
                type="button"
                class="bg-[#234E35] text-white text-sm font-bold px-4 py-2 rounded-xl flex items-center gap-1 hover:bg-[#1A3A27] transition cursor-pointer"
                @click="agregarAlCarrito(prod)"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Añadir
              </button>
              <div v-else class="flex items-center gap-3 border border-gray-200 rounded-xl px-2 py-1">
                <button type="button" class="text-gray-400 hover:text-[#234E35] font-extrabold w-6 h-6 flex items-center justify-center cursor-pointer" @click="disminuirCantidad(prod.id)">-</button>
                <span class="text-sm font-bold w-4 text-center ad-num">{{ obtenerCantidad(prod.id) }}</span>
                <button type="button" class="text-[#3A704F] hover:text-[#234E35] font-extrabold w-6 h-6 flex items-center justify-center cursor-pointer" @click="aumentarCantidad(prod.id)">+</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer Flotante del Carrito -->
        <div v-if="totalItems > 0" class="fixed bottom-6 left-1/2 transform -translate-x-1/2 w-[95%] max-w-4xl bg-[#EAF2EC] border border-[#D2E4D5] rounded-2xl p-4 shadow-xl flex items-center justify-between gap-4 z-50">
          <div class="flex items-center gap-4">
            <div class="bg-white p-3 rounded-xl shadow-sm hidden sm:block">
              <svg class="w-6 h-6 text-[#234E35]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
            </div>
            <div>
              <h4 class="font-extrabold text-[#234E35]">Tu carrito tiene {{ totalItems }} unidades</h4>
              <p class="text-xs sm:text-sm text-[#3A704F]">{{ carrito.length }} productos · Subtotal S/ {{ formatoPrecio(totalPrecio) }}</p>
            </div>
          </div>
          <button type="button" class="bg-[#234E35] text-white px-5 py-3 rounded-xl font-bold flex items-center gap-2 hover:bg-[#1A3A27] transition shadow-md whitespace-nowrap cursor-pointer" @click="pasoActual = 1">
            Ver carrito · S/ {{ formatoPrecio(totalPrecio) }}
          </button>
        </div>
      </main>

      <!-- ========================================== -->
      <!-- PASO 1: RESUMEN DE CARRITO                 -->
      <!-- ========================================== -->
      <main v-if="pasoActual === 1" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
          <h2 class="text-4xl font-extrabold mb-2">Tu carrito</h2>
          <p class="text-gray-500">Revisa las cantidades y continúa para confirmar tu pedido.</p>
        </div>

        <div class="flex flex-col lg:flex-row gap-8">
          <div class="lg:w-2/3 bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
            <div class="flex justify-between text-sm font-bold text-gray-400 mb-6 border-b border-gray-100 pb-4">
              <span>{{ carrito.length }} productos · {{ totalItems }} unidades</span>
              <span>Stock verificado</span>
            </div>

            <div class="space-y-6">
              <div v-for="item in carrito" :key="item.id" class="flex items-center flex-wrap gap-4 border-b border-gray-50 pb-6 last:border-0 last:pb-0">
                <div class="w-16 h-16 bg-[#F9FBF9] rounded-2xl p-2 flex-shrink-0">
                  <img :src="item.imagen" :alt="item.nombre" class="w-full h-full object-contain mix-blend-multiply">
                </div>
                <div class="flex-1 min-w-[160px]">
                  <h4 class="font-extrabold text-base">{{ item.nombre }}</h4>
                  <p class="text-xs text-gray-400 mb-1">{{ item.presentacion }}</p>
                  <p class="text-xs text-gray-400 font-bold">S/ {{ formatoPrecio(item.precio) }} / unidad</p>
                </div>

                <div class="flex items-center gap-4">
                  <div class="flex items-center gap-3 border border-gray-200 rounded-xl px-3 py-2">
                    <button type="button" class="text-gray-400 hover:text-[#234E35] font-extrabold w-4 flex justify-center cursor-pointer" @click="disminuirCantidad(item.id)">-</button>
                    <span class="text-sm font-bold w-6 text-center ad-num">{{ item.cantidad }}</span>
                    <button type="button" class="text-[#3A704F] hover:text-[#234E35] font-extrabold w-4 flex justify-center cursor-pointer" @click="aumentarCantidad(item.id)">+</button>
                  </div>

                  <div class="w-24 text-right font-extrabold text-[#234E35] ad-num">
                    S/ {{ formatoPrecio(item.precio * item.cantidad) }}
                  </div>

                  <button type="button" class="text-gray-400 hover:text-red-500 p-2 cursor-pointer" title="Eliminar" @click="eliminarDelCarrito(item.id)">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                  </button>
                </div>
              </div>
            </div>

            <div class="flex justify-between items-center mt-8 pt-6 border-t border-gray-100">
              <button type="button" class="text-[#3A704F] font-bold text-sm flex items-center gap-2 hover:underline cursor-pointer" @click="pasoActual = 0">
                ← Seguir comprando
              </button>
              <button type="button" class="text-gray-400 text-xs font-bold underline hover:text-red-500 cursor-pointer" @click="vaciarCarrito">Vaciar carrito</button>
            </div>
          </div>

          <div class="lg:w-1/3">
            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm sticky top-24">
              <h3 class="text-xl font-extrabold mb-6">Resumen de tu compra</h3>

              <div class="space-y-3 text-sm font-bold text-gray-500 mb-6 border-b border-gray-100 pb-6">
                <div class="flex justify-between">
                  <span>Subtotal ({{ totalItems }} unidades)</span>
                  <span class="ad-num">S/ {{ formatoPrecio(totalPrecio) }}</span>
                </div>
                <div class="flex justify-between">
                  <span>Entrega referencial</span>
                  <span>S/ 5.00 (gratis si recoges)</span>
                </div>
              </div>

              <div class="flex justify-between items-end mb-2">
                <span class="font-extrabold text-gray-400">Total estimado</span>
                <span class="text-3xl font-extrabold text-[#234E35] ad-num">S/ {{ formatoPrecio(totalPrecio) }}</span>
              </div>
              <p class="text-xs text-gray-400 mb-6 text-right">Precios en soles. Incluyen IGV.</p>

              <button type="button" class="w-full bg-[#234E35] text-white py-4 rounded-2xl font-bold flex items-center justify-center gap-2 hover:bg-[#1A3A27] transition shadow-lg shadow-[#234E35]/20 cursor-pointer" @click="pasoActual = 2">
                Continuar con la compra →
              </button>
            </div>
          </div>
        </div>
      </main>

      <!-- ========================================== -->
      <!-- PASO 2: CHECKOUT (DATOS Y PAGO)            -->
      <!-- ========================================== -->
      <main v-if="pasoActual === 2" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
          <h2 class="text-4xl font-extrabold mb-2">Ya casi está tu compra</h2>
          <p class="text-gray-500">Completa cómo deseas recibirla y tu comprobante.</p>
        </div>

        <div class="flex flex-col lg:flex-row gap-8">
          <div class="lg:w-2/3 space-y-6">

            <!-- 1. Tus datos -->
            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
              <h3 class="flex items-center gap-3 text-lg font-extrabold mb-6">
                <span class="bg-[#EAF2EC] text-[#234E35] w-8 h-8 rounded-full flex items-center justify-center text-sm">1</span>
                Tus datos
              </h3>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-bold mb-1 text-gray-500">Nombres *</label>
                  <input v-model.trim="form.nombres" type="text" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-[#234E35] outline-none">
                </div>
                <div>
                  <label class="block text-xs font-bold mb-1 text-gray-500">Apellidos</label>
                  <input v-model.trim="form.apellidos" type="text" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-[#234E35] outline-none">
                </div>
                <div>
                  <label class="block text-xs font-bold mb-1 text-gray-500">Correo electrónico</label>
                  <input v-model.trim="form.correo" type="email" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-[#234E35] outline-none">
                </div>
                <div>
                  <label class="block text-xs font-bold mb-1 text-gray-500">Celular</label>
                  <input v-model.trim="form.celular" type="text" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-[#234E35] outline-none">
                </div>
              </div>
            </div>

            <!-- 2. Entrega -->
            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
              <h3 class="flex items-center gap-3 text-lg font-extrabold mb-6">
                <span class="bg-[#EAF2EC] text-[#234E35] w-8 h-8 rounded-full flex items-center justify-center text-sm">2</span>
                ¿Cómo recibes tu pedido?
              </h3>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div :class="form.tipoEntrega === 'domicilio' ? 'border-[#3A704F] bg-[#F9FBF9]' : 'border-gray-200'" class="border-2 rounded-2xl p-4 cursor-pointer flex items-start gap-3" @click="form.tipoEntrega = 'domicilio'">
                  <div class="w-5 h-5 rounded-full border-2 mt-0.5 flex items-center justify-center" :class="form.tipoEntrega === 'domicilio' ? 'border-[#234E35]' : 'border-gray-300'">
                    <div v-if="form.tipoEntrega === 'domicilio'" class="w-2.5 h-2.5 bg-[#234E35] rounded-full"></div>
                  </div>
                  <div>
                    <div class="font-bold text-sm">Entrega a domicilio (contraentrega)</div>
                    <div class="text-xs text-gray-400 mt-1">Hoy, en 45-60 min · Envío S/ 5.00 al repartidor</div>
                  </div>
                </div>
                <div :class="form.tipoEntrega === 'recojo' ? 'border-[#3A704F] bg-[#F9FBF9]' : 'border-gray-200'" class="border-2 rounded-2xl p-4 cursor-pointer flex items-start gap-3" @click="form.tipoEntrega = 'recojo'">
                  <div class="w-5 h-5 rounded-full border-2 mt-0.5 flex items-center justify-center" :class="form.tipoEntrega === 'recojo' ? 'border-[#234E35]' : 'border-gray-300'">
                    <div v-if="form.tipoEntrega === 'recojo'" class="w-2.5 h-2.5 bg-[#234E35] rounded-full"></div>
                  </div>
                  <div>
                    <div class="font-bold text-sm">Recojo en tienda · Gratis</div>
                    <div class="text-xs text-gray-400 mt-1">Av. Sucre 890 · Listo en 20 min</div>
                  </div>
                </div>
              </div>

              <div v-if="form.tipoEntrega === 'domicilio'" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div class="md:col-span-2">
                    <label class="block text-xs font-bold mb-1 text-gray-500">Dirección *</label>
                    <input v-model.trim="form.direccion" type="text" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-[#234E35] outline-none">
                  </div>
                  <div>
                    <label class="block text-xs font-bold mb-1 text-gray-500">Distrito *</label>
                    <input v-model.trim="form.distrito" type="text" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-[#234E35] outline-none">
                  </div>
                </div>
                <div>
                  <label class="block text-xs font-bold mb-1 text-gray-500">Referencia (opcional)</label>
                  <input v-model.trim="form.referencia" type="text" placeholder="Frente al parque. Tocar el timbre 302." class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-[#234E35] outline-none">
                </div>
              </div>
            </div>

            <!-- 3. Pago -->
            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
              <h3 class="flex items-center gap-3 text-lg font-extrabold mb-6">
                <span class="bg-[#EAF2EC] text-[#234E35] w-8 h-8 rounded-full flex items-center justify-center text-sm">3</span>
                ¿Cómo prefieres pagar?
              </h3>

              <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
                <div :class="form.metodoPago === 'yape' ? 'border-[#3A704F] bg-[#F9FBF9]' : 'border-gray-200'" class="border-2 rounded-2xl p-4 cursor-pointer flex items-start gap-3" @click="form.metodoPago = 'yape'">
                  <div class="w-4 h-4 rounded-full border mt-0.5 flex items-center justify-center" :class="form.metodoPago === 'yape' ? 'border-[#234E35]' : 'border-gray-300'">
                    <div v-if="form.metodoPago === 'yape'" class="w-2 h-2 bg-[#234E35] rounded-full"></div>
                  </div>
                  <div>
                    <div class="font-bold text-sm">Yape / Plin</div>
                    <div class="text-[10px] text-gray-400 mt-0.5">QR instantáneo o contraentrega</div>
                  </div>
                </div>
                <div :class="form.metodoPago === 'tarjeta' ? 'border-[#3A704F] bg-[#F9FBF9]' : 'border-gray-200'" class="border-2 rounded-2xl p-4 cursor-pointer flex items-start gap-3" @click="form.metodoPago = 'tarjeta'">
                  <div class="w-4 h-4 rounded-full border mt-0.5 flex items-center justify-center" :class="form.metodoPago === 'tarjeta' ? 'border-[#234E35]' : 'border-gray-300'">
                    <div v-if="form.metodoPago === 'tarjeta'" class="w-2 h-2 bg-[#234E35] rounded-full"></div>
                  </div>
                  <div>
                    <div class="font-bold text-sm">Tarjeta</div>
                    <div class="text-[10px] text-gray-400 mt-0.5">POS inalámbrico o validación</div>
                  </div>
                </div>
                <div :class="form.metodoPago === 'efectivo' ? 'border-[#3A704F] bg-[#F9FBF9]' : 'border-gray-200'" class="border-2 rounded-2xl p-4 cursor-pointer flex items-start gap-3" @click="form.metodoPago = 'efectivo'">
                  <div class="w-4 h-4 rounded-full border mt-0.5 flex items-center justify-center" :class="form.metodoPago === 'efectivo' ? 'border-[#234E35]' : 'border-gray-300'">
                    <div v-if="form.metodoPago === 'efectivo'" class="w-2 h-2 bg-[#234E35] rounded-full"></div>
                  </div>
                  <div>
                    <div class="font-bold text-sm">Efectivo</div>
                    <div class="text-[10px] text-gray-400 mt-0.5">Contraentrega</div>
                  </div>
                </div>
              </div>

              <!-- Panel interactivo Yape / Plin -->
              <div v-if="form.metodoPago === 'yape'" class="bg-[#F9FBF9] border border-[#D2E4D5] rounded-2xl p-4 flex flex-col sm:flex-row items-center gap-5">
                <img :src="qrPagoCheckout" alt="QR Yape Plin D'Todo" class="w-32 h-32 rounded-xl border border-[#D2E4D5] bg-white p-1.5 flex-none" />
                <div class="flex-1 w-full space-y-2">
                  <div class="flex items-center justify-between flex-wrap gap-2">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#3A704F]">Escanea con Yape o Plin</span>
                    <span class="font-extrabold text-base text-[#234E35] ad-num">S/ {{ formatoPrecio(totalConEnvio) }}</span>
                  </div>
                  <p class="text-xs text-gray-600">Titular: <strong>D' Todo Minimarket S.A.C.</strong> · Celular: <strong>987 654 321</strong></p>
                  <div class="flex flex-wrap gap-2 items-center pt-1">
                    <button type="button" class="text-xs font-bold bg-white border border-[#D2E4D5] text-[#234E35] px-3 py-1.5 rounded-lg hover:bg-[#EAF2EC] transition cursor-pointer" @click="copiarNumeroYape">
                      Copiar 987 654 321
                    </button>
                    <input v-model.trim="form.nroOperacion" type="text" maxlength="16" placeholder="N.º de operación (opcional)" class="flex-1 min-w-[170px] border border-gray-200 rounded-lg px-3 py-1.5 text-xs bg-white focus:border-[#234E35] outline-none" />
                  </div>
                </div>
              </div>

              <!-- Panel Tarjeta -->
              <div v-else-if="form.metodoPago === 'tarjeta'" class="bg-[#F9FBF9] border border-[#E0EBE2] rounded-2xl p-4 space-y-3">
                <div class="flex flex-wrap gap-3 text-xs font-bold">
                  <button type="button" :class="form.modalidadTarjeta === 'pos' ? 'bg-[#234E35] text-white' : 'bg-white text-gray-600 border border-gray-200'" class="px-3 py-1.5 rounded-lg cursor-pointer" @click="form.modalidadTarjeta = 'pos'">
                    POS inalámbrico al recibir
                  </button>
                  <button type="button" :class="form.modalidadTarjeta === 'validada' ? 'bg-[#234E35] text-white' : 'bg-white text-gray-600 border border-gray-200'" class="px-3 py-1.5 rounded-lg cursor-pointer" @click="form.modalidadTarjeta = 'validada'">
                    Registrar tarjeta de respaldo
                  </button>
                </div>
                <div v-if="form.modalidadTarjeta === 'validada'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <input v-model.trim="form.tarjetaUltimos4" type="text" inputmode="numeric" maxlength="4" placeholder="Últimos 4 dígitos (ej: 4242)" class="border border-gray-200 rounded-xl px-3 py-2 text-xs bg-white focus:border-[#234E35] outline-none" />
                  <input v-model.trim="form.tarjetaTitular" type="text" placeholder="Nombre en la tarjeta" class="border border-gray-200 rounded-xl px-3 py-2 text-xs bg-white focus:border-[#234E35] outline-none" />
                </div>
                <p v-else class="text-xs text-gray-500">Nuestro repartidor llevará el POS inalámbrico (Visa, Mastercard, Amex).</p>
              </div>
            </div>

            <!-- 4. Comprobante -->
            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
              <h3 class="flex items-center gap-3 text-lg font-extrabold mb-6">
                <span class="bg-[#EAF2EC] text-[#234E35] w-8 h-8 rounded-full flex items-center justify-center text-sm">4</span>
                Elige tu comprobante
              </h3>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div :class="form.comprobante === 'boleta' ? 'border-[#3A704F] bg-[#F9FBF9]' : 'border-gray-200'" class="border-2 rounded-2xl p-4 cursor-pointer flex items-start gap-3" @click="form.comprobante = 'boleta'">
                  <div class="w-5 h-5 rounded-full border-2 mt-0.5 flex items-center justify-center" :class="form.comprobante === 'boleta' ? 'border-[#234E35]' : 'border-gray-300'">
                    <div v-if="form.comprobante === 'boleta'" class="w-2.5 h-2.5 bg-[#234E35] rounded-full"></div>
                  </div>
                  <div>
                    <div class="font-bold text-sm">Boleta electrónica</div>
                    <div class="text-xs text-gray-400 mt-1">Para tu compra personal</div>
                  </div>
                </div>
                <div :class="form.comprobante === 'factura' ? 'border-[#3A704F] bg-[#F9FBF9]' : 'border-gray-200'" class="border-2 rounded-2xl p-4 cursor-pointer flex items-start gap-3" @click="form.comprobante = 'factura'">
                  <div class="w-5 h-5 rounded-full border-2 mt-0.5 flex items-center justify-center" :class="form.comprobante === 'factura' ? 'border-[#234E35]' : 'border-gray-300'">
                    <div v-if="form.comprobante === 'factura'" class="w-2.5 h-2.5 bg-[#234E35] rounded-full"></div>
                  </div>
                  <div>
                    <div class="font-bold text-sm">Factura electrónica</div>
                    <div class="text-xs text-gray-400 mt-1">Para empresa · Requiere RUC</div>
                  </div>
                </div>
              </div>

              <div v-if="form.comprobante === 'boleta'">
                <label class="block text-xs font-bold mb-1 text-gray-500">DNI</label>
                <div class="flex gap-2 md:w-2/3">
                  <input v-model.trim="form.dni" type="text" inputmode="numeric" maxlength="8" class="flex-1 border border-gray-200 rounded-xl px-4 py-3 text-sm focus:border-[#234E35] outline-none">
                  <button type="button" :disabled="consultandoDocumento" class="bg-[#EAF2EC] text-[#234E35] text-xs font-bold px-4 rounded-xl border border-[#D2E4D5] hover:bg-[#D2E4D5] transition cursor-pointer disabled:opacity-60" @click="consultarDocumentoCheckout('DNI')">
                    {{ consultandoDocumento ? '...' : 'RENIEC' }}
                  </button>
                </div>
              </div>

              <div v-else class="bg-[#F9FBF9] border border-[#E0EBE2] p-4 rounded-2xl space-y-4">
                <div>
                  <label class="block text-xs font-bold mb-1 text-gray-500">RUC (11 dígitos) *</label>
                  <div class="flex gap-2">
                    <input v-model.trim="form.ruc" type="text" inputmode="numeric" maxlength="11" placeholder="Ej: 20601234565" class="flex-1 border border-gray-200 rounded-xl px-4 py-3 text-sm bg-white focus:border-[#234E35] outline-none">
                    <button type="button" :disabled="consultandoDocumento" class="bg-[#234E35] text-white text-xs font-bold px-4 rounded-xl hover:bg-[#1A3A27] transition cursor-pointer disabled:opacity-60" @click="consultarDocumentoCheckout('RUC')">
                      {{ consultandoDocumento ? '...' : 'Consultar SUNAT' }}
                    </button>
                  </div>
                </div>
                <div>
                  <label class="block text-xs font-bold mb-1 text-gray-500">
                    Razón social *
                    <span v-if="estadoRucCheckout" class="ad-badge ok ml-2">{{ estadoRucCheckout }}</span>
                  </label>
                  <input v-model.trim="form.razonSocial" type="text" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm bg-white focus:border-[#234E35] outline-none">
                </div>
              </div>
            </div>

            <button type="button" class="text-sm font-bold flex items-center gap-2 text-gray-500 hover:text-[#234E35] cursor-pointer" @click="pasoActual = 1">
              ← Volver al carrito
            </button>
          </div>

          <!-- Sidebar Resumen Final -->
          <div class="lg:w-1/3">
            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm sticky top-24">
              <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-extrabold">Tu pedido</h3>
                <button type="button" class="text-xs font-bold text-[#3A704F] hover:underline" @click="pasoActual = 1">Editar</button>
              </div>

              <div class="space-y-4 mb-6 border-b border-gray-100 pb-6 max-h-60 overflow-y-auto">
                <div v-for="item in carrito" :key="item.id" class="flex items-center gap-3 text-sm">
                  <img :src="item.imagen" :alt="item.nombre" class="w-10 h-10 object-contain mix-blend-multiply bg-gray-50 rounded-lg p-1">
                  <div class="flex-1 leading-tight">
                    <div class="font-bold">{{ item.nombre }}</div>
                    <div class="text-xs text-gray-400">{{ item.cantidad }} × S/ {{ formatoPrecio(item.precio) }}</div>
                  </div>
                  <div class="font-bold text-gray-500 ad-num">S/ {{ formatoPrecio(item.precio * item.cantidad) }}</div>
                </div>
              </div>

              <div class="space-y-3 text-sm font-bold text-gray-500 mb-6 border-b border-gray-100 pb-6">
                <div class="flex justify-between">
                  <span>Productos ({{ totalItems }} un.)</span>
                  <span class="ad-num">S/ {{ formatoPrecio(totalPrecio) }}</span>
                </div>
                <div class="flex justify-between">
                  <span>{{ form.tipoEntrega === 'domicilio' ? 'Delivery contraentrega' : 'Recojo en tienda' }}</span>
                  <span>{{ form.tipoEntrega === 'domicilio' ? 'S/ 5.00 (al repartidor)' : 'Gratis' }}</span>
                </div>
              </div>

              <div class="flex justify-between items-end mb-2">
                <span class="font-extrabold text-gray-400">Total productos</span>
                <span class="text-3xl font-extrabold text-[#234E35] ad-num">S/ {{ formatoPrecio(totalPrecio) }}</span>
              </div>
              <p class="text-xs text-gray-400 mb-5">Precios en soles. Incluyen IGV.</p>

              <label class="flex items-start gap-3 text-xs text-gray-500 mb-5 cursor-pointer select-none">
                <input v-model="aceptaTerminos" type="checkbox" class="mt-0.5 rounded text-[#234E35] focus:ring-[#234E35]">
                <span>Acepto los términos y condiciones, y la política de privacidad.</span>
              </label>

              <div v-if="errorCompra" class="ad-error mb-4">{{ errorCompra }}</div>

              <button
                type="button"
                :disabled="cargandoCompra"
                class="w-full bg-[#234E35] text-white py-4 rounded-2xl font-bold flex items-center justify-center gap-2 hover:bg-[#1A3A27] transition shadow-lg shadow-[#234E35]/20 mb-3 disabled:opacity-60 cursor-pointer"
                @click="procesarCompra"
              >
                {{ cargandoCompra ? 'Procesando pedido...' : `Confirmar compra · S/ ${formatoPrecio(totalPrecio)}` }}
              </button>
              <p class="text-[10px] text-gray-400 text-center font-bold">El pago se realiza contra entrega. Stock descontado al confirmar.</p>
            </div>
          </div>
        </div>
      </main>

      <!-- ========================================== -->
      <!-- PASO 3: CONFIRMACIÓN Y BOLETA              -->
      <!-- ========================================== -->
      <main v-if="pasoActual === 3 && compraConfirmada" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="bg-[#EAF2EC] border border-[#D2E4D5] rounded-3xl p-8 flex items-center gap-6 mb-8">
          <div class="w-16 h-16 bg-[#234E35] text-white rounded-full flex items-center justify-center flex-shrink-0 shadow-lg shadow-[#234E35]/20">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
          </div>
          <div>
            <h2 class="text-3xl font-extrabold mb-1">¡Gracias, {{ (compraConfirmada.nombres || 'Cliente').split(' ')[0] }}! Compra confirmada.</h2>
            <p class="text-[#3A704F] font-medium">Tu comprobante electrónico <strong>{{ compraConfirmada.comprobante }}</strong> ya está registrado en tu cuenta.</p>
          </div>
        </div>

        <div class="flex flex-wrap gap-8 lg:gap-16 border-b border-gray-100 pb-8 mb-8 px-4">
          <div>
            <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Comprobante</p>
            <p class="font-extrabold text-[#234E35]">{{ compraConfirmada.comprobante }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Fecha</p>
            <p class="font-extrabold text-[#234E35]">{{ compraConfirmada.fecha }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Modalidad</p>
            <p class="font-extrabold text-[#234E35]">{{ compraConfirmada.tipoEntrega === 'domicilio' ? 'Delivery (45-60 min)' : 'Recojo en tienda (20 min)' }}</p>
          </div>
          <div>
            <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Estado</p>
            <p class="font-extrabold text-[#234E35]">Confirmado</p>
          </div>
        </div>

        <div class="flex flex-col lg:flex-row gap-8">
          <div class="lg:w-2/3">
            <h3 class="text-xl font-extrabold mb-6 flex justify-between">
              Detalle de tu compra
              <span class="text-sm font-bold text-gray-400">{{ compraConfirmada.items.length }} productos · {{ compraConfirmada.totalUnidades }} unidades</span>
            </h3>

            <div class="space-y-4 mb-8">
              <div v-for="item in compraConfirmada.items" :key="item.id" class="flex items-center gap-4 bg-white p-3 rounded-2xl border border-gray-100">
                <div class="w-14 h-14 bg-[#F9FBF9] rounded-xl p-2 flex-shrink-0">
                  <img :src="item.imagen" :alt="item.nombre" class="w-full h-full object-contain mix-blend-multiply">
                </div>
                <div class="flex-1">
                  <h4 class="font-extrabold text-sm">{{ item.nombre }}</h4>
                  <p class="text-xs text-gray-400">{{ item.cantidad }} × S/ {{ formatoPrecio(item.precio) }}</p>
                </div>
                <div class="text-right font-extrabold text-[#234E35] ad-num">S/ {{ formatoPrecio(item.precio * item.cantidad) }}</div>
              </div>
            </div>

            <div class="flex justify-between items-end mb-2 border-t border-gray-100 pt-6">
              <span class="font-extrabold text-xl">Total pagado / comprobante</span>
              <span class="text-3xl font-extrabold text-[#234E35] ad-num">S/ {{ formatoPrecio(compraConfirmada.total) }}</span>
            </div>
            <p class="text-xs text-gray-400">Precios en soles. Incluyen IGV.</p>
          </div>

          <div class="lg:w-1/3 space-y-6">
            <div class="bg-[#F9FBF9] border border-[#E0EBE2] rounded-3xl p-6">
              <h3 class="font-extrabold mb-2">
                {{ compraConfirmada.comprobanteTipo === 'factura' ? 'Tu factura electrónica' : 'Tu boleta electrónica' }}
              </h3>
              <p class="text-sm font-extrabold mb-4">{{ compraConfirmada.comprobante }}</p>

              <button type="button" class="w-full bg-[#234E35] text-white py-3 rounded-xl font-bold flex items-center justify-center gap-2 hover:bg-[#1A3A27] transition mb-3 shadow-md cursor-pointer" @click="descargarComprobantePdf">
                Descargar PDF (.pdf)
              </button>
              <button type="button" class="w-full bg-white border border-gray-200 text-[#234E35] py-3 rounded-xl font-bold flex items-center justify-center gap-2 hover:bg-gray-50 transition mb-3 cursor-pointer" @click="verBoleta">
                Imprimir comprobante
              </button>
              <router-link to="/mis-compras" class="w-full bg-white border border-gray-200 text-[#234E35] py-3 rounded-xl font-bold flex items-center justify-center gap-2 hover:bg-gray-50 transition mb-3">
                Ir a Mis compras
              </router-link>
              <button type="button" class="w-full text-sm font-bold text-[#3A704F] py-2 hover:underline cursor-pointer" @click="pasoActual = 0">
                ← Volver a la tienda
              </button>
            </div>
          </div>
        </div>
      </main>
    </div>

    <!-- MODAL DIRECCIÓN -->
    <div v-if="modalDireccion" class="ad-overlay" @click.self="modalDireccion = false">
      <form class="ad-modal" style="max-width: 440px" @submit.prevent="guardarDireccionModal">
        <div class="ad-modal-head">
          <div class="ad-modal-eyebrow">Entrega</div>
          <h2 class="ad-modal-title">Dirección de entrega</h2>
          <p class="ad-modal-sub">Usaremos esta dirección como referencia para tus pedidos.</p>
          <button type="button" class="ad-modal-x" @click="modalDireccion = false"><Icon name="x" /></button>
        </div>
        <div class="ad-modal-body">
          <div>
            <label class="ad-label">Dirección completa *</label>
            <input v-model.trim="direccionTemp" type="text" class="ad-input" required placeholder="Ej: Av. Los Olivos 245, Pueblo Libre" />
          </div>
        </div>
        <div class="ad-modal-foot">
          <span></span>
          <div class="btns">
            <button type="button" class="ad-btn ad-btn-outline" @click="modalDireccion = false">Cancelar</button>
            <button type="submit" class="ad-btn ad-btn-primary">Guardar</button>
          </div>
        </div>
      </form>
    </div>

    <!-- ============================================================== -->
    <!-- FORMATO FORMAL DE BOLETA (Solo visible al imprimir)            -->
    <!-- ============================================================== -->
    <div v-if="compraConfirmada" class="solo-impresion bg-white text-black p-8 font-sans max-w-2xl mx-auto">
      <div class="text-center mb-6 border-b-2 border-black pb-6">
        <h1 class="text-2xl font-bold uppercase tracking-wide">D' Todo Minimarket S.A.C.</h1>
        <p class="text-sm mt-1">RUC: 20123456789</p>
        <p class="text-sm">Av. Sucre 890, Pueblo Libre, Lima - Perú</p>
        <p class="text-sm">Teléfono: (01) 555-1234</p>

        <div class="mt-6 border-2 border-black p-3 font-bold text-lg uppercase inline-block min-w-[300px]">
          {{ compraConfirmada.comprobanteTipo === 'factura' ? 'Factura' : 'Boleta' }} DE VENTA ELECTRÓNICA
          <br>
          <span class="text-2xl tracking-widest mt-2 block">{{ compraConfirmada.comprobante }}</span>
        </div>
      </div>

      <div class="mb-8 text-sm grid grid-cols-2 gap-y-2 border-b-2 border-black pb-6">
        <div class="col-span-2"><span class="font-bold">Fecha de Emisión:</span> {{ compraConfirmada.fecha }}</div>
        <div class="col-span-2"><span class="font-bold">Señor(es):</span> {{ compraConfirmada.titular }}</div>
        <div class="col-span-2"><span class="font-bold">{{ compraConfirmada.comprobanteTipo === 'factura' ? 'RUC' : 'DNI' }}:</span> {{ compraConfirmada.documento }}</div>
        <div class="col-span-2"><span class="font-bold">Entrega:</span> {{ compraConfirmada.direccionTexto }}</div>
        <div class="col-span-2"><span class="font-bold">Método de Pago:</span> {{ compraConfirmada.metodoPago }}</div>
      </div>

      <table class="w-full text-sm mb-6 border-collapse">
        <thead>
          <tr class="border-b-2 border-black text-left">
            <th class="py-2 w-12">Cant.</th>
            <th class="py-2">Descripción</th>
            <th class="py-2 text-right">P. Unit</th>
            <th class="py-2 text-right">Total</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in compraConfirmada.items" :key="item.id" class="border-b border-gray-200">
            <td class="py-3">{{ item.cantidad }}</td>
            <td class="py-3">{{ item.nombre }}</td>
            <td class="py-3 text-right">S/ {{ formatoPrecio(item.precio) }}</td>
            <td class="py-3 text-right">S/ {{ formatoPrecio(item.precio * item.cantidad) }}</td>
          </tr>
        </tbody>
      </table>

      <div class="flex justify-end text-sm mb-12">
        <div class="w-72">
          <div class="flex justify-between mb-2">
            <span>OP. GRAVADAS:</span>
            <span>S/ {{ formatoPrecio(compraConfirmada.total / 1.18) }}</span>
          </div>
          <div class="flex justify-between mb-2">
            <span>IGV (18%):</span>
            <span>S/ {{ formatoPrecio(compraConfirmada.total - (compraConfirmada.total / 1.18)) }}</span>
          </div>
          <div class="flex justify-between font-extrabold text-lg mt-3 border-t-2 border-black pt-3">
            <span>TOTAL:</span>
            <span>S/ {{ formatoPrecio(compraConfirmada.total) }}</span>
          </div>
        </div>
      </div>

      <div class="text-center text-xs text-gray-500 mt-8">
        <p>Representación impresa del comprobante electrónico de D' Todo Minimarket.</p>
        <p class="mt-4 font-bold text-black text-sm uppercase">¡Gracias por su preferencia!</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useToastStore } from '../stores/toast'
import { mensajeError } from '../services/errores'
import { descargarBlob, generarQrSvg } from '../utils/format'
import api from '../services/api'
import Icon from '../components/Icon.vue'

const auth = useAuthStore()
const toast = useToastStore()

const pasoActual = ref(0)
const busqueda = ref('')
const ordenCatalogo = ref('recomendados')

const formatoPrecio = (valor) => {
  const numero = Number(valor)
  return Number.isNaN(numero) ? '0.00' : numero.toFixed(2)
}

const imagenesReferencia = [
  'https://images.unsplash.com/photo-1550583724-b2692b85b150?auto=format&fit=crop&q=80&w=300',
  'https://images.unsplash.com/photo-1587486913049-53fc88980cfc?auto=format&fit=crop&q=80&w=300',
  'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&q=80&w=300',
  'https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?auto=format&fit=crop&q=80&w=300',
  'https://images.unsplash.com/photo-1586201375761-83865001e8ac?auto=format&fit=crop&q=80&w=300',
  'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?auto=format&fit=crop&q=80&w=300',
  'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&q=80&w=300',
  'https://images.unsplash.com/photo-1548839140-29a749e1bc4c?auto=format&fit=crop&q=80&w=300',
]

const productos = ref([])
const cargandoProductos = ref(true)
const errorCargaProductos = ref('')
const categorias = ref(['Todos los productos'])
const categoriaActiva = ref('Todos los productos')

const cargarProductos = async () => {
  cargandoProductos.value = true
  errorCargaProductos.value = ''
  try {
    const { data } = await api.get('/productos', { params: { per_page: 200 } })
    const listaCruda = Array.isArray(data) ? data : (data.data || [])

    productos.value = listaCruda.map((p, index) => ({
      id: p.id_producto,
      nombre: p.nombre || 'Producto',
      presentacion: p.descripcion || `Stock disponible: ${Number(p.stock ?? 0)} un.`,
      categoria: typeof p.categoria === 'object' ? (p.categoria?.nombre || 'Abarrotes') : (p.categoria || 'Abarrotes'),
      precio: Number(p.precio ?? 0),
      stock: Number(p.stock ?? 0),
      imagen: p.imagen || imagenesReferencia[index % imagenesReferencia.length],
    }))

    const cats = [...new Set(productos.value.map(p => p.categoria))]
    categorias.value = ['Todos los productos', ...cats]
  } catch (error) {
    errorCargaProductos.value = mensajeError(error, 'No se pudo cargar el catálogo de productos.')
  } finally {
    cargandoProductos.value = false
  }
}

onMounted(cargarProductos)

const productosFiltrados = computed(() => {
  const t = busqueda.value.trim().toLowerCase()
  return productos.value.filter(p => {
    const coincideCategoria = categoriaActiva.value === 'Todos los productos' || p.categoria === categoriaActiva.value
    const coincideBusqueda = !t || p.nombre.toLowerCase().includes(t) || p.presentacion.toLowerCase().includes(t)
    return coincideCategoria && coincideBusqueda
  })
})

const productosOrdenados = computed(() => {
  const copia = [...productosFiltrados.value]
  if (ordenCatalogo.value === 'precio_asc') copia.sort((a, b) => a.precio - b.precio)
  else if (ordenCatalogo.value === 'precio_desc') copia.sort((a, b) => b.precio - a.precio)
  else if (ordenCatalogo.value === 'nombre_asc') copia.sort((a, b) => a.nombre.localeCompare(b.nombre))
  else copia.sort((a, b) => (b.stock > 0 ? 1 : 0) - (a.stock > 0 ? 1 : 0))
  return copia
})

// Carrito con control estricto de stock real
const carrito = ref([])

const agregarAlCarrito = (producto) => {
  if (producto.stock <= 0) {
    toast.warning(`"${producto.nombre}" se encuentra agotado.`)
    return
  }
  carrito.value.push({ ...producto, cantidad: 1 })
}

const aumentarCantidad = (id) => {
  const item = carrito.value.find(i => i.id === id)
  if (!item) return
  if (item.cantidad + 1 > item.stock) {
    toast.warning(`Solo hay ${item.stock} unidades disponibles de "${item.nombre}".`)
    return
  }
  item.cantidad++
}

const disminuirCantidad = (id) => {
  const item = carrito.value.find(i => i.id === id)
  if (item && item.cantidad > 1) item.cantidad--
  else eliminarDelCarrito(id)
}

const eliminarDelCarrito = (id) => {
  carrito.value = carrito.value.filter(i => i.id !== id)
  if (carrito.value.length === 0 && pasoActual.value > 0 && pasoActual.value < 3) {
    pasoActual.value = 0
  }
}

const vaciarCarrito = () => {
  carrito.value = []
  pasoActual.value = 0
}

const obtenerCantidad = (id) => {
  const item = carrito.value.find(i => i.id === id)
  return item ? item.cantidad : 0
}

const totalItems = computed(() => carrito.value.reduce((sum, item) => sum + item.cantidad, 0))
const totalPrecio = computed(() => carrito.value.reduce((sum, item) => sum + (Number(item.precio) * item.cantidad), 0))

const irAlCarrito = () => {
  if (totalItems.value > 0) pasoActual.value = 1
  else toast.info('Tu carrito está vacío. Agrega productos primero.')
}

// Dirección mediante modal (sin prompt)
const direccionEntregaGlobal = ref('Av. Los Olivos 245, Pueblo Libre')
const modalDireccion = ref(false)
const direccionTemp = ref('')

const abrirModalDireccion = () => {
  direccionTemp.value = direccionEntregaGlobal.value
  modalDireccion.value = true
}
const guardarDireccionModal = () => {
  if (direccionTemp.value) {
    direccionEntregaGlobal.value = direccionTemp.value
    form.value.direccion = direccionTemp.value
  }
  modalDireccion.value = false
}

// Formulario Checkout
const form = ref({
  nombres: auth.usuario?.nombre || '',
  apellidos: '',
  correo: auth.usuario?.email || '',
  celular: '',
  tipoEntrega: 'domicilio',
  direccion: direccionEntregaGlobal.value,
  distrito: 'Pueblo Libre',
  referencia: '',
  metodoPago: 'yape',
  nroOperacion: '',
  modalidadTarjeta: 'pos',
  tarjetaUltimos4: '',
  tarjetaTitular: '',
  comprobante: 'boleta',
  dni: auth.usuario?.dni || '',
  ruc: '',
  razonSocial: '',
})

const consultandoDocumento = ref(false)
const estadoRucCheckout = ref('')

const totalConEnvio = computed(() =>
  totalPrecio.value + (form.value.tipoEntrega === 'domicilio' ? 5 : 0)
)
const qrPagoCheckout = computed(() =>
  generarQrSvg(`YAPE|987654321|DTODO|${totalConEnvio.value.toFixed(2)}`, 140)
)

const copiarNumeroYape = async () => {
  try {
    await navigator.clipboard.writeText('987654321')
    toast.success('Número 987 654 321 copiado.')
  } catch {
    toast.info('Número Yape/Plin: 987 654 321')
  }
}

const consultarDocumentoCheckout = async (tipo) => {
  errorCompra.value = ''
  estadoRucCheckout.value = ''
  const doc = tipo === 'DNI' ? (form.value.dni || '').trim() : (form.value.ruc || '').trim()

  if (tipo === 'DNI' && !/^\d{8}$/.test(doc)) {
    toast.warning('Ingresa un DNI de 8 dígitos para consultar RENIEC.')
    return
  }
  if (tipo === 'RUC' && !/^\d{11}$/.test(doc)) {
    toast.warning('Ingresa un RUC de 11 dígitos para consultar SUNAT.')
    return
  }

  consultandoDocumento.value = true
  try {
    const { data } = await api.get(`/consultas/documento/${doc}`)
    if (tipo === 'DNI' && data.nombre_completo) {
      form.value.nombres = data.nombres || data.nombre_completo
      if (data.apellidos) form.value.apellidos = data.apellidos
      toast.success('Datos obtenidos desde RENIEC.')
    } else if (tipo === 'RUC' && data.razon_social) {
      form.value.razonSocial = data.razon_social
      estadoRucCheckout.value = `${data.estado || 'ACTIVO'} · ${data.condicion || 'HABIDO'}`
      toast.success('RUC validado en SUNAT.')
    }
  } catch (e) {
    toast.error(mensajeError(e, `No se pudo validar el ${tipo}.`))
  } finally {
    consultandoDocumento.value = false
  }
}

watch(() => auth.usuario, (nuevo) => {
  if (nuevo) {
    form.value.nombres = nuevo.nombre || form.value.nombres
    form.value.correo = nuevo.email || form.value.correo
    form.value.dni = nuevo.dni || form.value.dni
  }
}, { deep: true, immediate: true })

const aceptaTerminos = ref(true)
const cargandoCompra = ref(false)
const errorCompra = ref('')
const compraConfirmada = ref(null)

const procesarCompra = async () => {
  errorCompra.value = ''

  if (carrito.value.length === 0) {
    errorCompra.value = 'Tu carrito está vacío.'
    return
  }
  if (!form.value.nombres) {
    errorCompra.value = 'Ingresa tu nombre para continuar.'
    return
  }
  if (form.value.tipoEntrega === 'domicilio' && (!form.value.direccion || !form.value.distrito)) {
    errorCompra.value = 'Completa tu dirección y distrito para entrega a domicilio.'
    return
  }
  if (form.value.comprobante === 'factura') {
    if (!/^\d{11}$/.test(form.value.ruc || '')) {
      errorCompra.value = 'Ingresa un RUC válido de 11 dígitos para emitir factura.'
      return
    }
    if (!form.value.razonSocial) {
      errorCompra.value = 'Ingresa la Razón Social para emitir factura.'
      return
    }
  }
  if (!aceptaTerminos.value) {
    errorCompra.value = 'Debes aceptar los términos y condiciones para confirmar.'
    return
  }

  cargandoCompra.value = true
  try {
    const payload = {
      tipo_comprobante: form.value.comprobante,
      detalles: carrito.value.map(item => ({
        id_producto: item.id,
        cantidad: item.cantidad,
      })),
    }

    const { data } = await api.post('/ventas', payload)
    const comprobanteReal = data.comprobante || `BOL-${String(data.id_venta).padStart(6, '0')}`

    compraConfirmada.value = {
      id_venta: data.id_venta,
      comprobante: comprobanteReal,
      comprobanteTipo: form.value.comprobante,
      nombres: form.value.nombres,
      tipoEntrega: form.value.tipoEntrega,
      fecha: new Date(data.fecha || Date.now()).toLocaleDateString('es-PE', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' }),
      items: carrito.value.map(i => ({ ...i })),
      totalUnidades: totalItems.value,
      total: Number(data.total || totalPrecio.value),
      titular: form.value.comprobante === 'factura' ? form.value.razonSocial : `${form.value.nombres} ${form.value.apellidos}`.trim(),
      documento: form.value.comprobante === 'factura' ? form.value.ruc : (form.value.dni || '00000000'),
      direccionTexto: form.value.tipoEntrega === 'domicilio' ? `${form.value.direccion}, ${form.value.distrito}` : 'Recojo en tienda (Av. Sucre 890)',
      metodoPago: form.value.metodoPago.toUpperCase(),
    }

    carrito.value = []
    toast.success(`¡Compra confirmada! Comprobante ${comprobanteReal}.`)
    cargarProductos()
    window.scrollTo({ top: 0, behavior: 'smooth' })
    pasoActual.value = 3
  } catch (err) {
    errorCompra.value = mensajeError(err, 'No se pudo procesar tu compra. Verifica el stock disponible.')
    toast.error(errorCompra.value)
    cargarProductos()
  } finally {
    cargandoCompra.value = false
  }
}

const verBoleta = () => window.print()

const descargarComprobantePdf = async () => {
  if (!compraConfirmada.value?.id_venta) return
  try {
    const response = await api.get(`/ventas/${compraConfirmada.value.id_venta}/pdf`, {
      responseType: 'blob',
    })
    descargarBlob(response, `${compraConfirmada.value.comprobante}.pdf`, 'application/pdf')
    toast.success('Comprobante PDF descargado.')
  } catch (e) {
    toast.error(mensajeError(e, 'No se pudo descargar el PDF del comprobante.'))
  }
}
</script>

<style scoped>
.solo-impresion {
  display: none;
}

@media print {
  .pantalla-normal {
    display: none !important;
  }
  .solo-impresion {
    display: block !important;
    width: 100%;
  }
  @page {
    margin: 1.5cm;
    size: A4 portrait;
  }
}
</style>
