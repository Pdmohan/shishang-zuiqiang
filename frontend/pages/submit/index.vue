<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell submit-main">
      <PageHero
        eyebrow="Community recipe"
        title="投稿一道菜"
        lead="把家里的拿手菜、宿舍小锅菜或家乡味道写进校园菜谱库。提交后会进入后台审核，通过后所有人都能看见。"
        icon="i-ri-quill-pen-line"
        :stats="[
          { value: submissions.length, label: '次投稿' },
          { value: pendingCount, label: '待审核' },
          { value: approvedCount, label: '已收录' },
        ]"
      />

      <div v-if="authReady && !user" class="login-panel reveal">
        <span class="login-icon"><UIcon name="i-ri-quill-pen-line" size="30" /></span>
        <p class="panel-kicker">Write it down</p>
        <h2>登录后投稿你的拿手菜</h2>
        <p>投稿需要绑定账号，方便后台审核时联系你，也能在账号里查看审核状态。</p>
        <button type="button" @click="openAuthModal('login')">登录 / 注册</button>
      </div>

      <template v-else-if="user">
        <section class="submit-layout reveal">
          <form class="recipe-form" @submit.prevent="submitRecipe">
            <div class="form-head">
              <div>
                <p class="panel-kicker">Recipe draft</p>
                <h2>菜谱内容</h2>
              </div>
              <span>带 * 为必填</span>
            </div>

            <div class="form-grid">
              <label class="field full">
                <span>菜名 *</span>
                <input v-model.trim="form.name" maxlength="40" placeholder="例如：宿舍版番茄牛腩">
              </label>
              <label class="field">
                <span>分类 *</span>
                <select v-model="form.category">
                  <option v-for="category in categories" :key="category.id" :value="category.id">
                    {{ category.name }}
                  </option>
                </select>
              </label>
              <label class="field">
                <span>难度 *</span>
                <select v-model="form.difficulty">
                  <option value="easy">新手友好</option>
                  <option value="medium">需要些功夫</option>
                  <option value="hard">挑战进阶</option>
                </select>
              </label>
              <label class="field">
                <span>耗时（分钟）*</span>
                <input v-model.number="form.time" type="number" min="5" max="480">
              </label>
              <label class="field">
                <span>推荐人数 *</span>
                <input v-model.number="form.servings" type="number" min="1" max="20">
              </label>
              <label class="field">
                <span>口味</span>
                <input v-model.trim="form.taste" maxlength="20" placeholder="例如：酸甜微辣">
              </label>
              <label class="field full">
                <span>一句话简介 * <em>{{ form.summary.length }}/200</em></span>
                <textarea v-model.trim="form.summary" rows="2" maxlength="200" placeholder="这道菜最值得做的一点是什么？" />
              </label>
            </div>

            <div class="form-section">
              <div class="section-head">
                <div>
                  <h3>成品照片</h3>
                  <p>可选，一张就够。支持 JPG / PNG / WebP，不超过 8MB。</p>
                </div>
                <button v-if="form.image" type="button" @click="pickPhoto">换一张</button>
              </div>

              <div
                v-if="!form.image"
                class="photo-drop"
                :class="{ 'is-dragging': dragActive, 'is-busy': uploading }"
                @click="pickPhoto"
                @dragover.prevent="dragActive = true"
                @dragleave.prevent="dragActive = false"
                @drop.prevent="onDrop"
              >
                <template v-if="uploading">
                  <span class="photo-spin" aria-hidden="true" />
                  <strong>正在上传…</strong>
                  <small>图片会自动压缩到 1600 像素以内</small>
                </template>
                <template v-else>
                  <UIcon name="i-ri-image-add-line" size="22" />
                  <strong>点击选择照片，或直接拖进来</strong>
                  <small>手机拍的照片会按拍摄方向自动摆正</small>
                </template>
              </div>

              <div v-else class="photo-preview">
                <img :src="form.image" alt="成品照片预览">
                <div class="photo-meta">
                  <span>{{ photoMeta }}</span>
                  <button type="button" @click="removePhoto">移除</button>
                </div>
              </div>

              <p v-if="photoError" class="form-error">{{ photoError }}</p>

              <input
                ref="photoInput"
                class="photo-input"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                @change="onPickChange"
              >
            </div>

            <div class="form-section">
              <div class="section-head">
                <div>
                  <h3>食材 *</h3>
                  <p>至少填写两种，用量可以写“300 克”“2 个”“适量”。</p>
                </div>
                <button type="button" @click="addIngredient">+ 加食材</button>
              </div>

              <div class="ingredient-rows">
                <div v-for="(row, index) in form.ingredients" :key="index" class="ingredient-row">
                  <select v-model="row.id">
                    <option value="">选择食材</option>
                    <option v-for="ingredient in ingredientOptions" :key="ingredient.id" :value="ingredient.id">
                      {{ ingredient.name }} · {{ categoryName(ingredient.category) }}
                    </option>
                  </select>
                  <input v-model.trim="row.amount" maxlength="40" placeholder="用量">
                  <select v-model="row.role">
                    <option value="main">主料</option>
                    <option value="seasoning">辅料 / 调味</option>
                  </select>
                  <button type="button" aria-label="删除食材" @click="form.ingredients.splice(index, 1)">
                    <UIcon name="i-ri-delete-bin-line" size="14" />
                  </button>
                </div>
              </div>
            </div>

            <div class="form-section">
              <div class="section-head">
                <div>
                  <h3>做法 *</h3>
                  <p>至少两步，按顺序写清楚火候和时间。</p>
                </div>
                <button type="button" @click="form.steps.push('')">+ 加步骤</button>
              </div>

              <div class="step-rows">
                <div v-for="(_, index) in form.steps" :key="index" class="step-row">
                  <span>{{ String(index + 1).padStart(2, '0') }}</span>
                  <textarea v-model="form.steps[index]" rows="2" maxlength="240" placeholder="描述这一步要做什么" />
                  <button type="button" aria-label="删除步骤" @click="form.steps.splice(index, 1)">
                    <UIcon name="i-ri-delete-bin-line" size="14" />
                  </button>
                </div>
              </div>
            </div>

            <div class="form-section">
              <div class="section-head">
                <div>
                  <h3>小贴士</h3>
                  <p>可写 0–5 条，审核通过后会显示在菜谱详情里。</p>
                </div>
                <button type="button" @click="form.tips.push('')">+ 加贴士</button>
              </div>

              <div class="step-rows tips">
                <div v-for="(_, index) in form.tips" :key="index" class="step-row">
                  <UIcon name="i-ri-lightbulb-flash-line" size="15" />
                  <textarea v-model="form.tips[index]" rows="1" maxlength="160" placeholder="可选" />
                  <button type="button" aria-label="删除贴士" @click="form.tips.splice(index, 1)">
                    <UIcon name="i-ri-delete-bin-line" size="14" />
                  </button>
                </div>
              </div>
            </div>

            <p v-if="formError" class="form-error">{{ formError }}</p>
            <p v-if="formSuccess" class="form-success">{{ formSuccess }}</p>

            <button type="submit" class="submit-button" :disabled="submitting">
              <UIcon name="i-ri-send-plane-line" size="16" />
              {{ submitting ? '正在提交…' : '提交审核' }}
            </button>
          </form>

          <aside class="submission-history">
            <div class="history-head">
              <div>
                <p class="panel-kicker">My submissions</p>
                <h2>投稿记录</h2>
              </div>
              <button type="button" :disabled="loadingSubmissions" @click="loadSubmissions">刷新</button>
            </div>

            <div v-if="loadingSubmissions" class="history-state">正在读取…</div>
            <div v-else-if="!submissions.length" class="history-state">
              还没有投稿。先从最熟悉的一道菜开始。
            </div>
            <div v-else class="submission-list">
              <article v-for="item in submissions" :key="item.id" class="submission-item">
                <div>
                  <span class="status" :class="item.status">{{ statusText(item.status) }}</span>
                  <strong>{{ item.recipe.name }}</strong>
                  <small>{{ dateText(item.createdAt) }} · {{ recipeCategoryName(item.recipe.category) }}</small>
                </div>
                <NuxtLink v-if="item.status === 'approved' && item.recipeId" :to="`/recipes/${item.recipeId}`">
                  查看
                  <UIcon name="i-ri-arrow-right-line" size="13" />
                </NuxtLink>
                <p v-else-if="item.reviewNote">{{ item.reviewNote }}</p>
              </article>
            </div>

            <div class="review-note">
              <UIcon name="i-ri-shield-check-line" size="18" />
              <p>审核通过后会进入菜谱库；被退回时会保留审核备注，方便修改后重新投稿。</p>
            </div>
          </aside>
        </section>
      </template>
    </main>
  </div>
