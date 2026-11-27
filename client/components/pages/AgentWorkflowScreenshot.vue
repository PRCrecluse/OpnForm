<template>
  <figure>
    <a
      :href="screenshot.src"
      :aria-label="`Open ${screenshot.label} screenshot in a new tab`"
      target="_blank"
      rel="noopener"
      class="group relative block overflow-hidden rounded-lg border border-neutral-200 bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2"
    >
      <img
        :src="screenshot.src"
        :alt="screenshot.alt"
        width="960"
        height="600"
        loading="lazy"
        decoding="async"
        class="block aspect-[8/5] w-full object-contain"
      >
      <span aria-hidden="true" class="absolute end-2 top-2 grid size-7 place-items-center rounded-md border border-neutral-200 bg-white font-mono text-base font-semibold leading-none text-neutral-700 shadow-sm transition-colors group-hover:bg-neutral-100">↗</span>
    </a>
    <figcaption class="mt-2 text-sm leading-relaxed text-(--opn-muted)">{{ screenshot.caption }}</figcaption>
  </figure>
</template>

<script setup>
defineProps({
  screenshot: { type: Object, required: true },
})
</script>
