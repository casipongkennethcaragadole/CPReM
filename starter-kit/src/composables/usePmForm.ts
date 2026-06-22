import axios from 'axios'
import type {
  ChecklistTemplateResponse,
  StorePmRecordPayload,
  PmRecord,
  Equipment,
  User,
} from '@/types/pm'

const BASE = import.meta.env.VITE_API_BASE_URL

// ─── Checklist Templates ──────────────────────────────────────────────────────

export async function fetchChecklistTemplate(slug: string): Promise<ChecklistTemplateResponse> {
  const { data } = await axios.get<ChecklistTemplateResponse>(
    `${BASE}/equipment-types/${slug}/checklist-template`
  )
  return data
}

// ─── Equipment ────────────────────────────────────────────────────────────────

export async function fetchEquipment(id: number): Promise<Equipment> {
  const { data } = await axios.get<{ data: Equipment }>(`${BASE}/equipment/${id}`)
  return data.data
}

export async function fetchAllEquipment(): Promise<Equipment[]> {
  const { data } = await axios.get<{ data: Equipment[] }>(`${BASE}/equipment`)
  return data.data
}

// ─── Users (technicians for partner dropdown) ─────────────────────────────────

export async function fetchTechnicians(): Promise<User[]> {
  const { data } = await axios.get<{ data: User[] }>(`${BASE}/users`, {
    params: { role: 'technician' },
  })
  return data.data
}

// ─── PM Record ────────────────────────────────────────────────────────────────

export async function submitPmRecord(payload: StorePmRecordPayload): Promise<PmRecord> {
  const { data } = await axios.post<{ data: PmRecord }>(`${BASE}/pm-records`, payload)
  return data.data
}