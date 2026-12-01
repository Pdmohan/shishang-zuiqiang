<template>
  <div class="page">
    <header class="topbar">
      <a class="brand" href="#top" aria-label="食上最强首页">
        <span class="brand-mark">食</span>
        <span>食上最强</span>
      </a>
      <nav class="main-nav" aria-label="主导航">
        <a class="active" href="#推荐">发现美食</a>
        <a href="#附近">附近食堂</a>
        <a href="#拼饭">一起拼饭</a>
        <a href="/recipes">菜谱</a>
        <a href="/ingredients">食材</a>
        <a href="/favorites">我的收藏</a>
      </nav>
      <button type="button" class="ghost-btn">登录 / 注册</button>
    </header>

    <main>
      <div id="top" class="hero-wrap">
        <section class="page-shell hero">
          <div class="hero-copy">
            <p class="eyebrow rise" style="--d: 0ms"><span class="eyebrow-line" />校园美食 · 每日灵感</p>
            <h1 class="rise" style="--d: 120ms">今天这顿，<br><span class="gold-text">吃点好的。</span></h1>
            <p class="hero-description rise" style="--d: 240ms">从熟悉的食堂窗口，到校门口的新发现。<br>让每一餐，都有一点值得期待的仪式感。</p>
            <div class="hero-actions rise" style="--d: 360ms">
              <a class="solid-btn" href="#推荐">开始探索 <span aria-hidden="true">→</span></a>
              <a class="text-link" href="#拼饭">找人一起吃 <span aria-hidden="true">↗</span></a>
            </div>
            <ul class="pillars rise" style="--d: 480ms" aria-label="核心价值">
              <li>校园直达</li>
              <li>真实评价</li>
              <li>一起拼饭</li>
            </ul>
          </div>

          <aside class="menu-card rise" style="--d: 300ms" aria-label="今日精选菜单">
            <div class="menu-head">
              <div class="menu-heading">
                <span class="menu-kicker">Today's Menu</span>
                <span class="menu-title">今天吃什么</span>
              </div>
              <button
                type="button"
                class="menu-shuffle"
                :disabled="!recipePool.length"
                @click="pickMenu"
              >
                换一换
                <svg viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M20 7h-4.5a4 4 0 0 0-3.2 1.6L8 14.4A4 4 0 0 1 4.8 16H3" />
                  <path d="m17 4 3 3-3 3" />
                  <path d="M3 8h1.8A4 4 0 0 1 8 9.6l.7 1" />
                  <path d="m17 14 3 3-3 3" />
                </svg>
              </button>
            </div>
            <TransitionGroup tag="ol" name="menu-swap" class="menu-list">
              <li v-for="recipe in menuRecipes" :key="recipe.id">
                <NuxtLink :to="`/recipes/${recipe.id}`" class="menu-link">
                  <div>
                    <h3>{{ recipe.name }}</h3>
                    <p>{{ recipe.categoryName }} · {{ recipe.taste }}</p>
                  </div>
                  <strong>{{ recipe.time }}<small>分钟</small></strong>
                </NuxtLink>
              </li>
            </TransitionGroup>
            <p class="menu-foot">
              {{ recipePool.length ? '点菜名看做法，换一换发现新口味。' : '连接后端后，将为你随机推荐菜谱。' }}
            </p>
          </aside>
        </section>
      </div>

      <section id="推荐" class="page-shell recommendations">
        <div id="附近" class="section-heading">
          <div>
            <p class="section-kicker"><span class="section-no">01</span> Made for your campus</p>
            <h2>今天吃什么</h2>
          </div>
          <a class="view-all" href="#附近">看看附近 <span aria-hidden="true">→</span></a>
        </div>
        <div class="food-grid">
          <article v-for="food in featuredFoods" :key="food.name" class="food-card">
            <div class="food-photo">
              <img :src="food.image" :alt="food.name" loading="lazy">
              <span class="food-tag">{{ food.tag }}</span>
            </div>
            <div class="food-body">
              <span class="food-no">{{ food.no }}</span>
              <h3>{{ food.name }}</h3>
              <p class="food-desc">{{ food.desc }}</p>
            </div>
            <div class="food-foot">
              <span>{{ food.place }}</span>
              <strong>{{ food.price }}</strong>
            </div>
          </article>
        </div>
      </section>

      <section id="拼饭" class="page-shell community">
        <div class="community-text">
          <p class="section-kicker"><span class="section-no">02</span> Good food, better company</p>
          <h2>一个人吃饭？不如找个饭搭子。</h2>
          <p>发布拼饭邀请，和同校同学一起发现新口味。</p>
        </div>
        <span class="soon-btn" aria-disabled="true">拼饭功能即将开放</span>
      </section>
    </main>

    <footer class="site-footer">
      <div class="page-shell">
        <div class="footer-row">
          <span>食上最强 · 把校园每一餐都变成好心情</span>
          <span class="api-status" :class="`api-${apiState}`"><i />{{ apiMessage }}</span>
        </div>
      </div>
      <div class="wordmark" aria-hidden="true">食上最强</div>
    </footer>
  </div>
