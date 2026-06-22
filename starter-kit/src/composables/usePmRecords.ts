import axios from 'axios'
import type { PmRecord } from '@/types/pm'

const BASE = import.meta.env.VITE_API_BASE_URL

export interface PmRecordFilters {
  search?:      string
  equipment_id?: number | null
  page?:        number
  per_page?:    number
}

export interface PaginatedPmRecords {
  data:         PmRecord[]
  current_page: number
  last_page:    number
  per_page:     number
  total:        number
}

export async function fetchPmRecords(equipmentId: number, filters: PmRecordFilters = {}): Promise<PaginatedPmRecords> {
  const { data } = await axios.get<PaginatedPmRecords>(
    `${BASE}/equipment/${equipmentId}/pm-records`,
    { params: filters }
  )
  return data
}

export async function fetchAllPmRecords(filters: PmRecordFilters = {}): Promise<PaginatedPmRecords> {
  const { data } = await axios.get<PaginatedPmRecords>(`${BASE}/pm-records`, { params: filters })
  return data
}

export async function fetchPmRecord(id: number): Promise<PmRecord> {
  const { data } = await axios.get<{ data: PmRecord }>(`${BASE}/pm-records/${id}`)
  return data.data
}

export async function acknowledgePmRecord(id: number): Promise<PmRecord> {
  const { data } = await axios.post<{ data: PmRecord }>(`${BASE}/pm-records/${id}/acknowledge`)
  return data.data
}