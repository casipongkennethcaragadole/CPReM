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

const role = getRole()
const isAdmin            = role === 'admin'
const isTechnician       = role === 'technician'
const isOfficer          = role === 'officer'
const canManageAdmin     = isAdmin || isOfficer
const canManageEquipment = isAdmin || isTechnician

const nav: any[] = [
  {
    title: 'Dashboard',
    to:    { name: 'dashboard' },
    icon:  { icon: 'ri-home-smile-line' },
  },

  { heading: 'Transaction' },

  {
    title: 'Equipment',
    icon:  { icon: 'ri-computer-line' },
    children: [
      {
        title: 'All Equipment',
        to:   { name: 'equipment' },
        icon: { icon: 'ri-list-check' },
      },
      // ...(canManageEquipment ? [{
      //   title: 'Register Equipment',
      //   to:   { name: 'equipment-create' },
      //   icon: { icon: 'ri-add-line' },
      // }] : []),
    ],
  },
  {
    title: 'Preventive Maintenance',
    icon:  { icon: 'ri-file-list-3-line' },
    children: [
      {
        title: 'PM Records',
        to:   { name: 'pm-records' },
        icon: { icon: 'ri-list-check-2' },
      },
      // {
      //   title: 'New PM Record',
      //   to:   { name: 'pm-create' },
      //   icon: { icon: 'ri-add-line' },
      // },
    ],
  },
]

// Administration — admin and officer only
if (canManageAdmin) {
  nav.push({ heading: 'Administration' })

  nav.push({
    title: 'Accountable Officers',
    to:    { name: 'accountable-officers' },
    icon:  { icon: 'ri-user-star-line' },
  })

  nav.push({
    title: 'Offices',
    to:    { name: 'offices' },
    icon:  { icon: 'ri-building-line' },
  })

  if (isAdmin) {
    nav.push({
      title: 'Users',
      to:    { name: 'users' },
      icon:  { icon: 'ri-group-line' },
    })
  }
}

// References — admin and officer only
if (canManageAdmin) {
  nav.push({ heading: 'References' })

  nav.push({
    title: 'Checklist Templates',
    to:    { name: 'checklist-templates' },
    icon:  { icon: 'ri-list-settings-line' },
  })

  nav.push({
    title: 'Equipment Types',
    to:    { name: 'equipment-types' },
    icon:  { icon: 'ri-computer-line' },
  })
  nav.push(    {
    title: 'Reports',
    to:    { name: 'reports' },
    icon:  { icon: 'ri-file-chart-line' },
  },)
  
}

export default nav