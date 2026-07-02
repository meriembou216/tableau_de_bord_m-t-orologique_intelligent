<script setup>
import { ref } from 'vue'
import api from '@/plugins/axios'

const emit   = defineEmits(['select'])
const query  = ref('')
const results = ref([])
const loading = ref(false)

async function search() {
  if (query.value.trim().length < 2) return
  loading.value = true
  try {
    const { data } = await api.get('/locations/search', { params: { name: query.value } })
    results.value = data
  } catch {
    results.value = []
  } finally {
    loading.value = false
  }
}

function select(loc) {
  emit('select', { lat: loc.latitude, lon: loc.longitude, name: loc.name })
  query.value   = loc.name
  results.value = []
}
</script>

<template>
  <div class="location-search">
    <div class="search-row">
      <input
        v-model="query"
        type="text"
        placeholder="Rechercher une ville…"
        @keyup.enter="search"
      />
      <button class="btn btn-primary btn-sm" :disabled="loading" @click="search">
        {{ loading ? '…' : '🔍' }}
      </button>
    </div>

    <ul v-if="results.length" class="results">
      <li
        v-for="loc in results"
        :key="loc.id"
        @click="select(loc)"
      >
        <span class="loc-name">{{ loc.name }}</span>
        <span class="loc-country">{{ loc.country }}, {{ loc.admin1 }}</span>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.location-search { position: relative; }
.search-row { display: flex; gap: .5rem; }
.search-row input {
  flex: 1;
  background: var(--bg-card2);
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text);
  padding: .55rem .9rem;
  outline: none;
}
.search-row input:focus { border-color: var(--primary); }

.results {
  position: absolute;
  top: calc(100% + 4px);
  left: 0; right: 0;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 8px;
  list-style: none;
  z-index: 50;
  overflow: hidden;
}
.results li {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: .65rem 1rem;
  cursor: pointer;
  transition: background .15s;
}
.results li:hover { background: var(--bg-card2); }
.loc-name    { font-weight: 500; }
.loc-country { font-size: .8rem; color: var(--text-muted); }
</style>
