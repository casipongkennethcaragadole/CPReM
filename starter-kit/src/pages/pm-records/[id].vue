<script setup lang="ts">
import { onMounted, computed, ref, reactive } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { usePmRecordsStore } from '@/stores/pmRecords'
import axios from 'axios'

import { useAuth } from '@/composables/useAuth'
import { useSnackbar } from '@/composables/useSnackbar'

const router = useRouter()
const route  = useRoute()
const store  = usePmRecordsStore()
const { can } = useAuth()
const { notify } = useSnackbar()
const BASE       = import.meta.env.VITE_API_BASE_URL
const PRINT_BASE = BASE.replace(/\/api$/, '')

const id     = Number(route.params.id)
const record = computed(() => store.selected)

// ── Edit modal ────────────────────────────────────────────────────────────
const editDialog   = ref(false)
const isSubmitting = ref(false)
const editError    = ref<string | null>(null)

const editForm = reactive({
  diagnosis:        '',
  action_taken:     '',
  equipment_status: '',
  date_conducted:   '',
})

const statusOptions = [
  { title: 'Serviceable (Good Working Condition)', value: 'serviceable'           },
  { title: 'For Repair',                           value: 'for_repair'            },
  { title: 'For Parts Replacement',                value: 'for_parts_replacement' },
  { title: 'Unserviceable (Beyond Repair)',         value: 'unserviceable'         },
]

function openEditDialog() {
  if (!record.value) return
  editForm.diagnosis        = record.value.diagnosis ?? ''
  editForm.action_taken     = record.value.action_taken ?? ''
  editForm.equipment_status = record.value.equipment_status?.value ?? 'serviceable'
  editForm.date_conducted   = record.value.date_conducted
  editError.value           = null
  editDialog.value          = true
}

async function handleUpdate() {
  isSubmitting.value = true
  editError.value    = null
  try {
    await axios.put(`${BASE}/pm-records/${id}`, { ...editForm })
    editDialog.value = false
    await store.loadRecord(id)
  } catch (err: any) {
    editError.value = err?.response?.data?.message ?? 'Failed to update PM record.'
  } finally {
    isSubmitting.value = false
  }
}

// ── Helpers ───────────────────────────────────────────────────────────────
function statusColor(value: string): string {
  switch (value) {
    case 'serviceable':           return 'success'
    case 'for_repair':            return 'warning'
    case 'for_parts_replacement': return 'error'
    case 'unserviceable':         return 'error'
    default:                      return 'default'
  }
}

function conditionColor(value: string): string {
  switch (value) {
    case 'good':       return 'success'
    case 'with_issue': return 'warning'
    case 'defective':  return 'error'
    default:           return 'default'
  }
}

const checklistSections = computed(() => {
  if (!record.value?.checklist_items) return {}
  return record.value.checklist_items.reduce((acc, item) => {
    const section = item.template?.section ?? 'Other'
    if (!acc[section]) acc[section] = []
    acc[section].push(item)
    return acc
  }, {} as Record<string, typeof record.value.checklist_items>)
})

const canAcknowledge = computed(() =>
  record.value && !record.value.is_acknowledged
)

async function handleAcknowledge() {
  await store.acknowledge(id)
  notify('PM record acknowledged.')
}

// ── Print preview modal ───────────────────────────────────────────────────
const printDialog   = ref(false)
const printUrl      = ref('')
const isPrintLoading = ref(true)

function openPrintPreview() {
  const match = document.cookie.match(/(?:^|;\s*)accessToken=([^;]*)/)
  const token = match ? decodeURIComponent(match[1]) : ''
  printUrl.value      = `${PRINT_BASE}/print/pm-records/${id}?token=${encodeURIComponent(token)}`
  isPrintLoading.value = true
  printDialog.value   = true
}

function printRecord() {
  const match = document.cookie.match(/(?:^|;\s*)accessToken=([^;]*)/)
  const token = match ? decodeURIComponent(match[1]) : ''
  window.open(`${PRINT_BASE}/print/pm-records/${id}?token=${encodeURIComponent(token)}`, '_blank')
}

