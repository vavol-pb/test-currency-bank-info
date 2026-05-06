<template>
  <n-spin :show="loading && !settings">
    <n-form label-placement="top" class="subscription-form">
      <n-form-item label="Email notifications">
        <n-switch v-model:value="draft.email_notifications_enabled" />
      </n-form-item>
      <n-form-item label="Significant changes">
        <n-switch v-model:value="draft.significant_changes_enabled" />
      </n-form-item>
      <n-form-item label="Threshold percent">
        <n-input-number
          v-model:value="draft.threshold_percent"
          :min="0.1"
          :max="100"
          :step="0.1"
          class="subscription-number-input"
        />
      </n-form-item>
      <n-form-item label=" ">
        <n-button type="primary" :loading="saving" @click="submit">Save notifications</n-button>
      </n-form-item>
    </n-form>
  </n-spin>
</template>

<script setup lang="ts">
import { reactive, watch } from 'vue'
import { NButton, NForm, NFormItem, NInputNumber, NSpin, NSwitch } from 'naive-ui'
import type { NotificationSettings, NotificationSettingsPayload } from '@/entities/subscription'
import { toBoolean } from '@/entities/subscription'

const props = defineProps<{
  settings: NotificationSettings | null
  loading: boolean
  saving: boolean
}>()

const emit = defineEmits<{
  save: [payload: NotificationSettingsPayload]
}>()

const draft = reactive({
  email_notifications_enabled: true,
  significant_changes_enabled: true,
  threshold_percent: 5,
})

watch(
  () => props.settings,
  (settings) => {
    if (!settings) {
      return
    }

    draft.email_notifications_enabled = toBoolean(settings.email_notifications_enabled)
    draft.significant_changes_enabled = toBoolean(settings.significant_changes_enabled)
    draft.threshold_percent = Number(settings.threshold_percent)
  },
  { immediate: true },
)

function submit() {
  emit('save', {
    email_notifications_enabled: draft.email_notifications_enabled,
    significant_changes_enabled: draft.significant_changes_enabled,
    threshold_percent: draft.threshold_percent,
  })
}
</script>
