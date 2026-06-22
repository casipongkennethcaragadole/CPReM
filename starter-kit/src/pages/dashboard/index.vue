<script setup lang="ts">
import { onMounted, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useDashboardStore } from '@/stores/dashboard'

const router = useRouter()
const route  = useRoute()
const store  = useDashboardStore()

const showForbidden = computed(() => route.query.forbidden === '1')

onMounted(() => {
  store.load()
  // Clean up the query param
  if (route.query.forbidden) {
    router.replace({ name: 'dashboard' })
  }
})

// ── Stat cards ─────────────────────────────────────────────────────────────────
const statCards = computed(() => {
  if (!store.stats) return []
  return [
    {
      title:    'Total Equipment',
      value:    store.stats.equipment.total,
      icon:     'ri-computer-line',
      color:    'primary',
      subtitle: 'Registered devices',
    },
    {
      title:    'PM This Month',
      value:    store.stats.pm_records.this_month,
      icon:     'ri-checkbox-circle-line',
      color:    'success',
      subtitle: 'Sessions conducted',
    },
    {
      title:    'Total PM Records',
      value:    store.stats.pm_records.total,
      icon:     'ri-history-line',
      color:    'info',
      subtitle: 'All-time records',
    },
    {
      title:    'Pending Acknowledgement',
      value:    store.stats.pm_records.pending_acknowledgement,
      icon:     'ri-alarm-warning-line',
      color:    'warning',
      subtitle: 'Awaiting officer sign-off',
    },
    {
      title:    'Due for PM',
      value:    totalDueCount.value,
      icon:     'ri-calendar-check-line',
      color:    totalDueCount.value > 0 ? 'error' : 'success',
      subtitle: 'Overdue or upcoming',
    },
  ]
})

// ── Equipment type breakdown ───────────────────────────────────────────────────
const typeIcons: Record<string, string> = {
  desktop:        'ri-computer-line',
  laptop:         'ri-macbook-line',
  printer_scanner:'ri-printer-line',
  server:         'ri-server-line',
}

const typeColors: Record<string, string> = {
  desktop:        'primary',
  laptop:         'success',
  printer_scanner:'warning',
  server:         'error',
}

// ── Status chip color ─────────────────────────────────────────────────────────
function statusColor(value: string): string {
  switch (value) {
    case 'serviceable':           return 'success'
    case 'for_repair':            return 'warning'
    case 'for_parts_replacement': return 'error'
    case 'unserviceable':         return 'error'
    default:                      return 'default'
  }
}

// ── PM due status ─────────────────────────────────────────────────────────────
function pmStatusColor(status: string): string {
  switch (status) {
    case 'overdue':        return 'error'
    case 'due_soon':       return 'warning'
    case 'never_serviced': return 'secondary'
    default:               return 'success'
  }
}

function pmStatusLabel(status: string): string {
  switch (status) {
    case 'overdue':        return 'Overdue'
    case 'due_soon':       return 'Due Soon'
    case 'never_serviced': return 'Never Serviced'
    default:               return 'OK'
  }
}

