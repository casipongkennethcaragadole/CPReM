import { defineStore } from 'pinia'
import { ref, reactive } from 'vue'
import { fetchAllPmRecords, fetchPmRecord, acknowledgePmRecord } from '@/composables/usePmRecords'
import type { PmRecord } from '@/types/pm'

export const usePmRecordsStore = defineStore('pmRecords', () => {

  // ── List state ─────────────────────────────────────────────────────────────
  const records   = ref<PmRecord[]>([])
  const selected          = ref<PmRecord | null>(null)
  const isLoading         = ref(false)
  const isLoadingSelected = ref(true)
  const isAcknowledging   = ref(false)
  const error     = ref<string | null>(null)

  const pagination = reactive({
    current_page: 1,
    last_page:    1,
    per_page:     15,
    total:        0,
  })

  const filters = reactive({
    search:   '',
    page:     1,
    per_page: 15,
  })

  // ── Actions ────────────────────────────────────────────────────────────────

  async function loadList() {
    isLoading.value = true
    error.value     = null
    try {
      const result = await fetchAllPmRecords(filters)
      records.value            = result.data
      pagination.current_page  = result.current_page
      pagination.last_page     = result.last_page
      pagination.per_page      = result.per_page
      pagination.total         = result.total
    } catch {
      error.value = 'Failed to load PM records.'
    } finally {
      isLoading.value = false
    }
  }

  async function loadRecord(id: number) {
    isLoadingSelected.value = true
    error.value             = null
    try {
      selected.value = await fetchPmRecord(id)
    } catch {
      error.value = 'Failed to load PM record.'
    } finally {
      isLoadingSelected.value = false
    }
  }

  async function acknowledge(id: number) {
    isAcknowledging.value = true
    try {
      const updated  = await acknowledgePmRecord(id)
      selected.value = updated
      // Also update in list if present
      const idx = records.value.findIndex(r => r.id === id)
      if (idx !== -1) records.value[idx] = updated
    } finally {
      isAcknowledging.value = false
    }
  }

  function onFilterChange() {
    filters.page = 1
    loadList()
  }

  function onPageChange(page: number) {
    filters.page = page
    loadList()
  }

  return {
    records, selected, pagination, filters,
    isLoading, isLoadingSelected, isAcknowledging, error,
    loadList, loadRecord, acknowledge, onFilterChange, onPageChange,
  }
})