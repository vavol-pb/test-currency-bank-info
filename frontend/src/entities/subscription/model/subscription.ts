import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import {
  createRateSubscription,
  deleteRateSubscription,
  fetchSubscriptionsOverview,
  updateNotificationSettings,
  updateRateSubscription,
} from './api'
import type {
  NotificationSettings,
  NotificationSettingsPayload,
  RateChangeEvent,
  RateSubscription,
  SubscriptionPayload,
  SubscriptionUpdatePayload,
} from './types'

export const useSubscriptionStore = defineStore('subscription', () => {
  const settings = ref<NotificationSettings | null>(null)
  const subscriptions = ref<RateSubscription[]>([])
  const rateChangeEvents = ref<RateChangeEvent[]>([])
  const loading = ref(false)
  const saving = ref(false)
  const mutatingId = ref<number | null>(null)

  const hasSubscriptions = computed(() => subscriptions.value.length > 0)
  const activeSubscriptions = computed(() => subscriptions.value.filter((subscription) => Boolean(subscription.is_active)))

  async function loadOverview() {
    loading.value = true

    try {
      const overview = await fetchSubscriptionsOverview()
      settings.value = overview.settings
      subscriptions.value = overview.subscriptions
      rateChangeEvents.value = overview.rate_change_events
    } finally {
      loading.value = false
    }
  }

  async function createSubscription(payload: SubscriptionPayload) {
    saving.value = true

    try {
      await createRateSubscription(payload)
      await loadOverview()
    } finally {
      saving.value = false
    }
  }

  async function updateSubscription(id: number, payload: SubscriptionUpdatePayload) {
    mutatingId.value = id

    try {
      await updateRateSubscription(id, payload)
      await loadOverview()
    } finally {
      mutatingId.value = null
    }
  }

  async function removeSubscription(id: number) {
    mutatingId.value = id

    try {
      await deleteRateSubscription(id)
      subscriptions.value = subscriptions.value.filter((subscription) => subscription.id !== id)
    } finally {
      mutatingId.value = null
    }
  }

  async function saveSettings(payload: NotificationSettingsPayload) {
    saving.value = true

    try {
      const response = await updateNotificationSettings(payload)
      settings.value = response.settings
    } finally {
      saving.value = false
    }
  }

  return {
    activeSubscriptions,
    createSubscription,
    hasSubscriptions,
    loadOverview,
    loading,
    mutatingId,
    rateChangeEvents,
    removeSubscription,
    saveSettings,
    saving,
    settings,
    subscriptions,
    updateSubscription,
  }
})
