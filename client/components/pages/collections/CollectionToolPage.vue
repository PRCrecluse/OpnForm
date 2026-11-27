<template>
  <main class="mx-auto w-full max-w-5xl px-4 py-12 sm:px-8 sm:py-16">
    <header class="max-w-3xl">
      <h1 class="opn-heading text-4xl font-semibold text-(--opn-ink) sm:text-6xl">{{ tool.title }}</h1>
      <p class="mt-5 text-lg leading-relaxed text-(--opn-muted)">{{ tool.description }}</p>
    </header>

    <VForm id="tool" form-class="mt-8 scroll-mt-24 rounded-lg border border-(--opn-line) bg-(--opn-surface) p-5 sm:p-8" @submit.prevent="createCollection">
      <div class="grid items-end gap-4 sm:grid-cols-2">
        <UFormField label="Project or request name" name="title" required>
          <UInput v-model="title" class="w-full" maxlength="120" required placeholder="e.g. Northstar website" />
        </UFormField>
        <UFormField v-if="mode === 'questionnaire'" label="Project type" name="project-type">
          <USelect v-model="projectType" :items="projectTypes" :disabled="isSuggesting" class="w-full" @update:model-value="regenerateFields" />
        </UFormField>
      </div>

      <details v-if="mode === 'questionnaire' && isAuthenticated && aiEnabled" class="mt-7 rounded-md border border-(--opn-line) p-4">
        <summary class="cursor-pointer font-medium">Suggest questions with AI</summary>
        <UFormField label="What else should the client provide?" name="project-details" class="mt-3">
          <UTextarea v-model="projectDetails" maxlength="3000" placeholder="e.g. The site needs a bilingual menu and event bookings." class="w-full" />
        </UFormField>
        <UButton type="button" class="mt-3" color="neutral" variant="outline" :loading="isSuggesting" :disabled="!projectDetails.trim() || fields.length >= 24" @click="suggestQuestions">
          Suggest questions
        </UButton>
        <p v-if="aiMessage" role="status" class="mt-2 text-sm text-(--opn-muted)">{{ aiMessage }}</p>
      </details>

      <fieldset class="mt-7 min-w-0">
        <legend class="font-semibold">{{ mode === 'files' ? 'File categories' : 'Questionnaire preview' }}</legend>
        <p class="mt-1 text-sm text-(--opn-muted)">Edit the list and choose what is required before kickoff.</p>
        <ul class="mt-3 divide-y divide-(--opn-line)">
          <li v-for="(field, index) in fields" :key="field.key" class="grid gap-2 py-3 sm:grid-cols-[minmax(0,1fr)_9rem_7rem_auto] sm:items-center">
            <UInput v-model="field.name" :aria-label="`Question ${index + 1}`" maxlength="100" required class="w-full" />
            <USelect v-if="mode !== 'files'" v-model="field.type" :items="fieldTypes" :aria-label="`Type for question ${index + 1}`" class="w-full" />
            <span v-else class="hidden sm:block text-sm text-(--opn-muted)">File upload</span>
            <UCheckbox v-model="field.required" label="Required" :aria-label="`Require question ${index + 1}`" />
            <UButton type="button" color="neutral" variant="ghost" icon="i-heroicons-trash" :aria-label="`Remove question ${index + 1}`" :disabled="fields.length === 1" class="justify-self-start" @click="fields.splice(index, 1)" />
          </li>
        </ul>
        <UButton type="button" color="neutral" variant="outline" icon="i-heroicons-plus" :disabled="fields.length >= 24" @click="addField">
          {{ mode === 'files' ? 'Add file category' : 'Add question' }}
        </UButton>
      </fieldset>

      <details v-if="remindersAvailable" class="mt-7 rounded-md border border-(--opn-line) p-4">
        <summary class="cursor-pointer font-medium">Add a deadline reminder</summary>
        <p class="mb-3 mt-2 text-sm text-(--opn-muted)">Enter both details to send one email if required items are missing at the deadline.</p>
        <div class="grid gap-4 sm:grid-cols-2">
          <UFormField label="Client email" name="recipient-email">
            <UInput v-model="recipient" type="email" maxlength="254" class="w-full" />
          </UFormField>
          <UFormField label="Deadline (your local time)" name="deadline">
            <UInput v-model="deadline" type="datetime-local" class="w-full" />
          </UFormField>
        </div>
      </details>

      <div v-if="error" class="mt-5">
        <UAlert color="error" :description="error" role="alert" />
      </div>
      <div class="mt-6 flex flex-wrap items-center gap-4">
        <UButton type="submit" size="lg" :loading="isCreating" :disabled="isSuggesting || (isAuthenticated && (!workspace || workspace.is_readonly))">
          {{ isAuthenticated ? tool.primaryLabel : 'Sign in to create the link' }}
        </UButton>
        <span v-if="!isAuthenticated" class="text-sm text-(--opn-muted)">Your client can open the link without an account.</span>
      </div>
    </VForm>

    <div class="mt-12 max-w-3xl space-y-7">
      <nav aria-label="On this page" class="flex flex-wrap gap-x-5 gap-y-2 text-sm">
        <a href="#tool" class="underline">{{ tool.actionLabel }}</a>
        <a v-for="section in tool.sections" :key="section.id" :href="`#${section.id}`" class="underline">{{ section.title }}</a>
        <a :href="`${tool.path}.md`" class="underline">View as Markdown</a>
      </nav>
      <CollectionAgentPrompt :prompt="collectionPrompt(tool.prompt, absoluteUrl.href)" />
      <section v-for="section in tool.sections" :id="section.id" :key="section.id" class="scroll-mt-24">
        <h2 class="opn-heading text-2xl font-semibold">{{ section.title }}</h2>
        <p class="mt-2 leading-relaxed text-(--opn-muted)">{{ section.text }}</p>
      </section>
      <div class="flex flex-wrap gap-x-5 gap-y-2 border-t border-(--opn-line) pt-5 text-sm">
        <NuxtLink :to="tool.next[0]" class="underline">{{ tool.next[1] }}</NuxtLink>
        <NuxtLink to="/integrations/n8n#try-the-client-kickoff-workflow" class="underline">Set up the n8n kickoff workflow</NuxtLink>
      </div>
      <UButton to="#tool" icon="i-heroicons-arrow-up">{{ tool.actionLabel }}</UButton>
    </div>
  </main>
