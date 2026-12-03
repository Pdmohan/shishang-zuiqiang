<template>
  <div class="page">
    <SiteHeader />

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
                <UIcon name="i-ri-shuffle-line" size="14" />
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

      <section id="为你" class="page-shell foryou-section reveal">
        <div class="section-heading">
          <div>
            <p class="section-kicker"><span class="section-no">00</span> For you</p>
            <h2>这一轮，先替你挑三道</h2>
            <p class="section-description">结合你的口味偏好、收藏分类和最近做饭记录，从菜谱库里挑出更贴近今天的三道菜。</p>
          </div>
          <NuxtLink to="/account" class="view-all">调整口味偏好 <span aria-hidden="true">→</span></NuxtLink>
        </div>
        <ForYou :recipes="weekRecipes" />
      </section>

      <section id="天时" class="page-shell weather-section reveal">
        <WeatherFoodDuo :recipes="weekRecipes" />
      </section>

      <section id="推荐" class="page-shell recommendations reveal">
        <div id="附近" class="section-heading">
          <div>
            <p class="section-kicker"><span class="section-no">01</span> Made for your campus</p>
            <h2>今天吃什么</h2>
          </div>
          <a class="view-all" href="#附近">看看附近 <span aria-hidden="true">→</span></a>
        </div>
        <div class="food-grid">
          <article
            v-for="(food, index) in featuredFoods"
            :key="food.name"
            class="food-card reveal"
            :style="{ '--reveal-delay': `${index * 80}ms` }"
          >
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

      <section id="口味" class="page-shell taste-section reveal">
        <div class="section-heading">
          <div>
            <p class="section-kicker"><span class="section-no">02</span> Taste compass</p>
            <h2>从一种口味开始</h2>
            <p class="section-description">不用先想好菜名，想想今天想吃酸、辣、清爽还是鲜。</p>
          </div>
          <NuxtLink to="/recipes" class="view-all">随便看看 <span aria-hidden="true">→</span></NuxtLink>
        </div>

        <TasteExplorer :tastes="tasteTiles" :available="recipePool.length > 0" />
        <MealMatch :recipes="recipePool" />
      </section>

      <section id="场景" class="page-shell moments reveal">
        <div class="section-heading">
          <div>
            <p class="section-kicker"><span class="section-no">03</span> From morning to midnight</p>
            <h2>一日三餐，都有答案</h2>
            <p class="section-description">按饭点挑菜，少一点纠结，多一点期待。</p>
          </div>
          <NuxtLink to="/recipes" class="view-all">全部菜谱 <span aria-hidden="true">→</span></NuxtLink>
        </div>

        <div class="moment-grid">
          <NuxtLink
            v-for="(moment, index) in moments"
            :key="moment.id"
            :to="{ path: '/recipes', query: { category: moment.category } }"
            class="moment-card reveal"
            :class="`moment-${moment.id}`"
            :style="{ '--reveal-delay': `${index * 80}ms` }"
          >
            <div class="moment-head">
              <span class="moment-time">{{ moment.time }}</span>
              <UIcon :name="moment.icon" size="22" />
            </div>
            <p class="moment-label">{{ moment.label }}</p>
            <h3>{{ moment.title }}</h3>
            <p class="moment-desc">{{ moment.desc }}</p>
            <div class="moment-tags">
              <span v-for="tag in moment.tags" :key="tag">{{ tag }}</span>
            </div>
            <span class="moment-cta">
              去挑几道
              <UIcon name="i-ri-arrow-right-line" size="16" />
            </span>
          </NuxtLink>
        </div>

        <div class="stats-band reveal">
          <div class="stat-list">
            <div class="stat">
              <strong>{{ stats.recipes || '—' }}</strong>
              <span>道菜谱</span>
            </div>
            <div class="stat">
              <strong>{{ stats.ingredients || '—' }}</strong>
              <span>种食材</span>
            </div>
            <div class="stat">
              <strong>{{ stats.categories || '—' }}</strong>
              <span>个分类</span>
            </div>
          </div>
          <div class="stats-copy">
            <p>从五分钟早餐到深夜甜品，按时间、口味和手头食材慢慢挑。</p>
            <NuxtLink to="/ingredients" class="stats-link">
              从食材开始
              <UIcon name="i-ri-arrow-right-up-line" size="16" />
            </NuxtLink>
          </div>
        </div>
      </section>

      <section id="甜品" class="page-shell dessert-section reveal">
        <DessertSpotlight :recipes="recipePool" />
      </section>

      <section id="一周" class="page-shell week-section">
        <WeeklyMenuBoard :recipes="weekRecipes" />
      </section>

      <section id="食材雷达" class="page-shell pantry-section reveal">
        <div class="section-heading">
          <div>
            <p class="section-kicker"><span class="section-no">06</span> From your pantry</p>
            <h2>冰箱里有什么，就从什么开始</h2>
            <p class="section-description">按食材分类逛一逛，先看看手头的东西能变成哪顿饭。</p>
          </div>
          <NuxtLink to="/ingredients" class="view-all">浏览食材 <span aria-hidden="true">→</span></NuxtLink>
        </div>

        <div class="pantry-layout">
          <IngredientRadar :categories="ingredientCategories" />
          <DailyNote />
        </div>
      </section>

      <section id="拼饭" class="page-shell community reveal">
        <div class="community-text">
          <p class="section-kicker"><span class="section-no">07</span> Good food, better company</p>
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
      <div class="wordmark-stage" aria-hidden="true">
        <span class="wordmark-halo" />
        <div class="wordmark">食上最强</div>
      </div>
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

