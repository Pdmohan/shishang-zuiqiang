<template>
  <div class="site">
    <SiteHeader />

    <main class="site-shell meetups-main">
      <PageHero
        eyebrow="Meal together"
        title="拼饭广场"
        lead="一个人不知道吃什么，就发一条拼饭邀请。定好食堂、时间和人数，等同校同学一起加入。"
        icon="i-ri-group-line"
        :stats="[
          { value: openCount, label: '场可加入' },
          { value: myMeetups.length, label: '场与我有关' },
          { value: totalParticipants, label: '人准备吃饭' },
        ]"
      >
        <template #actions>
          <button v-if="!user" type="button" class="hero-action" @click="openAuthModal('login')">
            <UIcon name="i-ri-login-box-line" size="16" />
            登录后发起
          </button>
          <button v-else type="button" class="hero-action" @click="focusForm">
            <UIcon name="i-ri-add-line" size="16" />
            发起拼饭
          </button>
        </template>
      </PageHero>

      <div class="meetup-layout">
        <aside id="meetup-form" class="create-card reveal">
          <template v-if="user">
            <div class="create-head">
              <div>
                <p class="panel-kicker">New invitation</p>
                <h2>发起一顿饭</h2>
              </div>
              <UserAvatar :emoji="user.avatarEmoji" :color="user.avatarColor" :size="38" />
            </div>

            <form class="create-form" @submit.prevent="createMeetup">
              <label>
                <span>这顿吃什么 / 主题</span>
                <input v-model.trim="form.title" maxlength="40" placeholder="例如：二食堂川味窗口拼饭">
              </label>
              <label>
                <span>在哪儿</span>
                <input v-model.trim="form.place" maxlength="60" placeholder="例如：二食堂二楼川味窗口">
              </label>
              <label>
                <span>什么时候</span>
                <input v-model="form.dateTime" type="datetime-local" :min="minDateTime">
              </label>
              <div class="form-row">
                <label>
                  <span>最多几人</span>
                  <input v-model.number="form.maxPeople" type="number" min="2" max="12">
                </label>
                <label>
                  <span>口味标签</span>
                  <select v-model="form.taste">
                    <option value="">不限</option>
                    <option value="香辣">香辣</option>
                    <option value="酸甜">酸甜</option>
                    <option value="清爽">清爽</option>
                    <option value="鲜香">鲜香</option>
                  </select>
                </label>
              </div>
              <label>
                <span>留句话 <em>{{ form.note.length }}/160</em></span>
                <textarea v-model.trim="form.note" rows="3" maxlength="160" placeholder="例如：想试试新出的宫保鸡丁，欢迎口味接近的同学。" />
              </label>
              <p v-if="formError" class="form-error">{{ formError }}</p>
              <button type="submit" class="create-submit" :disabled="submitting">
                {{ submitting ? '正在发布…' : '发布拼饭邀请' }}
              </button>
            </form>
          </template>

          <template v-else>
            <div class="login-card">
              <span class="login-icon"><UIcon name="i-ri-group-line" size="27" /></span>
              <p class="panel-kicker">Join the table</p>
              <h2>登录后，和同学一起吃</h2>
              <p>登录后可以发起拼饭、加入邀请，也能看到自己参与过的饭局。</p>
              <button type="button" @click="openAuthModal('login')">登录 / 注册</button>
            </div>
          </template>
        </aside>

        <section class="meetup-list">
          <div class="list-head">
            <div>
              <p class="panel-kicker">Campus invitations</p>
              <h2>最近想吃饭的人</h2>
            </div>
            <span>{{ filteredMeetups.length }} 场</span>
          </div>

          <div class="list-filters">
            <button
              v-for="option in filters"
              :key="option.id"
              type="button"
              :class="{ active: filter === option.id }"
              @click="filter = option.id"
            >
              {{ option.label }}
            </button>
          </div>

          <div v-if="loading" class="meetup-state">正在读取拼饭邀请…</div>
          <div v-else-if="error" class="meetup-state">拼饭广场暂时无法读取。</div>
          <div v-else-if="!filteredMeetups.length" class="meetup-state">
            <UIcon name="i-ri-table-line" size="24" />
            <p>{{ user ? '还没有符合条件的拼饭邀请。' : '登录后就能看到和你有关的拼饭。' }}</p>
            <button v-if="user" type="button" @click="focusForm">发起第一场</button>
          </div>

          <TransitionGroup v-else name="meetup-card" tag="div" class="meetup-grid">
            <article
              v-for="item in filteredMeetups"
              :key="item.id"
              class="meetup-card"
              :class="{ past: item.isPast, cancelled: item.status === 'cancelled' }"
            >
              <header>
                <div class="host-line">
                  <UserAvatar :emoji="item.participants[0]?.avatarEmoji ?? '食'" :color="item.participants[0]?.avatarColor ?? 'sage'" :size="32" />
                  <div>
                    <strong>{{ item.hostName }}</strong>
                    <span>{{ item.taste || '口味不限' }}</span>
                  </div>
                </div>
                <span class="status-pill" :class="statusClass(item)">
                  {{ statusText(item) }}
                </span>
              </header>

              <h3>{{ item.title }}</h3>
              <p class="meetup-note">{{ item.note || '没有额外备注，直接来就好。' }}</p>

              <div class="meetup-facts">
                <span><UIcon name="i-ri-map-pin-line" size="13" />{{ item.place }}</span>
                <span><UIcon name="i-ri-calendar-line" size="13" />{{ dateText(item.dateTime) }}</span>
                <span><UIcon name="i-ri-group-line" size="13" />{{ item.participantCount }} / {{ item.maxPeople }} 人</span>
              </div>

              <div class="participant-row">
                <div class="avatar-stack">
                  <UserAvatar
                    v-for="participant in item.participants.slice(0, 4)"
                    :key="participant.id"
                    :emoji="participant.avatarEmoji"
                    :color="participant.avatarColor"
                    :size="25"
                  />
                  <span v-if="item.participantCount > 4">+{{ item.participantCount - 4 }}</span>
                </div>
                <small>{{ capacityText(item) }}</small>
              </div>

              <footer>
                <span v-if="item.participantCount >= item.maxPeople && !isJoined(item)">已经满员</span>
                <span v-else-if="item.isPast">这场饭已经结束了</span>
                <span v-else-if="item.status === 'cancelled'">发起人已取消</span>
                <span v-else>还差 {{ item.maxPeople - item.participantCount }} 人</span>

                <div class="card-actions">
                  <button
                    v-if="user && item.status === 'open' && !item.isPast && !isJoined(item)"
                    type="button"
                    :disabled="item.participantCount >= item.maxPeople || actionPending === item.id"
                    @click="meetupAction(item, 'join')"
                  >
                    加入拼饭
                  </button>
                  <button
                    v-if="user && item.status === 'open' && isJoined(item) && item.hostId !== user.id"
                    type="button"
                    class="secondary"
                    :disabled="actionPending === item.id"
                    @click="meetupAction(item, 'leave')"
                  >
                    退出
                  </button>
                  <button
                    v-if="user && item.hostId === user.id && item.status === 'open'"
                    type="button"
                    class="danger"
                    :disabled="actionPending === item.id"
                    @click="meetupAction(item, 'cancel')"
                  >
                    取消邀请
                  </button>
                  <NuxtLink v-if="!user" :to="{ path: '/meetups' }" @click.prevent="openAuthModal('login')">
                    登录后加入
                  </NuxtLink>
                </div>
              </footer>
            </article>
          </TransitionGroup>
        </section>
      </div>
    </main>
  </div>
