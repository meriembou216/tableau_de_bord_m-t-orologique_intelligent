<script setup>
import { onMounted, computed } from 'vue'
import { useWeatherStore }    from '@/stores/weather'
import { useFavoritesStore }  from '@/stores/favorites'
import WeatherCard    from '@/components/WeatherCard.vue'
import ForecastCard   from '@/components/ForecastCard.vue'
import AlertBanner    from '@/components/AlertBanner.vue'
import LocationSearch from '@/components/LocationSearch.vue'
import ChatBot        from '@/components/ChatBot.vue'
import SkeletonLoader from '@/components/SkeletonLoader.vue'
import {
  Chart as ChartJS, CategoryScale, LinearScale,
  PointElement, LineElement, BarElement,
  Title, Tooltip, Legend, Filler,
} from 'chart.js'
import { Line, Bar } from 'vue-chartjs'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement,
  BarElement, Title, Tooltip, Legend, Filler)

const store = useWeatherStore()
const favs  = useFavoritesStore()

function toggleFav() {
  const loc = store.location
  if (favs.isFav(loc.lat, loc.lon)) favs.remove(loc.lat, loc.lon)
  else favs.add({ ...loc })
}

async function load(lat, lon) {
  await Promise.all([
    store.fetchCurrent(lat, lon),
    store.fetchForecast(lat, lon),
  ])
}

onMounted(() => load(store.location.lat, store.location.lon))

function onLocationSelect({ lat, lon, name }) {
  store.setLocation(lat, lon, name)
  load(lat, lon)
}

// ── Géolocalisation GPS ───────────────────────────────────────────────────────
function detectGPS() {
  if (!navigator.geolocation) return
  navigator.geolocation.getCurrentPosition(({ coords }) => {
    store.setLocation(coords.latitude, coords.longitude, 'Ma position')
    load(coords.latitude, coords.longitude)
  })
}

// ── Options Chart.js communes ─────────────────────────────────────────────────
const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { labels: { color: '#94a3b8', font: { size: 12 } } } },
  scales: {
    x: { ticks: { color: '#94a3b8', maxTicksLimit: 7 }, grid: { color: '#33415522' } },
    y: { ticks: { color: '#94a3b8' }, grid: { color: '#33415522' } },
  },
}

// ── Graphique Température ─────────────────────────────────────────────────────
const tempChartData = computed(() => {
  if (!store.forecast?.daily) return null
  const d = store.forecast.daily
  const labels = d.time.map(t =>
    new Date(t).toLocaleDateString('fr', { weekday: 'short', day: 'numeric' })
  )
  return {
    labels,
    datasets: [
      { label: 'Max °C', data: d.temperature_2m_max, borderColor: '#f59e0b', backgroundColor: '#f59e0b18', fill: true, tension: 0.4 },
      { label: 'Min °C', data: d.temperature_2m_min, borderColor: '#60a5fa', backgroundColor: '#60a5fa18', fill: true, tension: 0.4 },
    ],
  }
})

// ── Graphique Humidité ────────────────────────────────────────────────────────
const humidityChartData = computed(() => {
  if (!store.forecast?.daily) return null
  const d = store.forecast.daily
  const labels = d.time.map(t =>
    new Date(t).toLocaleDateString('fr', { weekday: 'short', day: 'numeric' })
  )
  return {
    labels,
    datasets: [
      {
        label: 'Probabilité pluie (%)',
        data: d.precipitation_probability_max,
        borderColor: '#818cf8',
        backgroundColor: '#818cf820',
        fill: true,
        tension: 0.4,
      },
    ],
  }
})

// ── Graphique Précipitations ──────────────────────────────────────────────────
const rainChartData = computed(() => {
  if (!store.forecast?.daily) return null
  const d = store.forecast.daily
  const labels = d.time.map(t =>
    new Date(t).toLocaleDateString('fr', { weekday: 'short', day: 'numeric' })
  )
  return {
    labels,
    datasets: [
      { label: 'Précipitations (mm)', data: d.precipitation_sum, backgroundColor: '#3b82f6aa', borderColor: '#3b82f6', borderWidth: 1 },
    ],
  }
})