interface IngredientList {
  status: string
  categories: Array<{ id: string, name: string }>
  data: Array<{ category: string }>
}

interface MenuRecipe {
  id: string
  name: string
  category: string
  categoryName: string
  time: number
  taste: string
  difficulty?: string
  servings?: number
  summary?: string
}

const config = useRuntimeConfig()
const apiState = ref<'checking' | 'online' | 'offline'>('checking')
const apiMessage = computed(() => {
  if (apiState.value === 'online') return '后端 API 已连接'
  if (apiState.value === 'offline') return '后端暂未连接'
  return '正在检查后端…'
})

const fallbackMenu: MenuRecipe[] = [
  { id: 'xihongshi-chao-jidan', name: '西红柿炒鸡蛋', category: 'home', categoryName: '家常热菜', time: 15, taste: '酸甜', summary: '最家常也最百搭的一道菜。' },
  { id: 'qingjiao-rousi', name: '青椒肉丝', category: 'home', categoryName: '家常热菜', time: 20, taste: '咸鲜微辣', summary: '肉丝滑嫩，青椒脆爽。' },
  { id: 'hongshao-paigu', name: '红烧排骨', category: 'meat', categoryName: '荤菜与炖煮', time: 60, taste: '咸甜', summary: '慢炖到软糯的一锅硬菜。' },
]

const fallbackBreakfast: MenuRecipe = {
  id: 'jidan-bing',
  name: '手抓饼鸡蛋卷',
  category: 'breakfast',
  categoryName: '早餐',
  time: 15,
  taste: '咸香',
  summary: '外酥里软，卷上鸡蛋和生菜就是一份热乎早餐。',
}

const recipePool = ref<MenuRecipe[]>([])
const menuRecipes = ref<MenuRecipe[]>(fallbackMenu)
const stats = ref({ recipes: 0, ingredients: 0, categories: 0 })
const ingredientCategories = ref<Array<{ id: string, name: string, count: number }>>([])
const weekRecipes = computed<MenuRecipe[]>(() =>
  recipePool.value.length ? recipePool.value : [...fallbackMenu, fallbackBreakfast],
)

