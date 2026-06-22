<script setup lang="ts">
import { onMounted, ref, reactive, computed } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import { useAuth } from '@/composables/useAuth'

const router = useRouter()
const BASE   = import.meta.env.VITE_API_BASE_URL
const { can } = useAuth()

interface EquipmentPmSummary {
  id:               number
  brand:            string
  model:            string
  serial_number:    string
  type:             { id: number; name: string; slug: string }
  office:           { id: number; name: string }
  pm_records_count: number
  last_pm: {
    id:               number
    date_conducted:   string
    equipment_status: { value: string; label: string }
    is_acknowledged:  boolean
  } | null
}

const equipmentList = ref<EquipmentPmSummary[]>([])
const isLoading     = ref(false)
const pagination    = reactive({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const filters       = reactive({ search: '', equipment_type_id: null as number | null, page: 1 })
const equipmentTypes = ref<{ id: number; name: string }[]>([])

const typeItems = computed(() => [
  { title: 'All Types', value: null },
  ...equipmentTypes.value.map(t => ({ title: t.name, value: t.id })),
])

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
  { title: 'Equipment',    key: 'equipment',    sortable: false },
  { title: 'Type',         key: 'type',         sortable: false },
  { title: 'Office',       key: 'office',       sortable: false },
  { title: 'Last PM',      key: 'last_pm',      sortable: false },
  { title: 'Last Status',  key: 'status',       sortable: false },
  { title: 'Total PMs',    key: 'count',        sortable: false },
  { title: 'Actions',      key: 'actions',      sortable: false, align: 'center' as const },
] as const

async function loadList() {
  isLoading.value = true
  try {
    const { data } = await axios.get(`${BASE}/pm-records`, { params: filters })
    equipmentList.value     = data.data
    pagination.current_page = data.current_page
    pagination.last_page    = data.last_page
    pagination.total        = data.total
  } finally {
    isLoading.value = false
  }
}

async function loadTypes() {
  const { data } = await axios.get(`${BASE}/equipment-types`)
  equipmentTypes.value = data.data
}

function onFilterChange() {
  filters.page = 1
  loadList()
}

onMounted(() => Promise.all([loadList(), loadTypes()]))
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h4 class="text-h4 font-weight-semibold">PM Records</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          Click on equipment to view its full PM history.
        </p>
      </div>
      <VBtn v-if="can.createPmRecord.value" color="primary" prepend-icon="ri-add-line" @click="router.push('/pm/create')">
        New PM Record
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
              placeholder="Brand, model or serial number..."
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
              v-model="filters.equipment_type_id"
              :items="typeItems"
              item-title="title"
              item-value="value"
              label="Equipment Type"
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
        :items="equipmentList"
        :items-length="pagination.total"
        :loading="isLoading"
        :items-per-page="pagination.per_page"
        :page="pagination.current_page"
        density="comfortable"
        @update:page="p => { filters.page = p; loadList() }"
      >
        <!-- Equipment -->
        <template #item.equipment="{ item }">
          <div class="d-flex flex-column py-2">
            <span class="font-weight-semibold text-body-1">{{ item.brand }} {{ item.model }}</span>
            <span class="text-body-2">{{ item.serial_number }}</span>
          </div>
        </template>

        <!-- Type -->
        <template #item.type="{ item }">
          <VChip size="small" variant="tonal" color="primary">{{ item.type?.name }}</VChip>
        </template>

        <!-- Office -->
        <template #item.office="{ item }">
          <span class="text-body-2">{{ item.office?.name ?? '—' }}</span>
        </template>

        <!-- Last PM -->
        <template #item.last_pm="{ item }">
          <span v-if="item.last_pm" class="text-body-2">{{ item.last_pm.date_conducted }}</span>
          <span v-else class="text-body-2 text-medium-emphasis">No PM yet</span>
        </template>

        <!-- Last Status -->
        <template #item.status="{ item }">
          <VChip
            v-if="item.last_pm"
            :color="statusColor(item.last_pm.equipment_status.value)"
            size="small"
            variant="tonal"
          >
            {{ item.last_pm.equipment_status.label }}
          </VChip>
          <span v-else class="text-body-2 text-medium-emphasis">—</span>
        </template>

        <!-- Total PMs -->
        <template #item.count="{ item }">
          <VChip size="small" variant="tonal" color="primary">
            {{ item.pm_records_count }} session{{ item.pm_records_count !== 1 ? 's' : '' }}
          </VChip>
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <VBtn
            size="small"
            variant="tonal"
            color="primary"
            prepend-icon="ri-history-line"
            @click="router.push(`/pm-records/equipment/${item.id}`)"
          >
            View History
          </VBtn>
        </template>

        <!-- Empty -->
        <template #no-data>
          <div class="text-center py-10">
            <VIcon size="48" icon="ri-clipboard-line" class="mb-3 text-medium-emphasis" />
            <p class="text-body-1 text-medium-emphasis">No equipment found.</p>
          </div>
        </template>
      </VDataTableServer>
    </VCard>
  </div>
</template>