</template>

<script setup lang="ts">
interface Category {
  id: string
  name: string
}

interface IngredientOption {
  id: string
  name: string
  category: string
}

interface SubmissionItem {
  id: string
  status: 'pending' | 'approved' | 'rejected'
  createdAt: string
  reviewNote?: string
  recipeId?: string
  recipe: {
    name: string
    category: string
  }
}

interface RecipeList {
  status: string
  categories: Category[]
  data: unknown[]
}

interface IngredientList {
  status: string
  categories: Category[]
  data: IngredientOption[]
}

interface SubmissionResponse {
  status: string
  data: SubmissionItem[]
}

interface UploadResponse {
  status: string
  data: {
    url: string
    thumb: string
    width: number
    height: number
    bytes: number
  }
}

const config = useRuntimeConfig()
const { fetchRecipeList, fetchIngredientList } = useCatalogFallback()
const { user, ready: authReady } = useAuth()
const { openAuthModal } = useAuthModal()
const submitting = ref(false)
const loadingSubmissions = ref(false)
const formError = ref('')
const formSuccess = ref('')
const submissions = ref<SubmissionItem[]>([])

// 配图上传（选图即上传，提交表单时只带回填的地址）
const photoInput = ref<HTMLInputElement | null>(null)
const uploading = ref(false)
const dragActive = ref(false)
const photoError = ref('')
const photoMeta = ref('')

