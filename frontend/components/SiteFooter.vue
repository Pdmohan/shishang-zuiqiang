<template>
  <footer class="site-footer">
    <div class="site-shell footer-main">
      <div class="footer-brand">
        <button type="button" class="footer-brand-link" @click="scrollToTop">
          <span class="footer-brand-mark">食</span>
          <span>食上最强</span>
        </button>
        <p>把校园每一餐都变成好心情。从今天吃什么，到和谁一起吃。</p>
        <span class="api-status" :class="`api-${apiState}`">
          <i />
          {{ apiMessage }}
        </span>
      </div>

      <nav class="footer-nav" aria-label="页脚导航">
        <div v-for="group in groups" :key="group.title" class="footer-group">
          <h3>{{ group.title }}</h3>
          <template v-for="link in group.links" :key="link.label">
            <NuxtLink v-if="link.to" :to="link.to">{{ link.label }}</NuxtLink>
            <a
              v-else-if="link.href"
              :href="link.href"
              target="_blank"
              rel="noreferrer"
            >
              {{ link.label }}
              <UIcon name="i-ri-arrow-right-up-line" size="13" />
            </a>
          </template>
        </div>
      </nav>

      <div class="footer-actions">
        <button type="button" class="footer-top" @click="scrollToTop">
          <span>回到顶部</span>
          <span class="top-circle">
            <UIcon name="i-ri-arrow-up-line" size="18" />
          </span>
        </button>
        <p>校园美食 · 每日灵感</p>
      </div>
    </div>

    <div class="site-shell footer-bottom">
      <span>© 2026 食上最强</span>
      <span>学校软件设计大赛参赛项目</span>
      <span>用一顿饭，认真生活。</span>
    </div>

    <div class="footer-banner" aria-hidden="true">
      <div class="banner-word">食上最强</div>
      <span class="banner-spark">✦</span>
    </div>
  </footer>
</template>

<script setup lang="ts">
interface FooterLink {
  label: string
  to?: string
  href?: string
}

const props = defineProps<{
  apiState: 'checking' | 'online' | 'offline'
}>()

const apiMessage = computed(() => {
  if (props.apiState === 'online') return '后端 API 已连接'
  if (props.apiState === 'offline') return '后端暂未连接'
  return '正在检查后端…'
})

const groups: Array<{ title: string, links: FooterLink[] }> = [
  {
    title: '发现',
    links: [
      { label: '今天吃什么', href: '#推荐' },
      { label: '一日三餐', href: '#场景' },
      { label: '口味坐标', href: '#口味' },
      { label: '食材雷达', href: '#食材雷达' },
    ],
  },
  {
    title: '账号与收藏',
    links: [
      { label: '我的账号', to: '/account' },
      { label: '我的收藏', to: '/favorites' },
      { label: '菜谱库', to: '/recipes' },
    ],
  },
  {
    title: '项目',
    links: [
      { label: 'GitHub 仓库', href: 'https://github.com/Pdmohan/shishang-zuiqiang' },
      { label: '问题反馈', href: 'https://github.com/Pdmohan/shishang-zuiqiang/issues' },
    ],
  },
]

function scrollToTop() {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' })
}
</script>

<style scoped>
.site-footer {
  --banner-bg: #c9ef64;
  --banner-ink: #0b0c0a;
  position: relative;
  overflow: hidden;
  border-top: 1px solid var(--line);
  background: var(--footer-bg);
  transition: background-color 0.25s ease;
}

.footer-main {
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(0, 1.45fr) auto;
  gap: 64px;
  padding-top: 56px;
  padding-bottom: 42px;
}

.footer-brand-link {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 18px;
  font-weight: 700;
  letter-spacing: 0.04em;
  cursor: pointer;
}

.footer-brand-mark {
  display: grid;
  width: 40px;
  height: 40px;
  place-items: center;
  border-radius: 11px;
  background: var(--accent);
  color: var(--on-accent);
}

.footer-brand p {
  max-width: 300px;
  margin: 22px 0 20px;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.8;
}

.api-status {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  color: var(--faint);
  font-size: 12px;
}

.api-status i {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--faint);
}

.api-online i {
  background: var(--accent);
  box-shadow: 0 0 0 4px color-mix(in srgb, var(--accent) 15%, transparent);
}

.api-offline i {
  background: #e8a85f;
}

.footer-nav {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 28px;
}

.footer-group h3 {
  margin: 0 0 16px;
  color: var(--faint);
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.14em;
}

.footer-group a {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  margin-bottom: 11px;
  color: var(--muted);
  font-size: 13px;
  text-decoration: none;
  transition: color 0.2s ease, transform 0.2s ease;
}

.footer-group a:hover {
  color: var(--accent);
  transform: translateX(2px);
}

.footer-actions {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  justify-content: space-between;
  gap: 32px;
}

.footer-top {
  display: inline-flex;
  align-items: center;
  gap: 11px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
}

.top-circle {
  display: grid;
  width: 42px;
  height: 42px;
  place-items: center;
  border: 1px solid var(--line-strong);
  border-radius: 50%;
  color: var(--accent);
  transition: transform 0.25s ease, border-color 0.25s ease, background 0.25s ease;
}

.footer-top:hover .top-circle {
  border-color: var(--accent);
  background: var(--surface);
  transform: translateY(-3px);
}

.footer-actions p {
  margin: 0;
  color: var(--faint);
  font-size: 11px;
  letter-spacing: 0.08em;
}

.footer-bottom {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 10px 24px;
  padding-bottom: 28px;
  color: var(--faint);
  font-size: 11px;
}

.footer-banner {
  position: relative;
  overflow: hidden;
  min-height: 160px;
  background:
    linear-gradient(115deg, rgba(255, 255, 255, 0.16), transparent 45%),
    var(--banner-bg);
  color: var(--banner-ink);
}

.footer-banner::before {
  content: "";
  position: absolute;
  inset: 0;
  opacity: 0.18;
  background-image: radial-gradient(rgba(11, 12, 10, 0.45) 0.7px, transparent 0.7px);
  background-size: 7px 7px;
  pointer-events: none;
}

.banner-word {
  position: relative;
  padding: 18px 24px;
  font-size: clamp(64px, 19vw, 300px);
  font-weight: 800;
  line-height: 1.1;
  letter-spacing: -0.065em;
  text-align: center;
  white-space: nowrap;
  animation: banner-float 8s ease-in-out infinite;
  will-change: transform;
}

.banner-spark {
  position: absolute;
  top: 22%;
  right: 4%;
  color: var(--banner-ink);
  font-size: clamp(28px, 4vw, 62px);
  line-height: 1;
  opacity: 0.82;
  transform: rotate(45deg);
}

@keyframes banner-float {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-6px); }
}

@media (max-width: 960px) {
  .footer-main {
    grid-template-columns: 1fr 1fr;
    gap: 40px;
  }

  .footer-actions {
    grid-column: 1 / -1;
    flex-direction: row;
    align-items: center;
  }
}

@media (max-width: 700px) {
  .footer-main {
    grid-template-columns: 1fr;
    padding-top: 40px;
  }

  .footer-nav {
    grid-template-columns: 1fr 1fr;
  }

  .footer-actions {
    grid-column: auto;
  }

  .footer-bottom {
    flex-direction: column;
  }

  .footer-banner {
    min-height: 112px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .banner-word {
    animation: none;
  }
}
</style>
