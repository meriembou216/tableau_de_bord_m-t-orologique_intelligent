import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/plugins/axios'

export const useAuthStore = defineStore('auth', () => {
  function safeParse(key) {
    try { return JSON.parse(localStorage.getItem(key) || 'null') } catch { return null }
  }

  const user  = ref(safeParse('user'))
  const token = ref(localStorage.getItem('token') || null)

  const isAuthenticated = computed(() => !!token.value)
  const isGestionnaire  = computed(() => user.value?.role === 'gestionnaire')
  const isClient        = computed(() => user.value?.role === 'client')

  async function login(credentials) {
    const { data } = await api.post('/auth/login', credentials)
    _persist(data)
  }

  async function register(payload) {
    const { data } = await api.post('/auth/register', payload)
    _persist(data)
  }

  async function logout() {
    try { await api.post('/auth/logout') } catch {}
    _clear()
  }

  async function fetchMe() {
    const { data } = await api.get('/auth/me')
    user.value = data
    localStorage.setItem('user', JSON.stringify(data))
  }

  function _persist({ user: u, token: t }) {
    user.value  = u
    token.value = t
    localStorage.setItem('user',  JSON.stringify(u))
    localStorage.setItem('token', t)
  }

  function _clear() {
    user.value  = null
    token.value = null
    localStorage.removeItem('user')
    localStorage.removeItem('token')
  }

  return { user, token, isAuthenticated, isGestionnaire, isClient, login, register, logout, fetchMe }
})