</template>

<script setup>
import { useMutation, useQueryClient } from '@tanstack/vue-query'
import VForm from '~/components/forms/core/VForm.vue'
import CollectionAgentPrompt from '~/components/pages/collections/CollectionAgentPrompt.vue'
import { clientCollectionsApi } from '~/api/client-collections'
import { formsApi } from '~/api/forms'
import { generateUUID } from '~/lib/utils.js'
import { collectionPrompt, collectionTools, generateCollectionFields, projectTypes } from '~/lib/client-collection-tools'

const props = defineProps({ mode: { type: String, required: true } })
const tool = collectionTools[props.mode]
const config = useRuntimeConfig()
const origin = config.public.appUrl?.startsWith('http') ? config.public.appUrl : useRequestURL().origin
const absoluteUrl = new URL(tool.path, origin)
const { isAuthenticated } = useIsAuthenticated()
const { current: workspace } = useCurrentWorkspace()
const nuxt = useNuxtApp()
const queryClient = useQueryClient()
const title = ref('')
const projectType = ref('new')
const recipient = ref('')
const deadline = ref('')
const error = ref('')
const aiEnabled = computed(() => useFeatureFlag('ai_features'))
const remindersAvailable = computed(() => useFeatureFlag('client_collections.email_reminders'))
const projectDetails = ref('')
const isSuggesting = ref(false)
const aiMessage = ref('')
let disposed = false
onBeforeUnmount(() => { disposed = true })
let nextKey = 0
let requestId
const fields = ref([])
const fieldTypes = [
  { label: 'Short text', value: 'text' },
  { label: 'Long text', value: 'paragraph' },
  { label: 'Website URL', value: 'url' },
  { label: 'File upload', value: 'files' },
]
const draftKey = `client-collection-draft:${props.mode}`

useOpnSeoMeta({ title: tool.title, description: tool.description, ogType: 'website' })
useHead({
  link: [{ rel: 'alternate', type: 'text/markdown', href: `${absoluteUrl.href}.md` }],
  script: [{ type: 'application/ld+json', innerHTML: JSON.stringify({
    '@context': 'https://schema.org',
    '@type': 'WebApplication',
    name: tool.title,
    description: tool.description,
    url: absoluteUrl.href,
    applicationCategory: 'BusinessApplication',
    operatingSystem: 'Web',
  }) }],
})

function regenerateFields() {
  fields.value = generateCollectionFields(props.mode === 'files' ? 'files' : projectType.value)
    .map(field => ({ ...field, key: nextKey++ }))
}
regenerateFields()

function addField() {
  fields.value.push({ key: nextKey++, name: '', type: props.mode === 'files' ? 'files' : 'text', required: true })
}

