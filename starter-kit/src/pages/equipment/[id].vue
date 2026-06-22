<script setup lang="ts">
import { onMounted, computed, ref, reactive, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { fetchEquipmentDetail, updateEquipment, fetchEquipmentTypes, fetchOffices, fetchAccountableOfficers, type AccountableOfficer } from '@/composables/useEquipment'
import axios from 'axios'
import QRCode from 'qrcode'
import type { Equipment, EquipmentType, Office, User, PmRecord } from '@/types/pm'
import { useSnackbar } from '@/composables/useSnackbar'

const router = useRouter()
const route  = useRoute()
const id     = Number(route.params.id)

const isEditMode = ref(false)
const isLoading   = ref(true)
const isSubmitting = ref(false)
const isLoadingPm = ref(false)
const submitError = ref<string | null>(null)

const equipment      = ref<Equipment | null>(null)
const pmRecords      = ref<PmRecord[]>([])
const equipmentTypes = ref<EquipmentType[]>([])
const offices        = ref<Office[]>([])
const officers = ref<AccountableOfficer[]>([])

const BASE = import.meta.env.VITE_API_BASE_URL
const { notify } = useSnackbar()
const qrDataUrl = ref<string | null>(null)

async function generateQr() {
  const apiBase = import.meta.env.VITE_API_BASE_URL.replace('/api', '')
  const url = `${apiBase}/qr/equipment/${id}`
  qrDataUrl.value = await QRCode.toDataURL(url, { width: 256, margin: 2 })
}

function downloadQr() {
  if (!qrDataUrl.value || !equipment.value) return
  const link = document.createElement('a')
  link.href = qrDataUrl.value
  link.download = `QR-${equipment.value.serial_number}.png`
  link.click()
}

function printQr() {
  if (!qrDataUrl.value || !equipment.value) return
  const win = window.open('', '_blank')
  if (!win) return
  const apiBase = import.meta.env.VITE_API_BASE_URL.replace('/api', '')
  win.document.write(`<html><head><title>QR - ${equipment.value.serial_number}</title></head><body style='display:flex;flex-direction:column;align-items:center;padding:40px;font-family:sans-serif;'><h2>${equipment.value.brand} ${equipment.value.model}</h2><p>S/N: ${equipment.value.serial_number}</p><p>P/N: ${equipment.value.property_number}</p><img src='${qrDataUrl.value}' width='256'/><p style='font-size:12px;color:#999;'>${apiBase}/qr/equipment/${id}</p></body></html>`)
  win.document.close()
  win.print()
}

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

const typeItems    = computed(() => equipmentTypes.value.map(t => ({ title: t.name, value: t.id })))
const officeItems  = computed(() => offices.value.map(o => ({ title: o.name, subtitle: o.division ?? '', value: o.id })))
const officerItems = computed(() => officers.value.map(u => ({ title: u.name, subtitle: u.position_title ?? '', value: u.id })))

function populateForm(e: Equipment) {
  form.equipment_type_id      = e.type.id
  form.office_id              = e.office.id
  form.accountable_officer_id = e.accountable_officer.id
  form.brand                  = e.brand
  form.model                  = e.model
  form.serial_number          = e.serial_number
  form.property_number        = e.property_number
  form.date_of_acquisition    = e.date_of_acquisition
  form.under_warranty         = e.under_warranty
  form.warranty_expiry        = e.warranty_expiry
}

function warrantyColor(e: Equipment): string {
  if (!e.under_warranty) return 'default'
  if (!e.warranty_expiry) return 'success'
  return new Date(e.warranty_expiry) > new Date() ? 'success' : 'error'
}

function warrantyLabel(e: Equipment): string {
  if (!e.under_warranty) return 'No Warranty'
  if (!e.warranty_expiry) return 'Under Warranty'
  return new Date(e.warranty_expiry) > new Date() ? 'Under Warranty' : 'Expired'
}

function statusColor(value: string): string {
  switch (value) {
    case 'serviceable':           return 'success'
    case 'for_repair':            return 'warning'
    case 'for_parts_replacement': return 'error'
    case 'unserviceable':         return 'error'
    default:                      return 'default'
  }
}

const pmHeaders = [
  { title: 'Date',         key: 'date_conducted', sortable: false },
  { title: 'Performed By', key: 'technician',      sortable: false },
  { title: 'Status',       key: 'status',          sortable: false },
  { title: 'Acknowledged', key: 'ack',             sortable: false },
  { title: 'Actions',      key: 'actions',         sortable: false, align: 'center' as const },
] as const

async function handleSubmit() {
  isSubmitting.value = true
  submitError.value  = null
  try {
    const updated = await updateEquipment(id, { ...form })
    equipment.value = updated
    isEditMode.value = false
    notify('Equipment updated.')
  } catch (err: any) {
    submitError.value = err?.response?.data?.message ?? 'Failed to update equipment.'
  } finally {
    isSubmitting.value = false
  }
}

onMounted(async () => {
  try {
    const [eq, types, officeList, officerList] = await Promise.all([
      fetchEquipmentDetail(id),
      fetchEquipmentTypes(),
      fetchOffices(),
      fetchAccountableOfficers(),
    ])
    equipment.value      = eq
    equipmentTypes.value = types
    offices.value        = officeList
    officers.value       = officerList
    populateForm(eq)
    generateQr()

    isLoadingPm.value = true
    const { data } = await axios.get(`${BASE}/equipment/${id}/pm-records`)
    pmRecords.value = data.data
  } finally {
    isLoading.value   = false
    isLoadingPm.value = false
  }
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center gap-3 mb-6">
      <VBtn icon variant="text" color="default" @click="router.push('/equipment')">
        <VIcon icon="ri-arrow-left-line" />
      </VBtn>
      <div class="flex-grow-1">
        <h4 class="text-h4 font-weight-semibold">
          {{ isEditMode ? 'Edit Equipment' : (equipment ? `${equipment.brand} ${equipment.model}` : 'Equipment Detail') }}
        </h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          {{ isEditMode ? 'Update equipment information.' : 'Equipment information and PM history.' }}
        </p>
      </div>
      <VBtn
        v-if="!isEditMode && equipment"
        color="primary"
        prepend-icon="ri-edit-line"
        @click="isEditMode = true"
      >
        Edit
      </VBtn>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="text-center py-10">
      <VProgressCircular indeterminate color="primary" size="48" />
    </div>

    <template v-else-if="equipment">

      <!-- Error -->
      <VAlert v-if="submitError" type="error" variant="tonal" class="mb-6" closable @click:close="submitError = null">
        {{ submitError }}
      </VAlert>

      <!-- ── VIEW MODE ──────────────────────────────────────────────────────── -->
      <template v-if="!isEditMode">
        <VRow>
          <VCol cols="12" md="8">
            <VCard class="mb-6">
              <VCardTitle class="py-4 px-6 text-h6">Equipment Details</VCardTitle>
              <VDivider />
              <VCardText class="pa-6">
                <VRow>
                  <VCol cols="12" md="6">
                    <VTextField :model-value="equipment.type.name" label="Equipment Type" variant="outlined" density="comfortable" readonly />
                  </VCol>
                  <VCol cols="12" md="6">
                    <VTextField :model-value="equipment.brand" label="Brand" variant="outlined" density="comfortable" readonly />
                  </VCol>
                  <VCol cols="12" md="6">
                    <VTextField :model-value="equipment.model" label="Model" variant="outlined" density="comfortable" readonly />
                  </VCol>
                  <VCol cols="12" md="6">
                    <VTextField :model-value="equipment.serial_number" label="Serial Number" variant="outlined" density="comfortable" readonly />
                  </VCol>
                  <VCol cols="12" md="6">
                    <VTextField :model-value="equipment.property_number" label="Property Number" variant="outlined" density="comfortable" readonly />
                  </VCol>
                  <VCol cols="12" md="6">
                    <VTextField :model-value="equipment.date_of_acquisition ?? '—'" label="Date of Acquisition" variant="outlined" density="comfortable" readonly />
                  </VCol>
                </VRow>
              </VCardText>
            </VCard>

            <!-- PM History -->
            <VCard>
              <VCardTitle class="py-4 px-6 d-flex align-center justify-space-between">
                <span class="text-h6">PM History</span>
                <VBtn size="small" color="primary" prepend-icon="ri-add-line" @click="router.push({ name: 'pm-create' })">
                  New PM
                </VBtn>
              </VCardTitle>
              <VDivider />
              <VDataTable :headers="pmHeaders" :items="pmRecords" :loading="isLoadingPm" density="comfortable">
                <template #item.date_conducted="{ item }">
                  <span class="text-body-2">{{ item.date_conducted }}</span>
                </template>
                <template #item.technician="{ item }">
                  <span class="text-body-2">{{ item.performed_by?.name ?? '—' }}</span>
                </template>
                <template #item.status="{ item }">
                  <VChip :color="statusColor(item.equipment_status?.value)" size="small" variant="tonal">
                    {{ item.equipment_status?.label }}
                  </VChip>
                </template>
                <template #item.ack="{ item }">
                  <VChip :color="item.is_acknowledged ? 'success' : 'warning'" size="small" variant="tonal">
                    {{ item.is_acknowledged ? 'Yes' : 'Pending' }}
                  </VChip>
                </template>
                <template #item.actions="{ item }">
                  <VBtn icon variant="text" size="small" color="primary" @click="router.push({ name: 'pm-records-id', params: { id: item.id } })">
                    <VIcon icon="ri-eye-line" size="18" />
                    <VTooltip activator="parent">View</VTooltip>
                  </VBtn>
                </template>
                <template #no-data>
                  <div class="text-center py-6 text-medium-emphasis">No PM records yet.</div>
                </template>
              </VDataTable>
            </VCard>
          </VCol>

          <VCol cols="12" md="4">
            <VCard class="mb-6">
              <VCardTitle class="py-4 px-6 text-h6">Assignment</VCardTitle>
              <VDivider />
              <VCardText class="pa-6">
                <VRow>
                  <VCol cols="12">
                    <VTextField :model-value="equipment.office.name" label="Office" variant="outlined" density="comfortable" readonly />
                  </VCol>
                  <VCol cols="12">
                    <VTextField :model-value="equipment.office.division ?? '—'" label="Division" variant="outlined" density="comfortable" readonly />
                  </VCol>
                  <VCol cols="12">
                    <VTextField :model-value="equipment.accountable_officer.name" label="Accountable Officer" variant="outlined" density="comfortable" readonly />
                  </VCol>
                  <VCol cols="12">
                    <VTextField :model-value="equipment.accountable_officer.position_title ?? '—'" label="Position" variant="outlined" density="comfortable" readonly />
                  </VCol>
                </VRow>
              </VCardText>
            </VCard>

            <VCard>
              <VCardTitle class="py-4 px-6 text-h6">Warranty</VCardTitle>
              <VDivider />
              <VCardText class="pa-6">
                <VChip :color="warrantyColor(equipment)" variant="tonal" class="mb-4">
                  {{ warrantyLabel(equipment) }}
                </VChip>
                <VTextField v-if="equipment.warranty_expiry" :model-value="equipment.warranty_expiry" label="Expiry Date" variant="outlined" density="comfortable" readonly />
              </VCardText>
            </VCard>

            <!-- QR Code Card -->
            <VCard class="mt-6">
              <VCardTitle class="py-4 px-6 text-h6">QR Code</VCardTitle>
              <VDivider />
              <VCardText class="pa-6 text-center">
                <img v-if="qrDataUrl" :src="qrDataUrl" width="180" height="180" class="d-block mx-auto mb-4" />
                <VProgressCircular v-else indeterminate color="primary" size="32" class="mb-4" />
                <p class="text-body-2 text-medium-emphasis mb-4">Scan to open equipment detail page.</p>
                <div class="d-flex gap-2 justify-center">
                  <VBtn size="small" variant="tonal" color="primary" prepend-icon="ri-download-line" @click="downloadQr">Download</VBtn>
                  <VBtn size="small" variant="tonal" color="secondary" prepend-icon="ri-printer-line" @click="printQr">Print</VBtn>
                </div>
              </VCardText>
            </VCard>
          </VCol>
        </VRow>
      </template>

      <!-- ── EDIT MODE ──────────────────────────────────────────────────────── -->
      <template v-else>
        <VRow>
          <VCol cols="12" md="8">
            <VCard class="mb-6">
              <VCardTitle class="py-4 px-6 text-h6">Equipment Details</VCardTitle>
              <VDivider />
              <VCardText class="pa-6">
                <VRow>
                  <VCol cols="12" md="6">
                    <VSelect v-model="form.equipment_type_id" :items="typeItems" item-title="title" item-value="value" label="Equipment Type *" variant="outlined" density="comfortable" />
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

          <VCol cols="12" md="4">
            <VCard class="mb-6">
              <VCardTitle class="py-4 px-6 text-h6">Assignment</VCardTitle>
              <VDivider />
              <VCardText class="pa-6">
                <VRow>
                  <VCol cols="12">
                    <VAutocomplete v-model="form.office_id" :items="officeItems" item-title="title" item-value="value" label="Office *" variant="outlined" density="comfortable" clearable>
                      <template #item="{ props, item }">
                        <VListItem v-bind="props" :subtitle="item.raw.subtitle" />
                      </template>
                    </VAutocomplete>
                  </VCol>
                  <VCol cols="12">
                    <VAutocomplete v-model="form.accountable_officer_id" :items="officerItems" item-title="title" item-value="value" label="Accountable Officer *" variant="outlined" density="comfortable" clearable>
                      <template #item="{ props, item }">
                        <VListItem v-bind="props" :subtitle="item.raw.subtitle" />
                      </template>
                    </VAutocomplete>
                  </VCol>
                </VRow>
              </VCardText>
            </VCard>

            <VCard>
              <VCardText class="pa-6">
                <VBtn color="primary" block size="large" :loading="isSubmitting" :disabled="isSubmitting" prepend-icon="ri-save-line" class="mb-3" @click="handleSubmit">
                  Save Changes
                </VBtn>
                <VBtn variant="tonal" color="secondary" block @click="isEditMode.value = false">
                  Cancel
                </VBtn>
              </VCardText>
            </VCard>
          </VCol>
        </VRow>
      </template>

    </template>
  </div>
</template>