<script setup>
import { useAuthStore } from '@/stores/auth'
const auth = useAuthStore()
</script>

<template>
  <div class="notfound">
    <div class="content">
      <span class="emoji">⛅</span>
      <h1>404</h1>
      <p>Cette page n'existe pas ou a été déplacée.</p>
      <div class="actions">
        <RouterLink
          :to="auth.isAuthenticated ? '/dashboard' : '/'"
          class="btn btn-primary"
        >
          {{ auth.isAuthenticated ? 'Retour au Dashboard' : 'Retour à l\'accueil' }}
        </RouterLink>
      </div>
    </div>
  </div>
</template>

<style scoped>
.notfound {
  min-height: 100vh;
  display: flex; align-items: center; justify-content: center;
  background: radial-gradient(ellipse at top, #1e3a5f 0%, var(--bg) 70%);
}
.content { text-align: center; }
.emoji { font-size: 5rem; display: block; margin-bottom: .5rem; }
h1 { font-size: 6rem; font-weight: 900; color: var(--primary); line-height: 1; }
p  { color: var(--text-muted); font-size: 1.1rem; margin: 1rem 0 2rem; }
</style>
