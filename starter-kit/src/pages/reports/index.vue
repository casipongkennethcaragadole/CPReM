<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import axios from 'axios'
import * as XLSX from 'xlsx'
import { fetchOffices } from '@/composables/useEquipment'
import type { Office } from '@/types/pm'

const BASE       = import.meta.env.VITE_API_BASE_URL
const PRINT_BASE = BASE.replace(/\/api$/, '')

// ── Filter state ──────────────────────────────────────────────────────────
const offices     = ref<Office[]>([])
const isLoading   = ref(false)
const reportData  = ref<any>(null)
const hasSearched = ref(false)

const filters = reactive({
  period_type: 'quarterly',
  year:        new Date().getFullYear(),
  office_id:   null as number | null,
})

// ── Options ────────────────────────────────────────────────────────────────
const periodOptions = [
  { title: 'Monthly',   value: 'monthly'   },
  { title: 'Quarterly', value: 'quarterly' },
  { title: 'Yearly',    value: 'yearly'    },
]

const yearOptions = computed(() => {
  const current = new Date().getFullYear()
  return Array.from({ length: 6 }, (_, i) => ({
    title: String(current - i),
    value: current - i,
  }))
})

const officeItems = computed(() => [
  { title: 'All Offices', value: null },
  ...offices.value.map(o => ({ title: o.name, value: o.id })),
])

// ── Report meta ────────────────────────────────────────────────────────────
const reportTitle = computed(() => {
  if (!reportData.value) return ''
  const { meta } = reportData.value
  const period = meta.period_type.charAt(0).toUpperCase() + meta.period_type.slice(1)
  const office = meta.office ? ` — ${meta.office.name}` : ' — All Offices'
  return `${period} PM Report ${meta.year}${office}`
})

// ── Generate report ────────────────────────────────────────────────────────
async function generateReport() {
  isLoading.value  = true
  hasSearched.value = true
  try {
    const { data } = await axios.get(`${BASE}/reports`, { params: filters })
    reportData.value = data
  } catch (err: any) {
    console.error(err)
  } finally {
    isLoading.value = false
  }
}

// ── Print ──────────────────────────────────────────────────────────────────
const printDialog    = ref(false)
const printUrl       = ref('')
const isPrintLoading = ref(true)

function openPrintPreview() {
  const match = document.cookie.match(/(?:^|;\s*)accessToken=([^;]*)/)
  const token = match ? decodeURIComponent(match[1]) : ''
  const params = new URLSearchParams({
    token,
    period_type: filters.period_type,
    year:        String(filters.year),
    ...(filters.office_id ? { office_id: String(filters.office_id) } : {}),
  })
  printUrl.value       = `${PRINT_BASE}/print/reports?${params}`
  isPrintLoading.value = true
  printDialog.value    = true
}

function printReport() {
  const match = document.cookie.match(/(?:^|;\s*)accessToken=([^;]*)/)
  const token = match ? decodeURIComponent(match[1]) : ''
  const params = new URLSearchParams({
    token,
    period_type: filters.period_type,
    year:        String(filters.year),
    ...(filters.office_id ? { office_id: String(filters.office_id) } : {}),
  })
  window.open(`${PRINT_BASE}/print/reports?${params}`, '_blank')
}

function statusColor(key: string): string {
  switch (key) {
    case 'serviceable':  return 'success'
    case 'for_repair':   return 'warning'
    case 'for_parts':    return 'error'
    case 'unserviceable':return 'error'
    case 'acknowledged': return 'success'
    case 'pending':      return 'warning'
    default:             return 'default'
  }
}

