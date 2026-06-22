<script setup lang="ts">
import { onMounted, ref, reactive } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'

const router = useRouter()
const route  = useRoute()
const BASE   = import.meta.env.VITE_API_BASE_URL

const equipmentId = Number(route.params.equipmentId)

const equipment  = ref<any>(null)
const records    = ref<any[]>([])
const isLoading  = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1, per_page: 15, total: 0 })

function statusColor(value: string): string {
  switch (value) {
    case 'serviceable':           return 'success'
    case 'for_repair':            return 'warning'
    case 'for_parts_replacement': return 'error'
    case 'unserviceable':         return 'error'
    default:                      return 'default'
  }
}

const headers = [
  { title: 'Date',       key: 'date',       sortable: false },
  { title: 'Technician', key: 'technician', sortable: false },
  { title: 'Status',     key: 'status',     sortable: false },
  { title: 'Ack.',       key: 'ack',        sortable: false },
  { title: '',           key: 'actions',    sortable: false, align: 'center' as const },
] as const

async function loadHistory(page = 1) {
  isLoading.value = true
  try {
    const { data } = await axios.get(
      `${BASE}/equipment/${equipmentId}/pm-records`,
      { params: { page, per_page: 15 } }
    )
    equipment.value         = data.equipment
    records.value           = data.data
    pagination.current_page = data.current_page
    pagination.last_page    = data.last_page
    pagination.total        = data.total
  } finally {
    isLoading.value = false
  }
}

onMounted(() => loadHistory())
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center gap-3 mb-6">
      <VBtn icon variant="text" color="default" @click="router.push('/pm-records')">        <VIcon icon="ri-arrow-left-line" />
      </VBtn>
      <div class="flex-grow-1">
        <h4 class="text-h4 font-weight-semibold">
          {{ equipment ? `${equipment.brand} ${equipment.model}` : 'PM History' }}
        </h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          <span v-if="equipment">
            <VChip size="x-small" color="primary" variant="tonal" class="mr-1">{{ equipment.type?.name }}</VChip>
            {{ equipment.office?.name }} · {{ equipment.serial_number }}
          </span>
        </p>
      </div>
      <VBtn
        color="primary"
        prepend-icon="ri-add-line"
        @click="router.push('/pm/create')"
      >
        New PM Record
      </VBtn>
    </div>

    <!-- Stats -->
    <VRow class="mb-6" v-if="!isLoading">
      <VCol cols="6" md="3">
        <VCard>
          <VCardText class="text-center pa-4">
            <p class="text-body-2 text-medium-emphasis mb-1">Total PM Sessions</p>
            <h3 class="text-h3 font-weight-bold">{{ pagination.total }}</h3>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="6" md="3">
        <VCard>
          <VCardText class="text-center pa-4">
            <p class="text-body-2 text-medium-emphasis mb-1">Latest Status</p>
            <VChip
              v-if="records[0]"
              :color="statusColor(records[0].equipment_status?.value)"
              variant="tonal"
              size="small"
              class="mt-1"
            >
              {{ records[0].equipment_status?.label }}
            </VChip>
            <span v-else class="text-body-2">—</span>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- History Table -->
    <VCard>
      <VCardTitle class="py-4 px-6 text-h6">PM Sessions</VCardTitle>
      <VDivider />
      <div style="overflow-x: auto;">
        <VDataTableServer
          :headers="headers"
          :items="records"
          :items-length="pagination.total"
          :loading="isLoading"
          :items-per-page="pagination.per_page"
          :page="pagination.current_page"
          density="comfortable"
          style="min-width: 500px;"
          @update:page="loadHistory"
        >
          <template #item.date="{ item }">
            <span class="font-weight-medium text-body-2" style="white-space:nowrap;">{{ item.date_conducted }}</span>
          </template>

          <template #item.technician="{ item }">
            <div class="d-flex flex-column">
              <span class="text-body-2 font-weight-medium" style="white-space:nowrap;">{{ item.performed_by?.name }}</span>
            </div>
          </template>

          <template #item.status="{ item }">
            <VChip :color="statusColor(item.equipment_status?.value)" size="small" variant="tonal" style="white-space:nowrap;">
              {{ item.equipment_status?.label }}
            </VChip>
          </template>

          <template #item.ack="{ item }">
            <VChip :color="item.is_acknowledged ? 'success' : 'warning'" size="small" variant="tonal">
              {{ item.is_acknowledged ? '✓' : '⏳' }}
            </VChip>
          </template>

          <template #item.actions="{ item }">
            <VBtn
              icon
              variant="tonal"
              color="primary"
              size="small"
              @click="router.push({ name: 'pm-records-id', params: { id: item.id } })"
            >
              <VIcon icon="ri-eye-line" size="18" />
            </VBtn>
          </template>

          <template #no-data>
            <div class="text-center py-10">
              <VIcon size="48" icon="ri-clipboard-line" class="mb-3 text-medium-emphasis" />
              <p class="text-body-1 text-medium-emphasis">No PM records yet for this equipment.</p>
              <VBtn color="primary" variant="tonal" class="mt-3" @click="router.push('/pm/create')">
                Create First PM Record
              </VBtn>
            </div>
          </template>
        </VDataTableServer>
      </div>
    </VCard>
  </div>
</template>