const form = reactive({
  name: '',
  category: '',
  difficulty: 'easy',
  time: 30,
  servings: 2,
  taste: '',
  summary: '',
  image: '',
  ingredients: [
    { id: '', amount: '', role: 'main' as 'main' | 'seasoning' },
    { id: '', amount: '', role: 'seasoning' as 'main' | 'seasoning' },
  ],
  steps: ['', ''],
  tips: [''],
})

const { data: recipeData } = await useAsyncData(
  'submit-categories',
  () => fetchRecipeList<RecipeList>(),
)

const { data: ingredientData } = await useAsyncData(
  'submit-ingredients',
  () => fetchIngredientList<IngredientList>(),
)

const categories = computed<Category[]>(() => recipeData.value?.categories ?? [])
const ingredientCategories = computed<Category[]>(() => ingredientData.value?.categories ?? [])
const ingredientOptions = computed<IngredientOption[]>(() => ingredientData.value?.data ?? [])
const pendingCount = computed(() => submissions.value.filter((item: SubmissionItem) => item.status === 'pending').length)
const approvedCount = computed(() => submissions.value.filter((item: SubmissionItem) => item.status === 'approved').length)

watch(
  categories,
  (list: Category[]) => {
    if (list.length && !form.category) form.category = list[0]?.id ?? ''
  },
  { immediate: true },
)

watch(
  () => user.value?.id,
  () => {
    if (user.value) void loadSubmissions()
    else submissions.value = []
  },
  { immediate: true },
)

