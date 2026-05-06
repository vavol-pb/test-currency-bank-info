<template>
  <n-layout class="app-shell" has-sider>
    <n-layout-sider
      bordered
      collapse-mode="width"
      :collapsed-width="72"
      :width="248"
      show-trigger
      class="sidebar"
      @update:collapsed="desktopSidebarCollapsed = $event"
    >
      <div class="brand sidebar-brand" :class="{ collapsed: desktopSidebarCollapsed }">
        <div class="brand-mark">O</div>
        <div class="brand-copy">
          <strong>Ozzylogik</strong>
          <span>workspace</span>
        </div>
      </div>

      <n-menu
        :collapsed-width="72"
        :collapsed-icon-size="22"
        :options="menuOptions"
        :value="activeMenu"
        @update:value="goTo"
      />
    </n-layout-sider>

    <n-layout>
      <n-layout-header bordered class="topbar">
        <n-button quaternary circle class="menu-toggle" aria-label="Open navigation" @click="mobileMenuOpen = true">
          <template #icon>
            <n-icon><MenuOutline /></n-icon>
          </template>
        </n-button>

        <div class="topbar-title">
          <n-text depth="3">Workspace</n-text>
          <h1>{{ currentTitle }}</h1>
        </div>

        <n-space align="center" :size="12">
          <n-dropdown
            v-if="auth.isAuthenticated"
            trigger="hover"
            placement="bottom-end"
            :options="avatarMenuOptions"
            @select="handleAvatarMenuSelect"
          >
            <n-avatar round size="medium" color="#111827" class="avatar-trigger">{{ auth.initials }}</n-avatar>
          </n-dropdown>
          <n-button v-else type="primary" secondary @click="goToLogin">
            <template #icon>
              <n-icon><LogInOutline /></n-icon>
            </template>
            Sign in
          </n-button>
        </n-space>
      </n-layout-header>

      <n-layout-content class="content">
        <router-view />
      </n-layout-content>
    </n-layout>

    <div v-if="mobileMenuOpen" class="mobile-menu-backdrop" @click="mobileMenuOpen = false"></div>
    <aside class="mobile-menu" :class="{ open: mobileMenuOpen }" aria-label="Primary navigation">
      <div class="mobile-menu-header">
        <div class="brand">
          <div class="brand-mark">O</div>
          <div>
            <strong>Ozzylogik</strong>
            <span>workspace</span>
          </div>
        </div>
        <n-button quaternary circle aria-label="Close navigation" @click="mobileMenuOpen = false">
          <template #icon>
            <n-icon><CloseOutline /></n-icon>
          </template>
        </n-button>
      </div>

      <nav class="mobile-menu-nav">
        <RouterLink
          v-for="item in drawerNavigation"
          :key="item.name"
          :class="{ active: activeMenu === item.name }"
          :to="item.to"
          @click="mobileMenuOpen = false"
        >
          <n-icon>
            <component :is="item.icon" />
          </n-icon>
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>
    </aside>
  </n-layout>
</template>

<script setup lang="ts">
import { computed, h, ref, watch } from 'vue'
import type { Component } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import type { DropdownOption, MenuOption } from 'naive-ui'
import {
  NAvatar,
  NButton,
  NDropdown,
  NIcon,
  NLayout,
  NLayoutContent,
  NLayoutHeader,
  NLayoutSider,
  NMenu,
  NSpace,
  NText,
} from 'naive-ui'
import {
  BusinessOutline,
  CloseOutline,
  HomeOutline,
  LogOutOutline,
  LogInOutline,
  MenuOutline,
  NotificationsOutline,
  SettingsOutline,
} from '@vicons/ionicons5'
import { useAuthStore } from '@/entities/session'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const mobileMenuOpen = ref(false)
const desktopSidebarCollapsed = ref(false)

const renderIcon = (icon: Component) => () => h(NIcon, null, { default: () => h(icon) })
const renderLabel = (label: string, to: string) => () => h(RouterLink, { to }, { default: () => label })

const menuOptions = computed<MenuOption[]>(() => [
  { label: renderLabel('Home', '/'), key: 'home', icon: renderIcon(HomeOutline) },
  { label: renderLabel('Banks', '/banks'), key: 'banks', icon: renderIcon(BusinessOutline) },
  ...(auth.isAuthenticated
    ? [{ label: renderLabel('Subscriptions', '/subscriptions'), key: 'subscriptions', icon: renderIcon(NotificationsOutline) }]
    : []),
])
const drawerNavigation = computed(() => [
  { label: 'Home', name: 'home', to: '/', icon: HomeOutline },
  { label: 'Banks', name: 'banks', to: '/banks', icon: BusinessOutline },
  ...(auth.isAuthenticated
    ? [{ label: 'Subscriptions', name: 'subscriptions', to: '/subscriptions', icon: NotificationsOutline }]
    : []),
])
const avatarMenuOptions = computed<DropdownOption[]>(() => {
  return [
    {
      label: 'Profile settings',
      key: 'profile-settings',
      icon: renderIcon(SettingsOutline),
    },
    {
      label: 'Sign out',
      key: 'logout',
      icon: renderIcon(LogOutOutline),
    },
  ]
})

const activeMenu = computed(() => String(route.name ?? 'home'))
const currentTitle = computed(() => String(route.meta.title ?? 'Exchange rates'))

watch(
  () => route.fullPath,
  () => {
    mobileMenuOpen.value = false
  },
)

function goTo(key: string) {
  const option = menuOptions.value.find((item) => item.key === key)
  if (option?.key !== route.name) {
    router.push({ name: String(option?.key ?? 'banks') })
  }
}

async function handleLogout() {
  await auth.logout()
  await router.push({ name: 'login' })
}

function handleAvatarMenuSelect(key: string | number) {
  if (key === 'profile-settings') {
    goToProfileSettings()
    return
  }

  if (key === 'login') {
    goToLogin()
    return
  }

  if (key === 'logout') {
    handleLogout()
  }
}

function goToLogin() {
  router.push({
    name: 'login',
    query: { redirect: route.fullPath },
  })
}

function goToProfileSettings() {
  router.push({ name: 'profile-settings' })
}
</script>
