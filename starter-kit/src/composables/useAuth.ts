import { computed } from 'vue'

type Role = 'admin' | 'technician' | 'officer'

function getRole(): Role | null {
  try {
    const match = document.cookie.match(/(?:^|;\s*)userData=([^;]*)/)
    if (!match) return null
    const data = JSON.parse(decodeURIComponent(match[1]))
    return data?.role ?? null
  } catch {
    return null
  }
}

export function useAuth() {
  const role = computed<Role | null>(() => getRole())

  const isAdmin      = computed(() => role.value === 'admin')
  const isTechnician = computed(() => role.value === 'technician')
  const isOfficer    = computed(() => role.value === 'officer')

  // Feature permissions
  const can = {
    // Dashboard
    viewDashboard: computed(() => true),

    // Equipment
    viewEquipment:        computed(() => true),
    registerEquipment:    computed(() => role.value === 'admin' || role.value === 'technician'),
    editDeleteEquipment:  computed(() => role.value === 'admin' || role.value === 'technician'),

    // PM Records
    viewPmHistory:   computed(() => true),
    createPmRecord:  computed(() => role.value === 'admin' || role.value === 'technician'),
    editPmRecord:    computed(() => role.value === 'admin' || role.value === 'technician'),
    acknowledgePm:   computed(() => role.value === 'admin' || role.value === 'officer'),

    // Administration
    manageUsers:              computed(() => role.value === 'admin'),
    manageOffices:            computed(() => role.value === 'admin' || role.value === 'officer'),
    manageOfficers:           computed(() => role.value === 'admin' || role.value === 'officer'),
    manageChecklistTemplates: computed(() => role.value === 'admin' || role.value === 'officer'),
    manageEquipmentTypes:     computed(() => role.value === 'admin' || role.value === 'officer'),
  }

  return { role, isAdmin, isTechnician, isOfficer, can }
}