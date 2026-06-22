<script setup lang="ts">
import { onMounted, ref, reactive } from 'vue'
import axios from 'axios'
import { useSnackbar } from '@/composables/useSnackbar'

const BASE = import.meta.env.VITE_API_BASE_URL
const { notify } = useSnackbar()

interface EquipmentType {
  id:                  number
  name:                string
  slug:                string
  equipment_count:     number
  pm_interval_months:  number
}

// ── State ──────────────────────────────────────────────────────────────────
const types      = ref<EquipmentType[]>([])
const isLoading  = ref(false)

// ── Dialog ─────────────────────────────────────────────────────────────────
const dialog       = ref(false)
const isEditMode   = ref(false)
const editId       = ref<number | null>(null)
const isSubmitting = ref(false)
const submitError  = ref<string | null>(null)
const deleteDialog = ref(false)
const deleteTarget = ref<EquipmentType | null>(null)
const isDeleting   = ref(false)
const deleteError  = ref<string | null>(null)

const form = reactive({ name: '', pm_interval_months: 3 })

const headers = [
  { title: 'Name',        key: 'name',               sortable: false },
  { title: 'Slug',        key: 'slug',               sortable: false },
  { title: 'PM Interval', key: 'pm_interval_months', sortable: false },
  { title: 'Equipment',   key: 'equipment_count',    sortable: false },
  { title: 'Actions',     key: 'actions',            sortable: false, align: 'center' as const },
] as const

// ── Actions ────────────────────────────────────────────────────────────────
async function loadList() {
  isLoading.value = true
  try {
    const { data } = await axios.get(`${BASE}/equipment-types`)
    types.value = data.data
  } finally {
    isLoading.value = false
  }
}

function openCreate() {
  isEditMode.value         = false
  editId.value             = null
  submitError.value        = null
  form.name                = ''
  form.pm_interval_months  = 3
  dialog.value             = true
}

function openEdit(type: EquipmentType) {
  isEditMode.value         = true
  editId.value             = type.id
  submitError.value        = null
  form.name                = type.name
  form.pm_interval_months  = type.pm_interval_months ?? 3
  dialog.value             = true
}

async function handleSubmit() {
  isSubmitting.value = true
  submitError.value  = null
  try {
    const payload = { name: form.name, pm_interval_months: form.pm_interval_months }
    if (isEditMode.value) {
      await axios.put(`${BASE}/equipment-types/${editId.value}`, payload)
    } else {
      await axios.post(`${BASE}/equipment-types`, payload)
    }
    dialog.value = false
    notify(isEditMode.value ? 'Equipment type updated.' : 'Equipment type added.')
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

function confirmDelete(type: EquipmentType) {
  deleteTarget.value = type
  deleteError.value  = null
  deleteDialog.value = true
}

async function handleDelete() {
  if (!deleteTarget.value) return
  isDeleting.value  = true
  deleteError.value = null
  try {
    await axios.delete(`${BASE}/equipment-types/${deleteTarget.value.id}`)
    deleteDialog.value = false
    deleteTarget.value = null
    notify('Equipment type deleted.', 'warning')
    await loadList()
  } catch (err: any) {
    deleteError.value = err?.response?.data?.message ?? 'Failed to delete.'
  } finally {
    isDeleting.value = false
  }
}

onMounted(() => loadList())
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h4 class="text-h4 font-weight-semibold">Equipment Types</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          Manage equipment categories. Each type has its own PM checklist.
        </p>
      </div>
      <VBtn color="primary" prepend-icon="ri-add-line" @click="openCreate">
        Add Type
      </VBtn>
    </div>

    <!-- Info Alert -->
    <VAlert type="info" variant="tonal" class="mb-6" density="compact">
      After adding a new equipment type, go to <strong>Checklist Templates</strong> to add checklist items for it.
    </VAlert>

    <!-- Table -->
    <VCard>
      <VDataTable
        :headers="headers"
        :items="types"
        :loading="isLoading"
        density="comfortable"
      >
        <template #item.name="{ item }">
          <span class="font-weight-semibold text-body-1">{{ item.name }}</span>
        </template>

        <template #item.slug="{ item }">
          <code class="text-body-2 text-primary">{{ item.slug }}</code>
        </template>

        <template #item.pm_interval_months="{ item }">
          <VChip size="small" variant="tonal" color="info">
            Every {{ item.pm_interval_months }} month{{ item.pm_interval_months === 1 ? '' : 's' }}
          </VChip>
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
              <VListItem prepend-icon="ri-edit-line" title="Edit" @click="openEdit(item)" />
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
            <VIcon size="48" icon="ri-computer-line" class="mb-3 text-medium-emphasis" />
            <p class="text-body-1 text-medium-emphasis">No equipment types found.</p>
          </div>
        </template>
      </VDataTable>
    </VCard>

    <!-- Create / Edit Dialog -->
    <VDialog v-model="dialog" max-width="400" persistent>
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">
          {{ isEditMode ? 'Edit Equipment Type' : 'Add Equipment Type' }}
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-6">
          <VAlert v-if="submitError" type="error" variant="tonal" class="mb-4" closable @click:close="submitError = null">
            {{ submitError }}
          </VAlert>
          <VTextField
            v-model="form.name"
            label="Type Name *"
            placeholder="e.g. Projector"
            variant="outlined"
            density="comfortable"
            hint="Slug will be auto-generated from the name"
            persistent-hint
            class="mb-4"
          />
          <VTextField
            v-model.number="form.pm_interval_months"
            label="PM Interval (months) *"
            type="number"
            :min="1"
            :max="60"
            variant="outlined"
            density="comfortable"
            hint="How often this equipment type requires preventive maintenance"
            persistent-hint
          />
        </VCardText>
        <VDivider />
        <VCardActions class="px-6 py-4">
          <VSpacer />
          <VBtn variant="tonal" color="secondary" @click="dialog = false">Cancel</VBtn>
          <VBtn color="primary" :loading="isSubmitting" @click="handleSubmit">
            {{ isEditMode ? 'Save Changes' : 'Add Type' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Delete Dialog -->
    <VDialog v-model="deleteDialog" max-width="420">
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">Delete Equipment Type</VCardTitle>
        <VCardText class="px-6">
          <VAlert v-if="deleteError" type="error" variant="tonal" class="mb-4">
            {{ deleteError }}
          </VAlert>
          Are you sure you want to delete <strong>{{ deleteTarget?.name }}</strong>?
          Types with existing equipment cannot be deleted.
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