const tasteConfigs = [
  {
    id: 'sweet-sour',
    label: '酸甜',
    description: '开胃、下饭，番茄和糖醋永远不会出错。',
    query: '酸甜',
    keywords: ['酸甜'],
    icon: 'i-ri-heart-3-line',
    tone: '#c58f3f',
  },
  {
    id: 'spicy',
    label: '香辣',
    description: '想来点刺激的，让米饭和心情一起醒过来。',
    query: '辣',
    keywords: ['辣'],
    icon: 'i-ri-fire-line',
    tone: '#c46445',
  },
  {
    id: 'fresh',
    label: '清爽',
    description: '少一点负担，多一点食材本身的清甜。',
    query: '清',
    keywords: ['清', '爽'],
    icon: 'i-ri-leaf-line',
    tone: '#5f8b55',
  },
  {
    id: 'umami',
    label: '鲜香',
    description: '不靠重口，只用一口鲜味把饭桌撑起来。',
    query: '鲜',
    keywords: ['鲜', '香'],
    icon: 'i-ri-sparkling-line',
    tone: '#7b7d4c',
  },
]

const tasteTiles = computed(() => tasteConfigs.map((taste) => {
  const matches = recipePool.value.filter((recipe: MenuRecipe) =>
    taste.keywords.some(keyword => recipe.taste.includes(keyword)),
  )

  return {
    ...taste,
    count: matches.length,
    examples: matches.slice(0, 2).map((recipe: MenuRecipe) => recipe.name),
  }
}))

const moments = [
  {
    id: 'morning',
    time: '06:30 – 09:30',
    label: '早餐',
    title: '给清晨一点热气',
    desc: '饼、粥、面点，简单热乎的一口，就够把一天叫醒。',
    category: 'breakfast',
    icon: 'i-ri-sun-line',
    tags: ['手抓饼鸡蛋卷', '皮蛋瘦肉粥', '葱花鸡蛋饼'],
  },
  {
    id: 'noon',
    time: '11:30 – 13:30',
    label: '午餐',
    title: '认真吃饭，下午才有力气',
    desc: '一荤一素，或者一碗盖饭，吃饱吃好才是正经事。',
    category: 'home',
    icon: 'i-ri-restaurant-2-line',
    tags: ['西红柿炒鸡蛋', '青椒肉丝', '宫保鸡丁'],
  },
  {
    id: 'night',
    time: '20:00 – 23:00',
    label: '夜宵',
    title: '今天辛苦，甜一点收尾',
    desc: '不用太复杂，一碗甜汤或一份小点心，也算认真犒劳自己。',
    category: 'dessert',
    icon: 'i-ri-moon-clear-line',
    tags: ['红豆沙', '芒果西米露', '双皮奶'],
  },
]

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
  const [healthResult, recipeResult, ingredientResult] = await Promise.allSettled([
    $fetch<ApiHealth>(`${config.public.apiBase}/api/health.php`),
    $fetch<RecipeList>(`${config.public.apiBase}/api/recipes.php`),
    $fetch<IngredientList>(`${config.public.apiBase}/api/ingredients.php`),
  ])

  apiState.value = healthResult.status === 'fulfilled' && healthResult.value.status === 'ok'
    ? 'online'
    : 'offline'

  if (recipeResult.status === 'fulfilled') {
    const result = recipeResult.value
    const categoryNames = Object.fromEntries(result.categories.map(item => [item.id, item.name]))
    recipePool.value = result.data.map(recipe => ({
      id: recipe.id,
      name: recipe.name,
      category: recipe.category,
      categoryName: categoryNames[recipe.category] ?? recipe.category,
      time: recipe.time,
      taste: recipe.taste,
      difficulty: recipe.difficulty,
      servings: recipe.servings,
      summary: recipe.summary,
    }))
    stats.value.recipes = result.data.length
    stats.value.categories = result.categories.length
    pickMenu()
  }

  if (ingredientResult.status === 'fulfilled') {
    const result = ingredientResult.value
    const counts = new Map<string, number>()

    result.data.forEach((item) => {
      counts.set(item.category, (counts.get(item.category) ?? 0) + 1)
    })

    ingredientCategories.value = result.categories.map(category => ({
      id: category.id,
      name: category.name,
      count: counts.get(category.id) ?? 0,
    }))
    stats.value.ingredients = result.data.length
  }
})
</script>

