import { ref } from 'vue'

export function useConfirm() {
  const showConfirm = ref(false)
  const confirmMessage = ref('')
  const confirmTitle = ref('Confirm Action')
  const confirmText = ref('Confirm')
  const cancelText = ref('Cancel')
  
  let resolvePromise: (value: boolean) => void

  const show = (message: string, title?: string, options?: {
    confirmText?: string
    cancelText?: string
  }) => {
    confirmMessage.value = message
    confirmTitle.value = title || 'Confirm Action'
    confirmText.value = options?.confirmText || 'Confirm'
    cancelText.value = options?.cancelText || 'Cancel'
    showConfirm.value = true
    
    return new Promise<boolean>((resolve) => {
      resolvePromise = resolve
    })
  }

  const handleConfirm = () => {
    showConfirm.value = false
    resolvePromise?.(true)
  }

  const handleCancel = () => {
    showConfirm.value = false
    resolvePromise?.(false)
  }

  return {
    showConfirm,
    confirmMessage,
    confirmTitle,
    confirmText,
    cancelText,
    show,
    handleConfirm,
    handleCancel
  }
}
