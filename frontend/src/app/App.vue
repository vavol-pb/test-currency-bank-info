<template>
  <n-config-provider>
    <n-message-provider>
      <n-dialog-provider>
        <router-view v-if="isAuthPage" />
        <AppShell v-else />
      </n-dialog-provider>
    </n-message-provider>
  </n-config-provider>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { NConfigProvider, NDialogProvider, NMessageProvider } from 'naive-ui'
import { AppShell } from '@/widgets/app-shell'

const route = useRoute()
const isAuthPage = computed(() => Boolean(route.meta.guestOnly))
</script>
