<script setup lang="ts">
import { onMounted, ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useEquipmentStore } from '@/stores/equipment'
import { useAuth } from '@/composables/useAuth'
import type { Equipment } from '@/types/pm'

const router = useRouter()
const store  = useEquipmentStore()
const { can } = useAuth()

// Delete dialog
const deleteDialog = ref(false)
const deleteTarget = ref<Equipment | null>(null)
const isDeleting   = ref(false)

function confirmDelete(equipment: Equipment) {
  deleteTarget.value = equipment
  deleteDialog.value = true
}

async function handleDelete() {
  if (!deleteTarget.value) return
  isDeleting.value = true
  try {
    await store.submitDelete(deleteTarget.value.id)
  } finally {
    isDeleting.value   = false
    deleteDialog.value = false
    deleteTarget.value = null
  }
}

// Warranty helpers — use under_warranty + warranty_expiry (no computed accessor from API)
function warrantyColor(equipment: Equipment): string {
  if (!equipment.under_warranty) return 'default'
  if (!equipment.warranty_expiry) return 'success'
  return new Date(equipment.warranty_expiry) > new Date() ? 'success' : 'error'
}

function warrantyLabel(equipment: Equipment): string {
  if (!equipment.under_warranty) return 'No Warranty'
  if (!equipment.warranty_expiry) return 'Under Warranty'
  return new Date(equipment.warranty_expiry) > new Date() ? 'Under Warranty' : 'Expired'
}

// Filter items
const typeItems = computed(() => [
  { title: 'All Types', value: null },
  ...store.equipmentTypes.map(t => ({ title: t.name, value: t.id })),
])

const officeItems = computed(() => [
  { title: 'All Offices', value: null },
  ...store.offices.map(o => ({ title: o.name, value: o.id })),
])

// Headers — use 'as const' to satisfy Vuetify's strict readonly type
const headers = [
  { title: 'Equipment',           key: 'equipment',       sortable: false },
  { title: 'Type',                key: 'type',            sortable: false },
  { title: 'Office',              key: 'office',          sortable: false },
  { title: 'Serial No.',          key: 'serial_number',   sortable: false },
  { title: 'Property No.',        key: 'property_number', sortable: false },
  { title: 'Warranty',            key: 'warranty',        sortable: false },
  { title: 'Accountable Officer', key: 'officer',         sortable: false },
  { title: 'Actions',             key: 'actions',         sortable: false, align: 'center' as const },
] as const

onMounted(async () => {
  await Promise.all([store.loadList(), store.loadDropdowns()])
})
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h4 class="text-h4 font-weight-semibold">Equipment</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          Manage all registered equipment across offices.
        </p>
      </div>
      <VBtn v-if="can.registerEquipment.value" color="primary" prepend-icon="ri-add-line" @click="router.push('/equipment/create')">
        Register Equipment
      </VBtn>
    </div>

    <!-- Filters -->
    <VCard class="mb-6">
      <VCardText>
        <VRow>
          <VCol cols="12" md="5">
            <VTextField
              v-model="store.filters.search"
              label="Search"
              placeholder="Brand, model, serial or property number..."
              prepend-inner-icon="ri-search-line"
              variant="outlined"
              density="comfortable"
              clearable
              hide-details
              @update:model-value="store.onFilterChange"
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="store.filters.equipment_type_id"
              :items="typeItems"
              item-title="title"
              item-value="value"
              label="Equipment Type"
              variant="outlined"
              density="comfortable"
              hide-details
              @update:model-value="store.onFilterChange"
            />
          </VCol>
          <VCol cols="12" md="4">
            <VSelect
              v-model="store.filters.office_id"
              :items="officeItems"
              item-title="title"
              item-value="value"
              label="Office"
              variant="outlined"
              density="comfortable"
              hide-details
              @update:model-value="store.onFilterChange"
            />
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- Table -->
    <VCard>
      <VDataTableServer
        :headers="headers"
        :items="store.equipmentList"
        :items-length="store.pagination.total"
        :loading="store.isLoading"
        :items-per-page="store.pagination.per_page"
        :page="store.pagination.current_page"
        density="comfortable"
        @update:page="store.onPageChange"
      >
        <template #item.equipment="{ item }">
          <div class="d-flex flex-column py-2">
            <span class="font-weight-semibold text-body-1">{{ item.brand }} {{ item.model }}</span>
            <span class="text-body-2">Acquired: {{ item.date_of_acquisition ?? '—' }}</span>
          </div>
        </template>

        <template #item.type="{ item }">
          <VChip size="small" variant="tonal" color="primary">{{ item.type.name }}</VChip>
        </template>

        <template #item.office="{ item }">
          <div class="d-flex flex-column">
            <span class="text-body-2 font-weight-medium">{{ item.office.name }}</span>
            <span class="text-body-2">{{ item.office.division }}</span>
          </div>
        </template>

        <template #item.serial_number="{ item }">
          <span class="text-body-2 font-weight-medium">{{ item.serial_number }}</span>
        </template>

        <template #item.property_number="{ item }">
          <span class="text-body-2 font-weight-medium">{{ item.property_number }}</span>
        </template>

        <template #item.warranty="{ item }">
          <VChip :color="warrantyColor(item)" size="small" variant="tonal">
            {{ warrantyLabel(item) }}
          </VChip>
        </template>

        <template #item.officer="{ item }">
          <div class="d-flex flex-column">
            <span class="text-body-2 font-weight-medium">{{ item.accountable_officer?.name ?? '—' }}</span>
            <span class="text-body-2">{{ item.accountable_officer?.position_title ?? '' }}</span>
          </div>
        </template>

        <template #item.actions="{ item }">
          <VMenu location="bottom end">
            <template #activator="{ props }">
              <VBtn icon variant="tonal" color="primary" size="small" v-bind="props" @click.stop>
                <VIcon icon="ri-more-2-fill" size="18" />
              </VBtn>
            </template>
            <VList density="compact" min-width="150">
              <VListItem
                prepend-icon="ri-eye-line"
                title="View"
                @click="router.push({ name: 'equipment-id', params: { id: item.id } })"
              />
              <template v-if="can.editDeleteEquipment.value">
                <VListItem
                  prepend-icon="ri-edit-line"
                  title="Edit"
                  @click="router.push({ name: 'equipment-id', params: { id: item.id }, query: { edit: '1' } })"
                />
                <VDivider />
                <VListItem
                  prepend-icon="ri-delete-bin-line"
                  title="Delete"
                  class="text-error"
                  @click="confirmDelete(item)"
                />
              </template>
            </VList>
          </VMenu>
        </template>

        <template #no-data>
          <div class="text-center py-10">
            <VIcon size="48" icon="ri-computer-line" class="mb-3 text-medium-emphasis" />
            <p class="text-body-1 text-medium-emphasis">No equipment found.</p>
            <VBtn color="primary" variant="tonal" class="mt-3" @click="router.push('/equipment/create')">
              Register Equipment
            </VBtn>
          </div>
        </template>
      </VDataTableServer>
    </VCard>

    <!-- Delete Dialog -->
    <VDialog v-model="deleteDialog" max-width="420">
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">Delete Equipment</VCardTitle>
        <VCardText class="px-6">
          Are you sure you want to delete
          <strong>{{ deleteTarget?.brand }} {{ deleteTarget?.model }}</strong>?
          This action cannot be undone.
        </VCardText>
        <VCardActions class="px-6 pb-6">
          <VSpacer />
          <VBtn variant="tonal" @click="deleteDialog = false">Cancel</VBtn>
          <VBtn color="error" :loading="isDeleting" @click="handleDelete">Delete</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>