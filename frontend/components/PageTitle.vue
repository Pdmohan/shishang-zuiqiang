<template>
  <div class="page-title">
    <div class="page-title-text">
      <p class="page-title-eyebrow">{{ eyebrow }}</p>
      <h1 class="page-title-main">{{ title }}</h1>
      <p v-if="desc" class="page-title-desc">{{ desc }}</p>
    </div>
    <div v-if="$slots.actions" class="page-title-actions">
      <slot name="actions" />
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  eyebrow: string
  title: string
  desc?: string
}>()
</script>

<style scoped>
.page-title {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
  margin-bottom: 28px;
  padding-bottom: 22px;
  border-bottom: 1px solid var(--line);
}

.page-title-text { min-width: 0; }

.page-title-eyebrow {
  margin: 0 0 8px;
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 12px;
  font-style: italic;
  letter-spacing: 0.16em;
  text-transform: uppercase;
}

.page-title-main {
  margin: 0;
  font-size: clamp(24px, 2.6vw, 32px);
  font-weight: 800;
  letter-spacing: -0.02em;
  line-height: 1.2;
}

.page-title-desc {
  max-width: 68ch;
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.7;
}

.page-title-actions { flex: none; display: flex; align-items: center; gap: 10px; }

@media (max-width: 640px) {
  .page-title { flex-direction: column; align-items: flex-start; gap: 14px; }
}
</style>
