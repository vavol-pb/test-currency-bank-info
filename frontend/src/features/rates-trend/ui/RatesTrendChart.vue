<template>
  <v-chart class="chart" :option="option" autoresize />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { use } from 'echarts/core'
import { LineChart } from 'echarts/charts'
import { CanvasRenderer } from 'echarts/renderers'
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components'
import VChart from 'vue-echarts'
import type { ComposeOption } from 'echarts/core'
import type { LineSeriesOption } from 'echarts/charts'
import type { GridComponentOption, LegendComponentOption, TooltipComponentOption } from 'echarts/components'
import type { StatisticsChart } from '@/entities/finance'

use([CanvasRenderer, GridComponent, LegendComponent, LineChart, TooltipComponent])

type ChartOption = ComposeOption<
  GridComponentOption | LegendComponentOption | LineSeriesOption | TooltipComponentOption
>

const props = defineProps<{
  chart: StatisticsChart
}>()

const option = computed<ChartOption>(() => ({
  color: ['#2563eb', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#0f766e'],
  grid: { top: 24, right: 22, bottom: 48, left: 48 },
  legend: { bottom: 0, type: 'scroll' },
  tooltip: { trigger: 'axis' },
  xAxis: {
    type: 'category',
    boundaryGap: false,
    data: props.chart.labels,
    axisLine: { lineStyle: { color: '#d6dae3' } },
    axisTick: { show: false },
  },
  yAxis: {
    type: 'value',
    axisLabel: { formatter: '{value}' },
    splitLine: { lineStyle: { color: '#edf0f6' } },
  },
  series: props.chart.datasets.map((dataset) => ({
    name: dataset.label,
    type: 'line',
    smooth: true,
    symbolSize: 6,
    data: dataset.data,
  })),
}))
</script>
