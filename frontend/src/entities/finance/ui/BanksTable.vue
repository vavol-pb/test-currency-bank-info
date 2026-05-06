<template>
  <n-data-table
    class="bank-list-table"
    :columns="bankColumns"
    :data="banks"
    :loading="loading"
    :pagination="pagination"
    :scroll-x="bankTableScrollX"
    remote
    @update:page="(page) => emit('pageChange', page)"
  />
</template>

<script setup lang="ts">
import { computed, h, onBeforeUnmount, onMounted, ref } from 'vue'
import type { DataTableColumns, PaginationProps } from 'naive-ui'
import { NButton, NDataTable } from 'naive-ui'
import type { Bank } from '../model/types'

defineProps<{
  banks: Bank[]
  loading: boolean
  pagination: PaginationProps
}>()

const emit = defineEmits<{
  details: [bank: Bank]
  pageChange: [page: number]
}>()

const isMobile = ref(false)
let mobileMediaQuery: MediaQueryList | null = null

const columns: DataTableColumns<Bank> = [
  { title: 'Name', key: 'name', width: 240 },
  {
    title: 'Logo',
    key: 'logo_url',
    width: 120,
    render: (row) =>
      row.logo_url
        ? h('img', {
            src: row.logo_url,
            alt: `${row.name} logo`,
            class: 'bank-list-logo',
          })
        : '-',
  },
  { title: 'Rating', key: 'rating', width: 110, render: (row) => displayValue(row.rating) },
  { title: 'Phone', key: 'phone', width: 170, render: (row) => displayValue(row.phone) },
  { title: 'Email', key: 'email', width: 220, render: (row) => displayValue(row.email) },
  {
    title: 'Details',
    key: 'actions',
    width: 120,
    render: renderDetailsButton,
  },
]

const mobileColumns: DataTableColumns<Bank> = [
  { title: 'Name', key: 'name', minWidth: 180 },
  {
    title: 'Details',
    key: 'actions',
    width: 118,
    render: renderDetailsButton,
  },
]

const bankColumns = computed(() => (isMobile.value ? mobileColumns : columns))
const bankTableScrollX = computed(() => (isMobile.value ? 0 : 980))

onMounted(() => {
  mobileMediaQuery = window.matchMedia('(max-width: 720px)')
  isMobile.value = mobileMediaQuery.matches
  mobileMediaQuery.addEventListener('change', handleMobileMediaChange)
})

onBeforeUnmount(() => {
  mobileMediaQuery?.removeEventListener('change', handleMobileMediaChange)
})

function handleMobileMediaChange(event: MediaQueryListEvent) {
  isMobile.value = event.matches
}

function renderDetailsButton(row: Bank) {
  return h(
    NButton,
    {
      size: 'small',
      secondary: true,
      type: 'primary',
      onClick: () => emit('details', row),
    },
    { default: () => 'Details' },
  )
}

function displayValue(value: string | number | null | undefined) {
  return value === null || value === undefined || value === '' ? '-' : value
}
</script>
