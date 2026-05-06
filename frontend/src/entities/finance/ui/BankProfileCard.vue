<template>
  <n-card title="Bank profile" :bordered="false" class="panel section-panel" :header-style="sectionHeaderStyle">
    <div v-if="bank.logo_url" class="bank-logo-wrap">
      <img :src="bank.logo_url" :alt="`${bank.name} logo`" class="bank-logo" />
    </div>
    <dl class="bank-profile-list">
      <div class="bank-profile-row">
        <dt>Name</dt>
        <dd>{{ bank.name }}</dd>
      </div>
      <div class="bank-profile-row">
        <dt>Description</dt>
        <dd>{{ displayValue(bank.description) }}</dd>
      </div>
      <div class="bank-profile-row">
        <dt>Legal address</dt>
        <dd>{{ displayValue(bank.legal_address) }}</dd>
      </div>
      <div class="bank-profile-row">
        <dt>Rating</dt>
        <dd>{{ displayValue(bank.rating) }}</dd>
      </div>
      <div class="bank-profile-row">
        <dt>Phone</dt>
        <dd>{{ displayValue(bank.phone) }}</dd>
      </div>
      <div class="bank-profile-row">
        <dt>Email</dt>
        <dd>{{ displayValue(bank.email) }}</dd>
      </div>
      <div class="bank-profile-row">
        <dt>Website</dt>
        <dd>
          <a v-if="bank.website_url" :href="bank.website_url" target="_blank" rel="noreferrer">
            {{ bank.website_url }}
          </a>
          <span v-else>-</span>
        </dd>
      </div>
    </dl>
  </n-card>
</template>

<script setup lang="ts">
import { NCard } from 'naive-ui'
import type { Bank } from '../model/types'

defineProps<{
  bank: Bank & Record<string, unknown>
  sectionHeaderStyle: Record<string, string>
}>()

function displayValue(value: string | number | null | undefined) {
  return value === null || value === undefined || value === '' ? '-' : value
}
</script>
