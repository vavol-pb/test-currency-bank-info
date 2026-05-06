export type SubscriptionEventType = 'currency_rate_change' | 'bank_rate_change'

export type SubscriptionRateKind = 'buy' | 'sell' | 'official'

export interface RateSubscription {
  id: number
  event_type: SubscriptionEventType
  banks: string[]
  currencies: string[]
  rate_kind: SubscriptionRateKind | null
  is_active: boolean | number
  email_notifications_enabled: boolean | number
  created_at: string | null
}

export interface NotificationSettings {
  id?: number
  user_id: number
  email_notifications_enabled: boolean | number
  significant_changes_enabled: boolean | number
  threshold_percent: string | number
  created_at?: string | null
  updated_at?: string | null
}

export interface RateChangeEvent {
  id: number
  source_id: number
  bank_id: number | null
  currency_id: number
  rate_kind: SubscriptionRateKind
  direction: 'up' | 'down' | string
  previous_rate: string | number | null
  current_rate: string | number | null
  change_percent: string | number
  threshold_percent: string | number
  detected_at: string
  currency_code: string
  source_code: string
  bank_slug: string | null
  bank_name: string | null
  delivery_id: number | null
  channel: string | null
  delivery_status: string | null
  sent_at: string | null
}

export interface SubscriptionsOverview {
  settings: NotificationSettings
  subscriptions: RateSubscription[]
  rate_change_events: RateChangeEvent[]
}

export interface SubscriptionPayload {
  event_type: SubscriptionEventType
  banks?: string[]
  currencies?: string[]
  rate_kind?: SubscriptionRateKind | null
  is_active?: boolean
  email_notifications_enabled?: boolean
}

export type SubscriptionUpdatePayload = Partial<SubscriptionPayload>

export interface NotificationSettingsPayload {
  email_notifications_enabled?: boolean
  significant_changes_enabled?: boolean
  threshold_percent?: number
}
