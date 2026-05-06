<template>
  <div class="branch-map-controls" @pointerdown.stop @pointermove.stop @pointerup.stop @pointercancel.stop>
    <button type="button" title="Zoom in" @click.stop="$emit('zoomIn')">+</button>
    <button type="button" title="Zoom out" @click.stop="$emit('zoomOut')">-</button>
  </div>
</template>

<script setup lang="ts">
defineEmits<{
  zoomIn: []
  zoomOut: []
}>()
</script>
