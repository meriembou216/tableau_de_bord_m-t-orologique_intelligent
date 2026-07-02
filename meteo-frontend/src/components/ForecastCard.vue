<script setup>
const props = defineProps({
  forecast: { type: Object, required: true },
})

const icons = {
  0:'☀️',1:'🌤️',2:'⛅',3:'☁️',45:'🌫️',48:'🌫️',
  51:'🌦️',53:'🌦️',55:'🌧️',61:'🌧️',63:'🌧️',65:'🌧️',
  71:'❄️',73:'❄️',75:'❄️',80:'🌦️',81:'🌧️',82:'⛈️',
  95:'⛈️',96:'⛈️',99:'⛈️',
}

const days = ['Dim','Lun','Mar','Mer','Jeu','Ven','Sam']
function dayLabel(dateStr) {
  const d = new Date(dateStr)
  return days[d.getDay()]
}
</script>

<template>
  <div class="forecast-wrap">
    <div
      v-for="(date, i) in forecast.daily.time"
      :key="date"
      class="fc-day card"
    >
      <p class="fc-label">{{ i === 0 ? "Auj." : dayLabel(date) }}</p>
      <span class="fc-icon">{{ icons[forecast.daily.weathercode[i]] ?? '🌡️' }}</span>
      <p class="fc-temp">
        <span class="max">{{ forecast.daily.temperature_2m_max[i] }}°</span>
        <span class="min">{{ forecast.daily.temperature_2m_min[i] }}°</span>
      </p>
      <p class="fc-rain">🌧️ {{ forecast.daily.precipitation_sum[i] }} mm</p>
      <p class="fc-prob" v-if="forecast.daily.precipitation_probability_max">
        {{ forecast.daily.precipitation_probability_max[i] }}%
      </p>
    </div>
  </div>
</template>

<style scoped>
.forecast-wrap {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: .75rem;
}
.fc-day {
  display: flex; flex-direction: column; align-items: center;
  gap: .3rem; padding: .75rem .5rem; text-align: center;
}
.fc-label { font-size: .8rem; color: var(--text-muted); font-weight: 600; }
.fc-icon  { font-size: 1.6rem; }
.fc-temp  { display: flex; gap: .4rem; font-size: .9rem; }
.max { font-weight: 700; color: var(--warning); }
.min { color: var(--text-muted); }
.fc-rain { font-size: .78rem; color: #60a5fa; }
.fc-prob { font-size: .75rem; color: var(--text-muted); }

@media (max-width: 768px) {
  .forecast-wrap { grid-template-columns: repeat(4, 1fr); }
}
@media (max-width: 480px) {
  .forecast-wrap { grid-template-columns: repeat(2, 1fr); }
}
</style>
