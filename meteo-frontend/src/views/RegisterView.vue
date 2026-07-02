<script setup>
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

const auth    = useAuthStore()
const router  = useRouter()
const form    = ref({ name: '', email: '', password: '', password_confirmation: '' })
const error   = ref('')
const loading = ref(false)

async function submit() {
  error.value   = ''
  loading.value = true
  try {
    await auth.register(form.value)
    router.push('/dashboard')
  } catch (e) {
    const errors = e.response?.data?.errors
    error.value  = errors
      ? Object.values(errors)[0]?.[0]
      : (e.response?.data?.message || 'Erreur lors de l\'inscription')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="auth-page">
    <div class="auth-card card">
      <h2>⛅ Inscription</h2>
      <p class="subtitle">Créez votre compte client</p>

      <div v-if="error" class="error-msg">{{ error }}</div>

      <form @submit.prevent="submit">
        <div class="form-group">
          <label>Nom complet</label>
          <input v-model="form.name" type="text" placeholder="Jean Dupont" required />
        </div>
        <div class="form-group">
          <label>Email</label>
          <input v-model="form.email" type="email" placeholder="jean@exemple.com" required />
        </div>
        <div class="form-group">
          <label>Mot de passe</label>
          <input v-model="form.password" type="password" placeholder="Min. 8 caractères" required />
        </div>
        <div class="form-group">
          <label>Confirmer le mot de passe</label>
          <input v-model="form.password_confirmation" type="password" placeholder="••••••••" required />
        </div>
        <button class="btn btn-primary w-full" type="submit" :disabled="loading">
          {{ loading ? 'Inscription…' : 'Créer mon compte' }}
        </button>
      </form>

      <p class="auth-link">
        Déjà un compte ? <RouterLink to="/login">Se connecter</RouterLink>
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
