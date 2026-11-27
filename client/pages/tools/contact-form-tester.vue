<template>
  <div class="grow bg-(--opn-paper) text-(--opn-ink)">
    <main class="mx-auto max-w-5xl px-5 pb-20 pt-12 sm:px-8 sm:pt-16">
      <NuxtLink to="/for-agents" class="inline-flex items-center gap-2 text-sm text-(--opn-muted) underline-offset-4 hover:underline">
        <Icon name="i-lucide-arrow-left" class="size-4" />
        For Agents
      </NuxtLink>
      <h1 class="opn-heading mt-5 text-4xl font-semibold tracking-tight sm:text-5xl">Contact Form Tester</h1>
      <p class="mt-3 max-w-2xl text-lg text-(--opn-muted)">
        Check that a test submission from your website was stored, and see what happened to its email notification.
      </p>

      <section v-if="!isAuthenticated" class="mt-8 rounded-xl border border-(--opn-line) bg-(--opn-surface) p-5 sm:p-7">
        <h2 class="opn-heading text-xl font-semibold">Test a form in your workspace</h2>
        <p class="mt-2 text-sm text-(--opn-muted)">Log in to check a receipt for a published form you have access to.</p>
        <div class="mt-4 flex flex-wrap gap-3">
          <UButton to="/login" label="Log in to test your form" @click="rememberPage" />
          <UButton to="#example" variant="outline" color="neutral" label="See a completed test" />
        </div>
      </section>

      <section v-else class="mt-8 rounded-xl border border-(--opn-line) bg-(--opn-surface) p-5 sm:p-7">
        <h2 class="opn-heading text-xl font-semibold">Run a live test</h2>
        <p class="mt-2 text-sm text-(--opn-muted)">Use synthetic values. A live test runs the form’s usual notifications and integrations.</p>
        <p v-if="formsError" role="alert" class="mt-4 text-sm text-red-700 dark:text-red-400">Could not load forms for this workspace. Reload the page to try again.</p>
        <div v-else class="mt-5 grid gap-4">
          <UFormField label="Published form">
            <USelect v-model="formId" :items="publishedForms" :loading="loadingForms && Boolean(workspaceId)" :disabled="publishedForms.length === 0" :placeholder="publishedForms.length ? 'Select a form' : 'No published forms found'" class="w-full max-w-lg" />
          </UFormField>
          <UButton v-if="hasNextPage" color="neutral" variant="ghost" label="Load more forms" class="justify-self-start" :loading="isFetchingNextPage" @click="fetchNextPage()" />
          <template v-if="formId">
            <UFormField label="Test ID" :error="testId && !validId ? 'Enter a UUID.' : undefined">
              <div class="flex flex-wrap items-center gap-2">
                <UInput v-model.trim="testId" placeholder="Generate or paste a UUID" class="w-full max-w-md font-mono" />
                <UButton color="neutral" variant="outline" label="Generate test ID" @click="generateTestId" />
              </div>
            </UFormField>
            <p v-if="integrationError" role="alert" class="text-sm text-red-700 dark:text-red-400">Could not load the form connection. Check that the form is still accessible.</p>
            <div class="flex flex-wrap gap-2">
              <UButton v-if="hostedTestUrl" :to="hostedTestUrl" target="_blank" rel="noopener noreferrer" color="neutral" variant="outline" trailing-icon="i-lucide-external-link" label="Open hosted test form" />
              <UButton v-if="agentPrompt" color="neutral" variant="outline" icon="i-lucide-copy" :label="copied ? 'Copied' : 'Copy prompt to test your site'" @click="copy(agentPrompt)" />
              <UButton label="Check test result" :disabled="!validId" :loading="verify.isPending.value" @click="checkResult" />
            </div>
          </template>
        </div>

        <p v-if="requestError" role="alert" class="mt-5 text-sm text-red-700 dark:text-red-400">{{ requestError }}</p>
        <div v-if="result" class="mt-5 rounded-lg border border-(--opn-line) bg-(--opn-paper) p-4" aria-live="polite">
          <p class="font-semibold">{{ result.status === 'received' ? 'Submission received' : 'Waiting for submission' }}</p>
          <p v-if="result.status !== 'received'" class="mt-1 text-sm text-(--opn-muted)">Submit the form once, then check this same test ID again.</p>
          <template v-else>
            <p class="mt-1 text-sm text-(--opn-muted)">Recorded as submission #{{ result.submission_id }}.</p>
            <h3 class="mt-4 font-medium">Email notification</h3>
            <p v-if="!result.notifications.length" class="mt-1 text-sm text-(--opn-muted)">No active or recorded email notification for this submission.</p>
            <ul v-else class="mt-2 space-y-1 text-sm">
              <li v-for="notification in result.notifications" :key="notification.integration_id">
                Integration #{{ notification.integration_id }} · {{ notificationLabels[notification.status] || notification.status }}
              </li>
            </ul>
          </template>
        </div>
      </section>

      <section id="example" class="mt-14 scroll-mt-20 border-t border-(--opn-line) pt-8" aria-labelledby="tester-example-title">
        <h2 id="tester-example-title" class="opn-heading text-3xl font-semibold tracking-tight">A completed test</h2>
        <p class="mt-2 max-w-2xl text-(--opn-muted)">
          We submitted a sample inquiry from the studio’s preview site and checked its test ID in OpnForm. The record was stored, and the tester reported no email notification for that submission.
        </p>
        <div class="mt-5 grid gap-6 sm:grid-cols-2">
          <AgentWorkflowScreenshot :screenshot="connectedFormScreenshot" />
          <AgentWorkflowScreenshot :screenshot="verifiedSubmissionScreenshot" />
        </div>
      </section>
    </main>
    <OpenFormFooter :show-cta="false" />
  </div>
