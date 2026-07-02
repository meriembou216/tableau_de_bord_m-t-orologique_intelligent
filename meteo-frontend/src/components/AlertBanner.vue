<script setup>
import { computed } from 'vue'

const props = defineProps({
  current:  { type: Object, default: null },
  forecast: { type: Object, default: null },
})

const alerts = computed(() => {
  const list = []
  if (!props.current?.current) return list

  const c = props.current.current

  if (c.temperature_2m > 38)
    list.push({ type: 'danger',  icon: '🔥', msg: `Chaleur extrême : ${c.temperature_2m}°C` })

  if (c.wind_speed_10m > 60)
    list.push({ type: 'warning', icon: '💨', msg: `Vent fort : ${c.wind_speed_10m} km/h` })

  // Vérifier précipitations prévisions J+1
  const precip = props.forecast?.daily?.precipitation_probability_max?.[1]
  if (precip != null && precip >= 80)
    list.push({ type: 'warning', icon: '🌧️', msg: `Forte probabilité de pluie demain : ${precip}%` })

  return list
})
</script>

<template>
  <div v-if="alerts.length" class="alerts">
    <div
      v-for="(a, i) in alerts"
      :key="i"
      class="alert"
      :class="`alert-${a.type}`"
    >
      <span class="alert-icon">{{ a.icon }}</span>
      <span>{{ a.msg }}</span>
    </div>
  </div>
</template>

<style scoped>
.alerts { display: flex; flex-direction: column; gap: .5rem; margin-bottom: 1.25rem; }
.alert {
  display: flex;
  align-items: center;
  gap: .75rem;
  padding: .75rem 1rem;
  border-radius: 8px;
  font-weight: 500;
  font-size: .95rem;
}
.alert-danger  { background: #7f1d1d33; border: 1px solid #ef444455; color: #fca5a5; }
.alert-warning { background: #78350f33; border: 1px solid #f59e0b55; color: #fde68a; }
.alert-icon { font-size: 1.2rem; }
</style>
