<template>
  <PageSection title="Client collection">
    <DashboardPanel padding="sm">
      <div class="space-y-3">
        <h2 class="text-xl font-semibold">Private client link</h2>
        <p class="text-sm text-(--opn-muted)">Send this link to the client. It opens their materials checklist without a login.</p>
        <CopyContent :content="collection.share_url" class="w-full" />
        <div class="flex flex-wrap items-center gap-2">
          <UButton color="neutral" variant="outline" icon="i-heroicons-chat-bubble-left-right" @click="shareLink">
            Share via Messages
          </UButton>
          <p class="text-sm text-(--opn-muted)" role="status">{{ shareStatus }}</p>
        </div>
      </div>
    </DashboardPanel>

    <DashboardPanel padding="sm">
      <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-xl font-semibold">{{ collection.completed_at ? 'Collection complete' : 'Materials checklist' }}</h2>
          <UButton color="neutral" variant="ghost" icon="i-heroicons-arrow-path" :loading="refreshing" @click="$emit('refresh')">
            Refresh status
          </UButton>
        </div>
        <p v-if="collection.due_at" class="text-sm text-(--opn-muted)">
          Deadline {{ formatDate(collection.due_at) }}<template v-if="collection.reminded_at"> · Reminder sent {{ formatDate(collection.reminded_at) }}</template>
        </p>
        <ul class="divide-y divide-(--opn-line)">
          <li v-for="field in collection.fields" :key="field.id" class="flex items-start justify-between gap-3 py-2 text-sm">
            <span class="min-w-0 break-words">
              {{ field.name }}
              <span v-if="field.files?.length" class="block text-(--opn-muted)">{{ field.files.join(', ') }}</span>
            </span>
            <UBadge :color="field.received ? 'success' : field.required ? 'warning' : 'neutral'" variant="subtle">
              {{ field.received ? 'Received' : field.required ? 'Missing' : 'Optional' }}
            </UBadge>
          </li>
        </ul>
      </div>
    </DashboardPanel>

    <DashboardPanel v-if="collection.brief" padding="sm">
      <h2 class="text-xl font-semibold">Kickoff brief</h2>
      <dl class="mt-4 space-y-4">
        <div v-for="answer in collection.brief.answers" :key="answer.label">
          <dt class="font-medium">{{ answer.label }}</dt>
          <dd class="mt-0.5 whitespace-pre-wrap break-words text-sm text-(--opn-muted)">{{ Array.isArray(answer.value) ? answer.value.join(', ') : answer.value }}</dd>
        </div>
      </dl>
      <UButton class="mt-5" :to="`/forms/${slug}/show/submissions`" color="neutral" variant="outline" icon="i-heroicons-paper-clip">
        View submission and files
      </UButton>
    </DashboardPanel>

    <DashboardPanel padding="sm">
      <div class="space-y-3">
        <h2 class="text-xl font-semibold">Kickoff delivery</h2>
        <p class="text-sm text-(--opn-muted)">Connect Slack or n8n before the client finishes. Active integrations receive the kickoff brief when the last required item is saved.</p>
        <div class="flex flex-wrap gap-2">
          <UButton :to="`/forms/${slug}/show/integrations`" variant="outline" color="neutral">Configure integrations</UButton>
          <UButton to="/integrations/n8n#try-the-client-kickoff-workflow" variant="ghost" color="neutral">Download n8n example</UButton>
        </div>
      </div>
    </DashboardPanel>
  </PageSection>
</template>

<script setup>
import { useClipboard } from '@vueuse/core'
import PageSection from '~/components/dashboard/PageSection.vue'
import DashboardPanel from '~/components/dashboard/DashboardPanel.vue'
import CopyContent from '~/components/open/forms/components/CopyContent.vue'

const props = defineProps({
  collection: { type: Object, required: true },
  slug: { type: String, required: true },
  refreshing: Boolean,
})
defineEmits(['refresh'])

const shareStatus = ref('')
const { copy } = useClipboard({ legacy: true })
const formatDate = (date) => new Date(date).toLocaleString()

function copyForMessages(url) {
  return copy(url)
    .then(() => { shareStatus.value = 'Link copied. Paste it into Messages.' })
    .catch(() => { shareStatus.value = 'Select and copy the link above to send it in Messages.' })
}

function shareLink() {
  shareStatus.value = ''
  const url = new URL(props.collection.share_url, window.location.origin).href
  if (!navigator.share) return copyForMessages(url)
  return navigator.share({ url })
    .catch((error) => {
      if (error.name !== 'AbortError') return copyForMessages(url)
    })
}
</script>
