import { computed } from 'vue'
import { defineStore, storeToRefs } from 'pinia'
import { useFinanceBranchesStore } from './stores/branches'
import { useFinanceCatalogStore } from './stores/catalog'
import { useFinanceRatesStore } from './stores/rates'
import { useFinanceStatisticsStore } from './stores/statistics'

export const useFinanceStore = defineStore('finance', () => {
  const catalog = useFinanceCatalogStore()
  const branches = useFinanceBranchesStore()
  const rates = useFinanceRatesStore()
  const statistics = useFinanceStatisticsStore()

  const {
    bankOptions,
    bankPagination,
    banks,
    banksLoading,
    currencies,
    currencyOptions,
    selectedBankDetails,
  } = storeToRefs(catalog)
  const { branchesLoading, nearestBranches, nearestBranchesCount, nearestMapCenter } = storeToRefs(branches)
  const { currentRateGroups, rates: currentRates, ratesLoading } = storeToRefs(rates)
  const { rateChartLoading, statisticsChart } = storeToRefs(statistics)

  const loading = computed(() => banksLoading.value || branchesLoading.value || ratesLoading.value || rateChartLoading.value)

  return {
    bankOptions,
    bankPagination,
    banks,
    banksLoading,
    branchesLoading,
    clearSelectedBankDetails: catalog.clearSelectedBankDetails,
    currencies,
    currencyOptions,
    currentRateGroups,
    loadBankDetails: catalog.loadBankDetails,
    loadBanks: catalog.loadBanks,
    loadCurrencies: catalog.loadCurrencies,
    loadNearestBranches: branches.loadNearestBranches,
    loadRateChart: statistics.loadRateChart,
    loadRates: rates.loadRates,
    loading,
    nearestBranches,
    nearestBranchesCount,
    nearestMapCenter,
    rateChartLoading,
    rates: currentRates,
    ratesLoading,
    selectedBankDetails,
    statisticsChart,
  }
})
