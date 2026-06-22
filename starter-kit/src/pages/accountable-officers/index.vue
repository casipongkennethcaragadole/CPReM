<script setup lang="ts">
import { onMounted, ref, reactive, computed } from 'vue'
import axios from 'axios'
import { fetchOffices } from '@/composables/useEquipment'
import type { Office } from '@/types/pm'
import { useSnackbar } from '@/composables/useSnackbar'

const BASE = import.meta.env.VITE_API_BASE_URL
const { notify } = useSnackbar()

interface AccountableOfficer {
  id:             number
  name:           string
  position_title: string | null
  office:         Office | null
}

// ── List state ─────────────────────────────────────────────────────────────
const officers   = ref<AccountableOfficer[]>([])
const offices    = ref<Office[]>([])
const isLoading  = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const filters    = reactive({ search: '', office_id: null as number | null, page: 1 })

// ── Dialog state ───────────────────────────────────────────────────────────
const dialog        = ref(false)
const isEditMode    = ref(false)
const editOfficerId = ref<number | null>(null)
const isSubmitting  = ref(false)
const submitError   = ref<string | null>(null)
const deleteDialog  = ref(false)
const deleteTarget  = ref<AccountableOfficer | null>(null)
const isDeleting    = ref(false)
const deleteError   = ref<string | null>(null)

const form = reactive({
  name:           '',
  position_title: '',
  agency:         '',
  division:       '',
  unit:           '',
  office_id:      null as number | null,
})

const officeItems = computed(() => [
  { title: 'None', value: null },
  ...offices.value.map(o => ({ title: o.name, subtitle: o.division ?? '', value: o.id })),
])

const officeFilterItems = computed(() => [
  { title: 'All Offices', value: null },
  ...offices.value.map(o => ({ title: o.name, value: o.id })),
])

const headers = [
  { title: 'Name',       key: 'name',     sortable: false },
  { title: 'Position',   key: 'position', sortable: false },
  { title: 'Office',     key: 'office',   sortable: false },
  { title: 'Actions',    key: 'actions',  sortable: false, align: 'center' as const },
] as const

// ── Actions ────────────────────────────────────────────────────────────────
async function loadList() {
  isLoading.value = true
  try {
    const { data } = await axios.get(`${BASE}/accountable-officers`, { params: filters })
    officers.value          = data.data
    pagination.current_page = data.current_page
    pagination.last_page    = data.last_page
    pagination.total        = data.total
  } finally {
    isLoading.value = false
  }
}

function openCreate() {
  isEditMode.value    = false
  editOfficerId.value = null
  submitError.value   = null
  Object.assign(form, { name: '', position_title: '', agency: '', division: '', unit: '', office_id: null })
  dialog.value = true
}

function openEdit(officer: AccountableOfficer) {
  isEditMode.value    = true
  editOfficerId.value = officer.id
  submitError.value   = null
  Object.assign(form, {
    name:           officer.name,
    position_title: officer.position_title ?? '',
    agency:         (officer as any).agency ?? '',
    division:       (officer as any).division ?? '',
    unit:           (officer as any).unit ?? '',
    office_id:      officer.office?.id ?? null,
  })
  dialog.value = true
}

async function handleSubmit() {
  isSubmitting.value = true
  submitError.value  = null
  try {
    const payload = {
      name:           form.name,
      position_title: form.position_title || null,
      agency:         form.agency || null,
      division:       form.division || null,
      unit:           form.unit || null,
      office_id:      form.office_id,
    }
    if (isEditMode.value) {
      await axios.put(`${BASE}/accountable-officers/${editOfficerId.value}`, payload)
    } else {
      await axios.post(`${BASE}/accountable-officers`, payload)
    }
    dialog.value = false
    notify(isEditMode.value ? 'Accountable officer updated.' : 'Accountable officer added.')
    await loadList()
  } catch (err: any) {
    const errors = err?.response?.data?.errors
    submitError.value = errors
      ? Object.values(errors).flat().join(' ')
      : err?.response?.data?.message ?? 'Submission failed.'
  } finally {
    isSubmitting.value = false
  }
}

function confirmDelete(officer: AccountableOfficer) {
  deleteTarget.value = officer
  deleteError.value  = null
  deleteDialog.value = true
}

async function handleDelete() {
  if (!deleteTarget.value) return
  isDeleting.value  = true
  deleteError.value = null
  try {
    await axios.delete(`${BASE}/accountable-officers/${deleteTarget.value.id}`)
    deleteDialog.value = false
    deleteTarget.value = null
    notify('Accountable officer deleted.', 'warning')
    await loadList()
  } catch (err: any) {
    deleteError.value = err?.response?.data?.message ?? 'Failed to delete officer.'
  } finally {
    isDeleting.value = false
  }
}

function onFilterChange() {
  filters.page = 1
  loadList()
}

