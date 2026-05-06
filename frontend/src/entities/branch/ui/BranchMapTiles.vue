<template>
  <div class="branch-map-tiles">
    <img
      v-for="tile in tiles"
      :key="tile.key"
      class="branch-map-tile"
      :src="tile.url"
      :style="{ left: `${tile.left}px`, top: `${tile.top}px` }"
      alt=""
      draggable="false"
    />
  </div>
</template>

<script setup lang="ts">
import type { MapTile } from '../model/map'

defineProps<{
  tiles: MapTile[]
}>()
</script>
