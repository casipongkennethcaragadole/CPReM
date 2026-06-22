<script setup lang="ts">
import { VNodeRenderer } from '@layouts/components/VNodeRenderer'
import { themeConfig } from '@themeConfig'
import axios from 'axios'

definePage({
  meta: {
    layout: 'blank',
    public: true,
  },
})

const accessToken = useCookie('accessToken')
const userData    = useCookie('userData')
const router      = useRouter()

const form = ref({
  email:    '',
  password: '',
  remember: false,
})

const isPasswordVisible = ref(false)
const isLoading         = ref(false)
const errorMessage      = ref<string | null>(null)

async function handleLogin() {
  errorMessage.value = null
  isLoading.value    = true
  try {
    const { data } = await axios.post(
      `${import.meta.env.VITE_API_BASE_URL}/auth/login`,
      { email: form.value.email, password: form.value.password, device_name: 'web' },
    )
    accessToken.value = data.token
    userData.value    = data.user
    router.push('/')
  }
  catch (err: any) {
    const errors = err?.response?.data?.errors
    if (errors?.email)
      errorMessage.value = errors.email[0]
    else
      errorMessage.value = err?.response?.data?.message ?? 'Login failed. Please try again.'
  }
  finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="auth-wrapper d-flex align-center justify-center" style="min-block-size: 100dvh;">
    <VCard
      flat
      :max-width="460"
      class="pa-6 w-100"
      style="border-radius: 12px;"
    >
      <VCardText>
        <!-- Logo & App name -->
        <div class="d-flex align-center gap-x-3 mb-6">
          <VNodeRenderer :nodes="themeConfig.app.logo" />
          <h1 class="auth-title">
            {{ themeConfig.app.title }}
          </h1>
        </div>

        <!-- Heading -->
        <h4 class="text-h4 mb-1">
          Welcome to CPReM! 👋🏻
        </h4>
        <p class="text-body-1 text-medium-emphasis mb-6">
          Computerized Preventive Maintenance System
        </p>

        <!-- Error alert -->
        <VAlert
          v-if="errorMessage"
          type="error"
          variant="tonal"
          class="mb-5"
          closable
          @click:close="errorMessage = null"
        >
          {{ errorMessage }}
        </VAlert>

        <!-- Form -->
        <VForm @submit.prevent="handleLogin">
          <VRow>
            <!-- Email -->
            <VCol cols="12">
              <VTextField
                v-model="form.email"
                autofocus
                label="Email"
                type="email"
                placeholder="admin@cprem.gov"
                variant="outlined"
                :disabled="isLoading"
              />
            </VCol>

            <!-- Password -->
            <VCol cols="12">
              <VTextField
                v-model="form.password"
                label="Password"
                placeholder="············"
                variant="outlined"
                :type="isPasswordVisible ? 'text' : 'password'"
                :append-inner-icon="isPasswordVisible ? 'ri-eye-off-line' : 'ri-eye-line'"
                :disabled="isLoading"
                @click:append-inner="isPasswordVisible = !isPasswordVisible"
              />
            </VCol>

            <!-- Remember me -->
            <VCol cols="12" class="py-0">
              <VCheckbox
                v-model="form.remember"
                label="Remember me"
              />
            </VCol>

            <!-- Submit -->
            <VCol cols="12">
              <VBtn
                block
                size="large"
                type="submit"
                :loading="isLoading"
                :disabled="isLoading"
              >
                Sign In
              </VBtn>
            </VCol>
          </VRow>
        </VForm>
      </VCardText>
    </VCard>
  </div>
</template>

<style lang="scss">
@use "@core/scss/template/pages/page-auth";
</style>