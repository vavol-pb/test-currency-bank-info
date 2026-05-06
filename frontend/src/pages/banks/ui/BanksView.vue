<template>
  <section class="page-grid">
    <n-card title="Banks" :bordered="false" class="panel">
      <BankSearchToolbar :loading="finance.loading" @search="loadBanks" />
      <BanksTable
        :banks="finance.banks"
        :loading="finance.loading"
        :pagination="pagination"
        @details="bankDetails.openDetails"
        @page-change="handlePageChange"
      />
    </n-card>

    <BankDetailsModal
      v-model:show="bankDetails.showDetails.value"
      :details="bankDetails.details.value"
      :loading="bankDetails.detailsLoading.value"
      :map-branches="bankDetails.detailsMapBranches.value"
      :user-location="bankDetails.currentLocation.value"
      :location-error="bankDetails.locationError.value"
      :map-loading="bankDetails.detailsMapLoading.value"
      :map-ready="bankDetails.detailsMapReady.value"
      :list-branches="bankDetails.detailsListBranches.value"
      :list-loading="bankDetails.detailsListLoading.value"
      :list-pagination="bankDetails.detailsListPagination"
      @viewport-change="bankDetails.handleDetailsMapViewportChange"
      @list-page-change="bankDetails.handleDetailsListPageChange"
    />
  </section>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import type { PaginationProps } from 'naive-ui'
import { NCard } from 'naive-ui'
import { BankDetailsModal, BanksTable, useFinanceStore } from '@/entities/finance'
import { useBankDetails } from '@/features/bank-details'
import { BankSearchToolbar } from '@/features/bank-search'

const finance = useFinanceStore()
const bankDetails = useBankDetails()
const search = ref('')

const pagination = computed<PaginationProps>(() => ({
  page: finance.bankPagination.page,
  pageCount: finance.bankPagination.pageCount,
  pageSize: finance.bankPagination.pageSize,
  itemCount: finance.bankPagination.itemCount,
}))

onMounted(() => {
  loadBanks('')
})

function loadBanks(value = search.value) {
  search.value = value
  finance.loadBanks(search.value)
}

function handlePageChange(page: number) {
  finance.loadBanks(search.value, page)
}
</script>
