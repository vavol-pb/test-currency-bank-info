import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { apiRequest } from '@/shared/api'

export interface AuthUser {
  id: number
  name: string
  email: string
}

interface AuthResponse {
  user: AuthUser
}

interface RegisterPayload {
  name: string
  email: string
  password: string
  password_confirmation: string
}

interface LoginPayload {
  email: string
  password: string
}

interface ProfilePayload {
  name?: string
  email?: string
  password?: string
  password_confirmation?: string
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthUser | null>(null)
  const initialized = ref(false)
  const loading = ref(false)

  const isAuthenticated = computed(() => user.value !== null)
  const initials = computed(() => {
    if (user.value === null) {
      return 'OZ'
    }

    return user.value.name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase())
      .join('')
  })

  async function initialize() {
    if (initialized.value) {
      return
    }

    await fetchUser()
    initialized.value = true
  }

  async function fetchUser() {
    try {
      const response = await apiRequest<AuthResponse>('/me')
      user.value = response.user
    } catch (error) {
      if (!(error instanceof Error) || !('status' in error) || error.status !== 401) {
        user.value = null

        return
      }

      try {
        const response = await apiRequest<AuthResponse>('/refresh', { method: 'POST' })
        user.value = response.user
      } catch {
        user.value = null
      }
    }
  }

  async function login(payload: LoginPayload) {
    loading.value = true

    try {
      const response = await apiRequest<AuthResponse>('/login', {
        method: 'POST',
        body: payload,
      })
      user.value = response.user
      initialized.value = true
    } finally {
      loading.value = false
    }
  }

  async function register(payload: RegisterPayload) {
    loading.value = true

    try {
      const response = await apiRequest<AuthResponse>('/register', {
        method: 'POST',
        body: payload,
      })
      user.value = response.user
      initialized.value = true
    } finally {
      loading.value = false
    }
  }

  async function updateProfile(payload: ProfilePayload) {
    loading.value = true

    try {
      const response = await apiRequest<AuthResponse>('/profile', {
        method: 'PATCH',
        body: payload,
      })
      user.value = response.user
      initialized.value = true
    } finally {
      loading.value = false
    }
  }

  async function logout() {
    loading.value = true

    try {
      await apiRequest<{ message: string }>('/logout', { method: 'POST' })
    } catch {
      // Local session cleanup should still happen if the cookie is already gone.
    } finally {
      user.value = null
      initialized.value = true
      loading.value = false
    }
  }

  return {
    fetchUser,
    initialize,
    initialized,
    initials,
    isAuthenticated,
    loading,
    login,
    logout,
    register,
    updateProfile,
    user,
  }
})
