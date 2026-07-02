<script setup>
defineProps({
  type: { type: String, default: 'dashboard' }, // 'dashboard' | 'card' | 'table' | 'text'
  lines: { type: Number, default: 3 },
})
</script>

<template>
  <!-- Dashboard skeleton -->
  <div v-if="type === 'dashboard'" class="sk-dashboard">
    <div class="sk-weather-card card">
      <div class="sk-header">
        <div>
          <div class="sk-line w-24 mb-2"></div>
          <div class="sk-temp"></div>
          <div class="sk-line w-32 mt-2"></div>
        </div>
        <div class="sk-icon"></div>
      </div>
      <div class="sk-stats-grid">
        <div class="sk-stat" v-for="i in 4" :key="i"></div>
      </div>
    </div>

    <div class="sk-section-title sk-line w-48"></div>

    <div class="sk-forecast-grid">
      <div class="sk-fc-day card" v-for="i in 7" :key="i">
        <div class="sk-line w-16 mx-auto"></div>
        <div class="sk-fc-icon mx-auto"></div>
        <div class="sk-line w-20 mx-auto"></div>
      </div>
    </div>

    <div class="sk-section-title sk-line w-48"></div>

    <div class="sk-charts-grid">
      <div class="sk-chart card" v-for="i in 4" :key="i"></div>
    </div>
  </div>

  <!-- Card skeleton -->
  <div v-else-if="type === 'card'" class="card sk-card">
    <div class="sk-line w-48 mb-3"></div>
    <div class="sk-line w-full mb-2" v-for="i in lines" :key="i"></div>
  </div>

  <!-- Table skeleton -->
  <div v-else-if="type === 'table'" class="card sk-table-wrap">
    <div class="sk-table-row header">
      <div class="sk-line w-full"></div>
    </div>
    <div class="sk-table-row" v-for="i in lines" :key="i">
      <div class="sk-line w-8"></div>
      <div class="sk-line w-32"></div>
      <div class="sk-line w-48"></div>
      <div class="sk-line w-20"></div>
      <div class="sk-line w-16"></div>
    </div>
  </div>

  <!-- Text lines -->
  <div v-else class="sk-text">
    <div class="sk-line" :class="i % 3 === 0 ? 'w-48' : 'w-full'" v-for="i in lines" :key="i"></div>
  </div>
</template>

<style scoped>
/* Base animation */
.sk-line, .sk-temp, .sk-icon, .sk-fc-icon, .sk-stat, .sk-chart {
  background: linear-gradient(90deg, var(--bg-card2) 25%, var(--border) 50%, var(--bg-card2) 75%);
  background-size: 200% 100%;
  animation: shimmer 1.4s infinite;
  border-radius: 6px;
}
@keyframes shimmer {
  0%   { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}

/* Widths */
.sk-line { height: 14px; }
.w-8  { width: 32px; }
.w-16 { width: 64px; }
.w-20 { width: 80px; }
.w-24 { width: 96px; }
.w-32 { width: 128px; }
.w-48 { width: 192px; }
.w-full { width: 100%; }
.mb-2 { margin-bottom: .5rem; }
.mb-3 { margin-bottom: .75rem; }
.mt-2 { margin-top: .5rem; }
.mx-auto { margin-left: auto; margin-right: auto; display: block; }

/* Dashboard */
.sk-dashboard { display: flex; flex-direction: column; gap: 1rem; }
.sk-weather-card { padding: 1.5rem; }
.sk-header { display: flex; justify-content: space-between; margin-bottom: 1.5rem; }
.sk-temp { width: 140px; height: 56px; border-radius: 8px; }
.sk-icon { width: 64px; height: 64px; border-radius: 50%; }
.sk-stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: .75rem; }
.sk-stat { height: 80px; border-radius: 8px; }
.sk-section-title { height: 20px; margin: .5rem 0; }
.sk-forecast-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: .75rem; }
.sk-fc-day { padding: .75rem .5rem; display: flex; flex-direction: column; gap: .5rem; align-items: center; }
.sk-fc-icon { width: 32px; height: 32px; border-radius: 50%; }
.sk-charts-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
.sk-chart { height: 260px; border-radius: var(--radius); }

/* Table */
.sk-table-wrap { padding: 0; overflow: hidden; }
.sk-table-row  { display: flex; gap: 1.5rem; padding: .85rem 1rem; border-bottom: 1px solid var(--border); align-items: center; }
.sk-table-row.header { border-bottom: 2px solid var(--border); }

/* Card */
.sk-card { padding: 1.5rem; }

@media (max-width: 768px) {
  .sk-stats-grid    { grid-template-columns: repeat(2, 1fr); }
  .sk-forecast-grid { grid-template-columns: repeat(4, 1fr); }
  .sk-charts-grid   { grid-template-columns: 1fr; }
}
</style>
