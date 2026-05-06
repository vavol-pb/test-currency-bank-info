<template>
  <section class="page-grid profile-settings-page">
    <n-alert v-if="feedback.message" :type="feedback.type" closable @close="feedback.message = ''">
      {{ feedback.message }}
    </n-alert>

    <n-card title="Create subscription" :bordered="false" class="panel">
      <CreateSubscriptionForm
        ref="createSubscriptionForm"
        :bank-options="finance.bankOptions"
        :currency-options="finance.currencyOptions"
        :options-loading="finance.loading"
        :saving="subscription.saving"
        @create="createSubscription"
      />
    </n-card>

    <n-card title="Subscriptions" :bordered="false" class="panel">
      <RateSubscriptionsTable
        :subscriptions="subscription.subscriptions"
        :loading="subscription.loading"
        :mutating-id="subscription.mutatingId"
        @update="updateSubscription"
        @remove="removeSubscription"
      />
    </n-card>

    <n-card title="Recent rate change events" :bordered="false" class="panel">
      <RateChangeEventsTable :events="subscription.rateChangeEvents" :loading="subscription.loading" />
    </n-card>
  </section>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { NAlert, NCard } from 'naive-ui'
import {
  RateChangeEventsTable,
  RateSubscriptionsTable,
  useSubscriptionStore,
} from '@/entities/subscription'
import type { SubscriptionPayload, SubscriptionUpdatePayload } from '@/entities/subscription'
import { useFinanceStore } from '@/entities/finance'
import { CreateSubscriptionForm } from '@/features/create-subscription'
import { ApiError } from '@/shared/api'

const subscription = useSubscriptionStore()
const finance = useFinanceStore()
const createSubscriptionForm = ref<InstanceType<typeof CreateSubscriptionForm> | null>(null)

const feedback = reactive({
  message: '',
  type: 'success' as 'success' | 'error',
})

onMounted(async () => {
  await Promise.all([subscription.loadOverview(), finance.loadBanks(), finance.loadCurrencies()]).catch(showError)
})

async function createSubscription(payload: SubscriptionPayload) {
  try {
    await subscription.createSubscription(payload)
    createSubscriptionForm.value?.resetDraft()
    showSuccess('Subscription created.')
  } catch (error) {
    showError(error)
  }
}

function updateSubscription(id: number, payload: SubscriptionUpdatePayload) {
  subscription.updateSubscription(id, payload).catch(showError)
}

function removeSubscription(id: number) {
  subscription.removeSubscription(id).catch(showError)
}

function showSuccess(message: string) {
  feedback.type = 'success'
  feedback.message = message
}

function showError(error: unknown) {
  feedback.type = 'error'
  feedback.message = error instanceof ApiError || error instanceof Error ? error.message : 'Request failed.'
}
</script>
