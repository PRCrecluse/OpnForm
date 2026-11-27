<template>
  <main class="mx-auto w-full max-w-2xl px-4 py-8 sm:px-8 sm:py-14">
    <h1 class="opn-heading break-words text-3xl font-semibold text-(--opn-ink) sm:text-5xl">
      {{ collection?.title || 'Project materials' }}
    </h1>
    <p v-if="loading" role="status" class="mt-4 text-(--opn-muted)">Opening your collection…</p>
    <UAlert v-if="error" class="mt-5" color="error" :description="error" role="alert" />
    <UButton v-if="needsRefresh" class="mt-4" variant="outline" @click="loadCollection">Load latest progress</UButton>

    <UAlert
      v-if="collection?.completed_at"
      class="mt-6"
      color="success"
      icon="i-heroicons-check-circle"
      title="Your materials are ready for kickoff"
      description="The project team now has your brief and attachments."
    />

    <VForm v-else-if="collection" form-class="mt-5" @submit.prevent="save">
      <p class="text-(--opn-muted)">
        Save what you have today and come back using the same link. The collection closes when the last required item is saved, so include any optional items you want to share before then.
      </p>
      <p class="mt-3 text-sm font-medium" aria-live="polite">{{ progress }} required items received</p>
      <p v-if="collection.due_at" class="mt-1 text-sm text-(--opn-muted)">
        Deadline {{ new Date(collection.due_at).toLocaleString() }}
      </p>
      <fieldset :disabled="saving || needsRefresh" class="mt-5 min-w-0 space-y-4">
        <div v-for="field in collection.fields" :key="field.id" class="rounded-md border border-(--opn-line) bg-(--opn-surface) p-4">
          <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <label :for="field.id" class="break-words font-semibold">{{ field.name }}</label>
            <span class="text-xs text-(--opn-muted)">{{ field.received ? 'Received' : field.required ? 'Required' : 'Optional' }}</span>
          </div>
          <p v-if="field.help" :id="`${field.id}-help`" class="mb-3 text-sm text-(--opn-muted)">{{ field.help }}</p>
          <template v-if="field.type === 'files'">
            <ul v-if="field.files.length" class="mb-3 list-disc space-y-1 pl-5 text-sm">
              <li v-for="(name, index) in field.files" :key="index" class="break-words">{{ name }}</li>
            </ul>
            <p v-if="field.files.length === collection.max_files_per_field" class="text-sm text-(--opn-muted)">File limit reached for this item.</p>
            <input
              v-else
              :id="field.id"
              type="file"
              multiple
              :aria-describedby="field.help ? `${field.id}-help` : undefined"
              class="w-full rounded-md border border-(--opn-line) p-2 text-sm file:mr-2 file:rounded-sm file:border-0 file:bg-(--opn-paper) file:px-2 file:py-1"
              @change="queueFiles(field, $event)"
            >
            <ul v-if="pendingFiles[field.id]?.length" class="mt-2 space-y-1 text-sm">
              <li v-for="(entry, index) in pendingFiles[field.id]" :key="index" class="flex items-center gap-2">
                <span class="min-w-0 break-words">{{ entry.file.name }}</span>
                <UButton color="neutral" variant="ghost" type="button" icon="i-heroicons-x-mark" :aria-label="`Remove ${entry.file.name}`" @click="pendingFiles[field.id].splice(index, 1)" />
              </li>
            </ul>
          </template>
          <UTextarea
            v-else-if="field.multi_lines"
            :id="field.id"
            v-model="answers[field.id]"
            :aria-describedby="field.help ? `${field.id}-help` : undefined"
            maxlength="8000"
            autoresize
            class="w-full"
          />
          <UInput
            v-else
            :id="field.id"
            v-model="answers[field.id]"
            :aria-describedby="field.help ? `${field.id}-help` : undefined"
            :maxlength="field.type === 'url' ? 2000 : 8000"
            :inputmode="field.type === 'url' ? 'url' : 'text'"
            class="w-full"
          />
        </div>
      </fieldset>
      <div class="mt-5 flex flex-wrap items-center gap-3">
        <UButton size="lg" type="submit" :loading="saving" :disabled="needsRefresh || !hasChanges">Save progress</UButton>
        <p role="status" class="text-sm text-(--opn-muted)">{{ saveMessage }}</p>
      </div>
    </VForm>
  </main>
</template>

<script setup>
import VForm from '~/components/forms/core/VForm.vue'
import { clientCollectionsApi } from '~/api/client-collections'
import { storeFile } from '~/lib/file-uploads.js'

