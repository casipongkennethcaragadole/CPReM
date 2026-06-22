<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import axios from 'axios'
import { avatarText } from '@/@core/utils/formatters'

const BASE = import.meta.env.VITE_API_BASE_URL

const userData    = useCookie<{ id: number; name: string; email: string; role: string; position_title?: string } | null>('userData')
const isLoading   = ref(false)
const isSubmitting = ref(false)
const successMsg  = ref<string | null>(null)
const errorMsg    = ref<string | null>(null)

const form = reactive({
  name:           '',
  position_title: '',
  email:          '',
})

function roleColor(role: string): string {
  switch (role) {
    case 'admin':      return 'error'
    case 'technician': return 'primary'
    case 'officer':    return 'success'
    default:           return 'default'
  }
}

async function loadProfile() {
  isLoading.value = true
  try {
    const { data } = await axios.get(`${BASE}/auth/me`)
    form.name           = data.name
    form.position_title = data.position_title ?? ''
    form.email          = data.email
  } finally {
    isLoading.value = false
  }
}

async function handleSubmit() {
  isSubmitting.value = true
  successMsg.value   = null
  errorMsg.value     = null
  try {
    const { data } = await axios.put(
      `${BASE}/users/${userData.value?.id}`,
      {
        name:           form.name,
        position_title: form.position_title || null,
        email:          form.email,
      }
    )
    // Update cookie with new data
    userData.value = { ...userData.value!, ...data }
    successMsg.value = 'Profile updated successfully.'
  } catch (err: any) {
    const errors = err?.response?.data?.errors
    errorMsg.value = errors
      ? Object.values(errors).flat().join(' ')
      : err?.response?.data?.message ?? 'Failed to update profile.'
  } finally {
    isSubmitting.value = false
  }
}

onMounted(() => loadProfile())
</script>

<template>
  <div>
    <!-- Header -->
    <div class="mb-6">
      <h4 class="text-h4 font-weight-semibold">Profile</h4>
      <p class="text-body-1 text-medium-emphasis mt-1">Manage your personal information.</p>
    </div>

    <VRow>
      <!-- Left — Avatar & Info -->
      <VCol cols="12" md="4">
        <VCard>
          <VCardText class="text-center pa-6">
            <VAvatar color="primary" variant="tonal" size="80" class="mb-4">
              <span class="text-h5 font-weight-medium">
                {{ avatarText(userData?.name ?? 'U') }}
              </span>
            </VAvatar>
            <h5 class="text-h5 font-weight-semibold mb-1">{{ userData?.name }}</h5>
            <p class="text-body-2 text-medium-emphasis mb-3">
              {{ userData?.position_title ?? '—' }}
            </p>
            <VChip
              :color="roleColor(userData?.role ?? '')"
              variant="tonal"
              size="small"
              class="text-capitalize"
            >
              {{ userData?.role }}
            </VChip>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Right — Edit Form -->
      <VCol cols="12" md="8">
        <VCard>
          <VCardTitle class="py-4 px-6 text-h6">Personal Information</VCardTitle>
          <VDivider />
          <VCardText class="pa-6">
            <VAlert v-if="successMsg" type="success" variant="tonal" class="mb-4" closable @click:close="successMsg = null">
              {{ successMsg }}
            </VAlert>
            <VAlert v-if="errorMsg" type="error" variant="tonal" class="mb-4" closable @click:close="errorMsg = null">
              {{ errorMsg }}
            </VAlert>

            <VRow>
              <VCol cols="12" md="6">
                <VTextField
                  v-model="form.name"
                  label="Full Name *"
                  variant="outlined"
                  density="comfortable"
                  :loading="isLoading"
                />
              </VCol>
              <VCol cols="12" md="6">
                <VTextField
                  v-model="form.position_title"
                  label="Position / Title"
                  variant="outlined"
                  density="comfortable"
                  :loading="isLoading"
                />
              </VCol>
              <VCol cols="12" md="6">
                <VTextField
                  v-model="form.email"
                  label="Email *"
                  type="email"
                  variant="outlined"
                  density="comfortable"
                  :loading="isLoading"
                />
              </VCol>
              <VCol cols="12" md="6">
                <VTextField
                  :model-value="userData?.role"
                  label="Role"
                  variant="outlined"
                  density="comfortable"
                  readonly
                />
              </VCol>
            </VRow>
          </VCardText>
          <VDivider />
          <VCardActions class="px-6 py-4">
            <VSpacer />
            <VBtn
              color="primary"
              :loading="isSubmitting"
              :disabled="isSubmitting || isLoading"
              @click="handleSubmit"
            >
              Save Changes
            </VBtn>
          </VCardActions>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>