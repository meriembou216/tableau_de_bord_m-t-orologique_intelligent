<script setup>
import { ref, computed } from 'vue'
import { useWeatherStore } from '@/stores/weather'
import LocationSearch from '@/components/LocationSearch.vue'
import api from '@/plugins/axios'
import {
  Chart as ChartJS, CategoryScale, LinearScale,
  PointElement, LineElement, BarElement,
  Title, Tooltip, Legend, Filler,
} from 'chart.js'
import { Line, Bar } from 'vue-chartjs'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement,
  BarElement, Title, Tooltip, Legend, Filler)

const store = useWeatherStore()

const exporting = ref(false)

async function exportCsv() {
  exporting.value = true
  try {
    const token = localStorage.getItem('token')
    const params = new URLSearchParams({
      lat: store.location.lat,
      lon: store.location.lon,
      start_date: startDate.value,
      end_date:   endDate.value,
    })
    const res = await fetch(`/api/export/csv?${params}`, {
      headers: { Authorization: `Bearer ${token}`, Accept: 'text/csv' },
    })
    const blob = await res.blob()
    const url  = URL.createObjectURL(blob)
    const a    = document.createElement('a')
    a.href     = url
    a.download = `meteo_${store.location.name}_${startDate.value}_${endDate.value}.csv`
    a.click()
    URL.revokeObjectURL(url)
  } finally {
    exporting.value = false
  }
}

const today   = new Date().toISOString().slice(0, 10)
const weekAgo = new Date(Date.now() - 30 * 86400000).toISOString().slice(0, 10)
const startDate = ref(weekAgo)
const endDate   = ref(today)
const tab       = ref('history') // 'history' | 'compare'

async function load() {
  await Promise.all([
    store.fetchHistory(store.location.lat, store.location.lon, startDate.value, endDate.value),
    store.fetchForecast(store.location.lat, store.location.lon),
  ])
}

function onLocationSelect({ lat, lon, name }) {
  store.setLocation(lat, lon, name)
}

// ── Graphiques historique ─────────────────────────────────────────────────────
const chartOptions = {
  responsive: true, maintainAspectRatio: false,
  plugins: { legend: { labels: { color: '#94a3b8', font: { size: 11 } } } },
  scales: {
    x: { ticks: { color: '#94a3b8', maxTicksLimit: 10 }, grid: { color: '#33415522' } },
    y: { ticks: { color: '#94a3b8' }, grid: { color: '#33415522' } },
  },
}

const tempHistData = computed(() => {
  if (!store.history?.daily) return null
  const d = store.history.daily
  return {
    labels: d.time.map(t => new Date(t).toLocaleDateString('fr', { day: 'numeric', month: 'short' })),
    datasets: [
      { label: 'Max °C', data: d.temperature_2m_max, borderColor: '#f59e0b', backgroundColor: '#f59e0b18', fill: true, tension: 0.3 },
      { label: 'Min °C', data: d.temperature_2m_min, borderColor: '#60a5fa', backgroundColor: '#60a5fa18', fill: true, tension: 0.3 },
      { label: 'Moy °C', data: d.temperature_2m_mean, borderColor: '#a78bfa', borderDash: [5, 5], tension: 0.3 },
    ],
  }
})

const rainHistData = computed(() => {
  if (!store.history?.daily) return null
  const d = store.history.daily
  return {
    labels: d.time.map(t => new Date(t).toLocaleDateString('fr', { day: 'numeric', month: 'short' })),
    datasets: [{ label: 'Précipitations (mm)', data: d.precipitation_sum, backgroundColor: '#3b82f6aa', borderColor: '#3b82f6', borderWidth: 1 }],
  }
})

// ── Graphique comparaison historique vs prévisions ────────────────────────────
const compareData = computed(() => {
  if (!store.history?.daily || !store.forecast?.daily) return null

  const hist = store.history.daily
  const fore = store.forecast.daily

  // Derniers 14 jours d'historique
  const histLen   = Math.min(14, hist.time.length)
  const histDates = hist.time.slice(-histLen)
  const histMax   = hist.temperature_2m_max.slice(-histLen)

  // Prévisions (jusqu'à 7 jours)
  const foreDates = fore.time
  const foreMax   = fore.temperature_2m_max

  // Toutes les dates fusionnées
  const allDates = [...new Set([...histDates, ...foreDates])].sort()

  const histMap = Object.fromEntries(histDates.map((d, i) => [d, histMax[i]]))
  const foreMap = Object.fromEntries(foreDates.map((d, i) => [d, foreMax[i]]))

  return {
    labels: allDates.map(d => new Date(d).toLocaleDateString('fr', { day: 'numeric', month: 'short' })),
    datasets: [
      {
        label: 'Historique — Max °C',
        data: allDates.map(d => histMap[d] ?? null),
        borderColor: '#f59e0b', backgroundColor: '#f59e0b22',
        fill: true, tension: 0.3, spanGaps: false,
      },
      {
        label: 'Prévisions — Max °C',
        data: allDates.map(d => foreMap[d] ?? null),
        borderColor: '#818cf8', backgroundColor: '#818cf822',
        borderDash: [6, 4], fill: true, tension: 0.3, spanGaps: false,
      },
    ],
  }
})
</script>

