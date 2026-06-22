import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import {
  fetchChecklistTemplate,
  fetchAllEquipment,
  fetchTechnicians,
  submitPmRecord,
} from '@/composables/usePmForm'
import type {
  PmFormState,
  ChecklistItemFormState,
  Equipment,
  User,
  ChecklistTemplateResponse,
} from '@/types/pm'

export const usePmFormStore = defineStore('pmForm', () => {

  // ─── State ──────────────────────────────────────────────────────────────────

  const equipmentList  = ref<Equipment[]>([])
  const technicianList = ref<User[]>([])
  const templateData   = ref<ChecklistTemplateResponse | null>(null)

  const isLoadingEquipment = ref(false)
  const isLoadingTemplate  = ref(false)
  const isSubmitting       = ref(false)
  const submitSuccess      = ref(false)
  const submitError        = ref<string | null>(null)

  const form = ref<PmFormState>({
    equipment_id:         null,
    performed_by_id:      null,
    technical_partner_id: null,
    date_conducted:       new Date().toISOString().slice(0, 10),
    diagnosis:            '',
    action_taken:         '',
    equipment_status:     'serviceable',
    checklist_items:      [],
  })

  // ─── Computed ────────────────────────────────────────────────────────────────

  const selectedEquipment = computed(() =>
    equipmentList.value.find(e => e.id === form.value.equipment_id) ?? null
  )

  const sections = computed(() =>
    templateData.value ? templateData.value.sections : {}
  )

  const isFormReady = computed(() =>
    !!form.value.equipment_id && form.value.checklist_items.length > 0
  )

  const hasIssues = computed(() =>
    form.value.checklist_items.some(
      i => i.condition === 'with_issue' || i.condition === 'defective'
    )
  )

  // ─── Actions ─────────────────────────────────────────────────────────────────

  async function loadEquipment() {
    isLoadingEquipment.value = true
    try {
      equipmentList.value = await fetchAllEquipment()
    } finally {
      isLoadingEquipment.value = false
    }
  }

  async function loadTechnicians() {
    technicianList.value = await fetchTechnicians()
  }

  async function loadChecklist(slug: string) {
    isLoadingTemplate.value = true
    form.value.checklist_items = []
    try {
      templateData.value = await fetchChecklistTemplate(slug)

      const items: ChecklistItemFormState[] = []
      for (const [section, templates] of Object.entries(templateData.value.sections)) {
        for (const tpl of templates) {
          items.push({
            checklist_template_id: tpl.id,
            performed:             'yes',
            condition:             'good',
            notes:                 null,
            section,
            component:             tpl.component,
            activity_performed:    tpl.activity_performed,
          })
        }
      }
      form.value.checklist_items = items
    } finally {
      isLoadingTemplate.value = false
    }
  }

  async function onEquipmentChange(equipmentId: number) {
    form.value.equipment_id = equipmentId
    const equipment = equipmentList.value.find(e => e.id === equipmentId)
    if (equipment?.type?.slug) {
      await loadChecklist(equipment.type.slug)
    }
  }

  async function submit(performedById: number) {
    isSubmitting.value  = true
    submitSuccess.value = false
    submitError.value   = null
    try {
      await submitPmRecord({
        equipment_id:         form.value.equipment_id!,
        performed_by_id:      performedById,
        technical_partner_id: form.value.technical_partner_id,
        date_conducted:       form.value.date_conducted,
        diagnosis:            form.value.diagnosis,
        action_taken:         form.value.action_taken,
        equipment_status:     form.value.equipment_status,
        checklist_items:      form.value.checklist_items.map(i => ({
          checklist_template_id: i.checklist_template_id,
          performed:             i.performed,
          condition:             i.condition,
          notes:                 i.notes,
        })),
      })
      submitSuccess.value = true
      resetForm()
    } catch (err: any) {
      submitError.value = err?.response?.data?.message ?? 'Submission failed. Please try again.'
    } finally {
      isSubmitting.value = false
    }
  }

  function resetForm() {
    form.value = {
      equipment_id:         null,
      performed_by_id:      null,
      technical_partner_id: null,
      date_conducted:       new Date().toISOString().slice(0, 10),
      diagnosis:            '',
      action_taken:         '',
      equipment_status:     'serviceable',
      checklist_items:      [],
    }
    templateData.value = null
  }

  return {
    form, equipmentList, technicianList, templateData,
    isLoadingEquipment, isLoadingTemplate, isSubmitting, submitSuccess, submitError,
    selectedEquipment, sections, isFormReady, hasIssues,
    loadEquipment, loadTechnicians, loadChecklist, onEquipmentChange, submit, resetForm,
  }
})