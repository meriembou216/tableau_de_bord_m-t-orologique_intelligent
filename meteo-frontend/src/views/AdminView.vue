<script setup>
import { ref, onMounted, computed } from 'vue'
import api from '@/plugins/axios'
import SkeletonLoader from '@/components/SkeletonLoader.vue'
import {
  Chart as ChartJS, CategoryScale, LinearScale,
  BarElement, Title, Tooltip, Legend,
} from 'chart.js'
import { Bar } from 'vue-chartjs'

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend)

const users   = ref([])
const stats   = ref(null)
const loading = ref(true)
const error   = ref('')
const search  = ref('')

async function fetchAll() {
  try {
    const [u, s] = await Promise.all([
      api.get('/admin/users'),
      api.get('/admin/stats'),
    ])
    users.value = u.data
    stats.value = s.data
  } catch {
    error.value = 'Impossible de charger les données.'
  } finally {
    loading.value = false
  }
}

async function toggle(user) {
  try {
    const { data } = await api.patch(`/admin/users/${user.id}/toggle`)
    user.is_active = data.is_active
    if (stats.value) {
      stats.value.active   += data.is_active ? 1 : -1
      stats.value.inactive += data.is_active ? -1 : 1
    }
  } catch { error.value = 'Erreur lors de la modification.' }
}

const filtered = computed(() =>
  search.value.trim()
    ? users.value.filter(u =>
        u.name.toLowerCase().includes(search.value.toLowerCase()) ||
        u.email.toLowerCase().includes(search.value.toLowerCase())
      )
    : users.value
)

const regChartData = computed(() => {
  if (!stats.value?.registrations) return null
  return {
    labels: stats.value.registrations.labels.map(d =>
      new Date(d).toLocaleDateString('fr', { day: 'numeric', month: 'short' })
    ),
    datasets: [{
      label: 'Inscriptions',
      data: stats.value.registrations.data,
      backgroundColor: '#3b82f6aa',
      borderColor: '#3b82f6',
      borderWidth: 1,
      borderRadius: 4,
    }],
  }
})

const chartOptions = {
  responsive: true, maintainAspectRatio: false,
  plugins: { legend: { display: false } },
  scales: {
    x: { ticks: { color: '#94a3b8', maxTicksLimit: 10 }, grid: { color: '#33415522' } },
    y: { ticks: { color: '#94a3b8', stepSize: 1 }, grid: { color: '#33415522' }, beginAtZero: true },
  },
}

onMounted(fetchAll)
</script>

<template>
  <div class="admin container">
    <h1>Gestion des clients</h1>

    <SkeletonLoader v-if="loading" type="table" :lines="5" />

    <template v-else>
      <div v-if="error" class="error-box">{{ error }}</div>

      <!-- KPIs -->
      <div class="kpi-grid" v-if="stats">
        <div class="card kpi">
          <span class="kpi-icon">👥</span>
          <div>
            <p class="kpi-val">{{ stats.total }}</p>
            <p class="kpi-lbl">Clients total</p>
          </div>
        </div>
        <div class="card kpi">
          <span class="kpi-icon">✅</span>
          <div>
            <p class="kpi-val green">{{ stats.active }}</p>
            <p class="kpi-lbl">Actifs</p>
          </div>
        </div>
        <div class="card kpi">
          <span class="kpi-icon">🚫</span>
          <div>
            <p class="kpi-val red">{{ stats.inactive }}</p>
            <p class="kpi-lbl">Désactivés</p>
          </div>
        </div>
        <div class="card kpi">
          <span class="kpi-icon">📈</span>
          <div>
            <p class="kpi-val">{{ stats.registrations?.data.reduce((a,b)=>a+b,0) }}</p>
            <p class="kpi-lbl">Inscriptions (30j)</p>
          </div>
        </div>
      </div>

      <!-- Graphique inscriptions -->
      <div class="card chart-card" v-if="regChartData">
        <h3>📊 Inscriptions des 30 derniers jours</h3>
        <div class="chart-wrap">
          <Bar :data="regChartData" :options="chartOptions" />
        </div>
      </div>

      <!-- Tableau clients -->
      <div class="table-toolbar">
        <h2>Liste des clients</h2>
        <input v-model="search" type="text" placeholder="Rechercher…" class="search-input" />
      </div>

      <div class="card table-card">
        <table>
          <thead>
            <tr>
              <th>#</th><th>Nom</th><th>Email</th><th>Inscrit le</th><th>Statut</th><th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="u in filtered" :key="u.id">
              <td class="muted">{{ u.id }}</td>
              <td>{{ u.name }}</td>
              <td class="muted">{{ u.email }}</td>
              <td class="muted">{{ new Date(u.created_at).toLocaleDateString('fr') }}</td>
              <td>
                <span class="badge" :class="u.is_active ? 'badge-success' : 'badge-danger'">
                  {{ u.is_active ? 'Actif' : 'Désactivé' }}
                </span>
              </td>
              <td>
                <button
                  class="btn btn-sm"
                  :class="u.is_active ? 'btn-danger' : 'btn-success'"
                  @click="toggle(u)"
                >
                  {{ u.is_active ? 'Désactiver' : 'Activer' }}
                </button>
              </td>
            </tr>
            <tr v-if="!filtered.length">
              <td colspan="6" class="empty">Aucun client trouvé.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </div>
</template>

<style scoped>
.admin { padding: 1.5rem 1rem; }
.admin h1 { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }

.kpi-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 1rem; margin-bottom: 1.25rem; }
.kpi { display: flex; align-items: center; gap: 1rem; }
.kpi-icon { font-size: 2rem; }
.kpi-val  { font-size: 1.6rem; font-weight: 700; line-height: 1; }
.kpi-lbl  { font-size: .8rem; color: var(--text-muted); margin-top: .2rem; }
.green { color: var(--success); }
.red   { color: var(--danger);  }

.chart-card { margin-bottom: 1.25rem; }
.chart-card h3 { font-size: .95rem; color: var(--text-muted); margin-bottom: .75rem; }
.chart-wrap { height: 180px; }

.table-toolbar {
  display: flex; justify-content: space-between; align-items: center;
  margin-bottom: .75rem; gap: 1rem; flex-wrap: wrap;
}
.table-toolbar h2 { font-size: 1.05rem; font-weight: 600; }
.search-input {
  background: var(--bg-card2); border: 1px solid var(--border);
  border-radius: 8px; color: var(--text); padding: .5rem .85rem;
  font-size: .88rem; outline: none; width: 220px;
}
.search-input:focus { border-color: var(--primary); }

.table-card { overflow-x: auto; padding: 0; }
table { width: 100%; border-collapse: collapse; }
thead tr { border-bottom: 1px solid var(--border); }
th { padding: .85rem 1rem; text-align: left; font-size: .78rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em; }
td { padding: .8rem 1rem; border-bottom: 1px solid var(--border); font-size: .9rem; }
tbody tr:last-child td { border-bottom: none; }
tbody tr:hover { background: var(--bg-card2); }
.muted { color: var(--text-muted); }
.empty { text-align: center; color: var(--text-muted); padding: 2rem; }
.error-box {
  background: #7f1d1d33; border: 1px solid #ef444455;
  color: #fca5a5; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;
}

@media (max-width: 768px) { .kpi-grid { grid-template-columns: repeat(2,1fr); } }
@media (max-width: 480px) { .kpi-grid { grid-template-columns: 1fr; } }
</style>
