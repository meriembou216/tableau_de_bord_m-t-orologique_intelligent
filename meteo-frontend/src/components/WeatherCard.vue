<script setup>
import { useSettingsStore } from '@/stores/settings'

const props    = defineProps({
  current:  { type: Object, required: true },
  cityName: { type: String, default: '' },
})
const settings = useSettingsStore()

const icons = {
  0:'☀️',1:'🌤️',2:'⛅',3:'☁️',45:'🌫️',48:'🌫️',
  51:'🌦️',53:'🌦️',55:'🌧️',61:'🌧️',63:'🌧️',65:'🌧️',
  71:'❄️',73:'❄️',75:'❄️',80:'🌦️',81:'🌧️',82:'⛈️',
  95:'⛈️',96:'⛈️',99:'⛈️',
}
</script>

<template>
  <div class="weather-card card">
    <div class="wc-header">
      <div>
        <p class="city">{{ cityName || 'Position actuelle' }}</p>
        <p class="temp">
          {{ settings.convert(current.temperature_2m) }}<span>{{ settings.label() }}</span>
        </p>
        <p class="feel">Ressenti {{ settings.convert(current.apparent_temperature) }}{{ settings.label() }}</p>
      </div>
      <span class="wc-icon">{{ icons[current.weathercode] ?? '🌡️' }}</span>
    </div>

    <div class="wc-grid">
      <div class="wc-stat">
        <span class="stat-icon">💧</span>
        <span class="stat-val">{{ current.relative_humidity_2m }}%</span>
        <span class="stat-lbl">Humidité</span>
      </div>
      <div class="wc-stat">
        <span class="stat-icon">🌧️</span>
        <span class="stat-val">{{ current.precipitation }} mm</span>
        <span class="stat-lbl">Précipitations</span>
      </div>
      <div class="wc-stat">
        <span class="stat-icon">💨</span>
        <span class="stat-val">{{ current.wind_speed_10m }} km/h</span>
        <span class="stat-lbl">Vent</span>
      </div>
      <div class="wc-stat">
        <span class="stat-icon">🧭</span>
        <span class="stat-val">{{ current.wind_direction_10m }}°</span>
        <span class="stat-lbl">Direction</span>
      </div>
    </div>
  </div>
</template>

<style scoped>
.weather-card { margin-bottom: 1.25rem; }
.wc-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem; }
.city  { color: var(--text-muted); font-size: .9rem; margin-bottom: .25rem; }
.temp  { font-size: 3.5rem; font-weight: 700; line-height: 1; }
.temp span { font-size: 1.8rem; }
.feel  { color: var(--text-muted); font-size: .9rem; margin-top: .25rem; }
.wc-icon { font-size: 4rem; }

.wc-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: .75rem; }
.wc-stat {
  display: flex; flex-direction: column; align-items: center; gap: .2rem;
  background: var(--bg-card2); border-radius: 8px; padding: .75rem .5rem;
}
.stat-icon { font-size: 1.4rem; }
.stat-val  { font-weight: 600; font-size: 1rem; }
.stat-lbl  { font-size: .75rem; color: var(--text-muted); }

@media (max-width: 600px) { .wc-grid { grid-template-columns: repeat(2,1fr); } }
</style>
