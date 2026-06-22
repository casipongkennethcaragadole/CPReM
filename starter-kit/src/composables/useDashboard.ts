import axios from 'axios'

export type PmStatus = 'overdue' | 'due_soon' | 'never_serviced' | 'ok'

export interface DashboardStats {
  equipment: {
    total:   number
    by_type: { type: string; slug: string; total: number }[]
  }
  pm_records: {
    total:                   number
    this_month:              number
    pending_acknowledgement: number
    per_month:               { month: string; total: number }[]
    status_breakdown:        { status: string; label: string; total: number }[]
  }
  equipment_with_issues: {
    id:            number
    brand:         string
    model:         string
    serial_number: string
    type:          string
    office:        string
    officer:       string
  }[]
  recent_pm: {
    id:               number
    date_conducted:   string
    equipment:        string
    type:             string
    performed_by:     string
    equipment_status: { value: string; label: string }
    is_acknowledged:  boolean
  }[]
  due_for_pm: {
    overdue:        number
    due_soon:       number
    never_serviced: number
    items: {
      id:            number
      brand:         string
      model:         string
      type:          string
      office:        string
      officer:       string
      pm_status:     PmStatus
      next_due_date: string | null
    }[]
  }
}

const BASE = import.meta.env.VITE_API_BASE_URL

export async function fetchDashboardStats(): Promise<DashboardStats> {
  const { data } = await axios.get<DashboardStats>(`${BASE}/dashboard`)
  return data
}