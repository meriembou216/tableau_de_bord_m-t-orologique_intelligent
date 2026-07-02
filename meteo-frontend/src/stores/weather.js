import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/plugins/axios'

export const useWeatherStore = defineStore('weather', () => {
  const current  = ref(null)
  const forecast = ref(null)
  const history  = ref(null)
  const location = ref({ lat: 36.8065, lon: 10.1815, name: 'Tunis' })
  const loading  = ref(false)
  const error    = ref(null)

  async function fetchCurrent(lat, lon) {
    loading.value = true
    error.value   = null
    try {
      const { data } = await api.get('/weather/current', { params: { lat, lon } })
      current.value  = data
    } catch (e) {
      error.value = e.response?.data?.message || 'Erreur météo actuelle'
    } finally {
      loading.value = false
    }
  }

  async function fetchForecast(lat, lon) {
    loading.value = true
    error.value   = null
    try {
      const { data } = await api.get('/weather/forecast', { params: { lat, lon } })
      forecast.value = data
    } catch (e) {
      error.value = e.response?.data?.message || 'Erreur prévisions'
    } finally {
      loading.value = false
    }
  }

  async function fetchHistory(lat, lon, start_date, end_date) {
    loading.value = true
    error.value   = null
    try {
      const { data } = await api.get('/weather/history', { params: { lat, lon, start_date, end_date } })
      history.value  = data
    } catch (e) {
      error.value = e.response?.data?.message || 'Erreur historique'
    } finally {
      loading.value = false
    }
  }

  function setLocation(lat, lon, name) {
    location.value = { lat, lon, name }
  }

  return { current, forecast, history, location, loading, error,
           fetchCurrent, fetchForecast, fetchHistory, setLocation }
})
