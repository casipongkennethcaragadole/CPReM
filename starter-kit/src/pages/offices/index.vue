<script setup lang="ts">
import { onMounted, ref, reactive } from 'vue'
import axios from 'axios'
import { useSnackbar } from '@/composables/useSnackbar'

const BASE = import.meta.env.VITE_API_BASE_URL
const { notify } = useSnackbar()

interface Office {
  id:              number
  name:            string
  division:        string | null
  equipment_count: number
}

// ── List state ─────────────────────────────────────────────────────────────
const offices    = ref<Office[]>([])
const isLoading  = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const filters    = reactive({ search: '', page: 1 })

// ── Dialog state ───────────────────────────────────────────────────────────
const dialog       = ref(false)
const isEditMode   = ref(false)
const editOfficeId = ref<number | null>(null)
const isSubmitting = ref(false)
const submitError  = ref<string | null>(null)
const deleteDialog = ref(false)
const deleteTarget = ref<Office | null>(null)
const isDeleting   = ref(false)
const deleteError  = ref<string | null>(null)

const form = reactive({ name: '', division: '' })

const headers = [
  { title: 'Office Name', key: 'name',            sortable: false },
  { title: 'Division',    key: 'division',         sortable: false },
  { title: 'Equipment',   key: 'equipment_count',  sortable: false },
  { title: 'Actions',     key: 'actions',          sortable: false, align: 'center' as const },
] as const

// ── Actions ────────────────────────────────────────────────────────────────
async function loadList() {
  isLoading.value = true
  try {
    const { data } = await axios.get(`${BASE}/offices`, { params: filters })
    offices.value           = data.data
    pagination.current_page = data.current_page
    pagination.last_page    = data.last_page
    pagination.total        = data.total
  } finally {
    isLoading.value = false
  }
}

function openCreate() {
  isEditMode.value  = false
  editOfficeId.value = null
  submitError.value = null
  Object.assign(form, { name: '', division: '' })
  dialog.value = true
}

function openEdit(office: Office) {
  isEditMode.value   = true
  editOfficeId.value = office.id
  submitError.value  = null
  Object.assign(form, { name: office.name, division: office.division ?? '' })
  dialog.value = true
}

async function handleSubmit() {
  isSubmitting.value = true
  submitError.value  = null
  try {
    const payload = { name: form.name, division: form.division || null }
    if (isEditMode.value) {
      await axios.put(`${BASE}/offices/${editOfficeId.value}`, payload)
    } else {
      await axios.post(`${BASE}/offices`, payload)
    }
    dialog.value = false
    notify(isEditMode.value ? 'Office updated.' : 'Office added.')
    await loadList()
  } catch (err: any) {
    const errors = err?.response?.data?.errors
    if (errors) {
      submitError.value = Object.values(errors).flat().join(' ')
    } else {
      submitError.value = err?.response?.data?.message ?? 'Submission failed.'
    }
  } finally {
    isSubmitting.value = false
  }
}

function confirmDelete(office: Office) {
  deleteTarget.value = office
  deleteError.value  = null
  deleteDialog.value = true
}

async function handleDelete() {
  if (!deleteTarget.value) return
  isDeleting.value  = true
  deleteError.value = null
  try {
    await axios.delete(`${BASE}/offices/${deleteTarget.value.id}`)
    deleteDialog.value = false
    deleteTarget.value = null
    notify('Office deleted.', 'warning')
    await loadList()
  } catch (err: any) {
    deleteError.value = err?.response?.data?.message ?? 'Failed to delete office.'
  } finally {
    isDeleting.value = false
  }
}

function onFilterChange() {
  filters.page = 1
  loadList()
}

onMounted(() => loadList())
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h4 class="text-h4 font-weight-semibold">Offices</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">Manage offices and divisions.</p>
      </div>
      <VBtn color="primary" prepend-icon="ri-add-line" @click="openCreate">
        Add Office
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
              placeholder="Office name or division..."
              prepend-inner-icon="ri-search-line"
              variant="outlined"
              density="comfortable"
              clearable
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
        :items="offices"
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

        <template #item.division="{ item }">
          <span class="text-body-2 text-medium-emphasis">{{ item.division ?? '—' }}</span>
        </template>

        <template #item.equipment_count="{ item }">
          <VChip size="small" variant="tonal" color="primary">
            {{ item.equipment_count }} equipment
          </VChip>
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
                prepend-icon="ri-edit-line"
                title="Edit"
                @click="openEdit(item)"
              />
              <VDivider />
              <VListItem
                prepend-icon="ri-delete-bin-line"
                title="Delete"
                class="text-error"
                @click="confirmDelete(item)"
              />
            </VList>
          </VMenu>
        </template>

        <template #no-data>
          <div class="text-center py-10">
            <VIcon size="48" icon="ri-building-line" class="mb-3 text-medium-emphasis" />
            <p class="text-body-1 text-medium-emphasis">No offices found.</p>
          </div>
        </template>
      </VDataTableServer>
    </VCard>

    <!-- Create / Edit Dialog -->
    <VDialog v-model="dialog" max-width="480" persistent>
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">
          {{ isEditMode ? 'Edit Office' : 'Add Office' }}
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
                label="Office Name *"
                placeholder="e.g. IT Department"
                variant="outlined"
                density="comfortable"
              />
            </VCol>
            <VCol cols="12">
              <VTextField
                v-model="form.division"
                label="Division"
                placeholder="e.g. Administrative Division"
                variant="outlined"
                density="comfortable"
              />
            </VCol>
          </VRow>
        </VCardText>
        <VDivider />
        <VCardActions class="px-6 py-4">
          <VSpacer />
          <VBtn variant="tonal" color="secondary" @click="dialog = false">Cancel</VBtn>
          <VBtn color="primary" :loading="isSubmitting" @click="handleSubmit">
            {{ isEditMode ? 'Save Changes' : 'Add Office' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Delete Dialog -->
    <VDialog v-model="deleteDialog" max-width="420">
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">Delete Office</VCardTitle>
        <VCardText class="px-6">
          <VAlert v-if="deleteError" type="error" variant="tonal" class="mb-4">
            {{ deleteError }}
          </VAlert>
          Are you sure you want to delete <strong>{{ deleteTarget?.name }}</strong>?
          This cannot be undone. Offices with existing equipment cannot be deleted.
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