</template>

<script setup lang="ts">
interface MeetupParticipant {
  id: string
  displayName: string
  avatarEmoji: string
  avatarColor: string
}

interface MeetupItem {
  id: string
  title: string
  place: string
  dateTime: string
  maxPeople: number
  taste: string
  note: string
  hostId: string
  hostName: string
  participants: MeetupParticipant[]
  participantCount: number
  status: 'open' | 'cancelled'
  createdAt: string
  isPast: boolean
}

interface MeetupResponse {
  status: string
  data: MeetupItem[]
}

const config = useRuntimeConfig()
const { user } = useAuth()
const { openAuthModal } = useAuthModal()
const meetups = ref<MeetupItem[]>([])
const loading = ref(true)
const error = ref(false)
const submitting = ref(false)
const formError = ref('')
const actionPending = ref('')
const filter = ref<'all' | 'open' | 'mine' | 'joined'>('all')
const minDateTime = ref('')

const form = reactive({
  title: '',
  place: '',
  dateTime: '',
  maxPeople: 4,
  taste: '',
  note: '',
})

const filters = [
  { id: 'all' as const, label: '全部邀请' },
  { id: 'open' as const, label: '还能加入' },
  { id: 'mine' as const, label: '我发起的' },
  { id: 'joined' as const, label: '我加入的' },
]

