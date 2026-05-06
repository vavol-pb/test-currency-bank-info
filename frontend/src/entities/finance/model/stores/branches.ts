import { ref } from 'vue'
import { defineStore } from 'pinia'
import { apiRequest } from '@/shared/api'
import type { BankBranch, NearestBranchesFilters, NearestBranchesResponse } from '../types'
import { createSearchParams } from '../lib/query'

export const useFinanceBranchesStore = defineStore('finance-branches', () => {
  const nearestBranches = ref<BankBranch[]>([])
  const nearestBranchesCount = ref(0)
  const nearestMapCenter = ref<{ latitude: number; longitude: number } | null>(null)
  const branchesLoading = ref(false)

  async function loadNearestBranches(filters: NearestBranchesFilters) {
    branchesLoading.value = true

    try {
      const params = createSearchParams({
        latitude: String(filters.latitude),
        longitude: String(filters.longitude),
        bank: filters.bank,
        radius_km: filters.radius_km,
        limit: filters.limit,
        page: filters.page,
        per_page: filters.per_page,
      })

      const response = await apiRequest<NearestBranchesResponse>(`/branches/nearest?${params}`)
      const branches = Array.isArray(response.data) ? response.data : response.data.data
      nearestBranches.value = branches
      nearestBranchesCount.value = response.count ?? response.meta?.count ?? response.total ?? branches.length
      nearestMapCenter.value = {
        latitude: filters.latitude,
        longitude: filters.longitude,
      }
    } finally {
      branchesLoading.value = false
    }
  }

  return {
    branchesLoading,
    loadNearestBranches,
    nearestBranches,
    nearestBranchesCount,
    nearestMapCenter,
  }
})
