<template>
  <button type="button" class="share-trigger" :aria-label="label" @click="open = true">
    <UIcon name="i-ri-share-line" size="16" />
    {{ label }}
  </button>

  <Teleport to="body">
    <Transition name="share-modal">
      <div v-if="open" class="share-overlay" @click.self="open = false">
        <section class="share-modal" role="dialog" aria-modal="true" :aria-label="title">
          <header class="share-head">
            <div>
              <p>Share menu</p>
              <h2>分享这张菜单</h2>
            </div>
            <button type="button" aria-label="关闭分享" @click="open = false">
              <UIcon name="i-ri-close-line" size="20" />
            </button>
          </header>

          <div class="share-card">
            <span class="share-brand">食上最强 · 校园菜单</span>
            <h3>{{ title }}</h3>
            <p v-if="subtitle">{{ subtitle }}</p>
            <ol>
              <li v-for="(item, index) in items" :key="`${item.name}-${index}`">
                <span>{{ String(index + 1).padStart(2, '0') }}</span>
                <strong>{{ item.name }}</strong>
                <em v-if="item.meta">{{ item.meta }}</em>
              </li>
            </ol>
            <footer>
              <span>{{ footer || '把每一餐都变成好心情' }}</span>
              <span>{{ dateText }}</span>
            </footer>
          </div>

          <div class="share-actions">
            <button type="button" @click="copyText">
              <UIcon :name="copyState === 'done' ? 'i-ri-check-line' : 'i-ri-file-copy-line'" size="15" />
              {{ copyState === 'done' ? '已复制' : '复制菜单' }}
            </button>
            <button type="button" @click="copyLink">
              <UIcon name="i-ri-link" size="15" />
              复制链接
            </button>
            <button v-if="canNativeShare" type="button" class="share-primary" @click="nativeShare">
              <UIcon name="i-ri-share-forward-line" size="15" />
              系统分享
            </button>
          </div>
          <p v-if="message" class="share-message">{{ message }}</p>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
interface ShareItem {
  name: string
  meta?: string
}

const props = withDefaults(defineProps<{
  title: string
  subtitle?: string
  items: ShareItem[]
  footer?: string
  label?: string
}>(), {
  subtitle: '',
  footer: '',
  label: '分享菜单',
})

const open = ref(false)
const currentUrl = ref('')
const copyState = ref<'idle' | 'done'>('idle')
const message = ref('')
const canNativeShare = ref(false)
let resetTimer: ReturnType<typeof setTimeout> | undefined

const dateText = new Intl.DateTimeFormat('zh-CN', {
  month: 'long',
  day: 'numeric',
}).format(new Date())

const menuText = computed(() => [
  `食上最强 · ${props.title}`,
  props.subtitle,
  '',
  ...props.items.map((item, index) => `${index + 1}. ${item.name}${item.meta ? ` · ${item.meta}` : ''}`),
  '',
  props.footer || '把每一餐都变成好心情',
  currentUrl.value,
].filter(Boolean).join('\n'))

function fallbackCopy(text: string): boolean {
  const textarea = document.createElement('textarea')
  textarea.value = text
  textarea.style.position = 'fixed'
  textarea.style.opacity = '0'
  document.body.appendChild(textarea)
  textarea.select()
  const copied = document.execCommand('copy')
  textarea.remove()
  return copied
}

async function writeClipboard(text: string): Promise<boolean> {
  try {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(text)
      return true
    }
  } catch {
    // 继续尝试兼容方案
  }

  return fallbackCopy(text)
}

function showMessage(text: string) {
  message.value = text
  if (resetTimer) clearTimeout(resetTimer)
  resetTimer = setTimeout(() => {
    message.value = ''
    copyState.value = 'idle'
  }, 2200)
}

async function copyText() {
  if (await writeClipboard(menuText.value)) {
    copyState.value = 'done'
    showMessage('菜单文字已复制。')
  } else {
    showMessage('复制失败，请手动选择文字。')
  }
}

async function copyLink() {
  if (await writeClipboard(currentUrl.value)) {
    showMessage('页面链接已复制。')
  } else {
    showMessage('复制失败，请手动复制地址栏链接。')
  }
}

