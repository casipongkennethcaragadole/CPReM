import { ref } from 'vue'

type SnackType = 'success' | 'error' | 'warning' | 'info'

const visible  = ref(false)
const message  = ref('')
const type     = ref<SnackType>('success')
const timeout  = ref(3500)

export function useSnackbar() {
  function notify(msg: string, snackType: SnackType = 'success', duration = 3500) {
    message.value = msg
    type.value    = snackType
    timeout.value = duration
    visible.value = true
  }

  return { visible, message, type, timeout, notify }
}
