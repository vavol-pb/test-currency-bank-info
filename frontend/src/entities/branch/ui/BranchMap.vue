<template>
  <div class="branch-map-shell">
    <div
      :ref="setMapElement"
      class="branch-map"
      @pointerdown="startPan"
      @pointermove="pan"
      @pointerup="stopPan"
      @pointercancel="stopPan"
      @wheel.prevent="handleWheel"
    >
      <BranchMapTiles :tiles="tiles" />
      <BranchMapMarkers :branches="visibleBranches" :user-location="userLocation" :marker-style="markerStyle" />
      <BranchMapControls @zoom-in="zoomIn" @zoom-out="zoomOut" />

      <a class="branch-map-attribution" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">
        OpenStreetMap
      </a>
    </div>
  </div>
</template>

<script setup lang="ts">
import { toRef } from 'vue'
import type { BankBranch } from '@/entities/finance'
import type { BranchMapViewportPayload, MapPoint } from '../model/map'
import { useBranchMap } from '../model/use-branch-map'
import BranchMapControls from './BranchMapControls.vue'
import BranchMapMarkers from './BranchMapMarkers.vue'
import BranchMapTiles from './BranchMapTiles.vue'

const props = defineProps<{
  branches: BankBranch[]
  userLocation?: MapPoint | null
}>()

const emit = defineEmits<{
  viewportChange: [payload: BranchMapViewportPayload]
}>()

const {
  handleWheel,
  markerStyle,
  pan,
  setMapElement,
  startPan,
  stopPan,
  tiles,
  userLocation,
  visibleBranches,
  zoomIn,
  zoomOut,
} = useBranchMap({
  branches: toRef(props, 'branches'),
  userLocation: toRef(props, 'userLocation'),
  emitViewportChange: (payload) => emit('viewportChange', payload),
})
</script>