onMounted(() => store.loadRecord(id))
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center gap-3 mb-6">
      <VBtn icon variant="text" color="default" @click="router.push('/pm-records')">
        <VIcon icon="ri-arrow-left-line" />
      </VBtn>
      <div class="flex-grow-1">
        <h4 class="text-h4 font-weight-semibold">PM Record #{{ id }}</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">Preventive maintenance session details.</p>
      </div>
      <VBtn
        v-if="record"
        color="secondary"
        variant="tonal"
        prepend-icon="ri-printer-line"
        @click="openPrintPreview"
      >
        Print
      </VBtn>
      <VBtn
        v-if="record"
        color="primary"
        variant="tonal"
        prepend-icon="ri-edit-line"
        @click="openEditDialog"
      >
        Edit
      </VBtn>
    </div>

    <!-- Loading -->
    <div v-if="store.isLoadingSelected || (!record && !store.isLoadingSelected)" class="text-center py-10">
      <VProgressCircular indeterminate color="primary" size="48" />
    </div>

    <template v-else-if="record">
      <VRow>
        <!-- Left column -->
        <VCol cols="12" md="8">

          <!-- Equipment Info -->
          <VCard class="mb-6">
            <VCardTitle class="py-4 px-6 text-h6">Equipment Information</VCardTitle>
            <VDivider />
            <VCardText class="pa-6">
              <VRow>
                <VCol cols="12" md="6">
                  <VTextField :model-value="`${record.equipment?.brand} ${record.equipment?.model}`" label="Equipment" variant="outlined" density="comfortable" readonly />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField :model-value="record.equipment?.type?.name" label="Type" variant="outlined" density="comfortable" readonly />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField :model-value="record.equipment?.serial_number" label="Serial Number" variant="outlined" density="comfortable" readonly />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField :model-value="record.equipment?.property_number" label="Property Number" variant="outlined" density="comfortable" readonly />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField :model-value="record.equipment?.office?.name" label="Office" variant="outlined" density="comfortable" readonly />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField :model-value="record.equipment?.accountable_officer?.name" label="Accountable Officer" variant="outlined" density="comfortable" readonly />
                </VCol>
              </VRow>
            </VCardText>
          </VCard>

          <!-- Checklist -->
          <h5 class="text-h5 font-weight-semibold mb-4">Maintenance Checklist</h5>
          <VCard v-for="(items, section) in checklistSections" :key="section" class="mb-4">
            <VCardTitle class="bg-primary text-white py-3 px-4 text-body-1 font-weight-semibold">
              {{ section }}
            </VCardTitle>
            <VTable density="compact">
              <thead>
                <tr>
                  <th style="width:5%">#</th>
                  <th style="width:20%">Component</th>
                  <th style="width:35%">Activity Performed</th>
                  <th class="text-center" style="width:15%">Performed</th>
                  <th class="text-center" style="width:15%">Condition</th>
                  <th style="width:10%">Notes</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(item, idx) in items" :key="item.id">
                  <td class="text-body-2">{{ idx + 1 }}</td>
                  <td class="text-body-2 font-weight-medium">{{ item.template?.component }}</td>
                  <td class="text-body-2">{{ item.template?.activity_performed }}</td>
                  <td class="text-center">
                    <VChip size="x-small" :color="item.performed?.value === 'yes' ? 'success' : 'default'" variant="tonal">
                      {{ item.performed?.label }}
                    </VChip>
                  </td>
                  <td class="text-center">
                    <VChip size="x-small" :color="conditionColor(item.condition?.value)" variant="tonal">
                      {{ item.condition?.label }}
                    </VChip>
                  </td>
                  <td class="text-body-2">{{ item.notes ?? '—' }}</td>
                </tr>
              </tbody>
            </VTable>
          </VCard>

          <!-- Findings & Status -->
          <VCard class="mb-6">
            <VCardTitle class="py-4 px-6 text-h6">Findings & Status</VCardTitle>
            <VDivider />
            <VCardText class="pa-6">
              <VRow>
                <VCol cols="12" md="6">
                  <VTextarea :model-value="record.diagnosis ?? '—'" label="Diagnosis / Findings" variant="outlined" rows="4" readonly />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextarea :model-value="record.action_taken ?? '—'" label="Action Taken" variant="outlined" rows="4" readonly />
                </VCol>
                <VCol cols="12" md="6">
                  <VTextField :model-value="record.equipment_status?.label" label="Equipment Status" variant="outlined" density="comfortable" readonly />
                </VCol>
              </VRow>
            </VCardText>
          </VCard>

        </VCol>

        <!-- Right column -->
        <VCol cols="12" md="4">

          <!-- PM Session Info -->
          <VCard class="mb-6">
            <VCardTitle class="py-4 px-6 text-h6">Session Info</VCardTitle>
            <VDivider />
            <VCardText class="pa-6">
              <VRow>
                <VCol cols="12">
                  <VTextField :model-value="record.date_conducted" label="Date Conducted" variant="outlined" density="comfortable" readonly />
                </VCol>
                <VCol cols="12">
                  <VTextField :model-value="record.performed_by?.name" label="Performed By" variant="outlined" density="comfortable" readonly />
                </VCol>
                <VCol v-if="record.technical_partner" cols="12">
                  <VTextField :model-value="record.technical_partner?.name" label="Technical Partner" variant="outlined" density="comfortable" readonly />
                </VCol>
                <VCol cols="12">
                  <VChip :color="statusColor(record.equipment_status?.value)" variant="tonal" size="small">
                    {{ record.equipment_status?.label }}
                  </VChip>
                </VCol>
              </VRow>
            </VCardText>
          </VCard>

          <!-- Acknowledgement -->
          <VCard>
            <VCardTitle class="py-4 px-6 text-h6">Acknowledgement</VCardTitle>
            <VDivider />
            <VCardText class="pa-6">
              <template v-if="record.is_acknowledged">
                <VAlert type="success" variant="tonal" class="mb-4">Acknowledged</VAlert>
                <p class="text-body-2 mb-1">By: <strong>{{ record.acknowledged_by?.name }}</strong></p>
                <p class="text-body-2">On: {{ record.acknowledged_at }}</p>
              </template>
              <template v-else>
                <VAlert type="warning" variant="tonal" class="mb-4">Pending acknowledgement</VAlert>
                <VBtn
                  v-if="canAcknowledge && can.acknowledgePm.value"
                  color="primary"
                  block
                  :loading="store.isAcknowledging"
                  @click="handleAcknowledge"
                >
                  Acknowledge
                </VBtn>
              </template>
            </VCardText>
          </VCard>

        </VCol>
      </VRow>
    </template>

    <!-- ── Edit Modal ───────────────────────────────────────────────────── -->
    <VDialog v-model="editDialog" max-width="580" persistent>
      <VCard>
        <VCardTitle class="text-h6 pt-6 px-6 d-flex align-center justify-space-between">
          Edit PM Record #{{ id }}
          <VChip color="warning" variant="tonal" size="small">Updating</VChip>
        </VCardTitle>
        <VDivider />
        <VCardText class="pa-6">
          <VAlert v-if="editError" type="error" variant="tonal" class="mb-4" closable @click:close="editError = null">
            {{ editError }}
          </VAlert>
          <VRow>
            <VCol cols="12" md="6">
              <VTextField
                v-model="editForm.date_conducted"
                label="Date Conducted *"
                type="date"
                variant="outlined"
                density="comfortable"
              />
            </VCol>
            <VCol cols="12" md="6">
              <VSelect
                v-model="editForm.equipment_status"
                :items="statusOptions"
                item-title="title"
                item-value="value"
                label="Equipment Status *"
                variant="outlined"
                density="comfortable"
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="editForm.diagnosis"
                label="Diagnosis / Findings"
                variant="outlined"
                rows="3"
                placeholder="Describe the overall condition and any issues found..."
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="editForm.action_taken"
                label="Action Taken / Recommendations"
                variant="outlined"
                rows="3"
                placeholder="Describe actions performed or recommendations..."
              />
            </VCol>
          </VRow>
        </VCardText>
        <VDivider />
        <VCardActions class="px-6 py-4">
          <VSpacer />
          <VBtn variant="tonal" color="secondary" @click="editDialog = false">Cancel</VBtn>
          <VBtn
            color="primary"
            :loading="isSubmitting"
            prepend-icon="ri-save-line"
            @click="handleUpdate"
          >
            Save Changes
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- ── Print Preview Modal ─────────────────────────────────────────── -->
    <VDialog v-model="printDialog" max-width="900" max-height="90vh" scrollable>
      <VCard>
        <!-- Toolbar -->
        <VCardTitle class="d-flex align-center justify-space-between px-6 py-4" style="background:#1F4E79;">
          <div class="d-flex align-center gap-3">
            <VIcon icon="ri-printer-line" color="white" />
            <span class="text-white text-h6">Print Preview — PM Record #{{ id }}</span>
          </div>
          <div class="d-flex gap-2">
            <VBtn
              color="white"
              variant="outlined"
              size="small"
              prepend-icon="ri-external-link-line"
              @click="printRecord"
            >
              Open in New Tab
            </VBtn>
            <VBtn
              color="white"
              variant="flat"
              size="small"
              prepend-icon="ri-printer-line"
              style="color:#1F4E79"
              @click="printRecord"
            >
              Print
            </VBtn>
            <VBtn icon variant="text" color="white" size="small" @click="printDialog = false">
              <VIcon icon="ri-close-line" />
            </VBtn>
          </div>
        </VCardTitle>
        <VDivider />

        <!-- Loading indicator -->
        <div v-if="isPrintLoading" class="d-flex justify-center align-center" style="height:400px;">
          <VProgressCircular indeterminate color="primary" size="48" />
        </div>

        <!-- Iframe preview -->
        <VCardText class="pa-0" style="height:75vh; overflow:hidden;">
          <iframe
            v-if="printUrl"
            :src="printUrl"
            style="width:100%; height:100%; border:none;"
            @load="isPrintLoading = false"
          />
        </VCardText>
      </VCard>
    </VDialog>

  </div>
</template>