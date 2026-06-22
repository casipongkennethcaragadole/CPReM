<script setup lang="ts">
import { ref, reactive } from 'vue'
import axios from 'axios'

const BASE = import.meta.env.VITE_API_BASE_URL

const isSubmitting    = ref(false)
const successMsg      = ref<string | null>(null)
const errorMsg        = ref<string | null>(null)
const showCurrent     = ref(false)
const showNew         = ref(false)
const showConfirm     = ref(false)

const form = reactive({
  current_password:      '',
  password:              '',
  password_confirmation: '',
})

async function handleChangePassword() {
  isSubmitting.value = true
  successMsg.value   = null
  errorMsg.value     = null
  try {
    await axios.post(`${BASE}/auth/change-password`, { ...form })
    successMsg.value         = 'Password changed successfully. Other devices have been logged out.'
    form.current_password      = ''
    form.password              = ''
    form.password_confirmation = ''
  } catch (err: any) {
    const errors = err?.response?.data?.errors
    errorMsg.value = errors
      ? Object.values(errors).flat().join(' ')
      : err?.response?.data?.message ?? 'Failed to change password.'
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div>
    <!-- Header -->
    <div class="mb-6">
      <h4 class="text-h4 font-weight-semibold">Settings</h4>
      <p class="text-body-1 text-medium-emphasis mt-1">Manage your account settings.</p>
    </div>

    <VRow>
      <VCol cols="12" md="6">

        <!-- Change Password -->
        <VCard>
          <VCardTitle class="py-4 px-6 text-h6">Change Password</VCardTitle>
          <VDivider />
          <VCardText class="pa-6">
            <VAlert v-if="successMsg" type="success" variant="tonal" class="mb-4" closable @click:close="successMsg = null">
              {{ successMsg }}
            </VAlert>
            <VAlert v-if="errorMsg" type="error" variant="tonal" class="mb-4" closable @click:close="errorMsg = null">
              {{ errorMsg }}
            </VAlert>

            <VRow>
              <VCol cols="12">
                <VTextField
                  v-model="form.current_password"
                  label="Current Password *"
                  :type="showCurrent ? 'text' : 'password'"
                  variant="outlined"
                  density="comfortable"
                  :append-inner-icon="showCurrent ? 'ri-eye-off-line' : 'ri-eye-line'"
                  @click:append-inner="showCurrent = !showCurrent"
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model="form.password"
                  label="New Password *"
                  :type="showNew ? 'text' : 'password'"
                  variant="outlined"
                  density="comfortable"
                  :append-inner-icon="showNew ? 'ri-eye-off-line' : 'ri-eye-line'"
                  @click:append-inner="showNew = !showNew"
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model="form.password_confirmation"
                  label="Confirm New Password *"
                  :type="showConfirm ? 'text' : 'password'"
                  variant="outlined"
                  density="comfortable"
                  :append-inner-icon="showConfirm ? 'ri-eye-off-line' : 'ri-eye-line'"
                  @click:append-inner="showConfirm = !showConfirm"
                />
              </VCol>
            </VRow>

            <VAlert type="info" variant="tonal" class="mt-2" density="compact">
              Password must be at least 8 characters. Changing your password will log out all other devices.
            </VAlert>
          </VCardText>
          <VDivider />
          <VCardActions class="px-6 py-4">
            <VSpacer />
            <VBtn
              color="primary"
              :loading="isSubmitting"
              :disabled="isSubmitting || !form.current_password || !form.password"
              @click="handleChangePassword"
            >
              Change Password
            </VBtn>
          </VCardActions>
        </VCard>

      </VCol>
    </VRow>
  </div>
</template>