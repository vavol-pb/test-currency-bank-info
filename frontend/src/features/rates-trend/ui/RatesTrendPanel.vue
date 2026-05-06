<template>
  <n-card title="Rate trend" :bordered="false" class="panel chart-panel">
    <template #header-extra>
      <n-space align="center" :size="12" class="chart-controls">
        <n-select
          v-model:value="periodDays"
          size="small"
          :options="periodOptions"
          class="period-select"
          :loading="loading"
          @update:value="load"
        />
        <n-radio-group v-model:value="chartMode" size="small" :disabled="loading" @update:value="load">
          <n-radio-button value="average">Average</n-radio-button>
          <n-radio-button value="nbu">NBU</n-radio-button>
        </n-radio-group>
      </n-space>
    </template>
    <RatesTrendChart :chart="chart" />
  </n-card>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { NCard, NRadioButton, NRadioGroup, NSelect, NSpace } from 'naive-ui'
import type { ChartFilters, ChartSource, StatisticsChart } from '@/entities/finance'
import { toDateInputValue } from '@/shared/lib'
import RatesTrendChart from './RatesTrendChart.vue'

defineProps<{
  chart: StatisticsChart
  loading: boolean
}>()

const emit = defineEmits<{
  load: [filters: ChartFilters]
}>()

const chartMode = ref<ChartSource>('average')
const periodDays = ref(14)
const periodOptions = [
  { label: '7 days', value: 7 },
  { label: '14 days', value: 14 },
  { label: '30 days', value: 30 },
  { label: '90 days', value: 90 },
]

onMounted(load)

function load() {
  const dateTo = new Date()
  const dateFrom = new Date(dateTo)
  dateFrom.setDate(dateTo.getDate() - periodDays.value)

  emit('load', {
    date_from: toDateInputValue(dateFrom),
    date_to: toDateInputValue(dateTo),
    source: chartMode.value,
  })
}
</script>
