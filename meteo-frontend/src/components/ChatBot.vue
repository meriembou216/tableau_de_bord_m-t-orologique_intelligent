<script setup>
import { ref, nextTick } from 'vue'
import api from '@/plugins/axios'
import { useWeatherStore } from '@/stores/weather'

const store   = useWeatherStore()
const open    = ref(false)
const loading = ref(false)
const input   = ref('')
const messagesEl = ref(null)

const messages = ref([
  { from: 'bot', text: '👋 Bonjour ! Je suis votre assistant météo. Posez-moi une question sur la température, le vent, la pluie ou les prévisions !' },
])

async function send() {
  const q = input.value.trim()
  if (!q || loading.value) return

  messages.value.push({ from: 'user', text: q })
  input.value  = ''
  loading.value = true
  await scrollDown()

  try {
    const { data } = await api.post('/chatbot', {
      question: q,
      lat: store.location.lat,
      lon: store.location.lon,
    })
    messages.value.push({ from: 'bot', text: data.response })
  } catch {
    messages.value.push({ from: 'bot', text: '❌ Erreur de connexion. Réessayez.' })
  } finally {
    loading.value = false
    await scrollDown()
  }
}

async function scrollDown() {
  await nextTick()
  if (messagesEl.value) {
    messagesEl.value.scrollTop = messagesEl.value.scrollHeight
  }
}
</script>

<template>
  <div class="chatbot">
    <!-- Bulle toggle -->
    <button class="cb-toggle" @click="open = !open" :title="open ? 'Fermer' : 'Assistant météo'">
      {{ open ? '✕' : '🤖' }}
    </button>

    <!-- Fenêtre chat -->
    <Transition name="cb">
      <div v-if="open" class="cb-window">
        <div class="cb-header">
          <span>🌤️ Assistant Météo</span>
          <button @click="open = false">✕</button>
        </div>

        <div class="cb-messages" ref="messagesEl">
          <div
            v-for="(m, i) in messages"
            :key="i"
            class="cb-msg"
            :class="m.from"
          >
            <span v-if="m.from === 'bot'" class="cb-avatar">🤖</span>
            <p class="cb-bubble" v-html="m.text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>').replace(/\n/g, '<br>')"></p>
          </div>

          <div v-if="loading" class="cb-msg bot">
            <span class="cb-avatar">🤖</span>
            <p class="cb-bubble typing">
              <span></span><span></span><span></span>
            </p>
          </div>
        </div>

        <div class="cb-input">
          <input
            v-model="input"
            placeholder="Ex : Quelle est la température ?"
            @keyup.enter="send"
          />
          <button class="btn btn-primary btn-sm" :disabled="loading" @click="send">
            ➤
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.chatbot {
  position: fixed;
  bottom: 1.5rem;
  right: 1.5rem;
  z-index: 200;
}

.cb-toggle {
  width: 52px; height: 52px;
  border-radius: 50%;
  background: var(--primary);
  color: #fff;
  border: none;
  font-size: 1.4rem;
  cursor: pointer;
  box-shadow: 0 4px 20px #3b82f644;
  transition: transform .2s, background .2s;
}
.cb-toggle:hover { transform: scale(1.1); background: var(--primary-d); }

.cb-window {
  position: absolute;
  bottom: 64px; right: 0;
  width: 340px;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 16px;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  box-shadow: 0 8px 32px #00000055;
}

.cb-header {
  display: flex; justify-content: space-between; align-items: center;
  padding: .85rem 1rem;
  background: var(--primary);
  color: #fff; font-weight: 600;
}
.cb-header button { background: none; border: none; color: #fff; cursor: pointer; font-size: 1rem; }

.cb-messages {
  flex: 1;
  overflow-y: auto;
  padding: 1rem;
  display: flex;
  flex-direction: column;
  gap: .75rem;
  max-height: 340px;
  min-height: 200px;
}

.cb-msg { display: flex; align-items: flex-end; gap: .5rem; }
.cb-msg.user { flex-direction: row-reverse; }

.cb-avatar { font-size: 1.2rem; flex-shrink: 0; }

.cb-bubble {
  max-width: 80%;
  padding: .55rem .9rem;
  border-radius: 12px;
  font-size: .88rem;
  line-height: 1.5;
}
.bot  .cb-bubble { background: var(--bg-card2); border-bottom-left-radius: 4px; }
.user .cb-bubble { background: var(--primary); color: #fff; border-bottom-right-radius: 4px; }

/* Typing dots */
.typing { display: flex; gap: 4px; align-items: center; padding: .6rem .9rem; }
.typing span {
  width: 7px; height: 7px; border-radius: 50%;
  background: var(--text-muted);
  animation: bounce .9s infinite;
}
.typing span:nth-child(2) { animation-delay: .15s; }
.typing span:nth-child(3) { animation-delay: .3s; }
@keyframes bounce {
  0%, 60%, 100% { transform: translateY(0); }
  30%            { transform: translateY(-6px); }
}

.cb-input {
  display: flex; gap: .5rem;
  padding: .75rem;
  border-top: 1px solid var(--border);
}
.cb-input input {
  flex: 1;
  background: var(--bg-card2);
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text);
  padding: .5rem .75rem;
  font-size: .88rem;
  outline: none;
}
.cb-input input:focus { border-color: var(--primary); }

/* Transition */
.cb-enter-active, .cb-leave-active { transition: opacity .2s, transform .2s; }
.cb-enter-from, .cb-leave-to { opacity: 0; transform: translateY(12px) scale(.97); }

@media (max-width: 400px) {
  .cb-window { width: calc(100vw - 2rem); right: 0; }
}
</style>
