<script setup lang="ts">
import { onMounted, ref, reactive, computed } from 'vue'
import axios from 'axios'

const BASE = import.meta.env.VITE_API_BASE_URL

interface EquipmentType {
  id:   number
  name: string
  slug: string
}

interface ChecklistTemplate {
  id:                 number
  equipment_type_id:  number
  section:            string
  component:          string
  activity_performed: string
  sort_order:         number
  is_active:          boolean
  equipment_type:     EquipmentType
}

// ── State ──────────────────────────────────────────────────────────────────
const templates      = ref<ChecklistTemplate[]>([])
const equipmentTypes = ref<EquipmentType[]>([])
const isLoading      = ref(false)
const selectedTypeId = ref<number | null>(null)
const searchQuery    = ref('')

// ── Dialog state ───────────────────────────────────────────────────────────
const dialog        = ref(false)
const isEditMode    = ref(false)
const editId        = ref<number | null>(null)
const isSubmitting  = ref(false)
const submitError   = ref<string | null>(null)
const deleteDialog  = ref(false)
const deleteTarget  = ref<ChecklistTemplate | null>(null)
const isDeleting    = ref(false)
const deleteError   = ref<string | null>(null)

const form = reactive({
  equipment_type_id:  null as number | null,
  section:            '',
  component:          '',
  activity_performed: '',
  sort_order:         0,
  is_active:          true,
})

// ── Computed ───────────────────────────────────────────────────────────────
const typeItems = computed(() => [
  { title: 'All Types', value: null },
  ...equipmentTypes.value.map(t => ({ title: t.name, value: t.id })),
])

const typeFormItems = computed(() =>
  equipmentTypes.value.map(t => ({ title: t.name, value: t.id }))
)

// Get unique sections for the selected type (for autocomplete)
const existingSections = computed(() => {
  const filtered = form.equipment_type_id
    ? templates.value.filter(t => t.equipment_type_id === form.equipment_type_id)
    : templates.value
  return [...new Set(filtered.map(t => t.section))]
})

// Group templates by section for display
const groupedTemplates = computed(() => {
  const filtered = templates.value.filter(t => {
    const matchType   = !selectedTypeId.value || t.equipment_type_id === selectedTypeId.value
    const matchSearch = !searchQuery.value ||
      t.component.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      t.activity_performed.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      t.section.toLowerCase().includes(searchQuery.value.toLowerCase())
    return matchType && matchSearch
  })

  return filtered.reduce((acc, item) => {
    const key = `${item.equipment_type.name} — ${item.section}`
    if (!acc[key]) acc[key] = []
    acc[key].push(item)
    return acc
  }, {} as Record<string, ChecklistTemplate[]>)
})

const totalActive   = computed(() => templates.value.filter(t => t.is_active).length)
const totalInactive = computed(() => templates.value.filter(t => !t.is_active).length)

// ── Actions ────────────────────────────────────────────────────────────────
async function loadData() {
  isLoading.value = true
  try {
    const [typesRes, templatesRes] = await Promise.all([
      axios.get(`${BASE}/equipment-types`),
      axios.get(`${BASE}/checklist-templates`),
    ])
    equipmentTypes.value = typesRes.data.data
    templates.value      = templatesRes.data.data
  } finally {
    isLoading.value = false
  }
}

function openCreate() {
  isEditMode.value = false
  editId.value     = null
  submitError.value = null
  Object.assign(form, {
    equipment_type_id:  selectedTypeId.value,
    section:            '',
    component:          '',
    activity_performed: '',
    sort_order:         0,
    is_active:          true,
  })
  dialog.value = true
}

function openEdit(template: ChecklistTemplate) {
  isEditMode.value  = true
  editId.value      = template.id
  submitError.value = null
  Object.assign(form, {
    equipment_type_id:  template.equipment_type_id,
    section:            template.section,
    component:          template.component,
    activity_performed: template.activity_performed,
    sort_order:         template.sort_order,
    is_active:          template.is_active,
  })
  dialog.value = true
}

