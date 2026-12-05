<template>
  <UApp>
    <NuxtPage :transition="{ name: 'page', mode: 'out-in' }" />
    <BackToTop />
    <QuickLauncher />
    <AuthModal />
  </UApp>
</template>

<script setup lang="ts">
const prefersReducedMotion = () => typeof window !== 'undefined'
  && window.matchMedia('(prefers-reduced-motion: reduce)').matches

let intersectionObserver: IntersectionObserver | undefined
let mutationObserver: MutationObserver | undefined
let revealFrame = 0

function showAllReveals() {
  document.querySelectorAll<HTMLElement>('.reveal:not(.reveal-visible)')
    .forEach(element => element.classList.add('reveal-visible'))
}

function observeReveals() {
  if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
    showAllReveals()
    return
  }

  intersectionObserver ??= new IntersectionObserver((entries, observer) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return

      entry.target.classList.add('reveal-visible')
      observer.unobserve(entry.target)
    })
  }, {
    threshold: 0.1,
    rootMargin: '0px 0px -8% 0px',
  })

  document.querySelectorAll<HTMLElement>('.reveal:not(.reveal-visible)')
    .forEach(element => intersectionObserver?.observe(element))
}

function scheduleRevealScan() {
  if (revealFrame) return

  revealFrame = window.requestAnimationFrame(() => {
    revealFrame = 0
    observeReveals()
  })
}

onMounted(() => {
  observeReveals()

  mutationObserver = new MutationObserver(scheduleRevealScan)
  mutationObserver.observe(document.body, { childList: true, subtree: true })
})

onBeforeUnmount(() => {
  intersectionObserver?.disconnect()
  mutationObserver?.disconnect()
  if (revealFrame) window.cancelAnimationFrame(revealFrame)
})
</script>
