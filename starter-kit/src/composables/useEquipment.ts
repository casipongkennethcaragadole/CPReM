import axios from 'axios'
import type { Equipment, EquipmentType, Office, User } from '@/types/pm'

const BASE = import.meta.env.VITE_API_BASE_URL

// ─── Equipment ────────────────────────────────────────────────────────────────

export interface EquipmentFilters {
  search?:            string
  office_id?:         number | null
  equipment_type_id?: number | null
  per_page?:          number
  page?:              number
}

export interface PaginatedEquipment {
  data:          Equipment[]
  current_page:  number
  last_page:     number
  per_page:      number
  total:         number
}

export async function fetchEquipmentList(filters: EquipmentFilters = {}): Promise<PaginatedEquipment> {
  const { data } = await axios.get<PaginatedEquipment>(`${BASE}/equipment`, { params: filters })
  return data
}

export async function fetchEquipmentDetail(id: number): Promise<Equipment> {
  const { data } = await axios.get<{ data: Equipment }>(`${BASE}/equipment/${id}`)
  return data.data
}

export interface StoreEquipmentPayload {
  equipment_type_id:      number
  office_id:              number
  accountable_officer_id: number
  brand:                  string
  model:                  string
  serial_number:          string
  property_number:        string
  date_of_acquisition:    string | null
  under_warranty:         boolean
  warranty_expiry:        string | null
}

export async function storeEquipment(payload: StoreEquipmentPayload): Promise<Equipment> {
  const { data } = await axios.post<{ data: Equipment }>(`${BASE}/equipment`, payload)
  return data.data
}

export async function updateEquipment(id: number, payload: Partial<StoreEquipmentPayload>): Promise<Equipment> {
  const { data } = await axios.put<{ data: Equipment }>(`${BASE}/equipment/${id}`, payload)
  return data.data
}

export async function deleteEquipment(id: number): Promise<void> {
  await axios.delete(`${BASE}/equipment/${id}`)
}

// ─── Supporting dropdowns ─────────────────────────────────────────────────────

export async function fetchEquipmentTypes(): Promise<EquipmentType[]> {
  const { data } = await axios.get<{ data: EquipmentType[] }>(`${BASE}/equipment-types`)
  return data.data
}

export async function fetchOffices(): Promise<Office[]> {
  const { data } = await axios.get<{ data: Office[] }>(`${BASE}/offices`)
  return data.data
}

export interface AccountableOfficer {
  id:             number
  name:           string
  position_title: string | null
  office:         Office | null
}

export async function fetchAccountableOfficers(officeId?: number): Promise<AccountableOfficer[]> {
  const params: any = { per_page: 100 }
  if (officeId) params.office_id = officeId
  const { data } = await axios.get<{ data: AccountableOfficer[] }>(`${BASE}/accountable-officers`, { params })
  return data.data
}