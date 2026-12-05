<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell explore-main">
      <PageHero
        eyebrow="Explore"
        title="探索校园餐桌"
        lead="从冰箱里的现有食材，到下一周饭单、食堂窗口和拼饭邀请，把「今天吃什么」变成一条完整的校园生活动线。"
        icon="i-ri-compass-3-line"
        :stats="[
          { value: features.length, label: '种玩法' },
          { value: 3, label: '个食堂' },
          { value: 7, label: '天饭单' },
        ]"
      />

      <section class="feature-grid reveal">
        <NuxtLink
          v-for="feature in features"
          :key="feature.to"
          :to="feature.to"
          class="feature-card"
          :class="`feature-${feature.tone}`"
        >
          <span class="feature-icon">
            <UIcon :name="feature.icon" size="22" />
          </span>
          <span class="feature-kicker">{{ feature.kicker }}</span>
          <h2>{{ feature.title }}</h2>
          <p>{{ feature.description }}</p>
          <span class="feature-link">
            {{ feature.cta }}
            <UIcon name="i-ri-arrow-right-line" size="15" />
          </span>
        </NuxtLink>
      </section>

      <div id="rankings" class="ranking-wrap reveal">
        <WeeklyRankings />
      </div>

      <section class="explore-note reveal">
        <div>
          <p class="panel-kicker">One table, one campus</p>
          <h2>一顿饭，可以从很多地方开始</h2>
          <p>有食材就从冰箱开始，有时间就排一张饭单，有想见的人就发一条拼饭邀请。</p>
        </div>
        <div class="note-route" aria-hidden="true">
          <span>冰箱</span>
          <i />
          <span>菜谱</span>
          <i />
          <span>饭单</span>
          <i />
          <span>拼饭</span>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
const features = [
  {
    to: '/health',
    icon: 'i-ri-heart-pulse-line',
    tone: 'mint',
    kicker: 'Balanced for you',
    title: '健康饮食',
    description: '结合身体档案、饮食目标和最近做饭记录，生成更平衡的一周饭单。',
    cta: '查看健康规划',
  },
  {
    to: '/fridge',
    icon: 'i-ri-fridge-line',
    tone: 'blue',
    kicker: 'Cook what you have',
    title: '冰箱模式',
    description: '勾选手头食材，看看现在就能做什么，还差哪几样。',
    cta: '打开冰箱',
  },
  {
    to: '/planner',
    icon: 'i-ri-calendar-2-line',
    tone: 'amber',
    kicker: 'Seven day plan',
    title: '一周饭单',
    description: '把午饭和晚饭排进七天，自动汇总购物清单。',
    cta: '开始排饭',
  },
  {
    to: '/canteens',
    icon: 'i-ri-store-3-line',
    tone: 'teal',
    kicker: 'Campus windows',
    title: '食堂窗口',
    description: '看营业时间、人均预算、排队情况和招牌菜。',
    cta: '去逛食堂',
  },
  {
    to: '/meetups',
    icon: 'i-ri-group-line',
    tone: 'red',
    kicker: 'Better together',
    title: '拼饭广场',
    description: '发起或加入一顿饭，和同校同学一起探索新窗口。',
    cta: '找人吃饭',
  },
  {
    to: '/submit',
    icon: 'i-ri-quill-pen-line',
    tone: 'magenta',
    kicker: 'Your recipe',
    title: '投稿菜谱',
    description: '把家里的拿手菜写进校园菜谱库，等待后台审核。',
    cta: '投一道菜',
  },
  {
    to: '/account',
    icon: 'i-ri-fire-line',
    tone: 'violet',
    kicker: 'Cooking log',
    title: '做饭记录',
    description: '完成做饭模式后自动记录，看看自己最近开了几次火。',
    cta: '查看记录',
  },
]

useHead({ title: '探索 · 食上最强' })
</script>

<style scoped>
.explore-main {
  padding-top: 0;
  padding-bottom: 120px;
}

.feature-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}

.feature-card {
  --feature-tone: var(--feature-tone-dark, var(--accent));
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 220px;
  overflow: hidden;
  padding: 22px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background:
    radial-gradient(240px 160px at 100% 0%, color-mix(in srgb, var(--feature-tone) 12%, transparent), transparent 72%),
    var(--surface-soft);
  color: var(--text);
  text-decoration: none;
  transition: transform 0.25s ease, border-color 0.25s ease, background 0.25s ease;
}

.feature-card::after {
  content: "";
  position: absolute;
  right: -40px;
  bottom: -70px;
  width: 160px;
  height: 160px;
  border: 1px solid color-mix(in srgb, var(--feature-tone) 20%, transparent);
  border-radius: 50%;
}

.feature-card:hover {
  border-color: color-mix(in srgb, var(--feature-tone) 50%, var(--line));
  background:
    radial-gradient(260px 180px at 100% 0%, color-mix(in srgb, var(--feature-tone) 18%, transparent), transparent 72%),
    var(--surface-hover);
  transform: translateY(-4px);
}

.feature-mint { --feature-tone-dark: #9fdcae; --feature-tone-light: #347a52; }
.feature-teal { --feature-tone-dark: #7fd8cb; --feature-tone-light: #176e62; }
.feature-blue { --feature-tone-dark: #93b1f0; --feature-tone-light: #3a5a9e; }
.feature-amber { --feature-tone-dark: #e8c66e; --feature-tone-light: #86611c; }
.feature-red { --feature-tone-dark: #ef8f8f; --feature-tone-light: #a13f3f; }
.feature-magenta { --feature-tone-dark: #eb8fd6; --feature-tone-light: #9b357f; }
.feature-violet { --feature-tone-dark: #b49cf0; --feature-tone-light: #6546a4; }

html[data-theme="light"] .feature-card {
  --feature-tone: var(--feature-tone-light, var(--accent));
}

.feature-icon {
  display: grid;
  width: 42px;
  height: 42px;
  place-items: center;
  border-radius: 13px;
  background: color-mix(in srgb, var(--feature-tone) 12%, transparent);
  color: var(--feature-tone);
}

.feature-kicker {
  margin-top: 20px;
  color: var(--feature-tone);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.feature-card h2 {
  margin: 5px 0 0;
  font-size: 23px;
  letter-spacing: -0.03em;
}

.feature-card p {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.feature-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin-top: auto;
  padding-top: 18px;
  color: var(--feature-tone);
  font-size: 12px;
  font-weight: 600;
}

.ranking-wrap {
  margin-top: 24px;
}

.explore-note {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 38px;
  margin-top: 24px;
  padding: 28px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(420px 220px at 0% 0%, var(--gold-soft), transparent 72%),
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

.explore-note h2 {
  margin: 0;
  font-size: 28px;
  letter-spacing: -0.035em;
}

.explore-note p:not(.panel-kicker) {
  max-width: 520px;
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.7;
}

.note-route {
  display: flex;
  align-items: center;
  gap: 8px;
}

.note-route span {
  padding: 7px 10px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface);
  color: var(--muted);
  font-size: 12px;
}

.note-route i {
  width: 18px;
  height: 1px;
  background: var(--line-strong);
}

@media (max-width: 900px) {
  .feature-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .explore-note {
    align-items: flex-start;
    flex-direction: column;
  }
}

@media (max-width: 600px) {
  .feature-grid {
    grid-template-columns: 1fr;
  }

  .feature-card {
    min-height: 190px;
  }

  .explore-note {
    padding: 20px;
  }

  .note-route {
    flex-wrap: wrap;
  }
}

@media (prefers-reduced-motion: reduce) {
  .feature-card {
    transition: none;
  }
}
</style>
