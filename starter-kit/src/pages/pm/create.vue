<script setup lang="ts">
import { onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { usePmFormStore } from '@/stores/pmForm'
import ChecklistSection from '@/components/pm/ChecklistSection.vue'
import { useSnackbar } from '@/composables/useSnackbar'

const router = useRouter()
const store  = usePmFormStore()
const { notify } = useSnackbar()

// Get logged-in user id from Materio's cookie-based auth
const userData = useCookie<{ id: number } | null>('userData')

const equipmentStatusOptions = [
  { title: 'Serviceable (Good Working Condition)', value: 'serviceable'           },
  { title: 'For Repair',                           value: 'for_repair'            },
  { title: 'For Parts Replacement',                value: 'for_parts_replacement' },
  { title: 'Unserviceable (Beyond Repair)',         value: 'unserviceable'         },
]

const equipmentItems = computed(() =>
  store.equipmentList.map(e => ({
    title:    `${e.brand} ${e.model} — ${e.serial_number}`,
    subtitle: `${e.type.name} | ${e.office.name}`,
    value:    e.id,
  }))
)

const technicianItems = computed(() =>
  store.technicianList.map(u => ({
    title:    u.name,
    subtitle: u.position_title ?? '',
    value:    u.id,
  }))
)

const selectedEquipment = computed(() => store.selectedEquipment)

onMounted(async () => {
  await Promise.all([store.loadEquipment(), store.loadTechnicians()])
})

async function handleSubmit() {
  const performedById = userData.value?.id
  if (!performedById) return
  await store.submit(performedById)
  if (store.submitSuccess) {
    notify('PM record submitted successfully.')
    router.push('/pm-records')
  }
}
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h4 class="text-h4 font-weight-semibold">Preventive Maintenance Form</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          Complete all checklist items and submit the PM record.
        </p>
      </div>
      <VChip color="primary" variant="tonal" size="large">CPReM</VChip>
    </div>

    <!-- Error Alert -->
    <VAlert v-if="store.submitError" type="error" variant="tonal" class="mb-6" closable>
      {{ store.submitError }}
    </VAlert>

    <!-- Section 1: Equipment & Personnel -->
    <VCard class="mb-6">
      <VCardTitle class="py-4 px-6 text-h6">Equipment & Personnel Information</VCardTitle>
      <VDivider />
      <VCardText class="pa-6">
        <VRow>
          <VCol cols="12" md="6">
            <VAutocomplete
              v-model="store.form.equipment_id"
              :items="equipmentItems"
              :loading="store.isLoadingEquipment"
              item-title="title"
              item-value="value"
              label="Equipment *"
              placeholder="Select equipment"
              variant="outlined"
              density="comfortable"
              clearable
              @update:model-value="val => val && store.onEquipmentChange(val)"
            >
              <template #item="{ props, item }">
                <VListItem v-bind="props" :subtitle="item.raw.subtitle" />
              </template>
            </VAutocomplete>
          </VCol>

          <VCol cols="12" md="6">
            <VTextField
              v-model="store.form.date_conducted"
              label="Date Conducted *"
              type="date"
              variant="outlined"
              density="comfortable"
            />
          </VCol>

          <!-- Equipment Info (read-only) -->
          <template v-if="selectedEquipment">
            <VCol cols="12" md="3">
              <VTextField :model-value="selectedEquipment.type.name" label="Equipment Type" variant="outlined" density="comfortable" readonly />
            </VCol>
            <VCol cols="12" md="3">
              <VTextField :model-value="selectedEquipment.office.name" label="Office" variant="outlined" density="comfortable" readonly />
            </VCol>
            <VCol cols="12" md="3">
              <VTextField :model-value="selectedEquipment.serial_number" label="Serial Number" variant="outlined" density="comfortable" readonly />
            </VCol>
            <VCol cols="12" md="3">
              <VTextField :model-value="selectedEquipment.property_number" label="Property Number" variant="outlined" density="comfortable" readonly />
            </VCol>
            <VCol cols="12" md="6">
              <VTextField :model-value="selectedEquipment.accountable_officer.name" label="Accountable Officer" variant="outlined" density="comfortable" readonly />
            </VCol>
            <VCol cols="12" md="6">
              <VTextField :model-value="selectedEquipment.accountable_officer.position_title ?? ''" label="Position / Designation" variant="outlined" density="comfortable" readonly />
            </VCol>
          </template>

          <VCol cols="12" md="6">
            <VAutocomplete
              v-model="store.form.technical_partner_id"
              :items="technicianItems"
              item-title="title"
              item-value="value"
              label="Technical Partner (Optional)"
              placeholder="Select technical partner"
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

    <!-- Section 2: Checklist -->
    <div v-if="store.isLoadingTemplate" class="text-center py-10">
      <VProgressCircular indeterminate color="primary" size="48" />
      <p class="text-body-1 text-medium-emphasis mt-4">Loading checklist...</p>
    </div>

    <template v-else-if="store.form.checklist_items.length > 0">
      <h5 class="text-h5 font-weight-semibold mb-4">Maintenance Checklist</h5>
      <ChecklistSection
        v-for="(items, section) in store.sections"
        :key="section"
        :section="String(section)"
        :items="items.map(tpl => store.form.checklist_items.find(i => i.checklist_template_id === tpl.id)!)"
      />
    </template>

    <VCard v-else-if="!store.form.equipment_id" class="mb-6">
      <VCardText class="text-center py-10 text-medium-emphasis">
        <VIcon size="48" icon="ri-clipboard-line" class="mb-3 d-block mx-auto" />
        Select an equipment above to load its maintenance checklist.
      </VCardText>
    </VCard>

    <!-- Section 3: Findings & Status -->
    <VCard v-if="store.form.checklist_items.length > 0" class="mb-6">
      <VCardTitle class="py-4 px-6 text-h6">Findings & Equipment Status</VCardTitle>
      <VDivider />
      <VCardText class="pa-6">
        <VRow>
          <VCol v-if="store.hasIssues" cols="12">
            <VAlert type="warning" variant="tonal" icon="ri-alert-line">
              One or more checklist items have issues. Please document findings below.
            </VAlert>
          </VCol>
          <VCol cols="12" md="6">
            <VTextarea v-model="store.form.diagnosis" label="Diagnosis / Findings" placeholder="Describe the overall condition and any issues found..." variant="outlined" rows="4" />
          </VCol>
          <VCol cols="12" md="6">
            <VTextarea v-model="store.form.action_taken" label="Action Taken / Recommendations" placeholder="Describe actions performed or recommendations..." variant="outlined" rows="4" />
          </VCol>
          <VCol cols="12" md="6">
            <VSelect
              v-model="store.form.equipment_status"
              :items="equipmentStatusOptions"
              item-title="title"
              item-value="value"
              label="Equipment Status *"
              variant="outlined"
              density="comfortable"
            />
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- Submit -->
    <div v-if="store.isFormReady" class="d-flex justify-end gap-4 mb-6">
      <VBtn variant="tonal" color="secondary" @click="store.resetForm()">Reset</VBtn>
      <VBtn
        color="primary"
        size="large"
        :loading="store.isSubmitting"
        :disabled="store.isSubmitting"
        prepend-icon="ri-save-line"
        @click="handleSubmit"
      >
        Submit PM Record
      </VBtn>
    </div>
  </div>
</template>