<template>
  <n-space justify="space-between" align="center" class="toolbar bank-list-toolbar">
    <n-input
      v-model:value="search"
      clearable
      placeholder="Search banks"
      class="toolbar-search"
      @keyup.enter="submit"
      @clear="submit"
    />
    <n-button class="bank-search-button" type="primary" :loading="loading" @click="submit">Search</n-button>
  </n-space>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { NButton, NInput, NSpace } from 'naive-ui'

defineProps<{
  loading: boolean
}>()

const emit = defineEmits<{
  search: [value: string]
}>()

const search = ref('')

function submit() {
  emit('search', search.value)
}
</script>
