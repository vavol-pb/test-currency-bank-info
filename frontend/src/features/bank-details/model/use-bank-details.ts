import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import type { BranchMapViewportPayload, MapPoint } from '@/entities/branch/model/map'
import type { Bank, BankBranch, NearestBranchesResponse } from '@/entities/finance'
import { useFinanceStore } from '@/entities/finance'
import { apiRequest } from '@/shared/api'
import { createSearchParams } from '@/entities/finance/model/lib/query'

export function useBankDetails() {
  const finance = useFinanceStore()
  const showDetails = ref(false)
  const detailsLoading = ref(false)
  const locationError = ref('')
  const currentLocation = ref<MapPoint | null>(null)
  const detailsMapBranches = ref<BankBranch[]>([])
  const detailsMapBankSlug = ref<string | null>(null)
  const detailsMapLoading = ref(false)
  const detailsMapReady = ref(false)
  const detailsListBranches = ref<BankBranch[]>([])
  const detailsListLoading = ref(false)
  const detailsListPagination = reactive({
    page: 1,
    pageCount: 1,
    pageSize: 8,
    itemCount: 0,
  })
  let detailsMapLoadTimer: ReturnType<typeof window.setTimeout> | null = null
  let lastDetailsMapRequestKey = ''
  let pendingDetailsMapRequestKey = ''

  const details = computed(() => finance.selectedBankDetails)

  onBeforeUnmount(() => {
    if (detailsMapLoadTimer !== null) {
      window.clearTimeout(detailsMapLoadTimer)
    }
  })

  function handleDetailsMapViewportChange(viewport: BranchMapViewportPayload) {
    const radiusKm = getNearestBranchesRadius(viewport.radiusKm)
    const requestKey = getDetailsMapRequestKey(viewport.center, radiusKm)

    if (!detailsMapReady.value || requestKey === lastDetailsMapRequestKey || requestKey === pendingDetailsMapRequestKey) {
      return
    }

    if (detailsMapLoadTimer !== null) {
      window.clearTimeout(detailsMapLoadTimer)
    }

    detailsMapLoadTimer = window.setTimeout(() => {
      detailsMapLoadTimer = null
      void loadDetailsMapBranches(viewport.center, radiusKm).catch((error) => {
        locationError.value = error instanceof Error ? error.message : 'Failed to load nearest branches.'
      })
    }, viewport.reason === 'resize' ? 250 : 500)
  }

  async function openDetails(bank: Bank) {
    showDetails.value = true
    detailsLoading.value = true
    locationError.value = ''
    detailsMapBankSlug.value = bank.slug
    detailsMapBranches.value = []
    detailsMapLoading.value = false
    detailsMapReady.value = false
    detailsListBranches.value = []
    detailsListLoading.value = false
    detailsListPagination.page = 1
    detailsListPagination.pageCount = 1
    detailsListPagination.itemCount = 0
    lastDetailsMapRequestKey = ''
    pendingDetailsMapRequestKey = ''
    finance.clearSelectedBankDetails()

    if (detailsMapLoadTimer !== null) {
      window.clearTimeout(detailsMapLoadTimer)
      detailsMapLoadTimer = null
    }

    const locationPromise = ensureCurrentLocation()

    try {
      await finance.loadBankDetails(bank.slug)
      detailsMapBranches.value = finance.selectedBankDetails?.branches ?? []
      detailsMapReady.value = detailsMapBranches.value.length > 0
    } finally {
      detailsLoading.value = false
    }

    const location = await locationPromise

    if (location) {
      void loadDetailsListBranches(1).catch((error) => {
        locationError.value = error instanceof Error ? error.message : 'Failed to load branches.'
      })
      void loadDetailsMapBranches(location, 10).catch((error) => {
        locationError.value = error instanceof Error ? error.message : 'Failed to load nearest branches.'
      })
    }
  }

  function handleDetailsListPageChange(page: number) {
    void loadDetailsListBranches(page).catch((error) => {
      locationError.value = error instanceof Error ? error.message : 'Failed to load branches.'
    })
  }

  async function loadDetailsListBranches(page: number) {
    if (!detailsMapBankSlug.value || !currentLocation.value) {
      return
    }

    detailsListLoading.value = true

    try {
      const params = createSearchParams({
        latitude: currentLocation.value.latitude,
        longitude: currentLocation.value.longitude,
        bank: detailsMapBankSlug.value,
        page,
        per_page: detailsListPagination.pageSize,
      })
      const response = await apiRequest<NearestBranchesResponse>(`/branches/nearest?${params}`)
      const branches = Array.isArray(response.data) ? response.data : response.data.data
      const pagination = response.meta?.pagination

      detailsListBranches.value = branches
      detailsListPagination.page = response.current_page ?? pagination?.current_page ?? page
      detailsListPagination.pageCount = response.last_page ?? pagination?.last_page ?? 1
      detailsListPagination.pageSize = response.per_page ?? pagination?.per_page ?? detailsListPagination.pageSize
      detailsListPagination.itemCount = response.total ?? pagination?.total ?? branches.length
    } finally {
      detailsListLoading.value = false
    }
  }

  async function loadDetailsMapBranches(location: MapPoint, radiusKm: number) {
    const requestKey = getDetailsMapRequestKey(location, radiusKm)

    if (!detailsMapBankSlug.value || requestKey === lastDetailsMapRequestKey || requestKey === pendingDetailsMapRequestKey) {
      return
    }

    pendingDetailsMapRequestKey = requestKey
    detailsMapLoading.value = true

    try {
      await finance.loadNearestBranches({
        latitude: location.latitude,
        longitude: location.longitude,
        bank: detailsMapBankSlug.value,
        radius_km: radiusKm,
        limit: 50,
      })
      detailsMapBranches.value = finance.nearestBranches
      detailsMapReady.value = true
      lastDetailsMapRequestKey = requestKey
    } finally {
      pendingDetailsMapRequestKey = ''
      detailsMapLoading.value = false
    }
  }

  async function ensureCurrentLocation() {
    if (currentLocation.value) {
      return currentLocation.value
    }

    try {
      return await resolveCurrentLocation()
    } catch (error) {
      locationError.value = error instanceof Error ? error.message : 'Location access is required to sort branches by distance.'
      return null
    }
  }

  function resolveCurrentLocation() {
    if (!navigator.geolocation) {
      return Promise.reject(new Error('Geolocation is not available in this browser.'))
    }

    return new Promise<MapPoint>((resolve, reject) => {
      navigator.geolocation.getCurrentPosition(
        (position) => {
          const location = {
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
          }

          currentLocation.value = location
          resolve(location)
        },
        (error) => {
          reject(new Error(error.message || 'Location access was denied.'))
        },
        {
          enableHighAccuracy: true,
          maximumAge: 60_000,
          timeout: 10_000,
        },
      )
    })
  }

  function getDetailsMapRequestKey(location: MapPoint, radiusKm: number) {
    return [
      detailsMapBankSlug.value ?? '',
      location.latitude.toFixed(5),
      location.longitude.toFixed(5),
      radiusKm,
    ].join(':')
  }

  function getNearestBranchesRadius(radiusKm: number) {
    return Math.min(Math.max(Math.ceil(radiusKm), 1), 500)
  }

  return {
    currentLocation,
    details,
    detailsListBranches,
    detailsListLoading,
    detailsListPagination,
    detailsLoading,
    detailsMapBranches,
    detailsMapLoading,
    detailsMapReady,
    handleDetailsListPageChange,
    handleDetailsMapViewportChange,
    locationError,
    openDetails,
    showDetails,
  }
}
