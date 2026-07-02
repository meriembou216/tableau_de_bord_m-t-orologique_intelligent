import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useFavoritesStore = defineStore('favorites', () => {
  const items = ref(JSON.parse(localStorage.getItem('favorites') || '[]'))

  function add(location) {
    if (items.value.some(f => f.lat === location.lat && f.lon === location.lon)) return
    items.value.push(location)
    save()
  }

  function remove(lat, lon) {
    items.value = items.value.filter(f => !(f.lat === lat && f.lon === lon))
    save()
  }

  function isFav(lat, lon) {
    return items.value.some(f => f.lat === lat && f.lon === lon)
  }

  function save() {
    localStorage.setItem('favorites', JSON.stringify(items.value))
  }

  return { items, add, remove, isFav }
})