// ── Excel Export ───────────────────────────────────────────────────────────
function exportExcel() {
  const d    = reportData.value
  const meta = d.meta
  const wb   = XLSX.utils.book_new()

  // Sheet 1: Summary
  const summaryRows = [
    ['Report Title', reportTitle.value],
    ['Generated',    meta.generated_at],
    [],
    ['Metric',           'Count'],
    ['Total PM Sessions', d.summary.total],
    ['Acknowledged',      d.summary.acknowledged],
    ['Pending',           d.summary.pending],
    ['Serviceable',       d.summary.serviceable],
    ['For Repair',        d.summary.for_repair],
    ['For Parts Replacement', d.summary.for_parts],
    ['Unserviceable',     d.summary.unserviceable],
  ]
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(summaryRows), 'Summary')

  // Sheet 2: Period Breakdown
  const breakdownRows = [
    ['Period', 'Total', 'Serviceable', 'For Repair', 'For Parts', 'Unserviceable', 'Acknowledged'],
    ...d.breakdown.map((r: any) => [
      r.label, r.total, r.serviceable, r.for_repair, r.for_parts, r.unserviceable, r.acknowledged,
    ]),
  ]
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(breakdownRows), 'Period Breakdown')

  // Sheet 3: By Office (only if multiple offices)
  if (d.by_office.length > 1) {
    const officeRows = [
      ['Office', 'Division', 'Total', 'Serviceable', 'For Repair', 'For Parts', 'Unserviceable', 'Acknowledged'],
      ...d.by_office.map((r: any) => [
        r.office_name, r.division ?? '', r.total, r.serviceable, r.for_repair, r.for_parts, r.unserviceable, r.acknowledged,
      ]),
    ]
    XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(officeRows), 'By Office')
  }

  const filename = `PM-Report-${meta.year}-${meta.period_type}.xlsx`
  XLSX.writeFile(wb, filename)
}

