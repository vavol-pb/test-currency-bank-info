<template>
  <n-space align="end" :size="14" class="filters home-rate-filters" :wrap="false">
    <n-form-item label="Bank">
      <n-select v-model:value="filters.banks" clearable filterable multiple :options="bankOptions" />
    </n-form-item>
    <n-form-item label="Currency">
      <n-select v-model:value="filters.currencies" clearable filterable multiple :options="currencyOptions" />
    </n-form-item>
    <n-form-item label=" " class="home-filter-actions">
      <n-space :size="10" :wrap="false">
        <n-button type="primary" :loading="loading" @click="apply">Apply</n-button>
        <n-button secondary :disabled="loading || !hasFilters" @click="reset">Reset</n-button>
      </n-space>
    </n-form-item>
  </n-space>
</template>

<script setup lang="ts">
import { computed, reactive } from 'vue'
import type { SelectOption } from 'naive-ui'
import { NButton, NFormItem, NSelect, NSpace } from 'naive-ui'
import type { RatesFilters } from '@/entities/finance'

defineProps<{
  bankOptions: SelectOption[]
  currencyOptions: SelectOption[]
  loading: boolean
}>()

const emit = defineEmits<{
  apply: [filters: RatesFilters]
}>()

const filters = reactive({
  banks: [] as string[],
  currencies: [] as string[],
})

const hasFilters = computed(() => Boolean(filters.banks.length || filters.currencies.length))

function apply() {
  emit('apply', {
    bank: filters.banks,
    currency: filters.currencies,
  })
}

function reset() {
  filters.banks = []
  filters.currencies = []
  apply()
}
</script>