const openCount = computed(() => meetups.value.filter((item: MeetupItem) => item.status === 'open' && !item.isPast).length)
const myMeetups = computed(() => user.value ? meetups.value.filter((item: MeetupItem) => isJoined(item)) : [])
const totalParticipants = computed(() => new Set(
  meetups.value.flatMap((item: MeetupItem) => item.participants.map((participant: MeetupParticipant) => participant.id)),
).size)

const filteredMeetups = computed(() => meetups.value.filter((item: MeetupItem) => {
  if (filter.value === 'open') return item.status === 'open' && !item.isPast
  if (filter.value === 'mine') return item.hostId === user.value?.id
  if (filter.value === 'joined') return isJoined(item)
  return true
}))

function isJoined(item: MeetupItem): boolean {
  return Boolean(user.value && item.participants.some(participant => participant.id === user.value?.id))
}

function statusText(item: MeetupItem): string {
  if (item.status === 'cancelled') return '已取消'
  if (item.isPast) return '已结束'
  if (item.participantCount >= item.maxPeople) return '已满员'
  return '可加入'
}

function statusClass(item: MeetupItem): string {
  if (item.status === 'cancelled' || item.isPast) return 'past'
  if (item.participantCount >= item.maxPeople) return 'full'
  return 'open'
}

function capacityText(item: MeetupItem): string {
  if (item.participantCount >= item.maxPeople) return '人数已齐'
  return `还有 ${item.maxPeople - item.participantCount} 个位置`
}

