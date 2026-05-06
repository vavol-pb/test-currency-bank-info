<template>
  <main class="auth-page">
    <section class="auth-panel">
      <div class="auth-brand">
        <div class="brand-mark">O</div>
        <div>
          <strong>Ozzylogik</strong>
          <span>Workspace</span>
        </div>
      </div>

      <AuthByEmailTabs :mode="mode" :loading="auth.loading" @login="submitLogin" @register="submitRegister" />
    </section>
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMessage } from 'naive-ui'
import { useAuthStore } from '@/entities/session'
import { AuthByEmailTabs } from '@/features/auth-by-email'
import { ApiError } from '@/shared/api'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const message = useMessage()

const mode = computed(() => (route.name === 'register' ? 'register' : 'login'))

async function submitLogin(payload: { email: string; password: string }) {
  try {
    await auth.login(payload)
    message.success('You are signed in')
    await router.push(getRedirectPath())
  } catch (error) {
    message.error(getErrorMessage(error))
  }
}

async function submitRegister(payload: { name: string; email: string; password: string; password_confirmation: string }) {
  try {
    await auth.register(payload)
    message.success('Account created')
    await router.push(getRedirectPath())
  } catch (error) {
    message.error(getErrorMessage(error))
  }
}

function getRedirectPath() {
  const redirect = route.query.redirect
  return typeof redirect === 'string' ? redirect : '/'
}

function getErrorMessage(error: unknown) {
  if (error instanceof ApiError) {
    const firstFieldError = Object.values(error.errors ?? {})[0]?.[0]
    return firstFieldError ?? error.message
  }

  return 'Check your details and try again'
}
</script>
