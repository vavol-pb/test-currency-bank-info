<template>
  <n-card title="All branches" :bordered="false" class="panel section-panel wide" :header-style="sectionHeaderStyle">
    <n-empty v-if="!loading && branches.length === 0" description="No branch data for this bank" />
    <template v-else>
      <n-data-table
        class="branch-list-table"
        :columns="columns"
        :data="branches"
        :loading="loading"
        :pagination="false"
        :scroll-x="760"
      />
      <n-pagination
        v-if="pagination.itemCount > pagination.pageSize"
        class="branch-list-pagination"
        :page="pagination.page"
        :page-count="pagination.pageCount"
        :page-size="pagination.pageSize"
        :item-count="pagination.itemCount"
        @update:page="emit('pageChange', $event)"
      />
    </template>
  </n-card>
</template>

<script setup lang="ts">
import type { DataTableColumns } from 'naive-ui'
import { NCard, NDataTable, NEmpty, NPagination } from 'naive-ui'
import type { BankBranch } from '../model/types'

defineProps<{
  branches: BankBranch[]
  loading: boolean
  pagination: {
    page: number
    pageCount: number
    pageSize: number
    itemCount: number
  }
  sectionHeaderStyle: Record<string, string>
}>()

const emit = defineEmits<{
  pageChange: [page: number]
}>()

const columns: DataTableColumns<BankBranch> = [
  { title: 'Branch', key: 'name', minWidth: 180, render: (row) => row.name || '-' },
  { title: 'Address', key: 'address', minWidth: 320, render: (row) => row.address || '-' },
  { title: 'Phone', key: 'phone', minWidth: 150, render: (row) => row.phone || '-' },
  {
    title: 'Distance',
    key: 'distance_km',
    width: 120,
    render: (row) => (typeof row.distance_km === 'number' ? `${row.distance_km.toFixed(1)} km` : '-'),
  },
]
</script>
