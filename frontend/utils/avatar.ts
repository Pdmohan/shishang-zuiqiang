export const avatarEmojiOptions = ['食', '🍜', '🍚', '🥟', '🍰', '🍵', '🐱', '🌿', '✨']

export const avatarColorOptions = [
  { id: 'sage', label: '鼠尾草', value: '#70883f' },
  { id: 'amber', label: '琥珀', value: '#bf873c' },
  { id: 'rose', label: '玫瑰', value: '#b56872' },
  { id: 'sky', label: '雾蓝', value: '#5c86a4' },
  { id: 'violet', label: '紫藤', value: '#8873b5' },
  { id: 'clay', label: '陶土', value: '#a5684e' },
]

export function avatarColorValue(id: string | undefined | null): string {
  return avatarColorOptions.find(option => option.id === id)?.value ?? avatarColorOptions[0]!.value
}
