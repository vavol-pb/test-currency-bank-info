import { ref } from 'vue'
import { defineStore } from 'pinia'
import { apiRequest } from '@/shared/api'
import type { CurrentRateGroup, ExchangeRate, RatesFilters } from '../types'
import { normalizeCurrentRateGroups, type CurrentRatesResponse } from '../lib/current-rates'
import { createSearchParams } from '../lib/query'

export const useFinanceRatesStore = defineStore('finance-rates', () => {
  const rates = ref<ExchangeRate[]>([])
  const currentRateGroups = ref<CurrentRateGroup[]>([])
  const ratesLoading = ref(false)

  async function loadRates(filters: RatesFilters = {}) {
    ratesLoading.value = true

    try {
      const params = createSearchParams({
        bank: filters.bank,
        currency: filters.currency,
      })

      const response = await apiRequest<CurrentRatesResponse>(`/exchange-rates/current?${params}`)
      const groups = normalizeCurrentRateGroups(response)
      currentRateGroups.value = groups
      rates.value = groups.flatMap((group) => group.bank_rates)
    } finally {
      ratesLoading.value = false
    }
  }

  return {
    currentRateGroups,
    loadRates,
    rates,
    ratesLoading,
  }
})
