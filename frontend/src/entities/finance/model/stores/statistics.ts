import { ref } from 'vue'
import { defineStore } from 'pinia'
import { apiRequest } from '@/shared/api'
import type { ChartFilters, StatisticsChart } from '../types'
import { createSearchParams } from '../lib/query'

export const useFinanceStatisticsStore = defineStore('finance-statistics', () => {
  const statisticsChart = ref<StatisticsChart>({ labels: [], datasets: [] })
  const rateChartLoading = ref(false)

  async function loadRateChart(filters: ChartFilters) {
    rateChartLoading.value = true

    try {
      const params = createSearchParams({
        date_from: filters.date_from,
        date_to: filters.date_to,
        source: filters.source,
        currency: filters.currency,
      })

      const response = await apiRequest<StatisticsChart | { chart: StatisticsChart }>(`/exchange-rates/chart?${params}`)
      statisticsChart.value = 'chart' in response ? response.chart : response
    } finally {
      rateChartLoading.value = false
    }
  }

  return {
    loadRateChart,
    rateChartLoading,
    statisticsChart,
  }
})