<style scoped>
.page {
  min-height: 100vh;
  background: transparent;
  color: var(--text);
  transition: color 0.25s ease;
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

.text-link, .view-all { color: var(--muted); text-decoration: none; font-size: 14px; letter-spacing: 0.02em; transition: color .2s ease; }
.text-link:hover, .view-all:hover { color: var(--text); }

/* Hero: full-bleed photo with dark gradient overlay */
.hero-wrap {
  --text: #f2efe7;
  --text-soft: rgba(242, 239, 231, 0.86);
  --muted: rgba(242, 239, 231, 0.58);
  --faint: rgba(242, 239, 231, 0.36);
  --line: rgba(242, 239, 231, 0.09);
  --accent: #d5ed8b;
  --accent-deep: #a9c964;
  --on-accent: #0b0c0a;
  --gold: #e8c98a;
  color: var(--text);
  position: relative; overflow: hidden;
  background:
    radial-gradient(900px 620px at 78% 28%, color-mix(in srgb, var(--tone-mint) 14%, transparent), transparent 62%),
    radial-gradient(760px 540px at 8% 18%, color-mix(in srgb, var(--tone-sky) 9%, transparent), transparent 66%),
    radial-gradient(700px 520px at 56% 104%, color-mix(in srgb, var(--tone-rose) 7%, transparent), transparent 64%),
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
.gold-text { background: linear-gradient(105deg, #f3f9dc 0%, var(--tone-mint) 28%, #d5ed8b 50%, var(--tone-amber) 76%, var(--tone-coral) 100%); -webkit-background-clip: text; background-clip: text; color: transparent; }
.hero-description { margin: 0; color: var(--muted); font-size: 16px; line-height: 1.95; }
.hero-actions { display: flex; align-items: center; gap: 32px; margin-top: 44px; }
.solid-btn {
  display: inline-flex; align-items: center; gap: 10px; height: 52px; padding: 0 30px; border-radius: 999px;
  background: linear-gradient(100deg, var(--accent) 0%, var(--tone-mint) 55%, var(--tone-amber) 100%);
  color: var(--on-accent); font-size: 15px; font-weight: 600; text-decoration: none;
  box-shadow: 0 10px 40px color-mix(in srgb, var(--tone-mint) 22%, transparent);
  transition: transform .2s ease, background .2s ease;
}
.solid-btn:hover { background: linear-gradient(100deg, #e3f5a6 0%, var(--tone-mint) 50%, var(--tone-amber) 100%); transform: translateY(-2px); }
.text-link span { margin-left: 4px; }
.pillars { display: flex; gap: 28px; margin: 64px 0 0; padding: 22px 0 0; list-style: none; border-top: 1px solid var(--line); }
.pillars li { color: var(--faint); font-size: 13px; letter-spacing: 0.08em; }
.pillars li::before { content: ""; display: inline-block; width: 5px; height: 5px; margin-right: 10px; border-radius: 50%; background: var(--accent-deep); vertical-align: middle; }
.pillars li:nth-child(1)::before { background: var(--tone-mint); }
.pillars li:nth-child(2)::before { background: var(--tone-amber); }
.pillars li:nth-child(3)::before { background: var(--tone-rose); }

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
  background:
    radial-gradient(360px 220px at 100% 0%, color-mix(in srgb, var(--tone-mint) 13%, transparent), transparent 70%),
    radial-gradient(300px 200px at 0% 100%, color-mix(in srgb, var(--tone-rose) 9%, transparent), transparent 72%);
}
.menu-card::after {
  content: ""; position: absolute; top: 0; right: 36px; left: 36px; height: 1px; pointer-events: none;
  background: linear-gradient(90deg, transparent, var(--tone-mint), var(--tone-amber), var(--tone-rose), transparent);
  opacity: 0.4;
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
.menu-shuffle:hover:not(:disabled) { color: var(--accent); border-color: rgba(213, 237, 139, 0.45); background: rgba(213, 237, 139, 0.06); }
.menu-shuffle:disabled { opacity: 0.45; cursor: default; }
.menu-list { position: relative; margin: 0; padding: 0; list-style: none; }
.menu-list li { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 22px 0; border-bottom: 1px solid var(--line); }
.menu-list li:last-child { border-bottom: 0; }
.menu-list li:nth-child(1) { --menu-tone: var(--tone-mint); }
.menu-list li:nth-child(2) { --menu-tone: var(--tone-amber); }
.menu-list li:nth-child(3) { --menu-tone: var(--tone-rose); }
.menu-link { display: flex; flex: 1; align-items: center; justify-content: space-between; gap: 16px; color: inherit; text-decoration: none; }
.menu-link > div { min-width: 0; }
.menu-list h3 { margin: 0 0 6px; font-size: 16px; font-weight: 600; }
.menu-list p { margin: 0; color: var(--faint); font-size: 12px; }
.menu-list strong { display: inline-flex; align-items: baseline; gap: 2px; color: var(--menu-tone, var(--accent)); font-size: 20px; font-weight: 600; white-space: nowrap; }
.menu-list strong small { color: var(--faint); font-size: 12px; font-weight: 400; }
.menu-link:hover h3 { color: var(--menu-tone, var(--accent)); }
.menu-link:hover strong { color: color-mix(in srgb, var(--menu-tone, var(--accent)) 70%, white); }
.menu-foot { position: relative; margin: 14px 0 0; color: var(--faint); font-size: 12px; letter-spacing: 0.04em; }
.menu-swap-enter-active, .menu-swap-leave-active { transition: opacity .22s ease, transform .22s ease; }
.menu-swap-enter-from, .menu-swap-leave-to { opacity: 0; transform: translateY(6px); }
.menu-swap-leave-active { position: absolute; width: 100%; }

/* Sections */
.recommendations { --section-tone: var(--tone-amber); padding: 120px 40px 120px; }
.foryou-section { --section-tone: var(--tone-mint); padding: 92px 40px 0; }
.weather-section { --section-tone: var(--tone-sky); padding: 24px 40px 0; }
.section-heading { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 56px; }
.section-kicker { display: flex; align-items: center; gap: 14px; margin: 0; color: color-mix(in srgb, var(--section-tone, var(--gold)) 38%, var(--faint)); font-family: Georgia, "Times New Roman", serif; font-style: italic; font-size: 15px; }
.section-no { display: inline-flex; align-items: center; gap: 14px; color: var(--section-tone, var(--gold)); font-family: "PingFang SC", "Microsoft YaHei", sans-serif; font-style: normal; font-size: 12px; font-weight: 600; letter-spacing: 0.18em; }
.section-no::after { content: ""; width: 36px; height: 1px; background: var(--section-tone, var(--gold)); opacity: .65; }
.section-heading h2 { margin: 16px 0 0; font-size: clamp(32px, 3.6vw, 44px); font-weight: 600; letter-spacing: -0.035em; }
.section-description { max-width: 560px; margin: 14px 0 0; color: var(--muted); font-size: 14px; line-height: 1.75; }
.view-all { padding-bottom: 6px; }
.view-all span { margin-left: 6px; }

.food-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.food-card {
  --card-tone: var(--gold);
  display: flex; flex-direction: column; overflow: hidden; border-radius: 26px;
  background: linear-gradient(170deg, var(--surface), var(--surface-soft));
  border: 1px solid var(--line); transition: transform .3s ease, border-color .3s ease;
}
.food-card:nth-child(1) { --card-tone: var(--tone-mint); }
.food-card:nth-child(2) { --card-tone: var(--tone-amber); }
.food-card:nth-child(3) { --card-tone: var(--tone-rose); }
.food-card:hover { transform: translateY(-6px); border-color: var(--card-tone); }
.food-photo { position: relative; height: 240px; overflow: hidden; }
.food-photo img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .6s ease; }
.food-card:hover .food-photo img { transform: scale(1.04); }
.food-photo::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, transparent 50%, rgba(11, 12, 10, 0.55)); }
.food-tag {
  position: absolute; top: 16px; right: 16px; z-index: 1; padding: 6px 12px; border-radius: 999px;
  background: rgba(11, 12, 10, 0.6); backdrop-filter: blur(8px); border: 1px solid color-mix(in srgb, var(--card-tone) 38%, transparent);
  color: var(--card-tone); font-size: 12px; letter-spacing: 0.06em;
}
.food-body { display: flex; flex-direction: column; flex: 1; padding: 28px 28px 0; }
.food-no { color: var(--card-tone); font-family: Georgia, "Times New Roman", serif; font-style: italic; font-size: 15px; }
.food-body h3 { margin: 10px 0 12px; font-size: 22px; font-weight: 600; letter-spacing: -0.02em; }
.food-desc { margin: 0; color: var(--muted); font-size: 14px; line-height: 1.8; }
.food-foot { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin: 24px 28px 0; padding: 20px 0 28px; border-top: 1px solid var(--line); }
.food-foot span { color: var(--faint); font-size: 13px; }
.food-foot strong { color: var(--card-tone); font-size: 26px; font-weight: 600; }

/* Taste compass */
.taste-section { --section-tone: var(--tone-coral); padding: 0 40px 120px; }

/* Meal moments */
.moments { --section-tone: var(--tone-violet); padding: 0 40px 120px; }
.moment-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 20px;
}
.moment-card {
  --tone: var(--accent);
  position: relative;
  display: flex;
  flex-direction: column;
  min-height: 350px;
  overflow: hidden;
  padding: 28px;
  border: 1px solid var(--line);
  border-radius: 26px;
  background:
    radial-gradient(320px 220px at 100% 0%, color-mix(in srgb, var(--tone) 16%, transparent), transparent 72%),
    linear-gradient(170deg, var(--surface), var(--surface-soft));
  color: var(--text);
  text-decoration: none;
  transition: transform .3s ease, border-color .3s ease, background .3s ease;
}
.moment-card::after {
  content: "";
  position: absolute;
  right: -48px;
  bottom: -70px;
  width: 190px;
  height: 190px;
  border: 1px solid color-mix(in srgb, var(--tone) 22%, transparent);
  border-radius: 50%;
  pointer-events: none;
}
.moment-card:hover {
  transform: translateY(-6px);
  border-color: color-mix(in srgb, var(--tone) 60%, var(--line));
}
.moment-morning { --tone: #c08b3e; }
.moment-noon { --tone: var(--accent); }
.moment-night { --tone: #8f7cc0; }
.moment-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  color: var(--tone);
}
.moment-time {
  font-family: Georgia, "Times New Roman", serif;
  font-size: 14px;
  font-style: italic;
  letter-spacing: .04em;
}
.moment-label {
  margin: 34px 0 8px;
  color: var(--tone);
  font-size: 12px;
  font-weight: 600;
  letter-spacing: .18em;
}
.moment-card h3 {
  margin: 0;
  max-width: 280px;
  font-size: clamp(24px, 2.4vw, 30px);
  line-height: 1.25;
  letter-spacing: -.035em;
}
.moment-desc {
  margin: 16px 0 0;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.8;
}
.moment-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
  margin-top: auto;
  padding-top: 26px;
}
.moment-tags span {
  padding: 5px 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--surface-soft);
  color: var(--muted);
  font-size: 12px;
}
.moment-cta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-top: 20px;
  color: var(--tone);
  font-size: 13px;
  font-weight: 600;
}
.moment-card:hover .moment-cta :deep(svg) { transform: translateX(3px); }
.moment-cta :deep(svg) { transition: transform .2s ease; }