<template>
  <div class="history container">
    <h1>Historique climatique</h1>

    <!-- Filtres -->
    <div class="filters card">
      <div class="filters-row">
        <LocationSearch @select="onLocationSelect" />
        <div class="form-group">
          <label>Du</label>
          <input v-model="startDate" type="date" :max="endDate" />
        </div>
        <div class="form-group">
          <label>Au</label>
          <input v-model="endDate" type="date" :max="today" />
        </div>
        <button class="btn btn-primary" :disabled="store.loading" @click="load">
          {{ store.loading ? '…' : 'Charger' }}
        </button>
        <button
          class="btn btn-success btn-sm"
          :disabled="!store.history || exporting"
          @click="exportCsv"
          title="Télécharger en CSV"
        >
          {{ exporting ? '…' : '📥 CSV' }}
        </button>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs" v-if="store.history?.daily">
      <button class="tab" :class="{ active: tab === 'history' }" @click="tab = 'history'">
        📊 Historique
      </button>
      <button class="tab" :class="{ active: tab === 'compare' }" @click="tab = 'compare'">
        🔀 Comparaison hist. vs prévisions
      </button>
    </div>

    <div v-if="store.loading" class="spinner"></div>

    <!-- Onglet Historique -->
    <template v-else-if="tab === 'history' && store.history?.daily">
      <div class="charts-grid">
        <div class="card chart-card">
          <h3>🌡️ Températures historiques (°C)</h3>
          <div class="chart-wrap">
            <Line v-if="tempHistData" :data="tempHistData" :options="chartOptions" />
          </div>
        </div>
        <div class="card chart-card">
          <h3>💧 Précipitations historiques (mm)</h3>
          <div class="chart-wrap">
            <Bar v-if="rainHistData" :data="rainHistData" :options="chartOptions" />
          </div>
        </div>
      </div>
    </template>

    <!-- Onglet Comparaison -->
    <template v-else-if="tab === 'compare' && compareData">
      <div class="card chart-card-full">
        <h3>🔀 Températures max — Historique (orange) vs Prévisions (violet)</h3>
        <p class="chart-sub">Les zones superposées montrent la tendance réelle vs attendue</p>
        <div class="chart-wrap-lg">
          <Line :data="compareData" :options="chartOptions" />
        </div>
      </div>
    </template>

    <div v-else-if="store.error" class="error-box">{{ store.error }}</div>
    <div v-else class="empty">Sélectionnez une ville et une période, puis cliquez sur Charger.</div>
  </div>
</template>

<style scoped>
.history { padding: 1.5rem 1rem; }
.history h1 { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }
.filters { margin-bottom: 1rem; }
.filters-row { display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap; }
.filters-row .location-search { flex: 1; min-width: 200px; }
.filters-row .form-group { min-width: 140px; margin-bottom: 0; }

.tabs { display: flex; gap: .5rem; margin-bottom: 1rem; }
.tab {
  padding: .5rem 1.1rem; border-radius: 8px; border: 1px solid var(--border);
  background: transparent; color: var(--text-muted); cursor: pointer;
  font-size: .9rem; transition: all .15s;
}
.tab.active { background: var(--primary); color: #fff; border-color: var(--primary); }
.tab:hover:not(.active) { background: var(--bg-card2); color: var(--text); }

.charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.chart-card h3 { font-size: .9rem; color: var(--text-muted); margin-bottom: .75rem; }
.chart-wrap { height: 260px; }

.chart-card-full { }
.chart-card-full h3 { font-size: 1rem; font-weight: 600; margin-bottom: .3rem; }
.chart-sub { font-size: .82rem; color: var(--text-muted); margin-bottom: 1rem; }
.chart-wrap-lg { height: 360px; }

.error-box {
  background: #7f1d1d33; border: 1px solid #ef444455;
  color: #fca5a5; padding: 1rem; border-radius: 8px; text-align: center;
}
.empty { text-align: center; color: var(--text-muted); padding: 3rem; }

@media (max-width: 768px) { .charts-grid { grid-template-columns: 1fr; } }
</style>
