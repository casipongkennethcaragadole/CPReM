import { defineStore } from 'pinia'
import { ref } from 'vue'
import { fetchDashboardStats, type DashboardStats } from '@/composables/useDashboard'

export const useDashboardStore = defineStore('dashboard', () => {
  const stats     = ref<DashboardStats | null>(null)
  const isLoading = ref(false)
  const error     = ref<string | null>(null)

  async function load() {
    isLoading.value = true
    error.value     = null
    try {
      stats.value = await fetchDashboardStats()
    } catch {
      error.value = 'Failed to load dashboard data.'
    } finally {
      isLoading.value = false
    }
  }

  return { stats, isLoading, error, load }
})