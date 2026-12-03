<template>
  <section v-if="groups.length" class="substitutes" :class="{ compact }">
    <div class="substitutes-head">
      <div>
        <p class="panel-kicker">Swap it</p>
        <h3>买不到？试试这样替换</h3>
      </div>
      <span>不影响整道菜的方向</span>
    </div>

    <div class="substitute-groups">
      <article v-for="group in groups" :key="group.id" class="substitute-group">
        <div class="substitute-original">
          <span>原食材</span>
          <strong>{{ group.name }}</strong>
        </div>
        <div class="substitute-options">
          <div v-for="option in group.options" :key="option.name" class="substitute-option">
            <span class="option-name">{{ option.name }}</span>
            <span class="option-ratio">{{ option.ratio }}</span>
            <p>{{ option.note }}</p>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup lang="ts">
import { substitutionsFor } from '~/utils/ingredientSubstitutes'

interface SubstituteIngredient {
  id: string
  name: string
}

const props = withDefaults(defineProps<{
  items: SubstituteIngredient[]
  compact?: boolean
}>(), {
  compact: false,
})

const groups = computed(() => props.items
  .map(item => ({
    id: item.id,
    name: item.name,
    options: substitutionsFor(item.id),
  }))
  .filter(group => group.options.length))
</script>

<style scoped>
.substitutes {
  margin-top: 22px;
  padding: 18px;
  border: 1px solid var(--line);
  border-radius: 17px;
  background:
    radial-gradient(260px 160px at 100% 0%, var(--gold-soft), transparent 72%),
    var(--surface);
}

.substitutes.compact {
  margin-top: 18px;
}

.substitutes-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 18px;
  margin-bottom: 13px;
}

.panel-kicker {
  margin: 0 0 4px;
  color: var(--gold);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 11px;
  font-style: italic;
  letter-spacing: 0.08em;
}

.substitutes-head h3 {
  margin: 0;
  font-size: 18px;
  letter-spacing: -0.025em;
}

.substitutes-head > span {
  color: var(--faint);
  font-size: 10px;
}

.substitute-groups {
  display: grid;
  gap: 7px;
}

.substitute-group {
  display: grid;
  grid-template-columns: 90px minmax(0, 1fr);
  gap: 10px;
  align-items: stretch;
  padding-top: 8px;
  border-top: 1px solid var(--line);
}

.substitute-group:first-child {
  padding-top: 0;
  border-top: 0;
}

.substitute-original {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 3px;
}

.substitute-original span {
  color: var(--faint);
  font-size: 10px;
}

.substitute-original strong {
  font-size: 13px;
}

.substitute-options {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 5px;
}

.substitute-option {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 3px 8px;
  padding: 8px 9px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--surface-soft);
}

.option-name {
  overflow: hidden;
  color: var(--text);
  font-size: 10px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.option-ratio {
  color: var(--gold);
  font-size: 10px;
  white-space: nowrap;
}

.substitute-option p {
  grid-column: 1 / -1;
  margin: 0;
  color: var(--faint);
  font-size: 10px;
  line-height: 1.5;
}

@media (max-width: 600px) {
  .substitute-group {
    grid-template-columns: 1fr;
  }

  .substitute-options {
    grid-template-columns: 1fr;
  }

  .substitutes-head {
    align-items: flex-start;
    flex-direction: column;
    gap: 6px;
  }
}
</style>
