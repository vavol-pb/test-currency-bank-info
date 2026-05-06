import { apiRequest } from '@/shared/api'
import type {
  NotificationSettings,
  NotificationSettingsPayload,
  SubscriptionPayload,
  SubscriptionsOverview,
  SubscriptionUpdatePayload,
} from './types'

export function fetchSubscriptionsOverview() {
  return apiRequest<SubscriptionsOverview>('/subscriptions')
}

export function createRateSubscription(payload: SubscriptionPayload) {
  return apiRequest<{ id: number }>('/subscriptions', {
    method: 'POST',
    body: payload,
  })
}

export function updateRateSubscription(id: number, payload: SubscriptionUpdatePayload) {
  return apiRequest<{ message: string }>(`/subscriptions/${id}`, {
    method: 'PATCH',
    body: payload,
  })
}

export function deleteRateSubscription(id: number) {
  return apiRequest<{ message: string }>(`/subscriptions/${id}`, {
    method: 'DELETE',
  })
}

export function updateNotificationSettings(payload: NotificationSettingsPayload) {
  return apiRequest<{ settings: NotificationSettings }>('/notification-settings', {
    method: 'PATCH',
    body: payload,
  })
}
