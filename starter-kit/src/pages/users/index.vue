<script setup lang="ts">
import { onMounted, ref, reactive, computed } from 'vue'
import axios from 'axios'
import type { User, Office } from '@/types/pm'
import { fetchOffices } from '@/composables/useEquipment'
import { useSnackbar } from '@/composables/useSnackbar'

const BASE = import.meta.env.VITE_API_BASE_URL
const { notify } = useSnackbar()

// ── List state ─────────────────────────────────────────────────────────────
const users      = ref<User[]>([])
const offices    = ref<Office[]>([])
const isLoading  = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const filters    = reactive({ search: '', role: null as string | null, page: 1 })

// ── Dialog state ───────────────────────────────────────────────────────────
const dialog       = ref(false)
const isEditMode   = ref(false)
const editUserId   = ref<number | null>(null)
const isSubmitting = ref(false)
const submitError  = ref<string | null>(null)
const showPassword = ref(false)
const deleteDialog  = ref(false)
const deleteTarget  = ref<User | null>(null)
const isDeleting    = ref(false)

const form = reactive({
  name:                  '',
  position_title:        '',
  agency:                '',
  division:              '',
  unit:                  '',
  email:                 '',
  password:              '',
  password_confirmation: '',
  role:                  'officer' as string,
  office_id:             null as number | null,
})

// ── Options ────────────────────────────────────────────────────────────────
const roleOptions = [
  { title: 'All Roles',   value: null          },
  { title: 'Admin',       value: 'admin'       },
  { title: 'Technician',  value: 'technician'  },
  { title: 'Officer',     value: 'officer'     },
]

const roleFormOptions = [
  { title: 'Admin',      value: 'admin'      },
  { title: 'Technician', value: 'technician' },
  { title: 'Officer',    value: 'officer'    },
]

const officeItems = computed(() => [
  { title: 'None', value: null },
  ...offices.value.map(o => ({ title: o.name, subtitle: o.division ?? '', value: o.id })),
])

function roleColor(role: string): string {
  switch (role) {
    case 'admin':      return 'error'
    case 'technician': return 'primary'
    case 'officer':    return 'success'
    default:           return 'default'
  }
}

const headers = [
  { title: 'Name',       key: 'name',   sortable: false },
  { title: 'Email',      key: 'email',  sortable: false },
  { title: 'Role',       key: 'role',   sortable: false },
  { title: 'Office',     key: 'office', sortable: false },
  { title: 'Actions',    key: 'actions',sortable: false, align: 'center' as const },
] as const

// ── Actions ────────────────────────────────────────────────────────────────
async function loadList() {
  isLoading.value = true
  try {
    const { data } = await axios.get(`${BASE}/users`, { params: filters })
    users.value              = data.data
    pagination.current_page  = data.current_page
    pagination.last_page     = data.last_page
    pagination.total         = data.total
  } finally {
    isLoading.value = false
  }
}

function openCreate() {
  isEditMode.value  = false
  editUserId.value  = null
  submitError.value = null
  showPassword.value = false
  Object.assign(form, {
    name: '', position_title: '', agency: '', division: '', unit: '',
    email: '', password: '', password_confirmation: '',
    role: 'officer', office_id: null,
  })
  dialog.value = true
}

function openEdit(user: User) {
  isEditMode.value  = true
  editUserId.value  = user.id
  submitError.value = null
  showPassword.value = false
  Object.assign(form, {
    name:                  user.name,
    position_title:        user.position_title ?? '',
    agency:                (user as any).agency ?? '',
    division:              (user as any).division ?? '',
    unit:                  (user as any).unit ?? '',
    email:                 user.email,
    password:              '',
    password_confirmation: '',
    role:                  user.role,
    office_id:             user.office?.id ?? null,
  })
  dialog.value = true
}

