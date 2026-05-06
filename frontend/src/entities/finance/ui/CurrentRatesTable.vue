<template>
  <n-data-table
    class="home-rate-table"
    :columns="rateColumns"
    :data="groups"
    :loading="loading"
    :pagination="{ pageSize: 12 }"
    :scroll-x="980"
  />
</template>

<script setup lang="ts">
import { h } from 'vue'
import type { DataTableColumns } from 'naive-ui'
import { NDataTable } from 'naive-ui'
import type { CurrentRateGroup, ExchangeRate } from '../model/types'
import { formatDateTime, formatRate } from '@/shared/lib'

defineProps<{
  groups: CurrentRateGroup[]
  loading: boolean
}>()

const rateColumns: DataTableColumns<CurrentRateGroup> = [
  {
    type: 'expand',
    width: 48,
    expandable: (row) => row.bank_rates.length > 0,
    renderExpand: (row) =>
      h(NDataTable, {
        class: 'home-bank-rate-table',
        columns: bankRateColumns,
        data: row.bank_rates,
        pagination: false,
        size: 'small',
        scrollX: 820,
      }),
  },
  { title: 'Currency', key: 'currency_code', width: 130 },
  { title: 'Avg buy', key: 'average_buy_rate', render: (row) => formatRate(row.average_buy_rate) },
  { title: 'Avg sell', key: 'average_sell_rate', render: (row) => formatRate(row.average_sell_rate) },
  { title: 'Avg mid', key: 'average_mid_rate', render: (row) => formatRate(row.average_mid_rate) },
  { title: 'Banks', key: 'banks_count', width: 110 },
  {
    title: 'Latest update',
    key: 'latest_effective_at',
    minWidth: 180,
    render: (row) => formatDateTime(row.latest_effective_at),
  },
]

const bankRateColumns: DataTableColumns<ExchangeRate> = [
  { title: 'Bank', key: 'bank_name', minWidth: 210, render: (row) => row.bank_name ?? '-' },
  { title: 'Buy', key: 'buy_rate', render: (row) => formatRate(row.buy_rate) },
  { title: 'Sell', key: 'sell_rate', render: (row) => formatRate(row.sell_rate) },
  { title: 'Mid', key: 'mid_rate', render: (row) => formatRate(row.mid_rate) },
  {
    title: 'Updated',
    key: 'effective_at',
    minWidth: 180,
    render: (row) => formatDateTime(row.effective_at),
  },
]
</script>
