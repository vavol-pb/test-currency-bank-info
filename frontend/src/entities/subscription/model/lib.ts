import { h } from 'vue'
import { NSpace, NTag } from 'naive-ui'
import type { SubscriptionEventType } from './types'

export const subscriptionEventTypeOptions = [
  { label: 'Currency rate change', value: 'currency_rate_change' },
  { label: 'Bank rate change', value: 'bank_rate_change' },
]

export const subscriptionRateKindOptions = [
  { label: 'Buy', value: 'buy' },
  { label: 'Sell', value: 'sell' },
  { label: 'Official', value: 'official' },
]

export function subscriptionEventTypeLabel(value: SubscriptionEventType) {
  return subscriptionEventTypeOptions.find((option) => option.value === value)?.label ?? value
}

export function renderSubscriptionTokens(tokens: string[], emptyLabel: string) {
  if (tokens.length === 0) {
    return h(NTag, { size: 'small', type: 'default' }, { default: () => emptyLabel })
  }

  return h(
    NSpace,
    { size: 6 },
    {
      default: () => tokens.map((token) => h(NTag, { size: 'small' }, { default: () => token.toUpperCase() })),
    },
  )
}

export function renderDeliveryStatus(status: string | null) {
  if (!status) {
    return '-'
  }

  const type = status === 'sent' ? 'success' : status === 'failed' ? 'error' : 'warning'

  return h(NTag, { size: 'small', type }, { default: () => status })
}

export function toBoolean(value: boolean | number) {
  return value === true || value === 1
}