// ── Graphique Vent ────────────────────────────────────────────────────────────
const windChartData = computed(() => {
  if (!store.forecast?.daily) return null
  const d = store.forecast.daily
  const labels = d.time.map(t =>
    new Date(t).toLocaleDateString('fr', { weekday: 'short', day: 'numeric' })
  )
  return {
    labels,
    datasets: [
      { label: 'Vent max (km/h)', data: d.windspeed_10m_max, backgroundColor: '#22d3ee88', borderColor: '#22d3ee', borderWidth: 1 },
    ],
  }
})
</script>

<template>
  <div class="dashboard container">

    <!-- En-tête -->
    <div class="dash-header">
      <h1>Dashboard météo</h1>
      <div class="dash-controls">
        <LocationSearch @select="onLocationSelect" />
        <button class="btn btn-ghost btn-sm gps-btn" @click="detectGPS" title="Ma position GPS">
          📍 GPS
        </button>
        <button
          class="btn btn-sm fav-btn"
          :class="favs.isFav(store.location.lat, store.location.lon) ? 'btn-warning' : 'btn-ghost'"
          @click="toggleFav"
          title="Ajouter aux favoris"
        >
          {{ favs.isFav(store.location.lat, store.location.lon) ? '⭐' : '☆' }}
        </button>
      </div>
    </div>

    <!-- Ville active -->
    <p class="location-label">
      📌 {{ store.location.name }}
      <span class="coords">({{ store.location.lat }}, {{ store.location.lon }})</span>
    </p>

    <SkeletonLoader v-if="store.loading" type="dashboard" />

    <template v-else-if="store.current?.current">

      <!-- Alertes -->
      <AlertBanner :current="store.current" :forecast="store.forecast" />

      <!-- Météo actuelle -->
      <WeatherCard :current="store.current.current" :city-name="store.location.name" />

      <!-- Prévisions 7 jours -->
      <h2 class="section-title">Prévisions 7 jours</h2>
      <ForecastCard v-if="store.forecast" :forecast="store.forecast" />

      <!-- Graphiques 2×2 -->
      <h2 class="section-title">Graphiques interactifs</h2>
      <div class="charts-grid">

        <div class="card chart-card">
          <h3>🌡️ Températures (°C)</h3>
          <div class="chart-wrap">
            <Line v-if="tempChartData" :data="tempChartData" :options="chartOptions" />
          </div>
        </div>

        <div class="card chart-card">
          <h3>🌧️ Probabilité de pluie (%)</h3>
          <div class="chart-wrap">
            <Line v-if="humidityChartData" :data="humidityChartData" :options="chartOptions" />
          </div>
        </div>

        <div class="card chart-card">
          <h3>💧 Précipitations (mm)</h3>
          <div class="chart-wrap">
            <Bar v-if="rainChartData" :data="rainChartData" :options="chartOptions" />
          </div>
        </div>

        <div class="card chart-card">
          <h3>💨 Vent max (km/h)</h3>
          <div class="chart-wrap">
            <Bar v-if="windChartData" :data="windChartData" :options="chartOptions" />
          </div>
        </div>

      </div>
    </template>

    <div v-else-if="store.error" class="error-box">{{ store.error }}</div>

    <!-- ChatBot flottant -->
    <ChatBot />
  </div>
</template>

<style scoped>
.dashboard { padding: 1.5rem 1rem 5rem; }
.dash-header {
  display: flex; align-items: center; justify-content: space-between;
  gap: 1rem; flex-wrap: wrap; margin-bottom: .5rem;
}
.dash-header h1 { font-size: 1.5rem; font-weight: 700; }
.dash-controls { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
.dash-controls .location-search { width: 260px; }
.gps-btn  { white-space: nowrap; }
.fav-btn  { font-size: 1rem; padding: .45rem .7rem; }
.btn-warning { background: var(--warning); color: #000; }

.location-label { color: var(--text-muted); font-size: .85rem; margin-bottom: 1.25rem; }
.coords { font-size: .78rem; opacity: .7; margin-left: .3rem; }

.section-title { font-size: 1.1rem; font-weight: 600; margin: 1.5rem 0 .75rem; }

.charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.chart-card h3 { font-size: .9rem; color: var(--text-muted); margin-bottom: .75rem; }
.chart-wrap { height: 200px; }

.error-box {
  background: #7f1d1d33; border: 1px solid #ef444455; color: #fca5a5;
  padding: 1rem; border-radius: 8px; text-align: center;
}

@media (max-width: 768px) {
  .charts-grid { grid-template-columns: 1fr; }
  .dash-controls .location-search { width: 100%; }
}
</style>
