<script setup>
import { useAuthStore }      from '@/stores/auth'
import { useFavoritesStore } from '@/stores/favorites'
import { useWeatherStore }   from '@/stores/weather'
import { useSettingsStore }  from '@/stores/settings'
import { useRouter }         from 'vue-router'
import { ref, computed }     from 'vue'
import UnitToggle        from '@/components/UnitToggle.vue'
import NotificationBell  from '@/components/NotificationBell.vue'

const auth     = useAuthStore()
const favs     = useFavoritesStore()
const weather  = useWeatherStore()
const settings = useSettingsStore()
const router   = useRouter()
const showFavs = ref(false)

const currentTemp = computed(() => {
  const t = weather.current?.current?.temperature_2m
  if (t == null) return null
  return `${settings.convert(t)}${settings.label()}`
})

async function logout() {
  await auth.logout()
  router.push('/login')
}

function goFav(f) {
  weather.setLocation(f.lat, f.lon, f.name)
  showFavs.value = false
  router.push('/dashboard')
}
</script>

<template>
  <nav class="navbar">
    <div class="container navbar-inner">

      <RouterLink to="/dashboard" class="brand">⛅ MétéoDash</RouterLink>

      <div class="nav-links">
        <RouterLink to="/dashboard" class="nav-link">Dashboard</RouterLink>
        <RouterLink to="/history"   class="nav-link">Historique</RouterLink>
        <RouterLink v-if="auth.isGestionnaire" to="/admin" class="nav-link admin-link">Admin</RouterLink>
      </div>

      <!-- Widget température -->
      <div class="temp-widget" v-if="currentTemp">
        <span class="temp-city">📌 {{ weather.location.name }}</span>
        <span class="temp-val">{{ currentTemp }}</span>
      </div>

      <div class="nav-right">
        <UnitToggle />
        <NotificationBell />

        <!-- Favoris -->
        <div class="fav-wrap" v-if="favs.items.length">
          <button class="btn btn-ghost btn-sm" @click="showFavs = !showFavs">⭐ {{ favs.items.length }}</button>
          <div v-if="showFavs" class="fav-dropdown">
            <div class="fav-item" v-for="f in favs.items" :key="f.lat+f.lon" @click="goFav(f)">
              <span>📌 {{ f.name }}</span>
              <button @click.stop="favs.remove(f.lat, f.lon)">✕</button>
            </div>
          </div>
        </div>

        <RouterLink to="/profile" class="btn btn-ghost btn-sm nav-user">
          👤 <span class="user-name">{{ auth.user?.name }}</span>
        </RouterLink>

        <span class="badge" :class="auth.isGestionnaire ? 'badge-warning' : 'badge-success'">
          {{ auth.user?.role }}
        </span>

        <button class="btn btn-ghost btn-sm" @click="logout">Déco.</button>
      </div>

    </div>
  </nav>
</template>

<style scoped>
.navbar {
  position: fixed; top: 0; left: 0; right: 0;
  height: 64px; background: var(--bg-card);
  border-bottom: 1px solid var(--border); z-index: 100;
}
.navbar-inner { display: flex; align-items: center; gap: .75rem; height: 100%; }
.brand { font-size: 1.2rem; font-weight: 700; color: var(--primary); text-decoration: none; flex-shrink: 0; }

.nav-links { display: flex; gap: .5rem; }
.nav-link {
  color: var(--text-muted); font-size: .88rem; padding: .3rem .55rem;
  border-radius: 6px; transition: color .2s, background .2s; text-decoration: none;
}
.nav-link:hover, .nav-link.router-link-active { color: var(--text); background: var(--bg-card2); }
.admin-link.router-link-active { color: var(--warning); }

/* Widget météo */
.temp-widget {
  display: flex; flex-direction: column; align-items: center;
  background: var(--bg-card2); border: 1px solid var(--border);
  border-radius: 8px; padding: .2rem .75rem; margin: 0 auto;
  line-height: 1.2;
}
.temp-city { font-size: .7rem; color: var(--text-muted); }
.temp-val  { font-size: .95rem; font-weight: 700; color: var(--primary); }

.nav-right { display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
.nav-user  { display: flex; align-items: center; gap: .3rem; text-decoration: none; }
.user-name { max-width: 80px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* Favoris */
.fav-wrap { position: relative; }
.fav-dropdown {
  position: absolute; top: calc(100% + 8px); right: 0;
  background: var(--bg-card); border: 1px solid var(--border);
  border-radius: 10px; min-width: 200px; z-index: 200;
  box-shadow: 0 8px 24px #00000044; overflow: hidden;
}
.fav-item {
  display: flex; justify-content: space-between; align-items: center;
  padding: .6rem 1rem; cursor: pointer; font-size: .88rem; transition: background .15s;
}
.fav-item:hover { background: var(--bg-card2); }
.fav-item button { background: none; border: none; color: var(--text-muted); cursor: pointer; }
.fav-item button:hover { color: var(--danger); }

@media (max-width: 900px) {
  .temp-widget { display: none; }
}
@media (max-width: 640px) {
  .nav-links { display: none; }
  .badge, .user-name { display: none; }
}
</style>