const totalDueCount = computed(() => {
  if (!store.stats) return 0
  const d = store.stats.due_for_pm
  return d.overdue + d.due_soon + d.never_serviced
})
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h4 class="text-h4 font-weight-semibold">Dashboard</h4>
        <p class="text-body-1 text-medium-emphasis mt-1">
          CPReM — Computerized Preventive Maintenance System
        </p>
      </div>
      <VBtn
        color="primary"
        prepend-icon="ri-refresh-line"
        variant="tonal"
        :loading="store.isLoading"
        @click="store.load()"
      >
        Refresh
      </VBtn>
    </div>

    <!-- Error -->
    <VAlert v-if="store.error" type="error" variant="tonal" class="mb-6">
      {{ store.error }}
    </VAlert>

    <!-- Forbidden access -->
    <VAlert v-if="showForbidden" type="warning" variant="tonal" class="mb-6" closable>
      You don't have permission to access that page.
    </VAlert>

    <!-- Loading skeleton -->
    <template v-if="store.isLoading && !store.stats">
      <VRow class="mb-6">
        <VCol v-for="i in 4" :key="i" cols="12" sm="6" lg="3">
          <VSkeletonLoader type="card" />
        </VCol>
      </VRow>
    </template>

    <template v-else-if="store.stats">

      <!-- ── Stat Cards ────────────────────────────────────────────────── -->
      <VRow class="mb-6">
        <VCol
          v-for="card in statCards"
          :key="card.title"
          cols="12" sm="6" lg="3"
        >
          <VCard>
            <VCardText class="d-flex align-center justify-space-between pa-6">
              <div>
                <p class="text-body-2 text-medium-emphasis mb-1">{{ card.title }}</p>
                <h3 class="text-h3 font-weight-bold">{{ card.value }}</h3>
                <p class="text-body-2 text-medium-emphasis mt-1">{{ card.subtitle }}</p>
              </div>
              <VAvatar :color="card.color" variant="tonal" size="56" rounded>
                <VIcon :icon="card.icon" size="28" />
              </VAvatar>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <VRow class="mb-6">

        <!-- ── PM Sessions Chart ────────────────────────────────────────── -->
        <VCol cols="12" md="8">
          <VCard height="100%">
            <VCardTitle class="py-4 px-6 text-h6">PM Sessions — Last 4 Quarters</VCardTitle>
            <VDivider />
            <VCardText class="pa-6">
              <div v-if="store.stats.pm_records.per_month.length" style="height: 260px;" class="d-flex align-end gap-3 px-2">
                <div
                  v-for="item in store.stats.pm_records.per_month"
                  :key="item.month"
                  class="d-flex flex-column align-center flex-grow-1 gap-1"
                  style="height: 100%; max-width: 80px;"
                >
                  <span class="text-body-2 font-weight-medium">{{ item.total }}</span>
                  <div
                    style="border-radius: 6px 6px 0 0; width: 100%; transition: height 0.4s ease; background: rgb(var(--v-theme-primary)); opacity: 0.8;"
                    :style="{ height: `${Math.max(8, (item.total / Math.max(...store.stats.pm_records.per_month.map(m => m.total))) * 180)}px` }"
                  />
                  <span style="font-size: 11px;" class="text-medium-emphasis text-center">{{ item.month }}</span>
                </div>
              </div>
              <div v-else class="text-center py-10 text-medium-emphasis">
                No PM sessions recorded yet.
              </div>
            </VCardText>
          </VCard>
        </VCol>

        <!-- ── Equipment by Type ────────────────────────────────────────── -->
        <VCol cols="12" md="4">
          <VCard height="100%">
            <VCardTitle class="py-4 px-6 text-h6">Equipment by Type</VCardTitle>
            <VDivider />
            <VCardText class="pa-4">
              <div
                v-for="item in store.stats.equipment.by_type"
                :key="item.slug"
                class="d-flex align-center justify-space-between pa-3 rounded mb-2"
                style="border: 0.5px solid rgba(0,0,0,0.08);"
              >
                <div class="d-flex align-center gap-3">
                  <VAvatar :color="typeColors[item.slug] ?? 'primary'" variant="tonal" size="36" rounded>
                    <VIcon :icon="typeIcons[item.slug] ?? 'ri-computer-line'" size="20" />
                  </VAvatar>
                  <span class="text-body-1 font-weight-medium">{{ item.type }}</span>
                </div>
                <VChip :color="typeColors[item.slug] ?? 'primary'" variant="tonal" size="small">
                  {{ item.total }}
                </VChip>
              </div>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <VRow>

        <!-- ── Equipment with Issues ────────────────────────────────────── -->
        <VCol cols="12" md="6">
          <VCard>
            <VCardTitle class="py-4 px-6 d-flex align-center justify-space-between">
              <span class="text-h6">Equipment with Issues</span>
              <VBtn
                size="small"
                variant="tonal"
                color="error"
                @click="router.push('/equipment')"
              >
                View All
              </VBtn>
            </VCardTitle>
            <VDivider />

            <VList v-if="store.stats.equipment_with_issues.length" lines="two">
              <VListItem
                v-for="item in store.stats.equipment_with_issues"
                :key="item.id"
                :subtitle="`${item.office} · ${item.officer}`"
                @click="router.push(`/equipment/${item.id}`)"
                class="cursor-pointer"
              >
                <template #title>
                  <span class="font-weight-semibold">{{ item.brand }} {{ item.model }}</span>
                  <VChip size="x-small" color="primary" variant="tonal" class="ml-2">{{ item.type }}</VChip>
                </template>
                <template #append>
                  <VIcon icon="ri-arrow-right-s-line" size="18" class="text-medium-emphasis" />
                </template>
              </VListItem>
            </VList>

            <VCardText v-else class="text-center py-8 text-medium-emphasis">
              <VIcon size="36" icon="ri-checkbox-circle-line" class="mb-2 d-block mx-auto text-success" />
              All equipment is in good condition.
            </VCardText>
          </VCard>
        </VCol>

        <!-- ── Recent PM Records ────────────────────────────────────────── -->
        <VCol cols="12" md="6">
          <VCard>
            <VCardTitle class="py-4 px-6 d-flex align-center justify-space-between">
              <span class="text-h6">Recent PM Records</span>
              <VBtn
                size="small"
                variant="tonal"
                color="primary"
                @click="router.push('/pm-records')"
              >
                View All
              </VBtn>
            </VCardTitle>
            <VDivider />

            <VList v-if="store.stats.recent_pm.length" lines="two">
              <VListItem
                v-for="record in store.stats.recent_pm"
                :key="record.id"
                :subtitle="`${record.date_conducted} · ${record.performed_by}`"
                @click="router.push(`/pm-records/${record.id}`)"
                class="cursor-pointer"
              >
                <template #title>
                  <span class="font-weight-semibold">{{ record.equipment }}</span>
                  <VChip size="x-small" color="primary" variant="tonal" class="ml-2">{{ record.type }}</VChip>
                </template>
                <template #append>
                  <div class="d-flex flex-column align-end gap-1">
                    <VChip
                      :color="statusColor(record.equipment_status.value)"
                      size="x-small"
                      variant="tonal"
                    >
                      {{ record.equipment_status.label }}
                    </VChip>
                    <VChip
                      :color="record.is_acknowledged ? 'success' : 'warning'"
                      size="x-small"
                      variant="tonal"
                    >
                      {{ record.is_acknowledged ? 'Acknowledged' : 'Pending' }}
                    </VChip>
                  </div>
                </template>
              </VListItem>
            </VList>

            <VCardText v-else class="text-center py-8 text-medium-emphasis">
              <VIcon size="36" icon="ri-clipboard-line" class="mb-2 d-block mx-auto" />
              No PM records yet.
            </VCardText>
          </VCard>
        </VCol>

      </VRow>

      <!-- ── Due for PM ───────────────────────────────────────────────── -->
      <VRow class="mt-2">
        <VCol cols="12">
          <VCard>
            <VCardTitle class="py-4 px-6 d-flex align-center justify-space-between">
              <div class="d-flex align-center gap-2">
                <span class="text-h6">Due for Preventive Maintenance</span>
                <VChip
                  v-if="store.stats.due_for_pm.overdue > 0"
                  color="error"
                  size="small"
                  variant="tonal"
                >
                  {{ store.stats.due_for_pm.overdue }} overdue
                </VChip>
              </div>
              <VBtn
                size="small"
                variant="tonal"
                color="primary"
                @click="router.push('/equipment')"
              >
                View All Equipment
              </VBtn>
            </VCardTitle>
            <VDivider />

            <VList v-if="store.stats.due_for_pm.items.length" lines="two">
              <VListItem
                v-for="item in store.stats.due_for_pm.items"
                :key="item.id"
                :subtitle="`${item.office} · ${item.officer}`"
                @click="router.push(`/equipment/${item.id}`)"
                class="cursor-pointer"
              >
                <template #title>
                  <span class="font-weight-semibold">{{ item.brand }} {{ item.model }}</span>
                  <VChip size="x-small" color="primary" variant="tonal" class="ml-2">{{ item.type }}</VChip>
                </template>
                <template #append>
                  <div class="d-flex flex-column align-end gap-1">
                    <VChip
                      :color="pmStatusColor(item.pm_status)"
                      size="x-small"
                      variant="tonal"
                    >
                      {{ pmStatusLabel(item.pm_status) }}
                    </VChip>
                    <span v-if="item.next_due_date" class="text-caption text-medium-emphasis">
                      Due {{ item.next_due_date }}
                    </span>
                  </div>
                </template>
              </VListItem>
            </VList>

            <VCardText v-else class="text-center py-8 text-medium-emphasis">
              <VIcon size="36" icon="ri-calendar-check-line" class="mb-2 d-block mx-auto text-success" />
              All equipment is up to date with preventive maintenance.
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

    </template>
  </div>
</template>