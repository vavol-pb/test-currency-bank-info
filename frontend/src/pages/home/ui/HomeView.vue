<template>
  <section class="page-grid home-page">
    <RatesTrendPanel
      :chart="finance.statisticsChart"
      :loading="finance.rateChartLoading"
      @load="finance.loadRateChart"
    />

    <n-card title="Actual exchange rates" :bordered="false" class="panel">
      <CurrentRatesFilter
        :bank-options="finance.bankOptions"
        :currency-options="finance.currencyOptions"
        :loading="finance.ratesLoading"
        @apply="finance.loadRates"
      />

      <CurrentRatesTable :groups="finance.currentRateGroups" :loading="finance.ratesLoading" />
    </n-card>
  </section>
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import { NCard } from 'naive-ui'
import { CurrentRatesTable, useFinanceStore } from '@/entities/finance'
import { CurrentRatesFilter } from '@/features/current-rates-filter'
import { RatesTrendPanel } from '@/features/rates-trend'

const finance = useFinanceStore()

onMounted(async () => {
  await Promise.all([finance.loadBanks(), finance.loadCurrencies()])
  await finance.loadRates({ bank: [], currency: [] })
})
</script>
