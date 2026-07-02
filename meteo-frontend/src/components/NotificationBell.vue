<script setup>
import { ref, watch } from 'vue'
import { useWeatherStore } from '@/stores/weather'

const store   = useWeatherStore()
const supported = typeof Notification !== 'undefined'
const enabled   = ref(localStorage.getItem('notif') === 'true')
const status    = ref(supported ? Notification.permission : 'denied')

async function toggle() {
  if (!supported) return

  if (enabled.value) {
    enabled.value = false
    localStorage.setItem('notif', 'false')
    return
  }

  if (status.value !== 'granted') {
    status.value = await Notification.requestPermission()
  }

  if (status.value === 'granted') {
    enabled.value = true
    localStorage.setItem('notif', 'true')
    notify('🔔 Notifications activées', 'Vous recevrez des alertes météo.')
  }
}

function notify(title, body) {
  if (supported && status.value === 'granted') {
    new Notification(title, { body, icon: '/favicon.ico' })
  }
}

// Surveiller les données météo et envoyer alertes
watch(() => store.current, (data) => {
  if (!enabled.value || !data?.current) return
  const c = data.current

  if (c.temperature_2m > 38) {
    notify('🔥 Alerte Chaleur', `Température : ${c.temperature_2m}°C — Restez hydraté !`)
  }
  if (c.wind_speed_10m > 60) {
    notify('💨 Alerte Vent Fort', `Vent : ${c.wind_speed_10m} km/h — Soyez prudent !`)
  }
}, { deep: true })

watch(() => store.forecast, (data) => {
  if (!enabled.value || !data?.daily) return
  const prob = data.daily.precipitation_probability_max?.[1]
  if (prob >= 80) {
    notify('🌧️ Pluie prévue demain', `Probabilité de pluie : ${prob}%`)
  }
}, { deep: true })
</script>

<template>
  <button
    class="bell-btn"
    :class="{ active: enabled, denied: status === 'denied' }"
    @click="toggle"
    :title="status === 'denied' ? 'Notifications bloquées par le navigateur' : enabled ? 'Désactiver les alertes' : 'Activer les alertes météo'"
    :disabled="status === 'denied'"
  >
    {{ enabled ? '🔔' : '🔕' }}
  </button>
</template>

<style scoped>
.bell-btn {
  background: var(--bg-card2);
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: .35rem .6rem;
  font-size: 1rem;
  cursor: pointer;
  transition: border-color .2s, background .2s;
}
.bell-btn:hover:not(:disabled) { border-color: var(--primary); }
.bell-btn.active  { border-color: var(--warning); background: #78350f22; }
.bell-btn.denied  { opacity: .4; cursor: not-allowed; }
</style>