.stats-band {
  display: grid;
  grid-template-columns: minmax(0, 1.2fr) minmax(260px, .8fr);
  gap: 32px;
  align-items: center;
  margin-top: 20px;
  padding: 28px 32px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background:
    radial-gradient(420px 220px at 0% 0%, color-mix(in srgb, var(--tone-mint) 8%, transparent), transparent 70%),
    radial-gradient(380px 220px at 100% 100%, color-mix(in srgb, var(--tone-amber) 6%, transparent), transparent 72%),
    var(--surface-soft);
}
.stat-list {
  display: flex;
  flex-wrap: wrap;
  gap: 24px 52px;
}
.stat {
  display: flex;
  align-items: baseline;
  gap: 8px;
}
.stat strong {
  color: var(--tone-mint);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 38px;
  font-style: italic;
  font-weight: 400;
  line-height: 1;
}
.stat:nth-child(2) strong { color: var(--tone-amber); }
.stat:nth-child(3) strong { color: var(--tone-rose); }
.stat span {
  color: var(--muted);
  font-size: 12px;
  letter-spacing: .08em;
}
.stats-copy {
  padding-left: 32px;
  border-left: 1px solid var(--line);
}
.stats-copy p {
  margin: 0;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.7;
}
.stats-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  margin-top: 10px;
  color: var(--accent);
  font-size: 13px;
  text-decoration: none;
}

