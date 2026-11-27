<template>
  <section id="agent-prompt" class="scroll-mt-24 rounded-md border border-neutral-200 p-4">
    <h2 class="text-base font-semibold">Agent prompt</h2>
    <p class="mt-2 select-text text-sm leading-relaxed text-neutral-700">{{ prompt }}</p>
    <div class="mt-3 flex flex-wrap items-center gap-3">
      <UButton color="neutral" variant="outline" size="sm" icon="i-heroicons-clipboard" @click="copyPrompt">
        Copy prompt
      </UButton>
      <span role="status" class="text-sm text-neutral-600">{{ status }}</span>
    </div>
  </section>
</template>

<script setup>
import { useClipboard } from '@vueuse/core'

const props = defineProps({ prompt: { type: String, required: true } })
const { copy, isSupported } = useClipboard({ legacy: true })
const status = ref('')

function copyPrompt() {
  if (!isSupported.value) {
    status.value = 'Select the prompt text to copy it.'
    return
  }

  return copy(props.prompt)
    .then(() => { status.value = 'Prompt copied.' })
    .catch(() => { status.value = 'Select the prompt text to copy it.' })
}
</script>
