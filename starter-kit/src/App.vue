<script setup lang="ts">
import { useTheme } from 'vuetify'
import ScrollToTop from '@core/components/ScrollToTop.vue'
import initCore from '@core/initCore'
import { initConfigStore, useConfigStore } from '@core/stores/config'
import { hexToRgb } from '@core/utils/colorConverter'
import { useSnackbar } from '@/composables/useSnackbar'

const { global } = useTheme()

// ℹ️ Sync current theme with initial loader theme
initCore()
initConfigStore()

const configStore = useConfigStore()
const { visible, message, type, timeout } = useSnackbar()

const snackbarColor: Record<string, string> = {
  success: 'success',
  error:   'error',
  warning: 'warning',
  info:    'info',
}

const snackbarIcon: Record<string, string> = {
  success: 'ri-checkbox-circle-line',
  error:   'ri-close-circle-line',
  warning: 'ri-alert-line',
  info:    'ri-information-line',
}
</script>

<template>
  <VLocaleProvider :rtl="configStore.isAppRTL">
    <VApp :style="`--v-global-theme-primary: ${hexToRgb(global.current.value.colors.primary)}`">
      <RouterView />

      <ScrollToTop />

      <!-- Global Snackbar -->
      <VSnackbar
        v-model="visible"
        :timeout="timeout"
        :color="snackbarColor[type]"
        location="bottom right"
        rounded="lg"
        elevation="4"
        min-width="300"
      >
        <div class="d-flex align-center gap-3">
          <VIcon :icon="snackbarIcon[type]" size="20" />
          <span class="text-body-2 font-weight-medium">{{ message }}</span>
        </div>
        <template #actions>
          <VBtn icon variant="text" size="small" @click="visible = false">
            <VIcon icon="ri-close-line" size="18" />
          </VBtn>
        </template>
      </VSnackbar>
    </VApp>
  </VLocaleProvider>
</template>
