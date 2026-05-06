<template>
  <n-modal
    :show="show"
    preset="card"
    :title="detailsTitle"
    class="details-modal"
    content-scrollable
    :style="detailsModalStyle"
    :content-style="detailsModalContentStyle"
    @update:show="emit('update:show', $event)"
  >
    <n-spin v-if="loading && !details" class="details-loader" />
    <div v-else-if="details" class="details-grid">
      <BankProfileCard :bank="details.bank" :section-header-style="sectionHeaderStyle" />
      <BankRatesCard :rates="details.current_rates" :section-header-style="sectionHeaderStyle" />
      <BankBranchesCard
        :branches="mapBranches"
        :user-location="userLocation"
        :location-error="locationError"
        :loading="mapLoading"
        :ready="mapReady"
        :section-header-style="sectionHeaderStyle"
        @viewport-change="emit('viewportChange', $event)"
      />
      <BankBranchesListCard
        :branches="listBranches"
        :loading="listLoading"
        :pagination="listPagination"
        :section-header-style="sectionHeaderStyle"
        @page-change="emit('listPageChange', $event)"
      />
    </div>
  </n-modal>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { NModal, NSpin } from 'naive-ui'
import type { BranchMapViewportPayload, MapPoint } from '@/entities/branch/model/map'
import type { BankBranch, BankDetails } from '../model/types'
import BankBranchesCard from './BankBranchesCard.vue'
import BankBranchesListCard from './BankBranchesListCard.vue'
import BankProfileCard from './BankProfileCard.vue'
import BankRatesCard from './BankRatesCard.vue'

const props = defineProps<{
  show: boolean
  details: BankDetails | null
  loading: boolean
  mapBranches: BankBranch[]
  userLocation: MapPoint | null
  locationError: string
  mapLoading: boolean
  mapReady: boolean
  listBranches: BankBranch[]
  listLoading: boolean
  listPagination: {
    page: number
    pageCount: number
    pageSize: number
    itemCount: number
  }
}>()

const emit = defineEmits<{
  'update:show': [value: boolean]
  viewportChange: [payload: BranchMapViewportPayload]
  listPageChange: [page: number]
}>()

const detailsTitle = computed(() => props.details?.bank.name ?? 'Bank details')
const detailsModalStyle = {
  width: 'min(1180px, calc(100vw - 24px))',
  maxHeight: 'calc(100dvh - 48px)',
  margin: '24px auto',
}
const detailsModalContentStyle = {
  maxHeight: 'calc(100dvh - 132px)',
}
const sectionHeaderStyle = {
  paddingBottom: '16px',
}
</script>