function dateText(value: string): string {
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value

  return new Intl.DateTimeFormat('zh-CN', {
    month: 'numeric',
    day: 'numeric',
    weekday: 'short',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date)
}

function toLocalDateTime(value: Date): string {
  const pad = (number: number) => String(number).padStart(2, '0')
  return `${value.getFullYear()}-${pad(value.getMonth() + 1)}-${pad(value.getDate())}T${pad(value.getHours())}:${pad(value.getMinutes())}`
}

async function loadMeetups() {
  loading.value = true
  error.value = false

  try {
    const response = await $fetch<MeetupResponse>(`${config.public.apiBase}/api/meetups.php`)
    meetups.value = response.data
  } catch {
    error.value = true
  } finally {
    loading.value = false
  }
}

async function createMeetup() {
  if (!user.value) {
    openAuthModal('login')
    return
  }

  formError.value = ''
  submitting.value = true
  const parsedDate = new Date(form.dateTime)

  if (Number.isNaN(parsedDate.getTime())) {
    formError.value = '请选择有效的拼饭时间。'
    submitting.value = false
    return
  }

  try {
    await $fetch(`${config.public.apiBase}/api/meetups.php`, {
      method: 'POST',
      body: {
        action: 'create',
        title: form.title,
        place: form.place,
        dateTime: parsedDate.toISOString(),
        maxPeople: form.maxPeople,
        taste: form.taste,
        note: form.note,
      },
      credentials: 'include',
    })
    form.title = ''
    form.place = ''
    form.note = ''
    form.taste = ''
    await loadMeetups()
  } catch (cause) {
    const message = (cause as { data?: { message?: string } })?.data?.message
    formError.value = typeof message === 'string' ? message : '发布失败，请检查时间与人数。'
  } finally {
    submitting.value = false
  }
}

async function meetupAction(item: MeetupItem, action: 'join' | 'leave' | 'cancel') {
  if (!user.value) {
    openAuthModal('login')
    return
  }

  actionPending.value = item.id

  try {
    await $fetch(`${config.public.apiBase}/api/meetups.php`, {
      method: 'POST',
      body: { action, id: item.id },
      credentials: 'include',
    })
    await loadMeetups()
  } catch {
    // 服务端错误信息不改变列表，下次刷新会同步
  } finally {
    actionPending.value = ''
  }
}

function focusForm() {
  document.getElementById('meetup-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

onMounted(() => {
  const minimum = new Date(Date.now() + 10 * 60000)
  minDateTime.value = toLocalDateTime(minimum)
  const tomorrow = new Date()
  tomorrow.setDate(tomorrow.getDate() + 1)
  tomorrow.setHours(12, 0, 0, 0)
  form.dateTime = toLocalDateTime(tomorrow)
  void loadMeetups()
})

useHead({ title: '拼饭广场 · 食上最强' })
</script>

<style scoped>
.meetups-main {
  padding-top: 0;
  padding-bottom: 120px;
}

.hero-action {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 40px;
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

.meetup-layout {
  display: grid;
  grid-template-columns: minmax(300px, 0.62fr) minmax(0, 1.38fr);
  gap: 18px;
  align-items: start;
}

.create-card {
  position: sticky;
  top: 92px;
  padding: 20px;
  border: 1px solid var(--line);
  border-radius: 22px;
  background:
    radial-gradient(280px 180px at 100% 0%, var(--gold-soft), transparent 72%),
    var(--surface-soft);
}

.create-head,
.list-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  margin-bottom: 14px;
}

.panel-kicker {
  margin: 0 0 4px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.create-head h2,
.list-head h2 {
  margin: 0;
  font-size: 23px;
  letter-spacing: -0.03em;
}

.create-form {
  display: grid;
  gap: 10px;
}

.create-form label {
  display: grid;
  gap: 5px;
}

.create-form label > span {
  color: var(--faint);
  font-size: 12px;
}

.create-form label > span em {
  float: right;
  font-style: normal;
}

.create-form input,
.create-form select,
.create-form textarea {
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

.create-form input:focus,
.create-form select:focus,
.create-form textarea:focus {
  border-color: var(--accent);
}

.create-form textarea {
  resize: vertical;
  line-height: 1.55;
}

.form-row {
  display: grid;
  grid-template-columns: 0.8fr 1.2fr;
  gap: 8px;
}

.form-error {
  margin: 0;
  color: var(--danger);
  font-size: 12px;
}

.create-submit {
  height: 36px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.create-submit:disabled {
  opacity: 0.55;
}

.login-card {
  min-height: 280px;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  justify-content: center;
}

.login-icon {
  display: grid;
  width: 50px;
  height: 50px;
  margin-bottom: 16px;
  place-items: center;
  border-radius: 15px;
  background: var(--gold-soft);
  color: var(--gold);
}

.login-card h2 {
  margin: 0;
  font-size: 25px;
  letter-spacing: -0.035em;
}

.login-card p:not(.panel-kicker) {
  margin: 9px 0 16px;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.65;
}

.login-card > button {
  height: 34px;
  padding: 0 12px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.meetup-list {
  min-width: 0;
}

.list-head > span {
  color: var(--faint);
  font-size: 12px;
}

.list-filters {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  margin-bottom: 13px;
  padding-bottom: 13px;
  border-bottom: 1px solid var(--line);
}

.list-filters button {
  padding: 5px 8px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--faint);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.list-filters button.active {
  border-color: var(--accent);
  background: color-mix(in srgb, var(--accent) 8%, transparent);
  color: var(--accent);
}

.meetup-state {
  display: grid;
  justify-items: start;
  gap: 9px;
  padding: 30px;
  border: 1px dashed var(--line-strong);
  border-radius: 16px;
  color: var(--faint);
  font-size: 12px;
}

.meetup-state p {
  margin: 0;
}

.meetup-state button {
  padding: 6px 9px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.meetup-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 9px;
}

.meetup-card {
  display: flex;
  flex-direction: column;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: 17px;
  background: var(--surface-soft);
  transition: border-color 0.2s ease, transform 0.2s ease;
}

.meetup-card:hover {
  border-color: color-mix(in srgb, var(--accent) 35%, var(--line));
  transform: translateY(-2px);
}

.meetup-card.past,
.meetup-card.cancelled {
  opacity: 0.55;
}

.meetup-card header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.host-line {
  display: flex;
  align-items: center;
  gap: 8px;
}

.host-line strong {
  display: block;
  font-size: 12px;
}

.host-line span {
  display: block;
  margin-top: 2px;
  color: var(--faint);
  font-size: 12px;
}

.status-pill {
  padding: 4px 7px;
  border-radius: 999px;
  font-size: 12px;
}

.status-pill.open {
  background: color-mix(in srgb, var(--accent) 10%, transparent);
  color: var(--accent);
}

.status-pill.full {
  background: var(--gold-soft);
  color: var(--gold);
}

.status-pill.past {
  background: var(--surface);
  color: var(--faint);
}

.meetup-card h3 {
  margin: 15px 0 0;
  font-size: 20px;
  letter-spacing: -0.025em;
}

.meetup-note {
  display: -webkit-box;
  overflow: hidden;
  margin: 7px 0 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.6;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
}

.meetup-facts {
  display: grid;
  gap: 5px;
  margin-top: 12px;
  padding-top: 10px;
  border-top: 1px solid var(--line);
}

.meetup-facts span {
  display: flex;
  align-items: center;
  gap: 5px;
  color: var(--faint);
  font-size: 12px;
}

.participant-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: 12px;
}

.avatar-stack {
  display: flex;
  align-items: center;
}

.avatar-stack > :deep(*) {
  margin-right: -6px;
  border: 2px solid var(--bg);
  border-radius: 50%;
}

.avatar-stack > span {
  display: grid;
  width: 25px;
  height: 25px;
  margin-left: 8px;
  place-items: center;
  border-radius: 50%;
  background: var(--surface);
  color: var(--faint);
  font-size: 12px;
}

.participant-row small {
  color: var(--faint);
  font-size: 12px;
}

.meetup-card footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-top: 13px;
}

.meetup-card footer > span {
  color: var(--faint);
  font-size: 12px;
}

.card-actions {
  display: flex;
  gap: 4px;
}

.card-actions button,
.card-actions a {
  height: 27px;
  padding: 0 8px;
  border: 1px solid var(--accent);
  border-radius: 999px;
  background: var(--accent);
  color: var(--on-accent);
  font: inherit;
  font-size: 12px;
  text-decoration: none;
  cursor: pointer;
}

.card-actions button.secondary {
  border-color: var(--line-strong);
  background: transparent;
  color: var(--muted);
}

.card-actions button.danger {
  border-color: var(--danger-border);
  background: transparent;
  color: var(--danger);
}

.card-actions button:disabled {
  opacity: 0.45;
  cursor: default;
}

.meetup-card-enter-active,
.meetup-card-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.meetup-card-enter-from,
.meetup-card-leave-to {
  opacity: 0;
  transform: translateY(6px);
}

@media (max-width: 1000px) {
  .meetup-layout {
    grid-template-columns: 1fr;
  }

  .create-card {
    position: static;
  }
}

@media (max-width: 700px) {
  .meetup-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .meetups-main {
    padding-bottom: 80px;
  }

  .create-card {
    padding: 16px;
  }

  .form-row {
    grid-template-columns: 1fr;
  }

  .meetup-card footer {
    align-items: flex-start;
    flex-direction: column;
  }
}

@media (prefers-reduced-motion: reduce) {
  .meetup-card,
  .meetup-card-enter-active,
  .meetup-card-leave-active {
    transition: none;
  }
}
</style>
