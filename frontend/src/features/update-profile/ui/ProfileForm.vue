<template>
  <n-form label-placement="top" class="profile-form">
    <n-form-item label="Name" :feedback="fieldError('name')" :validation-status="fieldStatus('name')">
      <n-input v-model:value="draft.name" placeholder="Your name" />
    </n-form-item>
    <n-form-item label="Email" :feedback="fieldError('email')" :validation-status="fieldStatus('email')">
      <n-input v-model:value="draft.email" placeholder="you@example.com" />
    </n-form-item>
    <n-form-item label="New password" :feedback="fieldError('password')" :validation-status="fieldStatus('password')">
      <n-input
        v-model:value="draft.password"
        type="password"
        show-password-on="click"
        placeholder="Leave blank to keep current"
      />
    </n-form-item>
    <n-form-item
      label="Confirm password"
      :feedback="fieldError('password_confirmation')"
      :validation-status="fieldStatus('password_confirmation')"
    >
      <n-input
        v-model:value="draft.password_confirmation"
        type="password"
        show-password-on="click"
        placeholder="Repeat new password"
      />
    </n-form-item>
    <n-form-item label=" ">
      <n-button type="primary" :loading="loading" @click="submit">Save profile</n-button>
    </n-form-item>
  </n-form>
</template>

<script setup lang="ts">
import { reactive, watch } from 'vue'
import { NButton, NForm, NFormItem, NInput } from 'naive-ui'
import type { AuthUser } from '@/entities/session'

const props = defineProps<{
  user: AuthUser | null
  loading: boolean
  errors: Record<string, string[]>
}>()

const emit = defineEmits<{
  save: [
    payload: {
      name: string
      email: string
      password?: string
      password_confirmation?: string
    },
  ]
}>()

const draft = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

watch(
  () => props.user,
  (user) => {
    if (!user) {
      return
    }

    draft.name = user.name
    draft.email = user.email
  },
  { immediate: true },
)

function submit() {
  emit('save', {
    name: draft.name,
    email: draft.email,
    ...(draft.password
      ? {
          password: draft.password,
          password_confirmation: draft.password_confirmation,
        }
      : {}),
  })
}

function clearPassword() {
  draft.password = ''
  draft.password_confirmation = ''
}

function fieldError(field: string) {
  return props.errors[field]?.[0] ?? ''
}

function fieldStatus(field: string) {
  return props.errors[field]?.length ? 'error' : undefined
}

defineExpose({
  clearPassword,
})
</script>
