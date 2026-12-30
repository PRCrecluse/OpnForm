<template>
  <div>
    <div class="mt-6 flex flex-col">
      <div class="w-full md:max-w-3xl md:mx-auto px-4 md:pt-16">
        <h1 class="sm:text-5xl">
          Terms & Conditions
        </h1>
        <NotionPage
          :block-map="policyBlocks"
          :loading="loading"
        />
      </div>
    </div>
    <open-form-footer />
  </div>
</template>

<script setup>
definePageMeta({
  middleware: ["self-hosted"]
})
useOpnSeoMeta({
  description: "Review the terms for using OpnForm, including licensing, restrictions and refund policies.",
  title: "Terms & Conditions",
})
defineRouteRules({
  swr: 3600
})

const pageId = '246420da2834480ca04047b0c5a00929'
const notionCmsStore = useNotionCmsStore()
const loading = computed(() => notionCmsStore.loading)
await notionCmsStore.loadPage(pageId)
const page = notionCmsStore.getPage(pageId)
// The page already has a title. Preserve imported text and leave the shared store untouched.
const policyBlocks = computed(() => {
  const levels = { header: 'sub_header', sub_header: 'sub_sub_header' }
  const blocks = page?.blocks?.data ?? page?.blocks ?? {}
  return Object.fromEntries(Object.entries(blocks).map(([key, block]) => {
    const type = levels[block?.value?.type]
    return [key, type ? { ...block, value: { ...block.value, type } } : block]
  }))
})
</script>
