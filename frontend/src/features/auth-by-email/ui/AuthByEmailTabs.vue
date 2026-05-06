<template>
  <n-tabs v-model:value="currentMode" animated size="large">
    <n-tab-pane name="login" tab="Sign in">
      <n-form :model="loginForm" label-placement="top" @submit.prevent="emit('login', loginForm)">
        <n-form-item label="Email">
          <n-input v-model:value="loginForm.email" type="text" placeholder="you@company.com" autocomplete="email" />
        </n-form-item>
        <n-form-item label="Password">
          <n-input
            v-model:value="loginForm.password"
            type="password"
            placeholder="Enter your password"
            autocomplete="current-password"
            show-password-on="click"
          />
        </n-form-item>
        <n-button attr-type="submit" type="primary" block :loading="loading">Sign in</n-button>
      </n-form>
    </n-tab-pane>

    <n-tab-pane name="register" tab="Sign up">
      <n-form :model="registerForm" label-placement="top" @submit.prevent="emit('register', registerForm)">
        <n-form-item label="Name">
          <n-input v-model:value="registerForm.name" placeholder="Alex Morgan" autocomplete="name" />
        </n-form-item>
        <n-form-item label="Email">
          <n-input v-model:value="registerForm.email" type="text" placeholder="you@company.com" autocomplete="email" />
        </n-form-item>
        <n-form-item label="Password">
          <n-input
            v-model:value="registerForm.password"
            type="password"
            placeholder="At least 8 characters"
            autocomplete="new-password"
            show-password-on="click"
          />
        </n-form-item>
        <n-form-item label="Confirm password">
          <n-input
            v-model:value="registerForm.password_confirmation"
            type="password"
            placeholder="Repeat your password"
            autocomplete="new-password"
            show-password-on="click"
          />
        </n-form-item>
        <n-button attr-type="submit" type="primary" block :loading="loading">Create account</n-button>
      </n-form>
    </n-tab-pane>
  </n-tabs>
</template>

<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import { NButton, NForm, NFormItem, NInput, NTabPane, NTabs } from 'naive-ui'

export type AuthMode = 'login' | 'register'

const props = defineProps<{
  mode: AuthMode
  loading: boolean
}>()

const emit = defineEmits<{
  login: [payload: { email: string; password: string }]
  register: [payload: { name: string; email: string; password: string; password_confirmation: string }]
}>()

const currentMode = ref<AuthMode>(props.mode)
const loginForm = reactive({
  email: '',
  password: '',
})
const registerForm = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})

watch(
  () => props.mode,
  (mode) => {
    currentMode.value = mode
  },
)
</script>