</template>

<script setup lang="ts">
interface ApiHealth {
  status: string
  service: string
  timestamp: string
}

interface RecipeSummary {
  id: string
  name: string
  category: string
  difficulty: string
  time: number
  servings: number
  taste: string
  summary: string
  image?: string | null
}

interface RecipeList {
  status: string
  categories: Array<{ id: string, name: string }>
  data: RecipeSummary[]
}

interface MenuRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  time: number
  taste: string
}

const config = useRuntimeConfig()
const apiState = ref<'checking' | 'online' | 'offline'>('checking')
const apiMessage = computed(() => {
  if (apiState.value === 'online') return '后端 API 已连接'
  if (apiState.value === 'offline') return '后端暂未连接'
  return '正在检查后端…'
})

const fallbackMenu: MenuRecipe[] = [
  { id: 'xihongshi-chao-jidan', name: '西红柿炒鸡蛋', category: 'home', categoryName: '家常热菜', time: 15, taste: '酸甜' },
  { id: 'qingjiao-rousi', name: '青椒肉丝', category: 'home', categoryName: '家常热菜', time: 20, taste: '咸鲜微辣' },
  { id: 'hongshao-paigu', name: '红烧排骨', category: 'meat', categoryName: '荤菜与炖煮', time: 60, taste: '咸甜' },
]

const recipePool = ref<MenuRecipe[]>([])
const menuRecipes = ref<MenuRecipe[]>(fallbackMenu)

function pickMenu() {
  if (!recipePool.value.length) return

  const visibleIds = new Set(menuRecipes.value.map((recipe: MenuRecipe) => recipe.id))
  const freshRecipes = recipePool.value.filter((recipe: MenuRecipe) => !visibleIds.has(recipe.id))
  const candidates = freshRecipes.length >= 3 ? freshRecipes : recipePool.value
  const shuffled = [...candidates]

  for (let index = shuffled.length - 1; index > 0; index -= 1) {
    const swapIndex = Math.floor(Math.random() * (index + 1))
    ;[shuffled[index], shuffled[swapIndex]] = [shuffled[swapIndex]!, shuffled[index]!]
  }

  menuRecipes.value = shuffled.slice(0, 3)
}

// 图片来自 Pexels（Pexels License，可免费商用，无需署名）
const featuredFoods = [
  { no: '01', name: '招牌红烧牛肉面', place: '一食堂 · 面档', price: '¥16', tag: '人气午餐', desc: '慢炖牛腩，汤底清亮醇厚，是校园里的经典一碗。', image: '/images/food-noodle.jpg' },
  { no: '02', name: '香煎鸡腿饭', place: '二食堂 · 轻食铺', price: '¥18', tag: '高蛋白', desc: '外皮焦香、肉质嫩滑，搭配时蔬，吃得踏实。', image: '/images/food-chicken.jpg' },
  { no: '03', name: '柠檬蛋白甜挞', place: '南门 · 糖水研究所', price: '¥12', tag: '饭后甜品', desc: '酸甜柠檬搭配焦香蛋白，饭后来一口刚刚好。', image: '/images/food-dessert.jpg' },
]

