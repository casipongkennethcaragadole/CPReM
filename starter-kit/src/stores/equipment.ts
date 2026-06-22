import { defineStore } from 'pinia'
import { ref, reactive } from 'vue'
import {
  fetchEquipmentList,
  fetchEquipmentTypes,
  fetchOffices,
  fetchAccountableOfficers,
  storeEquipment,
  updateEquipment,
  deleteEquipment,
  type EquipmentFilters,
  type StoreEquipmentPayload,
} from '@/composables/useEquipment'
import type { Equipment, EquipmentType, Office } from '@/types/pm'
import type { AccountableOfficer } from '@/composables/useEquipment'

export const useEquipmentStore = defineStore('equipment', () => {

  // ─── List state ───────────────────────────────────────────────────────────

  const equipmentList  = ref<Equipment[]>([])
  const equipmentTypes = ref<EquipmentType[]>([])
  const offices        = ref<Office[]>([])
  const officers       = ref<AccountableOfficer[]>([])

  const pagination = reactive({
    current_page: 1,
    last_page:    1,
    per_page:     15,
    total:        0,
  })

  const filters = reactive<EquipmentFilters>({
    search:            '',
    office_id:         null,
    equipment_type_id: null,
    per_page:          15,
    page:              1,
  })

  const isLoading   = ref(false)
  const isSubmitting = ref(false)
  const submitError  = ref<string | null>(null)
  const submitSuccess = ref(false)

  // ─── Form state ───────────────────────────────────────────────────────────

  const form = reactive<StoreEquipmentPayload>({
    equipment_type_id:      0,
    office_id:              0,
    accountable_officer_id: 0,
    brand:                  '',
    model:                  '',
    serial_number:          '',
    property_number:        '',
    date_of_acquisition:    null,
    under_warranty:         false,
    warranty_expiry:        null,
  })

  // ─── Actions ──────────────────────────────────────────────────────────────

  async function loadList() {
    isLoading.value = true
    try {
      const result = await fetchEquipmentList(filters)
      equipmentList.value      = result.data
      pagination.current_page  = result.current_page
      pagination.last_page     = result.last_page
      pagination.per_page      = result.per_page
      pagination.total         = result.total
    } finally {
      isLoading.value = false
    }
  }

  async function loadDropdowns() {
    const [types, officeList, officerList] = await Promise.all([
      fetchEquipmentTypes(),
      fetchOffices(),
      fetchAccountableOfficers(),
    ])
    equipmentTypes.value = types
    offices.value        = officeList
    officers.value       = officerList
  }

  async function submitCreate() {
    isSubmitting.value  = true
    submitError.value   = null
    submitSuccess.value = false
    try {
      await storeEquipment({ ...form })
      submitSuccess.value = true
      resetForm()
    } catch (err: any) {
      submitError.value = err?.response?.data?.message ?? 'Failed to register equipment.'
    } finally {
      isSubmitting.value = false
    }
  }

  async function submitDelete(id: number) {
    await deleteEquipment(id)
    await loadList()
  }

  function onFilterChange() {
    filters.page = 1
    loadList()
  }

  function onPageChange(page: number) {
    filters.page = page
    loadList()
  }

  function resetForm() {
    Object.assign(form, {
      equipment_type_id:      0,
      office_id:              0,
      accountable_officer_id: 0,
      brand:                  '',
      model:                  '',
      serial_number:          '',
      property_number:        '',
      date_of_acquisition:    null,
      under_warranty:         false,
      warranty_expiry:        null,
    })
  }

  return {
    equipmentList, equipmentTypes, offices, officers,
    pagination, filters,
    isLoading, isSubmitting, submitError, submitSuccess,
    form,
    loadList, loadDropdowns, submitCreate, submitDelete,
    onFilterChange, onPageChange, resetForm,
  }
})