/* Pantry */
.pantry-section { --section-tone: var(--tone-mint); padding: 0 40px 120px; }
.dessert-section { --section-tone: var(--tone-rose); padding: 0 40px 120px; }
.week-section { --section-tone: var(--tone-amber); padding: 0 40px 120px; }
.pantry-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.3fr) minmax(280px, 0.7fr);
  gap: 18px;
  align-items: stretch;
}

/* Community */
.community {
  --section-tone: var(--tone-coral);
  display: flex; align-items: center; justify-content: space-between; gap: 40px; max-width: 1120px; margin-bottom: 120px; padding: 56px 60px; border-radius: 32px;
  background:
    radial-gradient(520px 280px at 0% 0%, color-mix(in srgb, var(--tone-mint) 8%, transparent), transparent 70%),
    radial-gradient(480px 260px at 100% 100%, color-mix(in srgb, var(--tone-rose) 7%, transparent), transparent 72%),
    linear-gradient(170deg, var(--surface), var(--surface-soft));
  border: 1px solid var(--line);
}
.community h2 { margin: 16px 0 14px; font-size: clamp(28px, 3vw, 36px); font-weight: 600; letter-spacing: -0.035em; }
.community-text p:last-child { margin: 0; color: var(--muted); font-size: 15px; line-height: 1.8; }
.soon-btn {
  flex: 0 0 auto; padding: 16px 28px; border-radius: 999px; white-space: nowrap;
  border: 1px solid color-mix(in srgb, var(--tone-coral) 42%, transparent); color: var(--tone-coral); font-size: 14px; letter-spacing: 0.02em;
}

