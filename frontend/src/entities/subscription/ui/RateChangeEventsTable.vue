<template>
  <n-data-table
    :columns="columns"
    :data="events"
    :loading="loading"
    :pagination="{ pageSize: 8 }"
    :scroll-x="980"
  />
</template>

<script setup lang="ts">
import type { DataTableColumns } from 'naive-ui'
import { NDataTable } from 'naive-ui'
import type { RateChangeEvent } from '../model/types'
import { renderDeliveryStatus } from '../model/lib'
import { formatDateTime, formatRate } from '@/shared/lib'

defineProps<{
  events: RateChangeEvent[]
  loading: boolean
}>()

const columns: DataTableColumns<RateChangeEvent> = [
  { title: 'Currency', key: 'currency_code', width: 110 },
  { title: 'Bank', key: 'bank_name', minWidth: 180, render: (row) => row.bank_name ?? row.source_code },
  { title: 'Rate type', key: 'rate_kind', width: 120 },
  { title: 'Previous', key: 'previous_rate', render: (row) => formatRate(row.previous_rate) },
  { title: 'Current', key: 'current_rate', render: (row) => formatRate(row.current_rate) },
  {
    title: 'Change',
    key: 'change_percent',
    width: 120,
    render: (row) => `${Number(row.change_percent).toFixed(2)}%`,
  },
  {
    title: 'Delivery',
    key: 'delivery_status',
    width: 130,
    render: (row) => renderDeliveryStatus(row.delivery_status),
  },
  { title: 'Detected', key: 'detected_at', minWidth: 170, render: (row) => formatDateTime(row.detected_at) },
]
</script>
