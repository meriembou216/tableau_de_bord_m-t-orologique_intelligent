<script setup>
import NavBar from '@/components/NavBar.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <div id="app">
    <NavBar v-if="auth.isAuthenticated" />
    <main :class="auth.isAuthenticated ? 'with-nav' : ''">
      <RouterView />
    </main>
  </div>
</template>

<style>
.with-nav { padding-top: 64px; }
</style>
