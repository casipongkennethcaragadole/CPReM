// ─── Enums ────────────────────────────────────────────────────────────────────

export type PerformedStatus = 'yes' | 'no' | 'na'
export type ConditionStatus = 'good' | 'with_issue' | 'defective' | 'na'
export type EquipmentStatus =
  | 'serviceable'
  | 'for_repair'
  | 'for_parts_replacement'
  | 'unserviceable'

// ─── Checklist Template ───────────────────────────────────────────────────────

export interface ChecklistTemplate {
  id: number
  section: string
  component: string
  activity_performed: string
  sort_order: number
}

export interface ChecklistTemplateResponse {
  equipment_type: {
    id: number
    name: string
    slug: string
  }
  sections: Record<string, ChecklistTemplate[]>
}

// ─── PM Checklist Item ────────────────────────────────────────────────────────

export interface ChecklistItemPayload {
  checklist_template_id: number
  performed: PerformedStatus
  condition: ConditionStatus
  notes: string | null
}

// ─── PM Record ────────────────────────────────────────────────────────────────

export interface StorePmRecordPayload {
  equipment_id: number
  performed_by_id: number
  technical_partner_id: number | null
  date_conducted: string
  diagnosis: string
  action_taken: string
  equipment_status: EquipmentStatus
  checklist_items: ChecklistItemPayload[]
}

export interface PmRecord {
  id: number
  date_conducted: string
  diagnosis: string | null
  action_taken: string | null
  equipment_status: { value: EquipmentStatus; label: string }
  is_acknowledged: boolean
  acknowledged_at: string | null
  equipment: Equipment
  performed_by: User
  technical_partner: User | null
  acknowledged_by: User | null
  checklist_items: PmChecklistItem[]
}

export interface PmChecklistItem {
  id: number
  performed: { value: PerformedStatus; label: string }
  condition: { value: ConditionStatus; label: string }
  notes: string | null
  template: ChecklistTemplate
}

// ─── Equipment ────────────────────────────────────────────────────────────────

export interface Equipment {
  id: number
  brand: string
  model: string
  serial_number: string
  property_number: string
  date_of_acquisition: string | null
  under_warranty: boolean
  warranty_expiry: string | null
  type: EquipmentType
  office: Office
  accountable_officer: User
}

export interface EquipmentType {
  id: number
  name: string
  slug: string
}

// ─── Supporting ───────────────────────────────────────────────────────────────

export interface Office {
  id: number
  name: string
  division: string | null
}

export interface User {
  id: number
  name: string
  position_title: string | null
  email: string
  role: 'admin' | 'technician' | 'officer'
  office: Office | null
}

// ─── Form State ───────────────────────────────────────────────────────────────

export interface ChecklistItemFormState extends ChecklistItemPayload {
  // mirrors the template for display
  section: string
  component: string
  activity_performed: string
}

export interface PmFormState {
  equipment_id: number | null
  performed_by_id: number | null
  technical_partner_id: number | null
  date_conducted: string
  diagnosis: string
  action_taken: string
  equipment_status: EquipmentStatus
  checklist_items: ChecklistItemFormState[]
}