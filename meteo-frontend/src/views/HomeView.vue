<script setup>
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

const auth   = useAuthStore()
const router = useRouter()

if (auth.isAuthenticated) router.replace('/dashboard')
</script>

<template>
  <div class="home">
    <div class="hero">
      <h1>⛅ Tableau de bord<br><span>Météorologique Intelligent</span></h1>
      <p>Consultez la météo en temps réel, les prévisions 7 jours et l'historique climatique pour n'importe quelle ville.</p>
      <div class="hero-actions">
        <RouterLink to="/login"    class="btn btn-primary">Se connecter</RouterLink>
        <RouterLink to="/register" class="btn btn-ghost">Créer un compte</RouterLink>
      </div>
    </div>

    <div class="features container">
      <div class="card feature">
        <span>🌡️</span>
        <h3>Temps réel</h3>
        <p>Température, humidité, vent et précipitations en direct.</p>
      </div>
      <div class="card feature">
        <span>📅</span>
        <h3>Prévisions 7 jours</h3>
        <p>Graphiques interactifs et comparaison historique.</p>
      </div>
      <div class="card feature">
        <span>🔔</span>
        <h3>Alertes météo</h3>
        <p>Notifications automatiques : chaleur, pluie, vent fort.</p>
      </div>
    </div>
  </div>
</template>

<style scoped>
.home { min-height: 100vh; display: flex; flex-direction: column; }
.hero {
  display: flex; flex-direction: column; align-items: center;
  justify-content: center; text-align: center;
  padding: 6rem 1rem 3rem;
  background: radial-gradient(ellipse at top, #1e3a5f 0%, var(--bg) 70%);
}
.hero h1 { font-size: 3rem; font-weight: 800; line-height: 1.15; margin-bottom: 1rem; }
.hero h1 span { color: var(--primary); }
.hero p { color: var(--text-muted); max-width: 500px; font-size: 1.1rem; margin-bottom: 2rem; }
.hero-actions { display: flex; gap: 1rem; flex-wrap: wrap; justify-content: center; }

.features {
  display: grid; grid-template-columns: repeat(3,1fr); gap: 1.25rem;
  padding: 2rem 1rem 4rem;
}
.feature { text-align: center; }
.feature span { font-size: 2.5rem; }
.feature h3 { margin: .75rem 0 .4rem; font-size: 1.1rem; }
.feature p { color: var(--text-muted); font-size: .9rem; }

@media (max-width: 768px) {
  .hero h1 { font-size: 2rem; }
  .features { grid-template-columns: 1fr; }
}
</style>
