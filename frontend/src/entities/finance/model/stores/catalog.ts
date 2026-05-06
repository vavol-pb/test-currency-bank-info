import { computed, reactive, ref } from 'vue'
import { defineStore } from 'pinia'
import { apiRequest } from '@/shared/api'
import type { Bank, BankDetails, Currency, PaginatedResponse } from '../types'
import { createSearchParams } from '../lib/query'

export const useFinanceCatalogStore = defineStore('finance-catalog', () => {
  const banks = ref<Bank[]>([])
  const currencies = ref<Currency[]>([])
  const selectedBankDetails = ref<BankDetails | null>(null)
  const banksLoading = ref(false)
  const bankPagination = reactive({
    page: 1,
    pageCount: 1,
    pageSize: 20,
    itemCount: 0,
  })

  const bankOptions = computed(() =>
    banks.value.map((bank) => ({
      label: bank.name,
      value: bank.slug,
    })),
  )
  const currencyOptions = computed(() =>
    currencies.value.map((currency) => ({
      label: `${currency.code} - ${currency.name}`,
      value: currency.code,
    })),
  )

  async function loadBanks(search = '', page = 1) {
    banksLoading.value = true

    try {
      const params = createSearchParams({
        page: String(page),
        per_page: String(bankPagination.pageSize),
        search: search.trim() || null,
      })

      const response = await apiRequest<PaginatedResponse<Bank>>(`/banks?${params}`)
      banks.value = response.data
      bankPagination.page = response.current_page
      bankPagination.pageCount = response.last_page
      bankPagination.pageSize = response.per_page
      bankPagination.itemCount = response.total
    } finally {
      banksLoading.value = false
    }
  }

  async function loadCurrencies() {
    const response = await apiRequest<{ data: Currency[] }>('/currencies')
    currencies.value = response.data
  }

  async function loadBankDetails(bank: string) {
    selectedBankDetails.value = await apiRequest<BankDetails>(`/banks/${bank}`)
  }

  function clearSelectedBankDetails() {
    selectedBankDetails.value = null
  }

  return {
    bankOptions,
    bankPagination,
    banks,
    banksLoading,
    currencies,
    currencyOptions,
    clearSelectedBankDetails,
    loadBankDetails,
    loadBanks,
    loadCurrencies,
    selectedBankDetails,
  }
})