async function nativeShare() {
  try {
    await navigator.share({
      title: props.title,
      text: menuText.value,
      url: currentUrl.value,
    })
  } catch {
    showMessage('已取消系统分享。')
  }
}

watch(open, (value: boolean) => {
  if (typeof document === 'undefined') return
  document.body.style.overflow = value ? 'hidden' : ''
})

onMounted(() => {
  currentUrl.value = window.location.href
  canNativeShare.value = typeof navigator.share === 'function'
})

onBeforeUnmount(() => {
  if (resetTimer) clearTimeout(resetTimer)
  if (typeof document !== 'undefined') document.body.style.overflow = ''
})
</script>

<style scoped>
.share-trigger {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 34px;
  padding: 0 12px;
  border: 1px solid var(--line-strong);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
}

.share-trigger:hover {
  border-color: var(--accent);
  background: var(--surface);
  color: var(--accent);
}

.share-overlay {
  position: fixed;
  inset: 0;
  z-index: 90;
  display: grid;
  place-items: center;
  padding: 20px;
  background: rgba(7, 8, 6, 0.82);
  backdrop-filter: blur(14px);
}

.share-modal {
  width: min(520px, 100%);
  max-height: calc(100vh - 40px);
  overflow-y: auto;
  padding: 24px;
  border: 1px solid var(--line-strong);
  border-radius: 24px;
  background: var(--bg-elevated);
  color: var(--text);
  box-shadow: 0 30px 80px rgba(0, 0, 0, 0.45);
}

.share-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  margin-bottom: 18px;
}

.share-head p {
  margin: 0 0 4px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.1em;
}

.share-head h2 {
  margin: 0;
  font-size: 21px;
}

.share-head > button {
  display: grid;
  width: 32px;
  height: 32px;
  padding: 0;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 50%;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
}

.share-card {
  padding: 20px;
  border: 1px solid color-mix(in srgb, var(--gold) 30%, var(--line));
  border-radius: 18px;
  background:
    radial-gradient(300px 180px at 100% 0%, var(--gold-soft), transparent 72%),
    var(--surface);
}

.share-brand {
  color: var(--gold);
  font-size: 12px;
  letter-spacing: 0.12em;
}

.share-card h3 {
  margin: 10px 0 0;
  font-size: 25px;
  letter-spacing: -0.035em;
}

.share-card > p {
  margin: 6px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.share-card ol {
  display: grid;
  gap: 7px;
  margin: 18px 0 0;
  padding: 16px 0 0;
  border-top: 1px solid var(--line);
  list-style: none;
}

.share-card li {
  display: grid;
  grid-template-columns: 22px minmax(0, 1fr) auto;
  gap: 7px;
  align-items: baseline;
}

.share-card li span {
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
}

.share-card li strong {
  font-size: 12px;
}

.share-card li em {
  color: var(--faint);
  font-size: 12px;
  font-style: normal;
}

.share-card footer {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin-top: 18px;
  padding-top: 13px;
  border-top: 1px solid var(--line);
  color: var(--faint);
  font-size: 12px;
}

.share-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 16px;
}

.share-actions button {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 33px;
  padding: 0 11px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.share-actions button:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.share-actions .share-primary {
  margin-left: auto;
  border-color: var(--accent);
  background: var(--accent);
  color: var(--on-accent);
}

.share-message {
  margin: 10px 0 0;
  color: var(--accent);
  font-size: 12px;
}

.share-modal-enter-active,
.share-modal-leave-active {
  transition: opacity 0.2s ease;
}

.share-modal-enter-from,
.share-modal-leave-to {
  opacity: 0;
}

.share-modal-enter-active .share-modal,
.share-modal-leave-active .share-modal {
  transition: transform 0.22s ease;
}

.share-modal-enter-from .share-modal,
.share-modal-leave-to .share-modal {
  transform: translateY(8px) scale(0.985);
}

@media (max-width: 560px) {
  .share-overlay {
    padding: 10px;
  }

  .share-modal {
    padding: 18px;
  }

  .share-card footer {
    flex-direction: column;
    gap: 4px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .share-trigger,
  .share-modal-enter-active,
  .share-modal-leave-active {
    transition: none;
  }
}
</style>