async function handleSubmit() {
  isSubmitting.value = true
  submitError.value  = null
  try {
    if (isEditMode.value) {
      await axios.put(`${BASE}/checklist-templates/${editId.value}`, { ...form })
    } else {
      await axios.post(`${BASE}/checklist-templates`, { ...form })
    }
    dialog.value = false
    await loadData()
  } catch (err: any) {
    const errors = err?.response?.data?.errors
    submitError.value = errors
      ? Object.values(errors).flat().join(' ')
      : err?.response?.data?.message ?? 'Submission failed.'
  } finally {
    isSubmitting.value = false
  }
}

async function toggleActive(template: ChecklistTemplate) {
  await axios.put(`${BASE}/checklist-templates/${template.id}`, {
    is_active: !template.is_active,
  })
  template.is_active = !template.is_active
}

function confirmDelete(template: ChecklistTemplate) {
  deleteTarget.value = template
  deleteError.value  = null
  deleteDialog.value = true
}

async function handleDelete() {
  if (!deleteTarget.value) return
  isDeleting.value  = true
  deleteError.value = null
  try {
    await axios.delete(`${BASE}/checklist-templates/${deleteTarget.value.id}`)
    deleteDialog.value = false
    deleteTarget.value = null
    await loadData()
  } catch (err: any) {
    deleteError.value = err?.response?.data?.message ?? 'Failed to delete.'
  } finally {
    isDeleting.value = false
  }
}

