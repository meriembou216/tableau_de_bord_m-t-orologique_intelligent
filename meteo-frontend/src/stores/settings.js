import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useSettingsStore = defineStore('settings', () => {
  const unit = ref(localStorage.getItem('unit') || 'C') // 'C' | 'F'

  const isFahrenheit = computed(() => unit.value === 'F')

  function toggleUnit() {
    unit.value = unit.value === 'C' ? 'F' : 'C'
    localStorage.setItem('unit', unit.value)
  }

  function convert(celsius) {
    if (celsius == null || celsius === '') return celsius
    if (unit.value === 'F') return +(celsius * 9 / 5 + 32).toFixed(1)
    return celsius
  }

  function label() {
    return unit.value === 'F' ? '°F' : '°C'
  }

  return { unit, isFahrenheit, toggleUnit, convert, label }
})
