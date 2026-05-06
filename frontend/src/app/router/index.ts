import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/entities/session'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: () => import('@/pages/auth/ui/AuthView.vue'),
      meta: { title: 'Sign in', guestOnly: true },
    },
    {
      path: '/register',
      name: 'register',
      component: () => import('@/pages/auth/ui/AuthView.vue'),
      meta: { title: 'Sign up', guestOnly: true },
    },
    {
      path: '/',
      name: 'home',
      component: () => import('@/pages/home/ui/HomeView.vue'),
      meta: { title: 'Exchange rates' },
    },
    {
      path: '/banks',
      name: 'banks',
      component: () => import('@/pages/banks/ui/BanksView.vue'),
      meta: { title: 'Banks' },
    },
    {
      path: '/subscriptions',
      name: 'subscriptions',
      component: () => import('@/pages/subscriptions/ui/SubscriptionsView.vue'),
      meta: { title: 'Subscriptions', requiresAuth: true },
    },
    {
      path: '/profile-settings',
      name: 'profile-settings',
      component: () => import('@/pages/profile-settings/ui/ProfileSettingsView.vue'),
      meta: { title: 'Profile settings', requiresAuth: true },
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  await auth.initialize()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return {
      name: 'login',
      query: { redirect: to.fullPath },
    }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'home' }
  }
})

router.afterEach((to) => {
  document.title = `${String(to.meta.title ?? 'Workspace')} | Ozzylogik`
})

export default router
