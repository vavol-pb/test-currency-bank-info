<template>
  <n-card title="Current cash rates" :bordered="false" class="panel section-panel" :header-style="sectionHeaderStyle">
    <n-empty v-if="rates.length === 0" description="No current cash rates for this bank" />
    <n-data-table v-else :columns="rateColumns" :data="rates" :pagination="false" :scroll-x="640" />
  </n-card>
</template>

<script setup lang="ts">
import type { DataTableColumns } from 'naive-ui'
import { NCard, NDataTable, NEmpty } from 'naive-ui'
import type { ExchangeRate } from '../model/types'
import { formatDateTime, formatRate } from '@/shared/lib'

defineProps<{
  rates: ExchangeRate[]
  sectionHeaderStyle: Record<string, string>
}>()

const rateColumns: DataTableColumns<ExchangeRate> = [
  { title: 'Currency', key: 'currency_code', width: 110 },
  { title: 'Buy', key: 'buy_rate', render: (row) => formatRate(row.buy_rate) },
  { title: 'Sell', key: 'sell_rate', render: (row) => formatRate(row.sell_rate) },
  { title: 'Mid', key: 'mid_rate', render: (row) => formatRate(row.mid_rate) },
  { title: 'Updated', key: 'effective_at', render: (row) => formatDateTime(row.effective_at) },
]
</script>