function categoryName(id: string): string {
  return ingredientCategories.value.find((category: Category) => category.id === id)?.name ?? id
}

function recipeCategoryName(id: string): string {
  return categories.value.find((category: Category) => category.id === id)?.name ?? id
}

function addIngredient() {
  form.ingredients.push({ id: '', amount: '', role: 'main' })
}

function pickPhoto() {
  if (!uploading.value) photoInput.value?.click()
}

function onPickChange(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (file) void uploadPhoto(file)
}

function onDrop(event: DragEvent) {
  dragActive.value = false
  const file = event.dataTransfer?.files?.[0]
  if (file) void uploadPhoto(file)
}

async function uploadPhoto(file: File) {
  photoError.value = ''

  if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
    photoError.value = '只支持 JPG、PNG、WebP 格式的图片。'
    return
  }

  if (file.size > 8 * 1024 * 1024) {
    photoError.value = '图片超过 8MB，请压缩后再上传。'
    return
  }

  uploading.value = true

  try {
    const body = new FormData()
    body.append('file', file)

    const response = await $fetch<UploadResponse>(`${config.public.apiBase}/api/upload.php`, {
      method: 'POST',
      body,
      credentials: 'include',
    })

    form.image = response.data.url
    photoMeta.value = `${Math.round(response.data.bytes / 1024)} KB · ${response.data.width}×${response.data.height}`
  } catch (cause) {
    const message = (cause as { data?: { message?: string } })?.data?.message
    photoError.value = typeof message === 'string' ? message : '图片上传失败，请重试。'
  } finally {
    uploading.value = false
  }
}

function removePhoto() {
  form.image = ''
  photoMeta.value = ''
  photoError.value = ''
}

function statusText(status: SubmissionItem['status']): string {
  if (status === 'approved') return '已收录'
  if (status === 'rejected') return '已退回'
  return '审核中'
}

function dateText(value: string): string {
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return ''

  return new Intl.DateTimeFormat('zh-CN', { month: 'short', day: 'numeric' }).format(date)
}

function resetForm() {
  form.name = ''
  form.summary = ''
  form.taste = ''
  form.time = 30
  form.servings = 2
  form.difficulty = 'easy'
  form.image = ''
  form.ingredients = [
    { id: '', amount: '', role: 'main' },
    { id: '', amount: '', role: 'seasoning' },
  ]
  form.steps = ['', '']
  form.tips = ['']
  photoMeta.value = ''
  photoError.value = ''
}

async function submitRecipe() {
  if (!user.value) {
    openAuthModal('login')
    return
  }

  formError.value = ''
  formSuccess.value = ''
  submitting.value = true

  try {
    await $fetch(`${config.public.apiBase}/api/submissions.php`, {
      method: 'POST',
      body: {
        name: form.name,
        category: form.category,
        difficulty: form.difficulty,
        time: form.time,
        servings: form.servings,
        taste: form.taste,
        summary: form.summary,
        image: form.image,
        ingredients: form.ingredients,
        steps: form.steps,
        tips: form.tips,
      },
      credentials: 'include',
    })
    formSuccess.value = '投稿已提交，审核通过后会出现在菜谱库。'
    resetForm()
    await loadSubmissions()
  } catch (cause) {
    const message = (cause as { data?: { message?: string } })?.data?.message
    formError.value = typeof message === 'string' ? message : '投稿失败，请检查必填项。'
  } finally {
    submitting.value = false
  }
}

async function loadSubmissions() {
  if (!user.value) return

  loadingSubmissions.value = true

  try {
    const response = await $fetch<SubmissionResponse>(`${config.public.apiBase}/api/submissions.php`, {
      credentials: 'include',
    })
    submissions.value = response.data
  } catch {
    submissions.value = []
  } finally {
    loadingSubmissions.value = false
  }
}

useHead({ title: '投稿菜谱 · 食上最强' })
</script>

