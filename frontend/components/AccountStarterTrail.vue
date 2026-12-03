<template>
  <section class="starter-trail reveal">
    <div class="trail-copy">
      <p class="panel-kicker">From guest to regular</p>
      <h2>从登录，到第一顿好饭</h2>
      <p>账号不只是记住密码，还会慢慢记住你的口味、收藏和做饭节奏。</p>
      <button type="button" class="trail-button" @click="openAuthModal('register')">
        <UIcon name="i-ri-user-add-line" size="16" />
        创建我的账号
      </button>
    </div>

    <ol class="trail-steps">
      <li v-for="(step, index) in steps" :key="step.title">
        <span class="step-no">{{ String(index + 1).padStart(2, '0') }}</span>
        <span class="step-icon">
          <UIcon :name="step.icon" size="18" />
        </span>
        <div>
          <h3>{{ step.title }}</h3>
          <p>{{ step.description }}</p>
        </div>
        <span class="step-status">{{ step.status }}</span>
      </li>
    </ol>
  </section>
</template>

<script setup lang="ts">
const { openAuthModal } = useAuthModal()

const steps = [
  {
    title: '登录或注册',
    description: '在当前页面打开弹窗完成，不会打断正在浏览的菜谱。',
    icon: 'i-ri-login-box-line',
    status: '第一步',
  },
  {
    title: '设置头像和口味',
    description: '挑一个喜欢的表情、写一句签名，再告诉账号你的常用节奏。',
    icon: 'i-ri-user-smile-line',
    status: '变得像你',
  },
  {
    title: '收藏第一道菜',
    description: '收藏会保留在浏览器中，账号页也会同步生成你的厨房画像。',
    icon: 'i-ri-heart-3-line',
    status: '开始记录',
  },
]
</script>

<style scoped>
.starter-trail {
  display: grid;
  grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
  gap: 34px;
  align-items: center;
  margin-top: 24px;
  padding: 28px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(380px 220px at 0% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.trail-copy h2 {
  margin: 0;
  font-size: clamp(26px, 3vw, 34px);
  letter-spacing: -0.04em;
}

.trail-copy p:not(.panel-kicker) {
  max-width: 430px;
  margin: 10px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.7;
}

.trail-button {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 36px;
  margin-top: 18px;
  padding: 0 14px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: filter 0.2s ease, transform 0.2s ease;
}

.trail-button:hover {
  filter: brightness(1.08);
  transform: translateY(-1px);
}

.trail-steps {
  display: grid;
  gap: 7px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.trail-steps li {
  display: grid;
  grid-template-columns: 24px 34px minmax(0, 1fr) auto;
  gap: 10px;
  align-items: center;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--surface);
  transition: border-color 0.2s ease, background 0.2s ease, transform 0.2s ease;
}

.trail-steps li:hover {
  border-color: color-mix(in srgb, var(--gold) 45%, var(--line));
  background: var(--surface-hover);
  transform: translateX(3px);
}

.step-no {
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 15px;
  font-style: italic;
}

.step-icon {
  display: grid;
  width: 34px;
  height: 34px;
  place-items: center;
  border-radius: 10px;
  background: var(--gold-soft);
  color: var(--gold);
}

.trail-steps h3 {
  margin: 0;
  font-size: 12px;
}

.trail-steps p {
  margin: 3px 0 0;
  color: var(--faint);
  font-size: 12px;
  line-height: 1.55;
}

.step-status {
  color: var(--faint);
  font-size: 12px;
  white-space: nowrap;
}

@media (max-width: 820px) {
  .starter-trail {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .starter-trail {
    padding: 20px;
  }

  .trail-steps li {
    grid-template-columns: 22px 32px minmax(0, 1fr);
  }

  .step-status {
    display: none;
  }
}

@media (prefers-reduced-motion: reduce) {
  .trail-button,
  .trail-steps li {
    transition: none;
  }
}
</style>
