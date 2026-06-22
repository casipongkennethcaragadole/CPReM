<script setup lang="ts">
import { onMounted, computed, reactive, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { fetchEquipmentDetail, updateEquipment, fetchEquipmentTypes, fetchOffices, fetchAccountableOfficers, type AccountableOfficer } from '@/composables/useEquipment'
import type { Equipment, EquipmentType, Office, User } from '@/types/pm'

const router = useRouter()
const route  = useRoute()
const id     = Number(route.params.id)

const isLoading    = ref(true)
const isSubmitting = ref(false)
const submitError  = ref<string | null>(null)

const equipmentTypes = ref<EquipmentType[]>([])
const offices        = ref<Office[]>([])
const officers       = ref<User[]>([])

const form = reactive({
  equipment_type_id:      0,
  office_id:              0,
  accountable_officer_id: 0,
  brand:                  '',
  model:                  '',
  serial_number:          '',
  property_number:        '',
  date_of_acquisition:    null as string | null,
  under_warranty:         false,
  warranty_expiry:        null as string | null,
})

// Dropdown items
const typeItems    = computed(() => equipmentTypes.value.map(t => ({ title: t.name, value: t.id })))
const officeItems  = computed(() => offices.value.map(o => ({ title: o.name, subtitle: o.division ?? '', value: o.id })))
const officerItems = computed(() => officers.value.map(u => ({ title: u.name, subtitle: u.position_title ?? '', value: u.id })))

async function handleSubmit() {
  isSubmitting.value = true
  submitError.value  = null
  try {
    await updateEquipment(id, { ...form })
    router.push(`/equipment/${id}`)
  } catch (err: any) {
    submitError.value = err?.response?.data?.message ?? 'Failed to update equipment.'
  } finally {
    isSubmitting.value = false
  }
}

onMounted(async () => {
  try {
    const [equipment, types, officeList, officerList] = await Promise.all([
      fetchEquipmentDetail(id),
      fetchEquipmentTypes(),
      fetchOffices(),
      fetchAccountableOfficers(),
    ])

    // Populate dropdowns
    equipmentTypes.value = types
    offices.value        = officeList
    officers.value       = officerList

    // Populate form from existing data
    form.equipment_type_id      = equipment.type.id
    form.office_id              = equipment.office.id
    form.accountable_officer_id = equipment.accountable_officer.id
    form.brand                  = equipment.brand
    form.model                  = equipment.model
    form.serial_number          = equipment.serial_number
    form.property_number        = equipment.property_number
    form.date_of_acquisition    = equipment.date_of_acquisition
    form.under_warranty         = equipment.under_warranty
    form.warranty_expiry        = equipment.warranty_expiry
  } finally {
    isLoading.value = false
  }
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center gap-3 mb-6">
      <VBtn icon variant="text" color="default" @click="router.push(`/equipment/${id}`)">
        <VIcon icon="ri-arrow-left-line" />
      </VBtn>
      <div>
        <h4 class="text-h4 font-weight-semibold">Edit Equipment</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">Update equipment information.</p>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="text-center py-10">
      <VProgressCircular indeterminate color="primary" size="48" />
    </div>

    <template v-else>
      <!-- Error -->
      <VAlert v-if="submitError" type="error" variant="tonal" class="mb-6" closable @click:close="submitError = null">
        {{ submitError }}
      </VAlert>

      <VRow>
        <!-- Left column -->
        <VCol cols="12" md="8">

          <!-- Equipment Details -->
          <VCard class="mb-6">
            <VCardTitle class="py-4 px-6 text-h6">Equipment Details</VCardTitle>
            <VDivider />
            <VCardText class="pa-6">
              <VRow>
                <VCol cols="12" md="6">
                  <VSelect
                    v-model="form.equipment_type_id"
                    :items="typeItems"
                    item-title="title"
                    item-value="value"
                    label="Equipment Type *"
                    variant="outlined"
                    density="comfortable"
                  />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField v-model="form.brand" label="Brand *" variant="outlined" density="comfortable" />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField v-model="form.model" label="Model *" variant="outlined" density="comfortable" />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField v-model="form.serial_number" label="Serial Number *" variant="outlined" density="comfortable" />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField v-model="form.property_number" label="Property Number *" variant="outlined" density="comfortable" />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField v-model="form.date_of_acquisition" label="Date of Acquisition" type="date" variant="outlined" density="comfortable" />
                </VCol>
              </VRow>
            </VCardText>
          </VCard>

          <!-- Warranty -->
          <VCard class="mb-6">
            <VCardTitle class="py-4 px-6 text-h6">Warranty</VCardTitle>
            <VDivider />
            <VCardText class="pa-6">
              <VRow>
                <VCol cols="12">
                  <VSwitch v-model="form.under_warranty" label="Under Warranty" color="primary" hide-details />
                </VCol>
                <VCol v-if="form.under_warranty" cols="12" md="6">
                  <VTextField v-model="form.warranty_expiry" label="Warranty Expiry Date" type="date" variant="outlined" density="comfortable" />
                </VCol>
              </VRow>
            </VCardText>
          </VCard>

        </VCol>

        <!-- Right column -->
        <VCol cols="12" md="4">

          <!-- Assignment -->
          <VCard class="mb-6">
            <VCardTitle class="py-4 px-6 text-h6">Assignment</VCardTitle>
            <VDivider />
            <VCardText class="pa-6">
              <VRow>
                <VCol cols="12">
                  <VAutocomplete
                    v-model="form.office_id"
                    :items="officeItems"
                    item-title="title"
                    item-value="value"
                    label="Office *"
                    variant="outlined"
                    density="comfortable"
                    clearable
                  >
                    <template #item="{ props, item }">
                      <VListItem v-bind="props" :subtitle="item.raw.subtitle" />
                    </template>
                  </VAutocomplete>
                </VCol>
                <VCol cols="12">
                  <VAutocomplete
                    v-model="form.accountable_officer_id"
                    :items="officerItems"
                    item-title="title"
                    item-value="value"
                    label="Accountable Officer *"
                    variant="outlined"
                    density="comfortable"
                    clearable
                  >
                    <template #item="{ props, item }">
                      <VListItem v-bind="props" :subtitle="item.raw.subtitle" />
                    </template>
                  </VAutocomplete>
                </VCol>
              </VRow>
            </VCardText>
          </VCard>

          <!-- Actions -->
          <VCard>
            <VCardText class="pa-6">
              <VBtn
                color="primary"
                block
                size="large"
                :loading="isSubmitting"
                :disabled="isSubmitting"
                prepend-icon="ri-save-line"
                class="mb-3"
                @click="handleSubmit"
              >
                Save Changes
              </VBtn>
              <VBtn
                variant="tonal"
                color="secondary"
                block
                @click="router.push(`/equipment/${id}`)"
              >
                Cancel
              </VBtn>
            </VCardText>
          </VCard>

        </VCol>
      </VRow>
    </template>
  </div>
</template>