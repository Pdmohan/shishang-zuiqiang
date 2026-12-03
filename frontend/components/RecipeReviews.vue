<template>
  <section class="recipe-reviews reveal">
    <div class="review-head">
      <div>
        <p class="panel-kicker">Campus reviews</p>
        <h2>吃过的人怎么说</h2>
        <p>评分和心得会进入本周榜单，也会帮下一位同学做决定。</p>
      </div>
      <div v-if="summary.count" class="review-score">
        <strong>{{ summary.average }}</strong>
        <div>
          <span class="stars" aria-hidden="true">
            <UIcon v-for="index in 5" :key="index" :name="index <= Math.round(summary.average) ? 'i-ri-star-fill' : 'i-ri-star-line'" size="12" />
          </span>
          <small>{{ summary.count }} 条评价</small>
        </div>
      </div>
    </div>

    <div v-if="summary.count" class="review-distribution">
      <div v-for="(count, rating) in distributionRows" :key="rating" class="distribution-row">
        <span>{{ rating }} 星</span>
        <i><b :style="{ width: `${distributionWidth(count)}%` }" /></i>
        <em>{{ count }}</em>
      </div>
    </div>

    <div class="review-layout">
      <div class="review-list">
        <div v-if="pending" class="review-state">正在读取评价…</div>
        <div v-else-if="!reviews.length" class="review-empty">
          <UIcon name="i-ri-chat-smile-2-line" size="22" />
          <p>还没有评价，做过后可以留下第一条校园心得。</p>
        </div>
        <TransitionGroup v-else name="review-item" tag="div" class="review-items">
          <article v-for="review in reviews" :key="review.id" class="review-item">
            <UserAvatar :emoji="review.avatarEmoji" :color="review.avatarColor" :size="34" />
            <div>
              <div class="review-user">
                <strong>{{ review.displayName }}</strong>
                <span>
                  <UIcon v-for="index in 5" :key="index" :name="index <= review.rating ? 'i-ri-star-fill' : 'i-ri-star-line'" size="11" />
                </span>
                <time :datetime="review.updatedAt">{{ dateText(review.updatedAt) }}</time>
              </div>
              <p>{{ review.comment || '只留下了评分，没有写文字。' }}</p>
            </div>
          </article>
        </TransitionGroup>
      </div>

      <aside class="review-form-card">
        <template v-if="user">
          <div class="form-head">
            <span>{{ myReview ? '更新你的评价' : '留下你的评价' }}</span>
            <small v-if="myReview">已评价过</small>
          </div>
          <div class="rating-picker" role="group" aria-label="选择评分">
            <button
              v-for="rating in 5"
              :key="rating"
              type="button"
              :class="{ active: rating <= form.rating }"
              :aria-label="`${rating} 星`"
              :aria-pressed="rating === form.rating"
              @click="form.rating = rating"
            >
              <UIcon :name="rating <= form.rating ? 'i-ri-star-fill' : 'i-ri-star-line'" size="17" />
            </button>
            <span>{{ form.rating }} 星</span>
          </div>
          <textarea
            v-model.trim="form.comment"
            rows="3"
            maxlength="300"
            :placeholder="`${recipeName} 吃起来怎么样？`"
          />
          <p v-if="formError" class="form-error">{{ formError }}</p>
          <button type="button" class="submit-review" :disabled="submitting" @click="submitReview">
            {{ submitting ? '正在提交…' : myReview ? '更新评价' : '发布评价' }}
          </button>
        </template>

        <template v-else>
          <UIcon name="i-ri-lock-2-line" size="22" />
          <h3>登录后留下评价</h3>
          <p>每位同学对同一道菜保留一条评价，可以随时更新。</p>
          <button type="button" @click="openAuthModal('login')">登录 / 注册</button>
        </template>
      </aside>
    </div>
  </section>
</template>

<script setup lang="ts">
interface ReviewItem {
  id: string
  recipeId: string
  userId: string
  displayName: string
  avatarEmoji: string
  avatarColor: string
  rating: number
  comment: string
  createdAt: string
  updatedAt: string
}

interface ReviewPayload {
  reviews: ReviewItem[]
  summary: {
    count: number
    average: number
    distribution: Record<string, number>
  }
}

interface ReviewResponse {
  status: string
  data: ReviewPayload
}

const props = defineProps<{
  recipeId: string
  recipeName: string
}>()

const config = useRuntimeConfig()
const { user } = useAuth()
const { openAuthModal } = useAuthModal()
const form = reactive({ rating: 5, comment: '' })
const submitting = ref(false)
const formError = ref('')

const { data, pending, refresh } = await useAsyncData(
  () => `reviews-${props.recipeId}`,
  () => $fetch<ReviewResponse>(`${config.public.apiBase}/api/reviews.php`, {
    query: { recipeId: props.recipeId },
  }).catch(() => ({
    status: 'error',
    data: {
      reviews: [],
      summary: { count: 0, average: 0, distribution: { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 } },
    },
  })),
  { watch: [() => props.recipeId] },
)

const reviews = computed(() => data.value?.data.reviews ?? [])
const summary = computed(() => data.value?.data.summary ?? {
  count: 0,
  average: 0,
  distribution: { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 },
})

const myReview = computed(() => reviews.value.find((review: ReviewItem) => review.userId === user.value?.id) ?? null)

const distributionRows = computed<Record<string, number>>(() => ({
  5: summary.value.distribution['5'] ?? 0,
  4: summary.value.distribution['4'] ?? 0,
  3: summary.value.distribution['3'] ?? 0,
  2: summary.value.distribution['2'] ?? 0,
  1: summary.value.distribution['1'] ?? 0,
}))