onMounted(async () => {
  try {
    const result = await $fetch<ApiHealth>(`${config.public.apiBase}/api/health.php`)
    apiState.value = result.status === 'ok' ? 'online' : 'offline'
  } catch {
    apiState.value = 'offline'
  }

  try {
    const result = await $fetch<RecipeList>(`${config.public.apiBase}/api/recipes.php`)
    const categoryNames = Object.fromEntries(result.categories.map(item => [item.id, item.name]))
    recipePool.value = result.data.map(recipe => ({
      id: recipe.id,
      name: recipe.name,
      category: recipe.category,
      categoryName: categoryNames[recipe.category] ?? recipe.category,
      time: recipe.time,
      taste: recipe.taste,
    }))
    pickMenu()
  } catch {
    // 保留静态菜单，页面在 API 未启动时仍可正常浏览
  }
})
</script>

<style scoped>
.page {
  --bg: #0b0c0a;
  --text: #f2efe7;
  --muted: rgba(242, 239, 231, 0.58);
  --faint: rgba(242, 239, 231, 0.36);
  --line: rgba(242, 239, 231, 0.09);
  --accent: #d5ed8b;
  --accent-deep: #a9c964;
  --gold: #e8c98a;
  min-height: 100vh;
  background: var(--bg);
  color: var(--text);
}
.page-shell { box-sizing: border-box; max-width: 1200px; margin: 0 auto; padding: 0 40px; }
.serif-en { font-family: Georgia, "Times New Roman", serif; font-style: italic; font-weight: 400; letter-spacing: 0; }

/* Entrance motion */
.rise { animation: rise 0.9s cubic-bezier(0.2, 0.7, 0.2, 1) both; animation-delay: var(--d, 0ms); }
@keyframes rise {
  from { opacity: 0; transform: translateY(18px); }
  to { opacity: 1; transform: none; }
}
@media (prefers-reduced-motion: reduce) {
  .rise, .food-card { animation: none !important; transition: none !important; }
}

