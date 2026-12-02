<template>
  <span
    class="user-avatar"
    aria-hidden="true"
    :style="{
      width: `${size}px`,
      height: `${size}px`,
      background: avatarColorValue(color),
      fontSize: `${Math.max(10, Math.round(size * 0.42))}px`,
    }"
  >
    {{ emoji || '食' }}
  </span>
</template>

<script setup lang="ts">
const props = withDefaults(defineProps<{
  emoji?: string
  color?: string
  size?: number
}>(), {
  emoji: '食',
  color: 'sage',
  size: 24,
})

const { emoji, color, size } = toRefs(props)
</script>

<style scoped>
.user-avatar {
  display: inline-grid;
  flex: none;
  overflow: hidden;
  place-items: center;
  border-radius: 32%;
  color: #fff;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.22);
  line-height: 1;
  user-select: none;
}
</style>
