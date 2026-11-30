<script setup lang="ts">
interface ApiHealth {
  status: string
  service: string
  timestamp: string
}

const config = useRuntimeConfig()
const apiState = ref<'checking' | 'online' | 'offline'>('checking')
const apiMessage = computed(() => {
  if (apiState.value === 'online') return '后端 API 已连接'
  if (apiState.value === 'offline') return '后端暂未连接'
  return '正在检查后端…'
})

const featuredFoods = [
  { name: '招牌红烧牛肉面', place: '一食堂 · 面档', price: '¥16', tag: '人气午餐', emoji: '🍜', tone: 'peach' },
  { name: '香煎鸡腿饭', place: '二食堂 · 轻食铺', price: '¥18', tag: '高蛋白', emoji: '🍱', tone: 'green' },
  { name: '手作杨枝甘露', place: '南门 · 糖水研究所', price: '¥12', tag: '饭后甜品', emoji: '🥭', tone: 'yellow' },
]

onMounted(async () => {
  try {
    const result = await $fetch<ApiHealth>(`${config.public.apiBase}/api/health.php`)
    apiState.value = result.status === 'ok' ? 'online' : 'offline'
  } catch {
    apiState.value = 'offline'
  }
})
</script>

<template>
  <main class="page-shell">
    <header class="topbar">
      <a class="brand" href="#top" aria-label="食上最强首页">
        <span class="brand-mark">食</span>
        <span>食上最强</span>
      </a>
      <nav class="main-nav" aria-label="主导航">
        <a class="active" href="#推荐">发现美食</a>
        <a href="#附近">附近食堂</a>
        <a href="#拼饭">一起拼饭</a>
      </nav>
      <UButton color="neutral" variant="outline" class="login-button">登录 / 注册</UButton>
    </header>

    <section id="top" class="hero">
      <div class="hero-copy">
        <p class="eyebrow"><span class="eyebrow-dot" /> 校园美食 · 每日灵感</p>
        <h1>今天这顿，<br><span>吃点好的。</span></h1>
        <p class="hero-description">从熟悉的食堂窗口，到校门口的新发现。<br>让每一餐都有一点期待。</p>
        <div class="hero-actions">
          <UButton color="primary" size="lg" trailing-icon="i-lucide-arrow-right" href="#推荐">开始探索</UButton>
          <a class="text-link" href="#拼饭">找人一起吃 <span aria-hidden="true">↗</span></a>
        </div>
      </div>
      <div class="hero-art" aria-label="今日美食推荐插画">
        <div class="art-orbit orbit-one" />
        <div class="art-orbit orbit-two" />
        <div class="food-bowl">🍜</div>
        <div class="art-note note-top"><span>今日推荐</span><strong>热乎乎的幸福</strong></div>
        <div class="art-note note-bottom"><span class="note-star">✳</span><span>好好吃饭，<br>也好好生活。</span></div>
        <span class="sparkle sparkle-one">✳</span>
        <span class="sparkle sparkle-two">✦</span>
      </div>
    </section>

    <section id="推荐" class="recommendations">
      <div id="附近" class="section-heading">
        <div>
          <p class="section-kicker">MADE FOR YOUR CAMPUS</p>
          <h2>今天吃什么 <span>✳</span></h2>
        </div>
        <a class="view-all" href="#附近">看看附近 <span aria-hidden="true">→</span></a>
      </div>
      <div class="food-grid">
        <article v-for="(food, index) in featuredFoods" :key="food.name" class="food-card" :class="`food-card-${food.tone}`">
          <div class="food-visual">
            <span class="food-index">0{{ index + 1 }}</span>
            <span class="food-emoji" aria-hidden="true">{{ food.emoji }}</span>
            <UBadge color="neutral" variant="solid" class="food-tag">{{ food.tag }}</UBadge>
          </div>
          <div class="food-info">
            <div>
              <h3>{{ food.name }}</h3>
              <p>{{ food.place }}</p>
            </div>
            <strong>{{ food.price }}</strong>
          </div>
        </article>
      </div>
    </section>

    <section id="拼饭" class="community-strip">
      <div class="community-icon" aria-hidden="true">🥢</div>
      <div>
        <p class="section-kicker">GOOD FOOD, BETTER COMPANY</p>
        <h2>一个人吃饭？不如找个饭搭子。</h2>
        <p>发布拼饭邀请，和同校同学一起发现新口味。</p>
      </div>
      <UButton color="neutral" variant="solid" trailing-icon="i-lucide-arrow-up-right">拼饭功能即将开放</UButton>
    </section>

    <footer class="footer">
      <span>食上最强 · 把校园每一餐都变成好心情</span>
      <span class="api-status" :class="`api-${apiState}`"><i />{{ apiMessage }}</span>
    </footer>
  </main>