onMounted(() => {
  try {
    const draft = JSON.parse(sessionStorage.getItem(draftKey) || 'null')
    if (draft) {
      title.value = draft.title
      projectType.value = draft.projectType
      recipient.value = draft.recipient
      deadline.value = draft.deadline
      fields.value = draft.fields.map(field => ({ ...field, key: nextKey++ }))
    }
  } catch {
    // Preview still works if the browser blocks session storage.
  }
})

function waitForSuggestions(id, retries = 20) {
  if (disposed) return Promise.resolve(null)
  return nuxt.runWithContext(() => formsApi.ai.get(id)).then(({ ai_form_completion: completion }) => {
    if (completion.status === 'completed') {
      return typeof completion.result === 'string' ? JSON.parse(completion.result) : completion.result
    }
    if (completion.status === 'failed' || retries === 0) throw new Error('Question generation timed out or failed.')
    return new Promise(resolve => setTimeout(resolve, 3000)).then(() => waitForSuggestions(id, retries - 1))
  })
}

function suggestQuestions() {
  if (isSuggesting.value || !projectDetails.value.trim()) return
  isSuggesting.value = true
  aiMessage.value = 'Generating suggested questions…'
  const types = 'Use only short text, long text, website URL or file-upload fields.'
  return formsApi.ai.generateFields({
    fields_prompt: `Suggest up to six additional questions for this website project. ${types} ${projectDetails.value.trim()}`,
    current_form_structure: {
      title: title.value || 'Website client questionnaire',
      properties: fields.value.map(({ name, type }) => ({ name, type: type === 'paragraph' ? 'text' : type })),
    },
  }).then(({ ai_form_completion_id: id }) => waitForSuggestions(id))
    .then((result) => {
      if (disposed) return
      const names = new Set(fields.value.map(field => field.name.trim().toLowerCase()))
      const added = []
      for (const field of Array.isArray(result) ? result : []) {
        const name = typeof field?.name === 'string' ? field.name.trim().slice(0, 100) : ''
        if (!name || names.has(name.toLowerCase()) || !['text', 'rich_text', 'url', 'files'].includes(field.type)) continue
        const type = field.type === 'rich_text' || (field.type === 'text' && field.multi_lines) ? 'paragraph' : field.type
        added.push({ name, type, required: false, key: nextKey++ })
        names.add(name.toLowerCase())
      }
      const available = added.slice(0, Math.min(6, 24 - fields.value.length))
      fields.value.push(...available)
      aiMessage.value = available.length
        ? `Added ${available.length} optional questions for review.`
        : 'No additional questions were ready to add.'
    }).catch(() => {
      aiMessage.value = 'Could not suggest questions. You can still edit the questionnaire.'
    }).finally(() => { isSuggesting.value = false })
}

const { mutateAsync, isPending: isCreating } = useMutation({
  mutationFn: (data) => nuxt.runWithContext(() => clientCollectionsApi.create(workspace.value.id, data)),
})

function createCollection() {
  error.value = ''
  if (remindersAvailable.value && Boolean(recipient.value) !== Boolean(deadline.value)) {
    error.value = 'Enter both a client email and a deadline to schedule a reminder.'
    return
  }

  if (!isAuthenticated.value) {
    try {
      sessionStorage.setItem(draftKey, JSON.stringify({
        title: title.value,
        projectType: projectType.value,
        recipient: recipient.value,
        deadline: deadline.value,
        fields: fields.value,
      }))
    } catch {
      error.value = 'Your browser could not save this draft. Sign in in another tab before creating the link.'
      return
    }
    useCookie('intended_url').value = tool.path
    return navigateTo('/login')
  }

  if (!workspace.value || isCreating.value) return
  requestId ||= crypto.randomUUID?.() ?? generateUUID()

  return mutateAsync({
    request_id: requestId,
    title: title.value,
    recipient_email: remindersAvailable.value ? recipient.value || null : null,
    due_at: remindersAvailable.value && deadline.value ? new Date(deadline.value).toISOString() : null,
    fields: fields.value.map(({ name, type, required, help }) => ({ name: name.trim(), type, required, help })),
  }).then(({ slug }) => {
    try { sessionStorage.removeItem(draftKey) } catch { /* Storage is optional. */ }
    queryClient.invalidateQueries({ queryKey: ['forms'] })
    return navigateTo({ name: 'forms-slug-show-share', params: { slug } })
  }).catch((failure) => {
    error.value = Object.values(failure?.data?.errors || {}).flat().join(' ')
      || failure?.data?.message || 'Could not create the collection. Try again.'
  })
}
</script>
