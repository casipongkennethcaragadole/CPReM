<script setup lang="ts">
import { onMounted, computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useEquipmentStore } from '@/stores/equipment'

const router = useRouter()
const store  = useEquipmentStore()

// ─── Dropdown items ───────────────────────────────────────────────────────────
const typeItems = computed(() =>
  store.equipmentTypes.map(t => ({ title: t.name, value: t.id }))
)

const officeItems = computed(() =>
  store.offices.map(o => ({
    title:    o.name,
    subtitle: o.division ?? '',
    value:    o.id,
  }))
)

const officerItems = computed(() =>
  store.officers.map(u => ({
    title:    u.name,
    subtitle: u.position_title ?? '',
    value:    u.id,
  }))
)

// ─── Submit ───────────────────────────────────────────────────────────────────
async function handleSubmit() {
  await store.submitCreate()
  if (store.submitSuccess)
    router.push('/equipment')
}

onMounted(() => {
  store.resetForm()
  store.loadDropdowns()
})
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center gap-3 mb-6">
      <VBtn
        icon
        variant="text"
        color="default"
        @click="router.push('/equipment')"
      >
        <VIcon icon="ri-arrow-left-line" />
      </VBtn>
      <div>
        <h4 class="text-h4 font-weight-semibold">Register Equipment</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          Add a new equipment record to the system.
        </p>
      </div>
    </div>

    <!-- Error Alert -->
    <VAlert
      v-if="store.submitError"
      type="error"
      variant="tonal"
      class="mb-6"
      closable
    >
      {{ store.submitError }}
    </VAlert>

    <VRow>
      <!-- ── Left Column ───────────────────────────────────────────────── -->
      <VCol cols="12" md="8">

        <!-- Equipment Details -->
        <VCard class="mb-6">
          <VCardTitle class="py-4 px-6 text-h6">Equipment Details</VCardTitle>
          <VDivider />
          <VCardText class="pa-6">
            <VRow>
              <VCol cols="12" md="6">
                <VSelect
                  v-model="store.form.equipment_type_id"
                  :items="typeItems"
                  item-title="title"
                  item-value="value"
                  label="Equipment Type *"
                  variant="outlined"
                  density="comfortable"
                />
              </VCol>
              <VCol cols="12" md="6">
                <VTextField
                  v-model="store.form.brand"
                  label="Brand *"
                  placeholder="e.g. Dell, HP, Lenovo"
                  variant="outlined"
                  density="comfortable"
                />
              </VCol>
              <VCol cols="12" md="6">
                <VTextField
                  v-model="store.form.model"
                  label="Model *"
                  placeholder="e.g. OptiPlex 7090"
                  variant="outlined"
                  density="comfortable"
                />
              </VCol>
              <VCol cols="12" md="6">
                <VTextField
                  v-model="store.form.serial_number"
                  label="Serial Number *"
                  placeholder="e.g. SN-0001"
                  variant="outlined"
                  density="comfortable"
                />
              </VCol>
              <VCol cols="12" md="6">
                <VTextField
                  v-model="store.form.property_number"
                  label="Property Number *"
                  placeholder="e.g. PN-0001"
                  variant="outlined"
                  density="comfortable"
                />
              </VCol>
              <VCol cols="12" md="6">
                <VTextField
                  v-model="store.form.date_of_acquisition"
                  label="Date of Acquisition"
                  type="date"
                  variant="outlined"
                  density="comfortable"
                />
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
                <VSwitch
                  v-model="store.form.under_warranty"
                  label="Under Warranty"
                  color="primary"
                  hide-details
                />
              </VCol>
              <VCol v-if="store.form.under_warranty" cols="12" md="6">
                <VTextField
                  v-model="store.form.warranty_expiry"
                  label="Warranty Expiry Date"
                  type="date"
                  variant="outlined"
                  density="comfortable"
                />
              </VCol>
            </VRow>
          </VCardText>
        </VCard>

      </VCol>

      <!-- ── Right Column ──────────────────────────────────────────────── -->
      <VCol cols="12" md="4">

        <!-- Assignment -->
        <VCard class="mb-6">
          <VCardTitle class="py-4 px-6 text-h6">Assignment</VCardTitle>
          <VDivider />
          <VCardText class="pa-6">
            <VRow>
              <VCol cols="12">
                <VAutocomplete
                  v-model="store.form.office_id"
                  :items="officeItems"
                  item-title="title"
                  item-value="value"
                  label="Office *"
                  placeholder="Select office"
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
                  v-model="store.form.accountable_officer_id"
                  :items="officerItems"
                  item-title="title"
                  item-value="value"
                  label="Accountable Officer *"
                  placeholder="Select officer"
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
              :loading="store.isSubmitting"
              :disabled="store.isSubmitting"
              prepend-icon="ri-save-line"
              class="mb-3"
              @click="handleSubmit"
            >
              Register Equipment
            </VBtn>
            <VBtn
              variant="tonal"
              color="secondary"
              block
              @click="router.push('/equipment')"
            >
              Cancel
            </VBtn>
          </VCardText>
        </VCard>

      </VCol>
    </VRow>
  </div>
</template>