/* Footer */
.site-footer { position: relative; overflow: hidden; padding-top: 40px; border-top: 1px solid var(--line); background: var(--footer-bg); transition: background-color .25s ease; }
.footer-row { display: flex; justify-content: space-between; align-items: center; color: var(--faint); font-size: 13px; }
.api-status { display: inline-flex; align-items: center; gap: 10px; }
.api-status i { width: 7px; height: 7px; border-radius: 50%; background: var(--faint); }
.api-online i { background: var(--accent); box-shadow: 0 0 0 4px rgba(213, 237, 139, 0.15); }
.api-offline i { background: #e8a85f; }
.wordmark-stage { position: relative; padding-top: 18px; }
.wordmark-halo {
  position: absolute;
  left: 50%;
  bottom: -6%;
  width: min(72vw, 760px);
  height: 58%;
  border-radius: 50%;
  background:
    radial-gradient(ellipse at 30% 50%, color-mix(in srgb, var(--tone-mint) 18%, transparent), transparent 62%),
    radial-gradient(ellipse at 68% 50%, color-mix(in srgb, var(--tone-amber) 12%, transparent), transparent 62%),
    radial-gradient(ellipse at 50% 62%, color-mix(in srgb, var(--tone-rose) 10%, transparent), transparent 68%);
  filter: blur(36px);
  transform: translateX(-50%);
  animation: halo-pulse 8s ease-in-out infinite;
  pointer-events: none;
}
.wordmark {
  position: relative;
  margin: 36px 0 -0.16em; text-align: center; white-space: nowrap; user-select: none;
  font-size: clamp(72px, 17vw, 240px); font-weight: 700; line-height: 0.9; letter-spacing: -0.05em;
  background: linear-gradient(
    100deg,
    var(--wordmark-start),
    color-mix(in srgb, var(--tone-mint) 30%, transparent) 22%,
    color-mix(in srgb, var(--accent) 32%, transparent) 44%,
    color-mix(in srgb, var(--tone-amber) 26%, transparent) 64%,
    color-mix(in srgb, var(--tone-rose) 24%, transparent) 82%,
    var(--wordmark-end)
  );
  background-size: 260% 100%;
  -webkit-background-clip: text; background-clip: text; color: transparent;
  animation: wordmark-float 8s ease-in-out infinite, wordmark-shimmer 14s ease-in-out infinite;
  will-change: transform, background-position;
}
@keyframes wordmark-float {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(0, -10px, 0) scale(1.006); }
}
@keyframes wordmark-shimmer {
  0%, 100% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
}
@keyframes halo-pulse {
  0%, 100% { opacity: .55; transform: translateX(-50%) scale(.96); }
  50% { opacity: .9; transform: translateX(-50%) scale(1.04); }
}

