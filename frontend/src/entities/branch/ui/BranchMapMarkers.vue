<template>
  <div v-if="userLocation" class="branch-marker user-marker" :style="markerStyle(userLocation)" title="Your location">
    <span />
  </div>

  <button
    v-for="branch in branches"
    :key="branch.id"
    class="branch-marker"
    :style="markerStyle(branch)"
    type="button"
    :title="markerTitle(branch)"
    @pointerdown.stop
  >
    <span>{{ branch.distance_km !== undefined ? `${branch.distance_km} km` : '' }}</span>
  </button>
</template>

<script setup lang="ts">
import type { BankBranch } from '@/entities/finance'
import type { BranchMapMarkerPoint, MapPoint } from '../model/map'

defineProps<{
  branches: BankBranch[]
  userLocation?: MapPoint | null
  markerStyle: (point: BranchMapMarkerPoint) => Record<string, string>
}>()

function markerTitle(branch: BankBranch) {
  return [branch.bank_name, branch.name, branch.address].filter(Boolean).join(' - ')
}
</script>