<style scoped>
.submit-main {
  padding-top: 0;
  padding-bottom: 120px;
}

.login-panel {
  display: grid;
  justify-items: start;
  gap: 10px;
  padding: 38px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(360px 220px at 0% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.login-icon {
  display: grid;
  width: 58px;
  height: 58px;
  margin-bottom: 8px;
  place-items: center;
  border-radius: 18px;
  background: var(--gold-soft);
  color: var(--gold);
}

.panel-kicker {
  margin: 0 0 4px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.login-panel h2 {
  margin: 0;
  font-size: 29px;
  letter-spacing: -0.035em;
}

.login-panel p:not(.panel-kicker) {
  max-width: 520px;
  margin: 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.7;
}

.login-panel button {
  height: 36px;
  margin-top: 8px;
  padding: 0 13px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.submit-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.45fr) minmax(280px, 0.55fr);
  gap: 18px;
  align-items: start;
}

.recipe-form,
.submission-history {
  padding: 22px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background: var(--surface-soft);
}

.form-head,
.history-head,
.section-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 18px;
}

.form-head {
  margin-bottom: 16px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--line);
}

.form-head h2,
.history-head h2 {
  margin: 0;
  font-size: 24px;
  letter-spacing: -0.03em;
}

.form-head > span {
  color: var(--faint);
  font-size: 12px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.photo-input {
  display: none;
}

.photo-drop {
  display: grid;
  justify-items: center;
  gap: 6px;
  margin-top: 10px;
  padding: 22px 16px;
  border: 1px dashed var(--line);
  border-radius: 14px;
  background: var(--surface);
  color: var(--muted);
  cursor: pointer;
  transition: border-color 0.18s ease, background 0.18s ease, color 0.18s ease;
}

.photo-drop:hover,
.photo-drop.is-dragging {
  border-color: var(--accent);
  background: var(--accent-soft, var(--surface-soft));
  color: var(--accent);
}

.photo-drop.is-busy {
  cursor: progress;
  color: var(--muted);
}

.photo-drop strong {
  color: var(--text);
  font-size: 12px;
  font-weight: 600;
}

.photo-drop small {
  color: var(--faint);
  font-size: 12px;
}

.photo-spin {
  width: 20px;
  height: 20px;
  border: 2px solid var(--line);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: photo-rotate 0.8s linear infinite;
}

@keyframes photo-rotate {
  to { transform: rotate(360deg); }
}

.photo-preview {
  margin-top: 10px;
  overflow: hidden;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--surface);
}

.photo-preview img {
  display: block;
  width: 100%;
  max-height: 320px;
  /* 让投稿人看到完整画面，避免误以为上传时被裁过 */
  object-fit: contain;
  background: var(--surface-soft);
}

.photo-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 8px 12px;
  border-top: 1px solid var(--line);
}

.photo-meta span {
  color: var(--faint);
  font-size: 12px;
}

.photo-meta button {
  padding: 4px 10px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--muted);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.photo-meta button:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.field {
  display: grid;
  gap: 5px;
}

.field.full {
  grid-column: 1 / -1;
}

.field > span,
.section-head p {
  color: var(--faint);
  font-size: 12px;
}

.field > span em {
  float: right;
  font-style: normal;
}

.field input,
.field select,
.field textarea,
.ingredient-row select,
.ingredient-row input,
.step-row textarea {
  width: 100%;
  box-sizing: border-box;
  padding: 8px 10px;
  border: 1px solid var(--line);
  border-radius: 9px;
  outline: none;
  background: var(--surface);
  color: var(--text);
  font: inherit;
  font-size: 12px;
}

.field textarea,
.step-row textarea {
  resize: vertical;
  line-height: 1.55;
}

.field input:focus,
.field select:focus,
.field textarea:focus,
.ingredient-row select:focus,
.ingredient-row input:focus,
.step-row textarea:focus {
  border-color: var(--accent);
}