/* Header */
.topbar {
  position: sticky; top: 0; z-index: 10;
  padding: 0 max(40px, calc(50% - 560px));
  height: 84px; display: flex; align-items: center; justify-content: space-between;
  background: rgba(11, 12, 10, 0.72); backdrop-filter: blur(14px);
  border-bottom: 1px solid var(--line);
}
.brand { display: inline-flex; align-items: center; gap: 12px; color: var(--text); font-weight: 600; font-size: 17px; letter-spacing: 0.02em; text-decoration: none; }
.brand-mark { display: grid; width: 36px; height: 36px; place-items: center; border-radius: 10px; background: var(--accent); color: #0b0c0a; font-size: 17px; font-weight: 700; }
.main-nav { display: flex; align-items: center; gap: 40px; }
.main-nav a, .text-link, .view-all { color: var(--muted); text-decoration: none; font-size: 14px; letter-spacing: 0.02em; transition: color .2s ease; }
.main-nav a:hover, .main-nav a.active, .text-link:hover, .view-all:hover { color: var(--text); }
.ghost-btn {
  height: 40px; padding: 0 20px; border-radius: 999px; cursor: pointer;
  border: 1px solid rgba(242, 239, 231, 0.18); background: transparent; color: var(--text);
  font-size: 13px; letter-spacing: 0.02em; transition: border-color .2s ease, background .2s ease;
}
.ghost-btn:hover { border-color: var(--accent); background: rgba(213, 237, 139, 0.06); }

/* Hero: full-bleed photo with dark gradient overlay */
.hero-wrap {
  position: relative; overflow: hidden;
  background:
    radial-gradient(900px 620px at 78% 28%, rgba(213, 237, 139, 0.10), transparent 62%),
    linear-gradient(90deg, #0b0c0a 0%, rgba(11, 12, 10, 0.88) 40%, rgba(11, 12, 10, 0.5) 100%),
    url('/images/hero-dining.jpg') center 40% / cover no-repeat,
    #0b0c0a;
}
.hero-wrap::after {
  content: ""; position: absolute; inset: 0; pointer-events: none; opacity: 0.35;
  background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='180' height='180'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='2' stitchTiles='stitch'/><feColorMatrix values='0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0 .06 0'/></filter><rect width='100%' height='100%' filter='url(%23n)'/></svg>");
}
.hero { position: relative; z-index: 1; display: grid; grid-template-columns: 1.15fr 0.85fr; align-items: center; gap: 72px; padding: 128px 40px 136px; }
.eyebrow { display: flex; align-items: center; gap: 12px; margin: 0; color: var(--accent); font-size: 12px; font-weight: 600; letter-spacing: 0.18em; }
.eyebrow-line { width: 36px; height: 1px; background: var(--accent); }
.hero h1 { margin: 28px 0 28px; font-size: clamp(56px, 7.4vw, 104px); line-height: 1.04; letter-spacing: -0.045em; font-weight: 600; }
.gold-text { background: linear-gradient(95deg, #f3f9dc 0%, #d5ed8b 45%, var(--gold) 100%); -webkit-background-clip: text; background-clip: text; color: transparent; }
.hero-description { margin: 0; color: var(--muted); font-size: 16px; line-height: 1.95; }
.hero-actions { display: flex; align-items: center; gap: 32px; margin-top: 44px; }
.solid-btn {
  display: inline-flex; align-items: center; gap: 10px; height: 52px; padding: 0 30px; border-radius: 999px;
  background: var(--accent); color: #0b0c0a; font-size: 15px; font-weight: 600; text-decoration: none;
  box-shadow: 0 10px 40px rgba(213, 237, 139, 0.18); transition: transform .2s ease, background .2s ease;
}
.solid-btn:hover { background: #e3f5a6; transform: translateY(-2px); }
.text-link span { margin-left: 4px; }
.pillars { display: flex; gap: 28px; margin: 64px 0 0; padding: 22px 0 0; list-style: none; border-top: 1px solid var(--line); }
.pillars li { color: var(--faint); font-size: 13px; letter-spacing: 0.08em; }
.pillars li::before { content: ""; display: inline-block; width: 5px; height: 5px; margin-right: 10px; border-radius: 50%; background: var(--accent-deep); vertical-align: middle; }

/* Menu card */
.menu-card {
  position: relative; width: 100%; max-width: 420px; justify-self: end; padding: 40px 40px 36px; border-radius: 28px;
  background: linear-gradient(180deg, rgba(20, 22, 18, 0.72), rgba(11, 12, 10, 0.6));
  border: 1px solid rgba(242, 239, 231, 0.12);
  box-shadow: 0 40px 80px rgba(0, 0, 0, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.06);
  backdrop-filter: blur(18px);
}
.menu-card::before {
  content: ""; position: absolute; inset: -1px; border-radius: 28px; pointer-events: none;
  background: radial-gradient(360px 220px at 100% 0%, rgba(213, 237, 139, 0.14), transparent 70%);
}
.menu-head { position: relative; display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; padding-bottom: 26px; border-bottom: 1px solid var(--line); }
.menu-heading { display: flex; flex-direction: column; gap: 10px; }
.menu-kicker { color: var(--gold); font-family: Georgia, "Times New Roman", serif; font-style: italic; font-size: 16px; }
.menu-title { font-size: 26px; font-weight: 600; letter-spacing: -0.02em; }
.menu-shuffle {
  display: inline-flex; align-items: center; gap: 6px; flex: none; height: 32px; padding: 0 12px;
  border: 1px solid rgba(242, 239, 231, 0.16); border-radius: 999px; background: transparent;
  color: var(--muted); font: inherit; font-size: 12px; cursor: pointer;
  transition: color .2s ease, border-color .2s ease, background .2s ease;
}
.menu-shuffle svg { width: 14px; height: 14px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.7; }
.menu-shuffle:hover:not(:disabled) { color: var(--accent); border-color: rgba(213, 237, 139, 0.45); background: rgba(213, 237, 139, 0.06); }
.menu-shuffle:disabled { opacity: 0.45; cursor: default; }
.menu-list { position: relative; margin: 0; padding: 0; list-style: none; }
.menu-list li { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 22px 0; border-bottom: 1px solid var(--line); }
.menu-list li:last-child { border-bottom: 0; }
.menu-link { display: flex; flex: 1; align-items: center; justify-content: space-between; gap: 16px; color: inherit; text-decoration: none; }
.menu-link > div { min-width: 0; }
.menu-list h3 { margin: 0 0 6px; font-size: 16px; font-weight: 600; }
.menu-list p { margin: 0; color: var(--faint); font-size: 12px; }
.menu-list strong { display: inline-flex; align-items: baseline; gap: 2px; color: var(--accent); font-size: 20px; font-weight: 600; white-space: nowrap; }
.menu-list strong small { color: var(--faint); font-size: 11px; font-weight: 400; }
.menu-link:hover h3 { color: var(--accent); }
.menu-link:hover strong { color: #e3f5a6; }
.menu-foot { position: relative; margin: 14px 0 0; color: var(--faint); font-size: 12px; letter-spacing: 0.04em; }
.menu-swap-enter-active, .menu-swap-leave-active { transition: opacity .22s ease, transform .22s ease; }
.menu-swap-enter-from, .menu-swap-leave-to { opacity: 0; transform: translateY(6px); }
.menu-swap-leave-active { position: absolute; width: 100%; }

/* Sections */
.recommendations { padding: 120px 40px 120px; }
.section-heading { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 56px; }
.section-kicker { display: flex; align-items: center; gap: 14px; margin: 0; color: var(--faint); font-family: Georgia, "Times New Roman", serif; font-style: italic; font-size: 15px; }
.section-no { display: inline-flex; align-items: center; gap: 14px; color: var(--gold); font-family: "PingFang SC", "Microsoft YaHei", sans-serif; font-style: normal; font-size: 12px; font-weight: 600; letter-spacing: 0.18em; }
.section-no::after { content: ""; width: 36px; height: 1px; background: rgba(232, 201, 138, 0.5); }
.section-heading h2 { margin: 16px 0 0; font-size: clamp(32px, 3.6vw, 44px); font-weight: 600; letter-spacing: -0.035em; }
.view-all { padding-bottom: 6px; }
.view-all span { margin-left: 6px; }

.food-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.food-card {
  display: flex; flex-direction: column; overflow: hidden; border-radius: 26px;
  background: linear-gradient(170deg, rgba(255, 255, 255, 0.06), rgba(255, 255, 255, 0.01));
  border: 1px solid var(--line); transition: transform .3s ease, border-color .3s ease;
}
.food-card:hover { transform: translateY(-6px); border-color: rgba(232, 201, 138, 0.35); }
.food-photo { position: relative; height: 240px; overflow: hidden; }
.food-photo img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .6s ease; }
.food-card:hover .food-photo img { transform: scale(1.04); }
.food-photo::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, transparent 50%, rgba(11, 12, 10, 0.55)); }
.food-tag {
  position: absolute; top: 16px; right: 16px; z-index: 1; padding: 6px 12px; border-radius: 999px;
  background: rgba(11, 12, 10, 0.6); backdrop-filter: blur(8px); border: 1px solid rgba(232, 201, 138, 0.35);
  color: var(--gold); font-size: 11px; letter-spacing: 0.06em;
}
.food-body { display: flex; flex-direction: column; flex: 1; padding: 28px 28px 0; }
.food-no { color: var(--gold); font-family: Georgia, "Times New Roman", serif; font-style: italic; font-size: 15px; }
.food-body h3 { margin: 10px 0 12px; font-size: 22px; font-weight: 600; letter-spacing: -0.02em; }
.food-desc { margin: 0; color: var(--muted); font-size: 14px; line-height: 1.8; }
.food-foot { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin: 24px 28px 0; padding: 20px 0 28px; border-top: 1px solid var(--line); }
.food-foot span { color: var(--faint); font-size: 13px; }
.food-foot strong { color: var(--accent); font-size: 26px; font-weight: 600; }

/* Community */
.community {
  display: flex; align-items: center; justify-content: space-between; gap: 40px; max-width: 1120px; margin-bottom: 120px; padding: 56px 60px; border-radius: 32px;
  background:
    radial-gradient(500px 260px at 0% 0%, rgba(232, 201, 138, 0.12), transparent 70%),
    linear-gradient(170deg, rgba(255, 255, 255, 0.06), rgba(255, 255, 255, 0.015));
  border: 1px solid var(--line);
}
.community h2 { margin: 16px 0 14px; font-size: clamp(28px, 3vw, 36px); font-weight: 600; letter-spacing: -0.035em; }
.community-text p:last-child { margin: 0; color: var(--muted); font-size: 15px; line-height: 1.8; }
.soon-btn {
  flex: 0 0 auto; padding: 16px 28px; border-radius: 999px; white-space: nowrap;
  border: 1px solid rgba(232, 201, 138, 0.4); color: var(--gold); font-size: 14px; letter-spacing: 0.02em;
}

/* Footer */
.site-footer { position: relative; overflow: hidden; padding-top: 40px; border-top: 1px solid var(--line); background: #080907; }
.footer-row { display: flex; justify-content: space-between; align-items: center; color: var(--faint); font-size: 13px; }
.api-status { display: inline-flex; align-items: center; gap: 10px; }
.api-status i { width: 7px; height: 7px; border-radius: 50%; background: rgba(242, 239, 231, 0.25); }
.api-online i { background: var(--accent); box-shadow: 0 0 0 4px rgba(213, 237, 139, 0.15); }
.api-offline i { background: #e8a85f; }
.wordmark {
  margin: 36px 0 -0.16em; text-align: center; white-space: nowrap; user-select: none;
  font-size: clamp(72px, 17vw, 240px); font-weight: 700; line-height: 0.9; letter-spacing: -0.05em;
  background: linear-gradient(180deg, rgba(242, 239, 231, 0.14), rgba(242, 239, 231, 0.01));
  -webkit-background-clip: text; background-clip: text; color: transparent;
}

/* Responsive */
@media (max-width: 960px) {
  .hero-wrap {
    background:
      radial-gradient(700px 500px at 80% 10%, rgba(213, 237, 139, 0.10), transparent 62%),
      linear-gradient(180deg, rgba(11, 12, 10, 0.55) 0%, rgba(11, 12, 10, 0.92) 70%),
      url('/images/hero-dining.jpg') center / cover no-repeat,
      #0b0c0a;
  }
  .hero { grid-template-columns: 1fr; gap: 64px; padding: 96px 40px 104px; }
  .menu-card { justify-self: start; max-width: none; }
  .food-grid { grid-template-columns: 1fr 1fr; }
  .community { flex-direction: column; align-items: flex-start; padding: 44px 40px; }
  .main-nav { display: none; }
}
@media (max-width: 700px) {
  .topbar { height: 68px; padding: 0 20px; }
  .hero { padding: 64px 20px 80px; }
  .recommendations { padding: 80px 20px; }
  .community { margin: 0 20px 80px; padding: 36px 28px; }
  .hero-actions { flex-wrap: wrap; gap: 22px; }
  .pillars { gap: 18px; flex-wrap: wrap; }
  .food-grid { grid-template-columns: 1fr; }
  .food-photo { height: 200px; }
  .site-footer .page-shell { padding: 0 20px; }
  .footer-row { flex-direction: column; align-items: flex-start; gap: 12px; }
}
</style>