/* Responsive */
@media (max-width: 960px) {
  .hero-wrap {
    background:
      radial-gradient(700px 500px at 80% 10%, color-mix(in srgb, var(--tone-mint) 13%, transparent), transparent 62%),
      radial-gradient(520px 380px at 12% 28%, color-mix(in srgb, var(--tone-sky) 8%, transparent), transparent 66%),
      radial-gradient(500px 360px at 55% 98%, color-mix(in srgb, var(--tone-rose) 6%, transparent), transparent 66%),
      linear-gradient(180deg, rgba(11, 12, 10, 0.55) 0%, rgba(11, 12, 10, 0.92) 70%),
      url('/images/hero-dining.jpg') center / cover no-repeat,
      #0b0c0a;
  }
  .hero { grid-template-columns: 1fr; gap: 64px; padding: 96px 40px 104px; }
  .menu-card { justify-self: start; max-width: none; }
  .food-grid { grid-template-columns: 1fr 1fr; }
  .community { flex-direction: column; align-items: flex-start; padding: 44px 40px; }
  .stats-band { grid-template-columns: 1fr; }
  .stats-copy { padding: 22px 0 0; border-top: 1px solid var(--line); border-left: 0; }
  .pantry-layout { grid-template-columns: 1fr; }
}
@media (max-width: 700px) {
  .hero { padding: 64px 20px 80px; }
  .recommendations { padding: 80px 20px; }
  .foryou-section { padding: 68px 20px 0; }
  .weather-section { padding: 20px 20px 0; }
  .moments { padding: 0 20px 80px; }
  .taste-section,
  .dessert-section,
  .week-section,
  .pantry-section { padding: 0 20px 80px; }
  .community { margin: 0 20px 80px; padding: 36px 28px; }
  .hero-actions { flex-wrap: wrap; gap: 22px; }
  .pillars { gap: 18px; flex-wrap: wrap; }
  .food-grid { grid-template-columns: 1fr; }
  .food-photo { height: 200px; }
  .moment-card { min-height: 320px; padding: 24px; }
  .stat-list { gap: 18px 30px; }
  .stat strong { font-size: 32px; }
  .stats-band { padding: 22px; }
  .site-footer .page-shell { padding: 0 20px; }
  .footer-row { flex-direction: column; align-items: flex-start; gap: 12px; }
}
@media (prefers-reduced-motion: reduce) {
  .wordmark, .wordmark-halo { animation: none !important; }
  .moment-card, .moment-cta :deep(svg) { transition: none; }
}
</style>
