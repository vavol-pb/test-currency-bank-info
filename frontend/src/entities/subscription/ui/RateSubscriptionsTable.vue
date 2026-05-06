<template>
  <n-data-table
    :columns="columns"
    :data="subscriptions"
    :loading="loading"
    :pagination="{ pageSize: 8 }"
    :scroll-x="980"
  />
</template>

<script setup lang="ts">
import { computed, h } from 'vue'
import type { DataTableColumns } from 'naive-ui'
import { NButton, NDataTable, NPopconfirm, NSwitch } from 'naive-ui'
import type { RateSubscription } from '../model/types'
import {
  renderSubscriptionTokens,
  subscriptionEventTypeLabel,
  toBoolean,
} from '../model/lib'
import { formatDateTime } from '@/shared/lib'

const props = defineProps<{
  subscriptions: RateSubscription[]
  loading: boolean
  mutatingId: number | null
}>()

const emit = defineEmits<{
  remove: [id: number]
  update: [id: number, payload: { is_active?: boolean; email_notifications_enabled?: boolean }]
}>()

const columns = computed<DataTableColumns<RateSubscription>>(() => [
  { title: 'Event', key: 'event_type', minWidth: 170, render: (row) => subscriptionEventTypeLabel(row.event_type) },
  { title: 'Currencies', key: 'currencies', minWidth: 180, render: (row) => renderSubscriptionTokens(row.currencies, 'All') },
  { title: 'Banks', key: 'banks', minWidth: 180, render: (row) => renderSubscriptionTokens(row.banks, 'All') },
  { title: 'Rate type', key: 'rate_kind', width: 120, render: (row) => row.rate_kind ?? 'Any' },
  {
    title: 'Active',
    key: 'is_active',
    width: 110,
    render: (row) =>
      h(NSwitch, {
        value: toBoolean(row.is_active),
        loading: props.mutatingId === row.id,
        onUpdateValue: (value: boolean) => emit('update', row.id, { is_active: value }),
      }),
  },
  {
    title: 'Email',
    key: 'email_notifications_enabled',
    width: 110,
    render: (row) =>
      h(NSwitch, {
        value: toBoolean(row.email_notifications_enabled),
        loading: props.mutatingId === row.id,
        onUpdateValue: (value: boolean) => emit('update', row.id, { email_notifications_enabled: value }),
      }),
  },
  { title: 'Created', key: 'created_at', minWidth: 170, render: (row) => formatDateTime(row.created_at) },
  {
    title: 'Actions',
    key: 'actions',
    width: 120,
    render: (row) =>
      h(
        NPopconfirm,
        { onPositiveClick: () => emit('remove', row.id) },
        {
          trigger: () =>
            h(
              NButton,
              {
                size: 'small',
                type: 'error',
                secondary: true,
                loading: props.mutatingId === row.id,
              },
              { default: () => 'Delete' },
            ),
          default: () => 'Delete this subscription?',
        },
      ),
  },
])
</script>
