import { router } from './1.router'

function getRole(): string | null {
  try {
    const match = document.cookie.match(/(?:^|;\s*)userData=([^;]*)/)
    if (!match) return null
    const data = JSON.parse(decodeURIComponent(match[1]))
    return data?.role ?? null
  } catch {
    return null
  }
}

function getToken(): string | null {
  const match = document.cookie.match(/(?:^|;\s*)accessToken=([^;]*)/)
  return match ? decodeURIComponent(match[1]) : null
}

const roleRestrictions: Record<string, string[]> = {
  'users':                ['admin'],
  'offices':              ['admin', 'officer'],
  'accountable-officers': ['admin', 'officer'],
  'checklist-templates':  ['admin', 'officer'],
  'equipment-types':      ['admin', 'officer'],
  'equipment-create':     ['admin', 'technician'],
  'pm-create':            ['admin', 'technician'],
}

router.beforeEach((to) => {
  const token = getToken()
  const role  = getRole()

  if (!token && to.name !== 'login') {
    return { name: 'login' }
  }

  if (token && to.name === 'login') {
    return { name: 'dashboard' }
  }

  if (token && role && to.name) {
    const routeName = String(to.name)
    const allowed   = roleRestrictions[routeName]

    if (allowed && !allowed.includes(role)) {
      return { name: 'dashboard', query: { forbidden: '1' } }
    }
  }

  return true
})

export default function (_app: any) {
  // Guard is registered above at module load time
}