definePageMeta({ layout: 'empty' })
useOpnSeoMeta({
  title: 'Project materials',
  description: 'Open your private link to share project materials with your team.',
  ogType: 'website',
  robots: 'noindex, nofollow',
  canonical: false,
}, true)

const nuxt = useNuxtApp()
const route = useRoute()
const collection = ref(null)
const answers = ref({})
const pendingFiles = ref({})
const error = ref('')
const saveMessage = ref('')
const loading = ref(true)
const saving = ref(false)
const needsRefresh = ref(false)
const progress = computed(() => {
  const required = collection.value.fields.filter(field => field.required)
  return `${required.filter(field => field.received).length} of ${required.length}`
})
const changedAnswers = computed(() => Object.fromEntries(
  (collection.value?.fields || [])
    .filter(field => field.type !== 'files' && answers.value[field.id] !== (field.value || ''))
    .map(field => [field.id, answers.value[field.id]]),
))
const hasChanges = computed(() => Object.keys(changedAnswers.value).length > 0
  || Object.values(pendingFiles.value).some(files => files.length > 0))

function applyCollection(data) {
  collection.value = data
  answers.value = Object.fromEntries(data.fields.filter(field => field.type !== 'files').map(field => [field.id, field.value || '']))
  pendingFiles.value = {}
  needsRefresh.value = false
}

function loadCollection() {
  loading.value = true
  error.value = ''
  saveMessage.value = ''
  const token = window.location.hash.slice(1)
  if (!token) {
    error.value = 'Open the full collection link that the project team shared with you.'
    loading.value = false
    return
  }
  return clientCollectionsApi.status(token)
    .then(({ collection: data }) => {
      if (token === window.location.hash.slice(1)) applyCollection(data)
    })
    .catch(() => {
      error.value = 'This collection could not be opened. Try again or ask the project team for the link.'
    })
    .finally(() => { loading.value = false })
}
onMounted(loadCollection)
watch(() => route.hash, () => {
  collection.value = null
  loadCollection()
})

function queueFiles(field, event) {
  error.value = ''
  const chosen = [...event.target.files]
  event.target.value = ''
  const current = pendingFiles.value[field.id] || []
  if (field.files.length + current.length + chosen.length > collection.value.max_files_per_field) {
    error.value = `Each item can accept up to ${collection.value.max_files_per_field} files.`
    return
  }
  const oversized = chosen.find(file => file.size > collection.value.max_file_bytes)
  if (oversized) {
    error.value = `${oversized.name} is larger than the ${Math.floor(collection.value.max_file_bytes / 1000000)} MB limit.`
    return
  }
  pendingFiles.value[field.id] = [...current, ...chosen.map(file => ({ file, reference: null }))]
}

function uploadField(files) {
  return files.reduce((chain, entry) => chain.then(() => {
    if (entry.reference) return
    return nuxt.runWithContext(() => storeFile(entry.file)).then(({ uuid }) => {
      const dot = entry.file.name.lastIndexOf('.')
      entry.reference = dot > 0 ? `${entry.file.name.slice(0, dot)}_${uuid}${entry.file.name.slice(dot)}` : uuid
    })
  }), Promise.resolve()).then(() => files.map(entry => entry.reference))
}

function save() {
  if (saving.value || needsRefresh.value || !hasChanges.value) return
  const token = window.location.hash.slice(1)
  const revision = collection.value.revision
  saving.value = true
  error.value = ''
  saveMessage.value = 'Saving materials…'
  const filesByField = Object.entries(pendingFiles.value).filter(([, files]) => files.length)
  return filesByField.reduce((chain, [id, files]) => chain.then(uploads => (
    uploadField(files).then(references => ({ ...uploads, [id]: references }))
  )), Promise.resolve({}))
    .then(uploads => nuxt.runWithContext(() => clientCollectionsApi.save({
      token,
      revision,
      answers: changedAnswers.value,
      uploads,
    })))
    .then(({ collection: data }) => {
      if (token !== window.location.hash.slice(1)) return
      applyCollection(data)
      saveMessage.value = 'Progress saved.'
    })
    .catch((failure) => {
      if (token !== window.location.hash.slice(1)) return
      needsRefresh.value = failure?.status === 409
      error.value = Object.values(failure?.data?.errors || {}).flat().join(' ')
        || failure?.data?.message || 'Could not save your materials. Try again.'
      saveMessage.value = ''
    })
    .finally(() => { saving.value = false })
}
</script>
