<template>
  <n-card title="Branches" :bordered="false" class="panel section-panel wide" :header-style="sectionHeaderStyle">
    <n-alert v-if="locationError" type="warning" class="map-alert">
      {{ locationError }}
    </n-alert>
    <n-spin :show="loading">
      <n-empty v-if="!ready && !loading" description="No branch data for this bank" />
      <div v-else-if="!ready" class="map-empty" />
      <BranchMap v-else :branches="branches" :user-location="userLocation" @viewport-change="emit('viewportChange', $event)" />
    </n-spin>
  </n-card>
</template>

<script setup lang="ts">
import { NAlert, NCard, NEmpty, NSpin } from 'naive-ui'
import { BranchMap } from '@/entities/branch'
import type { BankBranch } from '../model/types'
import type { BranchMapViewportPayload, MapPoint } from '@/entities/branch/model/map'

defineProps<{
  branches: BankBranch[]
  userLocation: MapPoint | null
  locationError: string
  loading: boolean
  ready: boolean
  sectionHeaderStyle: Record<string, string>
}>()

const emit = defineEmits<{
  viewportChange: [payload: BranchMapViewportPayload]
}>()
</script>