</template>

<style scoped>
.page-shell { max-width: 1120px; margin: 0 auto; padding: 0 34px; }
.topbar { height: 82px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e9e7df; }
.brand { display: inline-flex; align-items: center; gap: 10px; color: #252720; font-weight: 800; font-size: 17px; letter-spacing: -0.04em; text-decoration: none; }
.brand-mark { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 12px; background: #d5ed8b; color: #293719; font-size: 18px; }
.main-nav { display: flex; align-items: center; gap: 36px; }
.main-nav a, .text-link, .view-all { color: #797a70; text-decoration: none; font-size: 13px; font-weight: 600; transition: color .2s ease; }
.main-nav a:hover, .main-nav a.active, .text-link:hover, .view-all:hover { color: #252720; }
.login-button { border-radius: 999px !important; }
.hero { min-height: 440px; display: grid; grid-template-columns: 1fr 0.9fr; align-items: center; gap: 32px; padding: 34px 0 45px; }
.eyebrow, .section-kicker { margin: 0; color: #85867a; font-size: 10px; font-weight: 800; letter-spacing: .16em; }
.eyebrow { display: flex; align-items: center; gap: 9px; }
.eyebrow-dot { width: 7px; height: 7px; border-radius: 50%; background: #95b957; box-shadow: 0 0 0 4px #e7efd8; }
.hero h1 { margin: 23px 0 16px; font-size: clamp(44px, 6vw, 68px); line-height: 1.14; letter-spacing: -.075em; font-weight: 800; }
.hero h1 span { color: #719447; }
.hero-description { color: #77796f; font-size: 14px; line-height: 1.9; }
.hero-actions { display: flex; align-items: center; gap: 25px; margin-top: 26px; }
.hero-actions :deep(.rounded-md) { border-radius: 999px; }
.text-link span { margin-left: 5px; }
.hero-art { position: relative; min-height: 350px; display: grid; place-items: center; overflow: hidden; border-radius: 44% 56% 47% 53% / 53% 42% 58% 47%; background: #e8eddb; }
.art-orbit { position: absolute; width: 290px; height: 290px; border: 1px solid #cfd9bd; border-radius: 50%; }
.orbit-one { width: 340px; height: 340px; border-style: dashed; }
.orbit-two { transform: rotate(-28deg) scaleX(.7); }
.food-bowl { z-index: 1; display: grid; width: 198px; height: 198px; place-items: center; border-radius: 50%; background: #f8f7f1; box-shadow: 0 25px 55px #53634322; font-size: 108px; transform: rotate(-8deg); }
.art-note { position: absolute; z-index: 2; display: flex; flex-direction: column; gap: 5px; padding: 13px 17px; border: 1px solid #ffffffa8; border-radius: 15px; background: #fffffff0; box-shadow: 0 10px 26px #4c58331a; }
.note-top { top: 42px; right: 24px; transform: rotate(4deg); }
.note-top span { color: #929387; font-size: 10px; }
.note-top strong { color: #31352a; font-size: 12px; }
.note-bottom { bottom: 37px; left: 20px; flex-direction: row; align-items: center; gap: 10px; color: #606652; font-size: 11px; line-height: 1.5; transform: rotate(-4deg); }
.note-star { color: #89a956; font-size: 22px; }
.sparkle { position: absolute; color: #9cb96f; }
.sparkle-one { top: 92px; left: 65px; font-size: 23px; }
.sparkle-two { right: 71px; bottom: 96px; font-size: 20px; }
.recommendations { padding: 28px 0 55px; }
.section-heading { display: flex; justify-content: space-between; align-items: end; margin-bottom: 22px; }
.section-heading h2 { margin: 8px 0 0; font-size: 25px; letter-spacing: -.05em; }
.section-heading h2 span { color: #91ad5c; font-size: 18px; }
.view-all { padding-bottom: 4px; }
.view-all span { margin-left: 7px; }
.food-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
.food-card { min-width: 0; overflow: hidden; border: 1px solid #edebe4; border-radius: 19px; background: #fff; transition: transform .2s ease, box-shadow .2s ease; }
.food-card:hover { transform: translateY(-4px); box-shadow: 0 14px 35px #363a2810; }
.food-visual { position: relative; display: grid; min-height: 155px; place-items: center; }
.food-card-peach .food-visual { background: #f5e7d9; }
.food-card-green .food-visual { background: #e8eedf; }
.food-card-yellow .food-visual { background: #f4efda; }
.food-index { position: absolute; top: 13px; left: 15px; color: #818174; font-size: 10px; font-weight: 700; }
.food-emoji { filter: drop-shadow(0 7px 10px #4a392222); font-size: 68px; transition: transform .2s ease; }
.food-card:hover .food-emoji { transform: scale(1.08) rotate(-5deg); }
.food-tag { position: absolute; right: 12px; bottom: 12px; border-radius: 999px !important; background: #ffffffd9 !important; color: #515348 !important; font-size: 9px !important; }
.food-info { display: flex; justify-content: space-between; gap: 10px; align-items: center; padding: 16px; }
.food-info h3 { margin: 0 0 6px; font-size: 13px; }
.food-info p { margin: 0; color: #929387; font-size: 10px; }
.food-info strong { color: #708c45; font-size: 14px; white-space: nowrap; }
.community-strip { display: flex; align-items: center; gap: 19px; padding: 23px 25px; border-radius: 20px; background: #e9eddf; }
.community-icon { display: grid; flex: 0 0 49px; height: 49px; place-items: center; border-radius: 15px; background: #f8f7f1; font-size: 25px; }
.community-strip > div:nth-child(2) { flex: 1; }
.community-strip h2 { margin: 5px 0; font-size: 17px; letter-spacing: -.04em; }
.community-strip p:last-child { margin: 0; color: #73776b; font-size: 11px; }
.community-strip :deep(button) { border-radius: 999px; }
.footer { display: flex; justify-content: space-between; align-items: center; padding: 26px 0 30px; color: #929387; font-size: 10px; }
.api-status { display: inline-flex; align-items: center; gap: 7px; }
.api-status i { width: 7px; height: 7px; border-radius: 50%; background: #c7c8bf; }
.api-online i { background: #72a348; }
.api-offline i { background: #d19657; }
@media (max-width: 700px) {
  .page-shell { padding: 0 20px; }
  .topbar { height: 68px; }
  .main-nav { display: none; }
  .hero { grid-template-columns: 1fr; gap: 22px; padding: 45px 0 32px; }
  .hero h1 { font-size: 52px; }
  .hero-art { min-height: 300px; }
  .food-grid { grid-template-columns: 1fr; }
  .food-visual { min-height: 175px; }
  .community-strip { flex-wrap: wrap; padding: 20px; }
  .community-strip > div:nth-child(2) { min-width: calc(100% - 75px); }
  .community-strip :deep(button) { width: 100%; justify-content: center; }
  .footer { align-items: flex-start; flex-direction: column; gap: 11px; }
}
</style>
