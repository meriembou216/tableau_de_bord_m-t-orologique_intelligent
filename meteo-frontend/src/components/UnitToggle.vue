<script setup>
import { useSettingsStore } from '@/stores/settings'
const settings = useSettingsStore()
</script>

<template>
  <button
    class="unit-toggle"
    @click="settings.toggleUnit()"
    :title="`Basculer en ${settings.isFahrenheit ? '°C' : '°F'}`"
  >
    <span :class="{ active: !settings.isFahrenheit }">°C</span>
    <span class="sep">/</span>
    <span :class="{ active: settings.isFahrenheit }">°F</span>
  </button>
</template>

<style scoped>
.unit-toggle {
  background: var(--bg-card2);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: .3rem .75rem;
  color: var(--text-muted);
  font-size: .88rem;
  font-weight: 600;
  cursor: pointer;
  display: flex;
  gap: .2rem;
  align-items: center;
  transition: border-color .2s;
}
.unit-toggle:hover { border-color: var(--primary); }
.active { color: var(--primary); }
.sep { opacity: .4; }
</style>