function distributionWidth(count: number): number {
  return summary.value.count ? Math.round((count / summary.value.count) * 100) : 0
}

function dateText(value: string): string {
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return ''

  return new Intl.DateTimeFormat('zh-CN', { month: 'short', day: 'numeric' }).format(date)
}

async function submitReview() {
  if (!user.value) {
    openAuthModal('login')
    return
  }

  submitting.value = true
  formError.value = ''

  try {
    await $fetch(`${config.public.apiBase}/api/reviews.php`, {
      method: 'POST',
      body: {
        recipeId: props.recipeId,
        rating: form.rating,
        comment: form.comment,
      },
      credentials: 'include',
    })
    await refresh()
  } catch {
    formError.value = '评价暂时提交失败，请稍后再试。'
  } finally {
    submitting.value = false
  }
}

watch(myReview, (review: ReviewItem | null) => {
  if (!review) return
  form.rating = review.rating
  form.comment = review.comment
}, { immediate: true })
</script>

<style scoped>
.recipe-reviews {
  margin-top: 28px;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(380px 220px at 100% 0%, color-mix(in srgb, var(--gold) 7%, transparent), transparent 72%),
    var(--surface-soft);
}

.review-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
  margin-bottom: 16px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.review-head h2 {
  margin: 0;
  font-size: 27px;
  letter-spacing: -0.035em;
}

.review-head p:not(.panel-kicker) {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 12px;
}

.review-score {
  display: flex;
  align-items: center;
  gap: 12px;
}

.review-score > strong {
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 42px;
  font-style: italic;
  font-weight: 400;
  line-height: 1;
}

.review-score span {
  display: flex;
  gap: 2px;
  color: var(--gold);
}

.review-score small {
  display: block;
  margin-top: 4px;
  color: var(--faint);
  font-size: 12px;
}

.review-distribution {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 10px;
  margin-bottom: 18px;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--surface);
}

.distribution-row {
  display: grid;
  grid-template-columns: 25px minmax(0, 1fr) 18px;
  gap: 5px;
  align-items: center;
  color: var(--faint);
  font-size: 12px;
}

.distribution-row i {
  height: 4px;
  overflow: hidden;
  border-radius: 999px;
  background: var(--line);
}

.distribution-row b {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: linear-gradient(90deg, var(--gold), var(--accent));
  transition: width 0.5s ease;
}

.distribution-row em {
  color: var(--faint);
  font-style: normal;
  text-align: right;
}

.review-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.45fr) minmax(260px, 0.55fr);
  gap: 16px;
}

.review-list {
  min-width: 0;
}

.review-state,
.review-empty {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 22px;
  border: 1px dashed var(--line-strong);
  border-radius: 14px;
  color: var(--faint);
  font-size: 12px;
}

.review-empty p {
  margin: 0;
}

.review-items {
  display: grid;
  gap: 6px;
}

.review-item {
  display: grid;
  grid-template-columns: 34px minmax(0, 1fr);
  gap: 10px;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--surface);
}

.review-user {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px 9px;
}

.review-user strong {
  font-size: 12px;
}

.review-user span {
  display: flex;
  gap: 1px;
  color: var(--gold);
}

.review-user time {
  margin-left: auto;
  color: var(--faint);
  font-size: 12px;
}

.review-item p {
  margin: 6px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.review-form-card {
  display: flex;
  flex-direction: column;
  min-height: 180px;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--surface);
}

.form-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.form-head span {
  font-size: 12px;
  font-weight: 600;
}

.form-head small {
  color: var(--gold);
  font-size: 12px;
}

.rating-picker {
  display: flex;
  align-items: center;
  gap: 2px;
  margin-top: 12px;
}

.rating-picker button {
  display: grid;
  width: 24px;
  height: 24px;
  padding: 0;
  place-items: center;
  border: 0;
  background: transparent;
  color: var(--line-strong);
  cursor: pointer;
}

.rating-picker button.active {
  color: var(--gold);
}

.rating-picker > span {
  margin-left: 5px;
  color: var(--faint);
  font-size: 12px;
}

.review-form-card textarea {
  width: 100%;
  box-sizing: border-box;
  margin-top: 10px;
  padding: 9px 10px;
  border: 1px solid var(--line);
  border-radius: 10px;
  outline: none;
  background: var(--surface-soft);
  color: var(--text);
  font: inherit;
  font-size: 12px;
  line-height: 1.6;
  resize: vertical;
}

.review-form-card textarea:focus {
  border-color: var(--accent);
}

.review-form-card textarea::placeholder {
  color: var(--placeholder);
}

.submit-review,
.review-form-card > button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 33px;
  margin-top: auto;
  padding: 0 12px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.submit-review:disabled {
  opacity: 0.55;
  cursor: default;
}

.review-form-card > h3 {
  margin: 12px 0 0;
  font-size: 17px;
}

.review-form-card > p {
  margin: 6px 0 12px;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.6;
}

.review-form-card > :deep(.iconify) {
  color: var(--gold);
}

.form-error {
  margin: 7px 0 0;
  color: var(--danger);
  font-size: 12px;
}

.review-item-enter-active,
.review-item-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.review-item-enter-from,
.review-item-leave-to {
  opacity: 0;
  transform: translateY(5px);
}

@media (max-width: 820px) {
  .review-layout {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .recipe-reviews {
    padding: 18px;
  }

  .review-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 10px;
  }

  .review-distribution {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .distribution-row b,
  .review-item-enter-active,
  .review-item-leave-active {
    transition: none;
  }
}
</style>