async function handleSubmit() {
  isSubmitting.value = true
  submitError.value  = null
  try {
    const payload: any = {
      name:           form.name,
      position_title: form.position_title || null,
      agency:         form.agency || null,
      division:       form.division || null,
      unit:           form.unit || null,
      email:          form.email,
      role:           form.role,
      office_id:      form.office_id,
    }
    if (form.password) {
      payload.password              = form.password
      payload.password_confirmation = form.password_confirmation
    }

    if (isEditMode.value) {
      await axios.put(`${BASE}/users/${editUserId.value}`, payload)
    } else {
      payload.password_confirmation = form.password_confirmation
      await axios.post(`${BASE}/users`, payload)
    }

    dialog.value = false
    notify(isEditMode.value ? 'User updated.' : 'User added.')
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

function confirmDelete(user: User) {
  deleteTarget.value = user
  deleteDialog.value = true
}

async function handleDelete() {
  if (!deleteTarget.value) return
  isDeleting.value = true
  try {
    await axios.delete(`${BASE}/users/${deleteTarget.value.id}`)
    notify('User deleted.', 'warning')
    await loadList()
  } finally {
    isDeleting.value   = false
    deleteDialog.value = false
    deleteTarget.value = null
  }
}

function onFilterChange() {
  filters.page = 1
  loadList()
}

onMounted(async () => {
  await Promise.all([loadList(), fetchOffices().then(o => offices.value = o)])
})
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h4 class="text-h4 font-weight-semibold">Users</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">Manage system users and their roles.</p>
      </div>
      <VBtn color="primary" prepend-icon="ri-add-line" @click="openCreate">
        Add User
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
              placeholder="Name or email..."
              prepend-inner-icon="ri-search-line"
              variant="outlined"
              density="comfortable"
              clearable
              hide-details
              @update:model-value="onFilterChange"
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="filters.role"
              :items="roleOptions"
              item-title="title"
              item-value="value"
              label="Role"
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
        :items="users"
        :items-length="pagination.total"
        :loading="isLoading"
        :items-per-page="pagination.per_page"
        :page="pagination.current_page"
        density="comfortable"
        @update:page="p => { filters.page = p; loadList() }"
      >
        <template #item.name="{ item }">
          <div class="d-flex flex-column py-2">
            <span class="font-weight-semibold text-body-1">{{ item.name }}</span>
            <span class="text-body-2 text-medium-emphasis">{{ item.position_title ?? '—' }}</span>
          </div>
        </template>

        <template #item.email="{ item }">
          <span class="text-body-2">{{ item.email }}</span>
        </template>

        <template #item.role="{ item }">
          <VChip :color="roleColor(item.role)" size="small" variant="tonal" class="text-capitalize">
            {{ item.role }}
          </VChip>
        </template>

        <template #item.office="{ item }">
          <span class="text-body-2">{{ item.office?.name ?? '—' }}</span>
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
            <VIcon size="48" icon="ri-group-line" class="mb-3 text-medium-emphasis" />
            <p class="text-body-1 text-medium-emphasis">No users found.</p>
          </div>
        </template>
      </VDataTableServer>
    </VCard>

    <!-- Create / Edit Dialog -->
    <VDialog v-model="dialog" max-width="560" persistent>
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">
          {{ isEditMode ? 'Edit User' : 'Add User' }}
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-6">
          <VAlert v-if="submitError" type="error" variant="tonal" class="mb-4" closable @click:close="submitError = null">
            {{ submitError }}
          </VAlert>

          <VRow>
            <VCol cols="12" md="6">
              <VTextField v-model="form.name" label="Full Name *" variant="outlined" density="comfortable" />
            </VCol>
            <VCol cols="12" md="6">
              <VTextField v-model="form.position_title" label="Position / Title" variant="outlined" density="comfortable" />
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
            <VCol cols="12" md="6">
              <VTextField v-model="form.email" label="Email *" type="email" variant="outlined" density="comfortable" />
            </VCol>
            <VCol cols="12" md="6">
              <VSelect
                v-model="form.role"
                :items="roleFormOptions"
                item-title="title"
                item-value="value"
                label="Role *"
                variant="outlined"
                density="comfortable"
              />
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
              />
            </VCol>
            <VCol cols="12" md="6">
              <VTextField
                v-model="form.password"
                :label="isEditMode ? 'New Password (optional)' : 'Password *'"
                :type="showPassword ? 'text' : 'password'"
                variant="outlined"
                density="comfortable"
                :append-inner-icon="showPassword ? 'ri-eye-off-line' : 'ri-eye-line'"
                @click:append-inner="showPassword = !showPassword"
              />
            </VCol>
            <VCol cols="12" md="6">
              <VTextField
                v-model="form.password_confirmation"
                :label="isEditMode ? 'Confirm New Password' : 'Confirm Password *'"
                :type="showPassword ? 'text' : 'password'"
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
            {{ isEditMode ? 'Save Changes' : 'Add User' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Delete Dialog -->
    <VDialog v-model="deleteDialog" max-width="420">
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6">Delete User</VCardTitle>
        <VCardText class="px-6">
          Are you sure you want to delete <strong>{{ deleteTarget?.name }}</strong>? This action cannot be undone.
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