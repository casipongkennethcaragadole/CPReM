<script setup lang="ts">
import type { ChecklistItemFormState } from '@/types/pm'

const props = defineProps<{
  section: string
  items: ChecklistItemFormState[]
}>()

const performedOptions = [
  { title: 'Yes', value: 'yes' },
  { title: 'No',  value: 'no'  },
  { title: 'N/A', value: 'na'  },
]

const conditionOptions = [
  { title: 'Good',      value: 'good'       },
  { title: 'w/ Issue',  value: 'with_issue' },
  { title: 'Defective', value: 'defective'  },
  { title: 'N/A',       value: 'na'         },
]

function conditionColor(condition: string): string {
  switch (condition) {
    case 'good':       return 'success'
    case 'with_issue': return 'warning'
    case 'defective':  return 'error'
    default:           return 'default'
  }
}
</script>

<template>
  <VCard class="mb-4">
    <!-- Section Header -->
    <VCardTitle class="bg-primary text-white py-3 px-4 text-body-1 font-weight-semibold">
      {{ section }}
    </VCardTitle>

    <VTable density="compact">
      <thead>
        <tr>
          <th class="text-left" style="width: 5%">#</th>
          <th class="text-left" style="width: 20%">Component</th>
          <th class="text-left" style="width: 35%">Activity Performed</th>
          <th class="text-center" style="width: 15%">Performed</th>
          <th class="text-center" style="width: 15%">Condition</th>
          <th class="text-left" style="width: 10%">Notes</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(item, index) in items" :key="item.checklist_template_id">
          <!-- Row number -->
          <td class="text-body-2 text-medium-emphasis">{{ index + 1 }}</td>

          <!-- Component -->
          <td class="text-body-2 font-weight-medium">{{ item.component }}</td>

          <!-- Activity -->
          <td class="text-body-2 text-medium-emphasis">{{ item.activity_performed }}</td>

          <!-- Performed -->
          <td class="text-center">
            <VSelect
              v-model="item.performed"
              :items="performedOptions"
              item-title="title"
              item-value="value"
              density="compact"
              variant="outlined"
              hide-details
              style="min-width: 90px"
            />
          </td>

          <!-- Condition -->
          <td class="text-center">
            <VSelect
              v-model="item.condition"
              :items="conditionOptions"
              item-title="title"
              item-value="value"
              density="compact"
              variant="outlined"
              hide-details
              :color="conditionColor(item.condition)"
              style="min-width: 110px"
            />
          </td>

          <!-- Notes -->
          <td>
            <VTextField
              v-model="item.notes"
              density="compact"
              variant="outlined"
              placeholder="Optional"
              hide-details
            />
          </td>
        </tr>
      </tbody>
    </VTable>
  </VCard>
</template>