onMounted(() => loadData())
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h4 class="text-h4 font-weight-semibold">Checklist Templates</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          Manage PM checklist items per equipment type.
        </p>
      </div>
      <VBtn color="primary" prepend-icon="ri-add-line" @click="openCreate">
        Add Item
      </VBtn>
    </div>

    <!-- Summary chips -->
    <div class="d-flex gap-3 mb-6">
      <VChip color="success" variant="tonal">
        {{ totalActive }} Active
      </VChip>
      <VChip color="warning" variant="tonal">
        {{ totalInactive }} Disabled
      </VChip>
    </div>

    <!-- Filters -->
    <VCard class="mb-6">
      <VCardText>
        <VRow>
          <VCol cols="12" md="5">
            <VTextField
              v-model="searchQuery"
              label="Search"
              placeholder="Section, component or activity..."
              prepend-inner-icon="ri-search-line"
              variant="outlined"
              density="comfortable"
              clearable
              hide-details
            />
          </VCol>
          <VCol cols="12" md="4">
            <VSelect
              v-model="selectedTypeId"
              :items="typeItems"
              item-title="title"
              item-value="value"
              label="Equipment Type"
              variant="outlined"
              density="comfortable"
              hide-details
            />
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- Loading -->
    <div v-if="isLoading" class="text-center py-10">
      <VProgressCircular indeterminate color="primary" size="48" />
    </div>

    <!-- Grouped Checklist Items -->
    <template v-else>
      <div v-if="Object.keys(groupedTemplates).length === 0" class="text-center py-10">
        <VIcon size="48" icon="ri-list-check-2" class="mb-3 text-medium-emphasis" />
        <p class="text-body-1 text-medium-emphasis">No checklist items found.</p>
      </div>

      <VCard
        v-for="(items, groupTitle) in groupedTemplates"
        :key="groupTitle"
        class="mb-4"
      >
        <!-- Group Header -->
        <VCardTitle class="bg-primary text-white py-3 px-4 d-flex align-center justify-space-between">
          <span class="text-body-1 font-weight-semibold">{{ groupTitle }}</span>
          <VChip size="x-small" color="white" variant="tonal">
            {{ items.length }} items
          </VChip>
        </VCardTitle>

        <VTable density="compact">
          <thead>
            <tr>
              <th style="width: 5%">#</th>
              <th style="width: 20%">Component</th>
              <th style="width: 45%">Activity Performed</th>
              <th style="width: 10%" class="text-center">Status</th>
              <th style="width: 10%" class="text-center">Order</th>
              <th style="width: 10%" class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="item in items"
              :key="item.id"
              :class="{ 'opacity-50': !item.is_active }"
            >
              <td class="text-body-2">{{ item.sort_order }}</td>
              <td class="text-body-2 font-weight-medium">{{ item.component }}</td>
              <td class="text-body-2">{{ item.activity_performed }}</td>
              <td class="text-center">
                <VSwitch
                  :model-value="item.is_active"
                  color="success"
                  hide-details
                  density="compact"
                  @change="toggleActive(item)"
                />
              </td>
              <td class="text-center text-body-2">{{ item.sort_order }}</td>
              <td class="text-center">
                <VMenu location="bottom end">
                  <template #activator="{ props }">
                    <VBtn icon variant="tonal" color="primary" size="x-small" v-bind="props" @click.stop>
                      <VIcon icon="ri-more-2-fill" size="16" />
                    </VBtn>
                  </template>
                  <VList density="compact" min-width="130">
                    <VListItem prepend-icon="ri-edit-line" title="Edit" @click="openEdit(item)" />
                    <VDivider />
                    <VListItem
                      :prepend-icon="item.is_active ? 'ri-eye-off-line' : 'ri-eye-line'"
                      :title="item.is_active ? 'Disable' : 'Enable'"
                      @click="toggleActive(item)"
                    />
                    <VDivider />
                    <VListItem prepend-icon="ri-delete-bin-line" title="Delete" class="text-error" @click="confirmDelete(item)" />
                  </VList>
                </VMenu>
              </td>
            </tr>
          </tbody>
        </VTable>
      </VCard>
    </template>

    <!-- Create / Edit Dialog -->
    <VDialog v-model="dialog" max-width="560" persistent>
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">
          {{ isEditMode ? 'Edit Checklist Item' : 'Add Checklist Item' }}
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-6">
          <VAlert v-if="submitError" type="error" variant="tonal" class="mb-4" closable @click:close="submitError = null">
            {{ submitError }}
          </VAlert>
          <VRow>
            <VCol cols="12" md="6">
              <VSelect
                v-model="form.equipment_type_id"
                :items="typeFormItems"
                item-title="title"
                item-value="value"
                label="Equipment Type *"
                variant="outlined"
                density="comfortable"
              />
            </VCol>
            <VCol cols="12" md="6">
              <VCombobox
                v-model="form.section"
                :items="existingSections"
                label="Section *"
                placeholder="e.g. Hardware Cleaning..."
                variant="outlined"
                density="comfortable"
                hint="Pick existing or type a new section"
                persistent-hint
              />
            </VCol>
            <VCol cols="12" md="8">
              <VTextField
                v-model="form.component"
                label="Component *"
                placeholder="e.g. Monitor"
                variant="outlined"
                density="comfortable"
              />
            </VCol>
            <VCol cols="12" md="4">
              <VTextField
                v-model.number="form.sort_order"
                label="Sort Order"
                type="number"
                variant="outlined"
                density="comfortable"
                hint="0 = auto"
                persistent-hint
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.activity_performed"
                label="Activity Performed *"
                placeholder="e.g. Adjusted brightness/position"
                variant="outlined"
                rows="3"
              />
            </VCol>
            <VCol cols="12">
              <VSwitch
                v-model="form.is_active"
                label="Active (shows in PM form)"
                color="success"
                hide-details
              />
            </VCol>
          </VRow>
        </VCardText>
        <VDivider />
        <VCardActions class="px-6 py-4">
          <VSpacer />
          <VBtn variant="tonal" color="secondary" @click="dialog = false">Cancel</VBtn>
          <VBtn color="primary" :loading="isSubmitting" @click="handleSubmit">
            {{ isEditMode ? 'Save Changes' : 'Add Item' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Delete Dialog -->
    <VDialog v-model="deleteDialog" max-width="420">
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">Delete Checklist Item</VCardTitle>
        <VCardText class="px-6">
          <VAlert v-if="deleteError" type="error" variant="tonal" class="mb-4">
            {{ deleteError }}
          </VAlert>
          Are you sure you want to delete
          <strong>{{ deleteTarget?.component }}</strong>?
          Items used in existing PM records cannot be deleted — disable them instead.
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