.form-section {
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px solid var(--line);
}

.section-head {
  margin-bottom: 10px;
}

.section-head h3 {
  margin: 0;
  font-size: 14px;
}

.section-head p {
  margin: 4px 0 0;
}

.section-head button {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
  white-space: nowrap;
}

.ingredient-rows,
.step-rows {
  display: grid;
  gap: 5px;
}

.ingredient-row {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(0, 0.9fr) 105px 28px;
  gap: 5px;
  align-items: center;
}

.ingredient-row > button,
.step-row > button {
  display: grid;
  width: 28px;
  height: 28px;
  padding: 0;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 8px;
  background: transparent;
  color: var(--faint);
  cursor: pointer;
}

.step-row {
  display: grid;
  grid-template-columns: 24px minmax(0, 1fr) 28px;
  gap: 6px;
  align-items: start;
}

.step-row > span {
  padding-top: 8px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
}

.step-rows.tips .step-row {
  grid-template-columns: 24px minmax(0, 1fr) 28px;
}

.step-rows.tips :deep(.iconify) {
  margin-top: 7px;
  color: var(--gold);
}

.form-error,
.form-success {
  margin: 12px 0 0;
  font-size: 12px;
}

.form-error {
  color: var(--danger);
}

.form-success {
  color: var(--accent);
}

.submit-button {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 38px;
  margin-top: 16px;
  padding: 0 15px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.submit-button:disabled {
  opacity: 0.55;
  cursor: default;
}

.submission-history {
  position: sticky;
  top: 92px;
}

.history-head {
  margin-bottom: 13px;
}

.history-head button {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.history-state {
  padding: 16px;
  border: 1px dashed var(--line-strong);
  border-radius: 12px;
  color: var(--faint);
  font-size: 12px;
}

.submission-list {
  display: grid;
  gap: 5px;
}

.submission-item {
  padding: 10px;
  border: 1px solid var(--line);
  border-radius: 11px;
  background: var(--surface);
}

.submission-item strong {
  display: block;
  margin-top: 5px;
  font-size: 12px;
}

.submission-item small {
  display: block;
  margin-top: 3px;
  color: var(--faint);
  font-size: 12px;
}

.status {
  display: inline-flex;
  padding: 3px 6px;
  border-radius: 999px;
  font-size: 12px;
}

.status.pending {
  background: var(--gold-soft);
  color: var(--gold);
}

.status.approved {
  background: color-mix(in srgb, var(--accent) 10%, transparent);
  color: var(--accent);
}

.status.rejected {
  background: var(--danger-bg);
  color: var(--danger);
}

.submission-item a {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  margin-top: 7px;
  color: var(--accent);
  font-size: 12px;
  text-decoration: none;
}

.submission-item p {
  margin: 6px 0 0;
  color: var(--faint);
  font-size: 12px;
  line-height: 1.5;
}

.review-note {
  display: flex;
  gap: 8px;
  margin-top: 14px;
  padding-top: 13px;
  border-top: 1px solid var(--line);
  color: var(--faint);
}

.review-note :deep(.iconify) {
  flex: none;
  color: var(--gold);
}

.review-note p {
  margin: 0;
  font-size: 12px;
  line-height: 1.6;
}

@media (max-width: 1000px) {
  .submit-layout {
    grid-template-columns: 1fr;
  }

  .submission-history {
    position: static;
  }
}

@media (max-width: 700px) {
  .form-grid {
    grid-template-columns: 1fr;
  }

  .ingredient-row {
    grid-template-columns: 1fr 1fr;
  }

  .ingredient-row > select:last-of-type {
    grid-column: 1 / 2;
  }
}

@media (max-width: 560px) {
  .submit-main {
    padding-bottom: 80px;
  }

  .recipe-form,
  .submission-history {
    padding: 16px;
  }

  .form-head,
  .history-head,
  .section-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 6px;
  }
}
</style>
