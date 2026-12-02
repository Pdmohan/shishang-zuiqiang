export type AuthModalMode = 'login' | 'register'

export function useAuthModal() {
  const isOpen = useState('auth-modal-open', () => false)
  const mode = useState<AuthModalMode>('auth-modal-mode', () => 'login')

  function openAuthModal(nextMode: AuthModalMode = 'login') {
    mode.value = nextMode
    isOpen.value = true
  }

  function closeAuthModal() {
    isOpen.value = false
  }

  return {
    isOpen,
    mode,
    openAuthModal,
    closeAuthModal,
  }
}
