<template>
  <section class="page-hero reveal">
    <div class="page-hero-copy">
      <p class="site-eyebrow">{{ eyebrow }}</p>
      <h1 class="site-title">{{ title }}</h1>
      <p class="site-lead">{{ lead }}</p>

      <div v-if="$slots.actions" class="hero-actions">
        <slot name="actions" />
      </div>

      <div v-if="stats?.length" class="hero-stats">
        <div v-for="stat in stats" :key="stat.label" class="hero-stat">
          <strong>{{ stat.value }}</strong>
          <span>{{ stat.label }}</span>
        </div>
      </div>
    </div>

    <div class="page-hero-art" aria-hidden="true">
      <span class="hero-orbit hero-orbit-one" />
      <span class="hero-orbit hero-orbit-two" />

      <figure v-for="(image, index) in images" :key="image" class="hero-photo" :class="`hero-photo-${index + 1}`">
        <img :src="image" alt="">
      </figure>

      <span class="hero-badge">
        <UIcon :name="icon" size="24" />
      </span>
    </div>
  </section>
</template>

<script setup lang="ts">
withDefaults(defineProps<{
  eyebrow: string
  title: string
  lead: string
  icon: string
  images?: string[]
  stats?: Array<{ value: string | number, label: string }>
}>(), {
  images: () => [],
  stats: () => [],
})
</script>

<style scoped>
.page-hero {
  display: grid;
  grid-template-columns: minmax(0, 1.08fr) minmax(320px, 0.92fr);
  gap: 44px;
  align-items: center;
  padding-top: 64px;
  padding-bottom: 44px;
}

.page-hero-copy {
  min-width: 0;
}

.page-hero-copy .site-lead {
  max-width: 590px;
}

.hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 26px;
}

.hero-stats {
  display: flex;
  flex-wrap: wrap;
  gap: 18px 38px;
  margin-top: 32px;
  padding-top: 22px;
  border-top: 1px solid var(--line);
}

.hero-stat {
  display: flex;
  align-items: baseline;
  gap: 7px;
}

.hero-stat strong {
  color: var(--accent);
  font-family: Georgia, "Times New Roman", serif;
  font-size: 30px;
  font-style: italic;
  font-weight: 400;
  line-height: 1;
}

.hero-stat span {
  color: var(--muted);
  font-size: 12px;
  letter-spacing: 0.06em;
}

.page-hero-art {
  position: relative;
  height: 330px;
  min-width: 0;
}

.hero-orbit {
  position: absolute;
  border: 1px solid var(--line);
  border-radius: 50%;
}

.hero-orbit-one {
  inset: 8% 6% -2% 10%;
}

.hero-orbit-two {
  inset: 23% 19% 9% 23%;
  border-color: color-mix(in srgb, var(--accent) 34%, transparent);
}

.hero-photo {
  position: absolute;
  overflow: hidden;
  margin: 0;
  border: 1px solid var(--line-strong);
  border-radius: 22px;
  background: var(--surface-soft);
  box-shadow: 0 24px 60px var(--shadow);
  transition: transform 0.45s ease, border-color 0.45s ease;
}

.hero-photo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.hero-photo-1 {
  top: 9%;
  left: 0;
  width: 57%;
  height: 78%;
  transform: rotate(-4deg);
}

.hero-photo-2 {
  top: 0;
  right: 1%;
  width: 42%;
  height: 52%;
  transform: rotate(5deg);
}

.hero-photo-3 {
  right: 10%;
  bottom: 0;
  width: 36%;
  height: 43%;
  transform: rotate(-2deg);
}

.page-hero-art:hover .hero-photo-1 {
  transform: rotate(-6deg) translateY(-5px);
}

.page-hero-art:hover .hero-photo-2 {
  transform: rotate(7deg) translateY(-4px);
}

.page-hero-art:hover .hero-photo-3 {
  transform: rotate(-1deg) translateY(4px);
}

.hero-badge {
  position: absolute;
  right: 9%;
  bottom: 13%;
  display: grid;
  width: 58px;
  height: 58px;
  place-items: center;
  border: 1px solid color-mix(in srgb, var(--accent) 45%, var(--line));
  border-radius: 17px;
  background: var(--surface-strong);
  color: var(--accent);
  box-shadow: 0 18px 44px var(--shadow);
  backdrop-filter: blur(14px);
}

@media (max-width: 900px) {
  .page-hero {
    grid-template-columns: 1fr;
    padding-top: 48px;
    padding-bottom: 28px;
  }

  .page-hero-art {
    display: none;
  }
}

@media (max-width: 560px) {
  .hero-stats {
    gap: 14px 24px;
  }

  .hero-stat strong {
    font-size: 26px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .hero-photo {
    transition: none;
  }
}
</style>
