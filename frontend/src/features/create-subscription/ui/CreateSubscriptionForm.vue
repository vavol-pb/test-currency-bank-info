<template>
  <n-form label-placement="top" class="subscription-form">
    <n-form-item label="Event">
      <n-select v-model:value="draft.event_type" :options="subscriptionEventTypeOptions" />
    </n-form-item>
    <n-form-item label="Currencies">
      <n-select
        v-model:value="draft.currencies"
        clearable
        filterable
        multiple
        :options="currencyOptions"
        :loading="optionsLoading"
        placeholder="All currencies"
      />
    </n-form-item>
    <n-form-item label="Banks">
      <n-select
        v-model:value="draft.banks"
        clearable
        filterable
        multiple
        :options="bankOptions"
        :loading="optionsLoading"
        placeholder="All banks"
      />
    </n-form-item>
    <n-form-item label="Rate type">
      <n-select v-model:value="draft.rate_kind" clearable :options="subscriptionRateKindOptions" placeholder="Any" />
    </n-form-item>
    <n-form-item label="Active">
      <n-switch v-model:value="draft.is_active" />
    </n-form-item>
    <n-form-item label="Email">
      <n-switch v-model:value="draft.email_notifications_enabled" />
    </n-form-item>
    <n-form-item label=" ">
      <n-button type="primary" :loading="saving" @click="submit">Create</n-button>
    </n-form-item>
  </n-form>
</template>

<script setup lang="ts">
import { reactive } from 'vue'
import type { SelectOption } from 'naive-ui'
import { NButton, NForm, NFormItem, NSelect, NSwitch } from 'naive-ui'
import type { SubscriptionEventType, SubscriptionPayload, SubscriptionRateKind } from '@/entities/subscription'
import { subscriptionEventTypeOptions, subscriptionRateKindOptions } from '@/entities/subscription'

defineProps<{
  bankOptions: SelectOption[]
  currencyOptions: SelectOption[]
  optionsLoading: boolean
  saving: boolean
}>()

const emit = defineEmits<{
  create: [payload: SubscriptionPayload]
}>()

const draft = reactive<{
  event_type: SubscriptionEventType
  banks: string[]
  currencies: string[]
  rate_kind: SubscriptionRateKind | null
  is_active: boolean
  email_notifications_enabled: boolean
}>({
  event_type: 'currency_rate_change',
  banks: [],
  currencies: [],
  rate_kind: null,
  is_active: true,
  email_notifications_enabled: true,
})

function submit() {
  emit('create', {
    event_type: draft.event_type,
    banks: draft.banks,
    currencies: draft.currencies,
    rate_kind: draft.rate_kind,
    is_active: draft.is_active,
    email_notifications_enabled: draft.email_notifications_enabled,
  })
}

function resetDraft() {
  draft.event_type = 'currency_rate_change'
  draft.banks = []
  draft.currencies = []
  draft.rate_kind = null
  draft.is_active = true
  draft.email_notifications_enabled = true
}

defineExpose({
  resetDraft,
})
</script>
