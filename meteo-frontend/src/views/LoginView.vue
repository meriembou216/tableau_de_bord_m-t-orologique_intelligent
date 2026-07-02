<script setup>
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

const auth     = useAuthStore()
const router   = useRouter()
const form     = ref({ email: '', password: '' })
const error    = ref('')
const loading  = ref(false)

async function submit() {
  error.value   = ''
  loading.value = true
  try {
    await auth.login(form.value)
    router.push('/dashboard')
  } catch (e) {
    error.value = e.response?.data?.message
      || Object.values(e.response?.data?.errors ?? {})[0]?.[0]
      || 'Identifiants incorrects'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="auth-page">
    <div class="auth-card card">
      <h2>⛅ Connexion</h2>
      <p class="subtitle">Bienvenue sur MétéoDash</p>

      <div v-if="error" class="error-msg">{{ error }}</div>

      <form @submit.prevent="submit">
        <div class="form-group">
          <label>Email</label>
          <input v-model="form.email" type="email" placeholder="admin@meteo.com" required />
        </div>
        <div class="form-group">
          <label>Mot de passe</label>
          <input v-model="form.password" type="password" placeholder="••••••••" required />
        </div>
        <button class="btn btn-primary w-full" type="submit" :disabled="loading">
          {{ loading ? 'Connexion…' : 'Se connecter' }}
        </button>
      </form>

      <p class="auth-link">
        Pas de compte ? <RouterLink to="/register">S'inscrire</RouterLink>
      </p>
    </div>
  </div>
</template>

<style scoped>
.auth-page {
  min-height: 100vh; display: flex;
  align-items: center; justify-content: center;
  background: radial-gradient(ellipse at top, #1e3a5f 0%, var(--bg) 70%);
  padding: 1rem;
}
.auth-card { width: 100%; max-width: 420px; }
.auth-card h2 { font-size: 1.6rem; margin-bottom: .25rem; }
.subtitle { color: var(--text-muted); margin-bottom: 1.5rem; }
.error-msg {
  background: #7f1d1d33; border: 1px solid #ef444455;
  color: #fca5a5; padding: .65rem 1rem;
  border-radius: 8px; margin-bottom: 1rem; font-size: .9rem;
}
.w-full { width: 100%; justify-content: center; }
.auth-link { text-align: center; margin-top: 1.25rem; color: var(--text-muted); font-size: .9rem; }
</style>