onMounted(async () => {
  await Promise.all([
    loadList(),
    fetchOffices().then(o => offices.value = o),
  ])
})
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h4 class="text-h4 font-weight-semibold">Accountable Officers</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          Manage personnel assigned as accountable officers for equipment.
        </p>
      </div>
      <VBtn color="primary" prepend-icon="ri-add-line" @click="openCreate">
        Add Officer
      </VBtn>
    </div>

    <!-- Filters -->
    <VCard class="mb-6">
      <VCardText>
        <VRow>
          <VCol cols="12" md="6">
            <VTextField
              v-model="filters.search"
              label="Search"
              placeholder="Name or position..."
              prepend-inner-icon="ri-search-line"
              variant="outlined"
              density="comfortable"
              clearable
              hide-details
              @update:model-value="onFilterChange"
            />
          </VCol>
          <VCol cols="12" md="4">
            <VSelect
              v-model="filters.office_id"
              :items="officeFilterItems"
              item-title="title"
              item-value="value"
              label="Office"
              variant="outlined"
              density="comfortable"
              hide-details
              @update:model-value="onFilterChange"
            />
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- Table -->
    <VCard>
      <VDataTableServer
        :headers="headers"
        :items="officers"
        :items-length="pagination.total"
        :loading="isLoading"
        :items-per-page="pagination.per_page"
        :page="pagination.current_page"
        density="comfortable"
        @update:page="p => { filters.page = p; loadList() }"
      >
        <template #item.name="{ item }">
          <span class="font-weight-semibold text-body-1">{{ item.name }}</span>
        </template>

        <template #item.position="{ item }">
          <span class="text-body-2 text-medium-emphasis">{{ item.position_title ?? '—' }}</span>
        </template>

        <template #item.office="{ item }">
          <div class="d-flex flex-column">
            <span class="text-body-2 font-weight-medium">{{ item.office?.name ?? '—' }}</span>
            <span class="text-body-2 text-medium-emphasis">{{ item.office?.division ?? '' }}</span>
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
              <VListItem prepend-icon="ri-edit-line" title="Edit" @click="openEdit(item)" />
              <VDivider />
              <VListItem prepend-icon="ri-delete-bin-line" title="Delete" class="text-error" @click="confirmDelete(item)" />
            </VList>
          </VMenu>
        </template>

        <template #no-data>
          <div class="text-center py-10">
            <VIcon size="48" icon="ri-user-line" class="mb-3 text-medium-emphasis" />
            <p class="text-body-1 text-medium-emphasis">No accountable officers found.</p>
          </div>
        </template>
      </VDataTableServer>
    </VCard>

    <!-- Create / Edit Dialog -->
    <VDialog v-model="dialog" max-width="480" persistent>
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">
          {{ isEditMode ? 'Edit Officer' : 'Add Accountable Officer' }}
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-6">
          <VAlert v-if="submitError" type="error" variant="tonal" class="mb-4" closable @click:close="submitError = null">
            {{ submitError }}
          </VAlert>
          <VRow>
            <VCol cols="12">
              <VTextField
                v-model="form.name"
                label="Full Name *"
                placeholder="e.g. Juan dela Cruz"
                variant="outlined"
                density="comfortable"
              />
            </VCol>
            <VCol cols="12">
              <VTextField
                v-model="form.position_title"
                label="Position / Title"
                placeholder="e.g. Administrative Officer II"
                variant="outlined"
                density="comfortable"
              />
            </VCol>
            <VCol cols="12" md="4">
              <VTextField v-model="form.agency" label="Agency" variant="outlined" density="comfortable" />
            </VCol>
            <VCol cols="12" md="4">
              <VTextField v-model="form.division" label="Division" variant="outlined" density="comfortable" />
            </VCol>
            <VCol cols="12" md="4">
              <VTextField v-model="form.unit" label="Unit" variant="outlined" density="comfortable" />
            </VCol>
            <VCol cols="12">
              <VAutocomplete
                v-model="form.office_id"
                :items="officeItems"
                item-title="title"
                item-value="value"
                label="Office"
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
        <VDivider />
        <VCardActions class="px-6 py-4">
          <VSpacer />
          <VBtn variant="tonal" color="secondary" @click="dialog = false">Cancel</VBtn>
          <VBtn color="primary" :loading="isSubmitting" @click="handleSubmit">
            {{ isEditMode ? 'Save Changes' : 'Add Officer' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Delete Dialog -->
    <VDialog v-model="deleteDialog" max-width="420">
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">Delete Officer</VCardTitle>
        <VCardText class="px-6">
          <VAlert v-if="deleteError" type="error" variant="tonal" class="mb-4">
            {{ deleteError }}
          </VAlert>
          Are you sure you want to delete <strong>{{ deleteTarget?.name }}</strong>?
          Officers assigned to equipment cannot be deleted.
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