onMounted(async () => {
  offices.value = await fetchOffices()
})
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h4 class="text-h4 font-weight-semibold">PM Reports</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          Generate preventive maintenance reports by period and office.
        </p>
      </div>
      <div v-if="reportData && reportData.summary.total > 0" class="d-flex gap-2">
        <VBtn
          color="success"
          variant="tonal"
          prepend-icon="ri-file-excel-line"
          @click="exportExcel"
        >
          Export Excel
        </VBtn>
        <VBtn
          color="secondary"
          variant="tonal"
          prepend-icon="ri-printer-line"
          @click="openPrintPreview"
        >
          Print Report
        </VBtn>
      </div>
    </div>

    <!-- Filters -->
    <VCard class="mb-6 no-print">
      <VCardTitle class="py-4 px-6 text-h6">Report Filters</VCardTitle>
      <VDivider />
      <VCardText class="pa-6">
        <VRow>
          <VCol cols="12" md="3">
            <VSelect
              v-model="filters.period_type"
              :items="periodOptions"
              item-title="title"
              item-value="value"
              label="Period Type"
              variant="outlined"
              density="comfortable"
              hide-details
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="filters.year"
              :items="yearOptions"
              item-title="title"
              item-value="value"
              label="Year"
              variant="outlined"
              density="comfortable"
              hide-details
            />
          </VCol>
          <VCol cols="12" md="4">
            <VSelect
              v-model="filters.office_id"
              :items="officeItems"
              item-title="title"
              item-value="value"
              label="Office"
              variant="outlined"
              density="comfortable"
              hide-details
            />
          </VCol>
          <VCol cols="12" md="2" class="d-flex align-center">
            <VBtn
              color="primary"
              block
              :loading="isLoading"
              prepend-icon="ri-file-chart-line"
              @click="generateReport"
            >
              Generate
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- Loading -->
    <div v-if="isLoading" class="text-center py-10">
      <VProgressCircular indeterminate color="primary" size="48" />
      <p class="text-body-1 text-medium-emphasis mt-4">Generating report...</p>
    </div>

    <!-- Empty state -->
    <div v-else-if="!hasSearched" class="text-center py-16">
      <VIcon size="64" icon="ri-file-chart-line" class="mb-4 text-medium-emphasis" />
      <p class="text-h6 text-medium-emphasis">Select filters and click Generate</p>
    </div>

    <!-- No data -->
    <div v-else-if="reportData && reportData.summary.total === 0" class="text-center py-16">
      <VIcon size="64" icon="ri-inbox-line" class="mb-4 text-medium-emphasis" />
      <p class="text-h6 text-medium-emphasis">No PM records found for the selected period.</p>
    </div>

    <!-- Report Content -->
    <template v-else-if="reportData">

      <!-- Report Header (visible on print) -->
      <div class="report-header print-only mb-6">
        <div class="d-flex align-center gap-4 mb-2">
          <img src="/logo.png" alt="DOLE" style="height:56px;" />
          <div>
            <p class="text-body-2">Republic of the Philippines</p>
            <p class="font-weight-bold text-h6">DEPARTMENT OF LABOR AND EMPLOYMENT</p>
            <p class="text-body-2">Intramuros, Manila</p>
          </div>
        </div>
        <h2 class="text-h5 font-weight-bold text-center mt-2">{{ reportTitle }}</h2>
        <p class="text-body-2 text-center text-medium-emphasis">Generated: {{ reportData.meta.generated_at }}</p>
      </div>

      <!-- Report Title (screen only) -->
      <h5 class="text-h5 font-weight-semibold mb-6 no-print">{{ reportTitle }}</h5>

      <!-- Summary Cards -->
      <VRow class="mb-6">
        <VCol cols="6" md="3">
          <VCard variant="tonal" color="primary">
            <VCardText class="text-center pa-4">
              <p class="text-body-2 mb-1">Total PM Sessions</p>
              <h3 class="text-h3 font-weight-bold">{{ reportData.summary.total }}</h3>
            </VCardText>
          </VCard>
        </VCol>
        <VCol cols="6" md="3">
          <VCard variant="tonal" color="success">
            <VCardText class="text-center pa-4">
              <p class="text-body-2 mb-1">Acknowledged</p>
              <h3 class="text-h3 font-weight-bold">{{ reportData.summary.acknowledged }}</h3>
            </VCardText>
          </VCard>
        </VCol>
        <VCol cols="6" md="3">
          <VCard variant="tonal" color="warning">
            <VCardText class="text-center pa-4">
              <p class="text-body-2 mb-1">Pending</p>
              <h3 class="text-h3 font-weight-bold">{{ reportData.summary.pending }}</h3>
            </VCardText>
          </VCard>
        </VCol>
        <VCol cols="6" md="3">
          <VCard variant="tonal" color="error">
            <VCardText class="text-center pa-4">
              <p class="text-body-2 mb-1">For Repair / Parts</p>
              <h3 class="text-h3 font-weight-bold">{{ reportData.summary.for_repair + reportData.summary.for_parts }}</h3>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <!-- Period Breakdown -->
      <VCard class="mb-6">
        <VCardTitle class="py-4 px-6 text-h6">
          {{ filters.period_type === 'monthly' ? 'Monthly' : filters.period_type === 'quarterly' ? 'Quarterly' : 'Yearly' }} Breakdown
        </VCardTitle>
        <VDivider />
        <VTable density="comfortable">
          <thead>
            <tr>
              <th>Period</th>
              <th class="text-center">Total</th>
              <th class="text-center">Serviceable</th>
              <th class="text-center">For Repair</th>
              <th class="text-center">For Parts</th>
              <th class="text-center">Unserviceable</th>
              <th class="text-center">Acknowledged</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in reportData.breakdown" :key="row.label">
              <td class="font-weight-semibold">{{ row.label }}</td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="primary">{{ row.total }}</VChip>
              </td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="success">{{ row.serviceable }}</VChip>
              </td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="warning">{{ row.for_repair }}</VChip>
              </td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="error">{{ row.for_parts }}</VChip>
              </td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="error">{{ row.unserviceable }}</VChip>
              </td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="success">{{ row.acknowledged }}</VChip>
              </td>
            </tr>
          </tbody>
        </VTable>
      </VCard>

      <!-- By Office Breakdown -->
      <VCard v-if="reportData.by_office.length > 1" class="mb-6">
        <VCardTitle class="py-4 px-6 text-h6">Breakdown by Office</VCardTitle>
        <VDivider />
        <VTable density="comfortable">
          <thead>
            <tr>
              <th>Office</th>
              <th>Division</th>
              <th class="text-center">Total</th>
              <th class="text-center">Serviceable</th>
              <th class="text-center">For Repair</th>
              <th class="text-center">For Parts</th>
              <th class="text-center">Unserviceable</th>
              <th class="text-center">Acknowledged</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in reportData.by_office" :key="row.office_id">
              <td class="font-weight-medium">{{ row.office_name }}</td>
              <td class="text-body-2">{{ row.division ?? '—' }}</td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="primary">{{ row.total }}</VChip>
              </td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="success">{{ row.serviceable }}</VChip>
              </td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="warning">{{ row.for_repair }}</VChip>
              </td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="error">{{ row.for_parts }}</VChip>
              </td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="error">{{ row.unserviceable }}</VChip>
              </td>
              <td class="text-center">
                <VChip size="small" variant="tonal" color="success">{{ row.acknowledged }}</VChip>
              </td>
            </tr>
          </tbody>
        </VTable>
      </VCard>

      <!-- Status Summary -->
      <VCard class="mb-6">
        <VCardTitle class="py-4 px-6 text-h6">Equipment Status Summary</VCardTitle>
        <VDivider />
        <VCardText class="pa-6">
          <VRow>
            <VCol v-for="(item, key) in {
              'Serviceable': { value: reportData.summary.serviceable, color: 'success' },
              'For Repair': { value: reportData.summary.for_repair, color: 'warning' },
              'For Parts Replacement': { value: reportData.summary.for_parts, color: 'error' },
              'Unserviceable': { value: reportData.summary.unserviceable, color: 'error' },
            }" :key="key" cols="6" md="3">
              <div class="text-center pa-4 rounded" style="border: 1px solid rgba(0,0,0,0.08)">
                <p class="text-body-2 text-medium-emphasis mb-2">{{ key }}</p>
                <h4 class="text-h4 font-weight-bold" :class="`text-${item.color}`">
                  {{ item.value }}
                </h4>
                <p class="text-body-2 text-medium-emphasis">
                  {{ reportData.summary.total > 0 ? Math.round((item.value / reportData.summary.total) * 100) : 0 }}%
                </p>
              </div>
            </VCol>
          </VRow>
        </VCardText>
      </VCard>

    </template>
  </div>

  <!-- Print Preview Modal -->
  <VDialog v-model="printDialog" max-width="960" max-height="90vh" scrollable>
    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between px-6 py-4" style="background:#1F4E79;">
        <div class="d-flex align-center gap-3">
          <VIcon icon="ri-printer-line" color="white" />
          <span class="text-white text-h6">Print Preview — Report</span>
        </div>
        <div class="d-flex gap-2">
          <VBtn color="white" variant="outlined" size="small" prepend-icon="ri-external-link-line" @click="printReport">
            Open in New Tab
          </VBtn>
          <VBtn color="white" variant="flat" size="small" prepend-icon="ri-printer-line" style="color:#1F4E79" @click="printReport">
            Print
          </VBtn>
          <VBtn icon variant="text" color="white" size="small" @click="printDialog = false">
            <VIcon icon="ri-close-line" />
          </VBtn>
        </div>
      </VCardTitle>
      <VDivider />
      <div v-if="isPrintLoading" class="d-flex justify-center align-center" style="height:400px;">
        <VProgressCircular indeterminate color="primary" size="48" />
      </div>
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

</template>

<style>
@media print {
  .no-print { display: none !important; }
  .print-only { display: block !important; }
  @page { size: A4 landscape; margin: 12mm; }
}
.print-only { display: none; }
</style>