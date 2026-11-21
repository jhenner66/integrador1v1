<template>
  <div class="toast-stack no-print" aria-live="polite" aria-atomic="true">
    <TransitionGroup name="toast">
      <div v-for="t in toast.items" :key="t.id" class="toast-item" :class="t.tipo" role="status">
        <Icon :name="icono(t.tipo)" class="toast-icon" />
        <span class="toast-msg">{{ t.mensaje }}</span>
        <button type="button" class="toast-close" aria-label="Cerrar notificación" @click="toast.remove(t.id)">
          <Icon name="x" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>

<script setup>
import { useToastStore } from '../stores/toast'
import Icon from './Icon.vue'

const toast = useToastStore()

function icono(tipo) {
  if (tipo === 'success') return 'checkCircle'
  if (tipo === 'error') return 'xCircle'
  if (tipo === 'warning') return 'alert'
  return 'info'
}
</script>

<style scoped>
.toast-stack {
  position: fixed;
  right: 20px;
  bottom: 20px;
  z-index: 200;
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-width: min(380px, calc(100vw - 32px));
  pointer-events: none;
}

.toast-item {
  pointer-events: auto;
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px 14px;
  border-radius: 10px;
  background: #fff;
  border: 1px solid var(--ad-border);
  box-shadow: 0 12px 28px rgba(15, 30, 22, 0.14);
  font-size: 13px;
  line-height: 1.4;
  color: var(--ad-text);
}

.toast-item.success { border-left: 4px solid #17663f; }
.toast-item.error { border-left: 4px solid #b42318; }
.toast-item.warning { border-left: 4px solid #b76e00; }
.toast-item.info { border-left: 4px solid #2a5d9f; }

.toast-icon { width: 18px; height: 18px; flex: none; margin-top: 1px; }
.toast-item.success .toast-icon { color: #17663f; }
.toast-item.error .toast-icon { color: #b42318; }
.toast-item.warning .toast-icon { color: #b76e00; }
.toast-item.info .toast-icon { color: #2a5d9f; }

.toast-msg { flex: 1; font-weight: 500; }

.toast-close {
  border: 0;
  background: transparent;
  color: var(--ad-muted);
  cursor: pointer;
  padding: 2px;
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.toast-close:hover { background: var(--ad-head); color: var(--ad-text); }
.toast-close svg { width: 15px; height: 15px; }

.toast-enter-active,
.toast-leave-active {
  transition: opacity 180ms ease-out, transform 180ms ease-out;
}
.toast-enter-from { opacity: 0; transform: translateY(10px); }
.toast-leave-to { opacity: 0; transform: translateX(18px); }
</style>
