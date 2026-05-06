<template>
  <section class="page-grid profile-settings-page">
    <n-alert v-if="feedback.message" :type="feedback.type" closable @close="feedback.message = ''">
      {{ feedback.message }}
    </n-alert>

    <n-card title="Profile" :bordered="false" class="panel">
      <ProfileForm
        ref="profileForm"
        :user="auth.user"
        :loading="auth.loading"
        :errors="validationErrors"
        @save="saveProfile"
      />
    </n-card>

    <n-card title="Notification settings" :bordered="false" class="panel">
      <NotificationSettingsForm
        :settings="subscription.settings"
        :loading="subscription.loading"
        :saving="subscription.saving"
        @save="saveNotificationSettings"
      />
    </n-card>
  </section>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { NAlert, NCard } from 'naive-ui'
import { useAuthStore } from '@/entities/session'
import { useSubscriptionStore } from '@/entities/subscription'
import type { NotificationSettingsPayload } from '@/entities/subscription'
import { NotificationSettingsForm } from '@/features/update-notification-settings'
import { ProfileForm } from '@/features/update-profile'
import { ApiError } from '@/shared/api'

const auth = useAuthStore()
const subscription = useSubscriptionStore()
const profileForm = ref<InstanceType<typeof ProfileForm> | null>(null)

const feedback = reactive({
  message: '',
  type: 'success' as 'success' | 'error',
})
const validationErrors = reactive<Record<string, string[]>>({})

onMounted(() => {
  subscription.loadOverview().catch(showError)
})

async function saveProfile(payload: {
  name: string
  email: string
  password?: string
  password_confirmation?: string
}) {
  clearValidationErrors()

  try {
    await auth.updateProfile(payload)
    profileForm.value?.clearPassword()
    showSuccess('Profile saved.')
  } catch (error) {
    applyError(error)
  }
}

async function saveNotificationSettings(payload: NotificationSettingsPayload) {
  try {
    await subscription.saveSettings(payload)
    showSuccess('Notification settings saved.')
  } catch (error) {
    applyError(error)
  }
}

function applyError(error: unknown) {
  if (error instanceof ApiError && error.errors) {
    Object.assign(validationErrors, error.errors)
  }

  showError(error)
}

function clearValidationErrors() {
  for (const field of Object.keys(validationErrors)) {
    delete validationErrors[field]
  }
}

function showSuccess(message: string) {
  feedback.type = 'success'
  feedback.message = message
}

function showError(error: unknown) {
  feedback.type = 'error'
  feedback.message = error instanceof ApiError || error instanceof Error ? error.message : 'Request failed.'
}
</script>