</template>

<script setup>
import { useMutation, useQuery } from '@tanstack/vue-query'
import { useClipboard } from '@vueuse/core'
import { formsApi } from '~/api/forms'
import AgentWorkflowScreenshot from '~/components/pages/AgentWorkflowScreenshot.vue'
import { useFormsList } from '~/composables/query/forms/useFormsList'
import { connectedFormScreenshot, verifiedSubmissionScreenshot } from '~/lib/agent-workflow-screenshots'

definePageMeta({ name: 'tools-contact-form-tester' })
useOpnSeoMeta({
  title: 'Contact Form Tester | Verify Website Form Submissions',
  description: 'Verify that a test submission from your website reached OpnForm and inspect the recorded email notification status.',
})

const { isAuthenticated } = useIsAuthenticated()
const { currentId: workspaceId } = useCurrentWorkspace()
const intendedPage = useCookie('intended_url')
const formId = ref(null)
const testId = ref('')
const result = ref(null)
const requestError = ref('')
const nuxtApp = useNuxtApp()
const { copy, copied } = useClipboard({ legacy: true })
const { forms, isLoading: loadingForms, isError: formsError, hasNextPage, isFetchingNextPage, fetchNextPage } = useFormsList(workspaceId, {
  enabled: computed(() => isAuthenticated.value && Boolean(workspaceId.value)),
})
const publishedForms = computed(() => forms.value
  .filter(form => form.visibility === 'public')
  .map(form => ({ label: form.title, value: form.id })))

const { data: integration, isError: integrationError } = useQuery({
  queryKey: computed(() => ['forms', 'agent-integration', formId.value]),
  enabled: computed(() => isAuthenticated.value && Boolean(formId.value)),
  queryFn: () => nuxtApp.runWithContext(() => formsApi.agent.integration(formId.value)),
})
const verify = useMutation({
  mutationFn: ({ form, id }) => nuxtApp.runWithContext(() => formsApi.agent.testResult(form, id)),
})
const validId = computed(() => /^[\da-f]{8}(?:-[\da-f]{4}){3}-[\da-f]{12}$/i.test(testId.value))
const hostedTestUrl = computed(() => {
  if (!integration.value?.share_url || !validId.value) return null
  const url = new URL(integration.value.share_url)
  url.searchParams.set('_agent_test_id', testId.value)
  return url.href
})
const agentPrompt = computed(() => {
  if (!integration.value?.submission_url || !validId.value) return ''
  return `Open my website preview and submit synthetic values once through the existing form. Use get_form_integration for OpnForm form ${formId.value} to check its setup. Include the test UUID ${testId.value} as agent_test_id in the public JSON request. Then call get_form_test_result for form ${formId.value} and test ID ${testId.value}. Report the browser result, stored receipt and email status separately. Recheck the same ID if pending. Keep the test ID out of the deployed code.`
})
const notificationLabels = {
  pending: 'No notification event recorded yet',
  processing: 'Processing',
  accepted: 'Accepted by mail transport',
  delivered: 'Receiving mail server confirmed acceptance',
  skipped: 'Skipped by notification settings',
  error: 'Notification failed',
  unknown: 'Delivery could not be confirmed',
}

watch(workspaceId, () => { formId.value = null })
watch(formId, () => { testId.value = '' })
watch([formId, testId], () => {
  result.value = null
  requestError.value = ''
})

function checkResult() {
  const form = formId.value
  const id = testId.value
  requestError.value = ''
  verify.mutateAsync({ form, id })
    .then((response) => {
      if (formId.value === form && testId.value === id) result.value = response
    })
    .catch((error) => {
      if (formId.value === form && testId.value === id) {
        requestError.value = error.data?.message || 'Could not check this test. Verify access to the selected form.'
      }
    })
}

function generateTestId() {
  testId.value = crypto.randomUUID()
}

function rememberPage() {
  intendedPage.value = '/tools/contact-form-tester'
}
</script>
