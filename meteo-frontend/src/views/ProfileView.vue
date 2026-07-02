<script setup>
import { ref, reactive } from 'vue'
import { useAuthStore }  from '@/stores/auth'
import api from '@/plugins/axios'

const auth = useAuthStore()

// ── Infos générales ───────────────────────────────────────────────────────────
const infoForm = reactive({ name: auth.user?.name || '', email: auth.user?.email || '' })
const infoMsg  = ref('')
const infoErr  = ref('')
const infoLoad = ref(false)

async function updateInfo() {
  infoMsg.value = ''; infoErr.value = ''; infoLoad.value = true
  try {
    const { data } = await api.put('/profile', infoForm)
    auth.user = data.user
    localStorage.setItem('user', JSON.stringify(data.user))
    infoMsg.value = data.message
  } catch (e) {
    infoErr.value = e.response?.data?.message
      || Object.values(e.response?.data?.errors ?? {})[0]?.[0]
      || 'Erreur'
  } finally { infoLoad.value = false }
}

// ── Mot de passe ──────────────────────────────────────────────────────────────
const pwdForm = reactive({ current_password: '', password: '', password_confirmation: '' })
const pwdMsg  = ref('')
const pwdErr  = ref('')
const pwdLoad = ref(false)

async function changePassword() {
  pwdMsg.value = ''; pwdErr.value = ''; pwdLoad.value = true
  try {
    const { data } = await api.put('/profile/password', pwdForm)
    pwdMsg.value = data.message
    pwdForm.current_password = ''
    pwdForm.password = ''
    pwdForm.password_confirmation = ''
  } catch (e) {
    pwdErr.value = e.response?.data?.message || 'Erreur'
  } finally { pwdLoad.value = false }
}
</script>

<template>
  <div class="profile container">
    <h1>Mon profil</h1>

    <div class="profile-grid">

      <!-- Infos générales -->
      <div class="card">
        <h2>Informations personnelles</h2>
        <div class="role-badge">
          <span class="badge" :class="auth.isGestionnaire ? 'badge-warning' : 'badge-success'">
            {{ auth.user?.role }}
          </span>
        </div>

        <div v-if="infoMsg" class="msg-success">✅ {{ infoMsg }}</div>
        <div v-if="infoErr" class="msg-error">❌ {{ infoErr }}</div>

        <form @submit.prevent="updateInfo">
          <div class="form-group">
            <label>Nom complet</label>
            <input v-model="infoForm.name" type="text" required />
          </div>
          <div class="form-group">
            <label>Email</label>
            <input v-model="infoForm.email" type="email" required />
          </div>
          <button class="btn btn-primary" type="submit" :disabled="infoLoad">
            {{ infoLoad ? 'Enregistrement…' : 'Enregistrer' }}
          </button>
        </form>
      </div>

      <!-- Mot de passe -->
      <div class="card">
        <h2>Changer le mot de passe</h2>

        <div v-if="pwdMsg" class="msg-success">✅ {{ pwdMsg }}</div>
        <div v-if="pwdErr" class="msg-error">❌ {{ pwdErr }}</div>

        <form @submit.prevent="changePassword">
          <div class="form-group">
            <label>Mot de passe actuel</label>
            <input v-model="pwdForm.current_password" type="password" required />
          </div>
          <div class="form-group">
            <label>Nouveau mot de passe</label>
            <input v-model="pwdForm.password" type="password" placeholder="Min. 8 caractères" required />
          </div>
          <div class="form-group">
            <label>Confirmer le nouveau mot de passe</label>
            <input v-model="pwdForm.password_confirmation" type="password" required />
          </div>
          <button class="btn btn-primary" type="submit" :disabled="pwdLoad">
            {{ pwdLoad ? 'Modification…' : 'Modifier' }}
          </button>
        </form>
      </div>

    </div>
  </div>
</template>

<style scoped>
.profile { padding: 1.5rem 1rem; }
.profile h1 { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.5rem; }
.profile-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
.card h2 { font-size: 1.05rem; font-weight: 600; margin-bottom: 1rem; }
.role-badge { margin-bottom: 1rem; }
.msg-success {
  background: #14532d33; border: 1px solid #22c55e55;
  color: #86efac; padding: .6rem .9rem; border-radius: 8px;
  margin-bottom: 1rem; font-size: .9rem;
}
.msg-error {
  background: #7f1d1d33; border: 1px solid #ef444455;
  color: #fca5a5; padding: .6rem .9rem; border-radius: 8px;
  margin-bottom: 1rem; font-size: .9rem;
}
@media (max-width: 768px) {
  .profile-grid { grid-template-columns: 1fr; }
}
</style>
