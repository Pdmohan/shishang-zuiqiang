<template>
  <section v-if="isLoggedIn" class="saved-menus reveal">
    <div class="saved-head">
      <div>
        <p class="panel-kicker">Saved menus</p>
        <h2>我的菜单</h2>
        <p>编排好的搭配存下来，下次直接打开，也可以继续改。</p>
      </div>
      <span class="saved-count">{{ plans.length }} 份</span>
    </div>

    <p v-if="loading && !plans.length" class="saved-state">正在读取菜单…</p>

    <div v-else-if="!plans.length" class="saved-empty">
      <UIcon name="i-ri-bookmark-line" size="18" />
      <span>还没有保存过菜单，在上面挑几道菜，点「保存菜单」。</span>
    </div>

    <ul v-else class="saved-list">
      <li v-for="plan in plans" :key="plan.id" class="saved-item">
        <div class="saved-main">
          <div class="saved-title">
            <strong>{{ plan.name }}</strong>
            <span class="saved-time">{{ plan.totalTime }} 分钟 · {{ plan.items.length }} 道</span>
          </div>
          <div class="saved-chips">
            <span v-for="item in plan.items" :key="item.id" class="saved-chip">{{ item.name }}</span>
          </div>
          <p v-if="plan.note" class="saved-note">{{ plan.note }}</p>
        </div>

        <div class="saved-actions">
          <button type="button" class="saved-link" @click="editPlan(plan)">载入编排</button>
          <button
            type="button"
            class="saved-link danger"
            :disabled="removingId === plan.id"
            @click="handleRemove(plan)"
          >
            {{ removingId === plan.id ? '删除中…' : '删除' }}
          </button>
        </div>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import type { MenuPlan } from '~/composables/useMenuPlan'

const { plans, loading, isLoggedIn, refresh, remove, editPlan } = useMenuPlan()

const removingId = ref('')

onMounted(() => {
  if (isLoggedIn.value) void refresh()
})

async function handleRemove(plan: MenuPlan) {
  removingId.value = plan.id
  await remove(plan.id)
  removingId.value = ''
}
</script>

<style scoped>
.saved-menus {
  margin-bottom: 24px;
  padding: 24px;
  border: 1px solid var(--line);
  border-radius: 24px;
  background:
    radial-gradient(420px 220px at 0% 0%, color-mix(in srgb, var(--gold) 8%, transparent), transparent 72%),
    var(--surface-soft);
}

.saved-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 16px;
}

.panel-kicker {
  margin: 0 0 5px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.saved-head h2 {
  margin: 0;
  font-size: 27px;
  letter-spacing: -0.035em;
}

.saved-head p:not(.panel-kicker) {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 11px;
}

.saved-count {
  flex: none;
  color: var(--faint);
  font-size: 10px;
}

.saved-state,
.saved-empty {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 14px 16px;
  border: 1px dashed var(--line);
  border-radius: 14px;
  color: var(--muted);
  font-size: 12px;
}

.saved-list {
  margin: 0;
  padding: 0;
  list-style: none;
  display: grid;
  gap: 10px;
}

.saved-item {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  padding: 13px 15px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--surface);
}

.saved-main { min-width: 0; }

.saved-title {
  display: flex;
  align-items: baseline;
  gap: 9px;
  flex-wrap: wrap;
}

.saved-title strong { font-size: 13px; }

.saved-time {
  color: var(--faint);
  font-size: 10px;
}

.saved-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  margin-top: 7px;
}

.saved-chip {
  padding: 2px 9px;
  border: 1px solid var(--line-strong, var(--line));
  border-radius: 999px;
  color: var(--muted);
  font-size: 11px;
}

.saved-note {
  margin: 7px 0 0;
  color: var(--muted);
  font-size: 11px;
  line-height: 1.5;
}

.saved-actions {
  display: flex;
  flex: none;
  align-items: center;
  gap: 4px;
}

.saved-link {
  padding: 4px 8px;
  border: none;
  border-radius: 8px;
  background: transparent;
  color: var(--accent);
  font: inherit;
  font-size: 11px;
  cursor: pointer;
  transition: background 0.18s ease, color 0.18s ease;
}

.saved-link:hover {
  background: color-mix(in srgb, var(--accent) 12%, transparent);
}

.saved-link.danger { color: var(--muted); }
.saved-link.danger:hover {
  background: color-mix(in srgb, var(--danger, #c96f5a) 12%, transparent);
  color: var(--danger, #c96f5a);
}
.saved-link:disabled { opacity: 0.5; cursor: not-allowed; }

@media (max-width: 720px) {
  .saved-item { flex-direction: column; gap: 10px; }
  .saved-actions { align-self: flex-end; }
}
</style>
