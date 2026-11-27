<template>
  <div class="grow bg-(--opn-paper) text-(--opn-ink)">
    <main class="mx-auto max-w-6xl px-5 pb-20 pt-16 sm:px-8 lg:pt-24">
      <section class="grid gap-10 lg:grid-cols-[1fr_0.85fr] lg:items-center">
        <div>
          <p class="mb-4 flex items-center gap-2 text-sm font-medium text-(--opn-muted)">
            <Icon name="i-lucide-terminal" class="size-4" />
            For Agents
          </p>
          <h1 class="opn-heading max-w-xl text-5xl font-semibold leading-[1.06] tracking-tight sm:text-6xl">
            Real forms for the sites your agent builds.
          </h1>
          <p class="mt-5 max-w-lg text-lg leading-relaxed text-(--opn-muted)">
            Connect Codex, Claude Code, or Cursor to OpnForm. Keep your contact form or waitlist on your site, verify submissions, and bring tester feedback back to your agent.
          </p>
          <div class="mt-7 flex flex-wrap gap-3">
            <UButton href="#connect" label="Connect an agent" trailing-icon="i-lucide-arrow-down" size="lg" />
            <UButton to="/tools/contact-form-tester" color="neutral" variant="outline" label="Open Contact Form Tester" size="lg" />
          </div>
        </div>
        <div class="rounded-xl border border-(--opn-line) bg-(--opn-surface) shadow-sm">
          <div class="flex items-center justify-between gap-3 border-b border-(--opn-line) px-5 py-3">
            <span class="font-mono text-xs text-(--opn-muted)">Example prompt</span>
            <UButton size="xs" variant="ghost" color="neutral" :icon="copied && copiedText === prompts[0] ? 'i-lucide-check' : 'i-lucide-copy'" :label="copied && copiedText === prompts[0] ? 'Copied' : 'Copy prompt'" @click="copy(prompts[0])" />
          </div>
          <p class="px-5 pb-6 pt-5 text-base leading-relaxed sm:px-6">
            {{ prompts[0] }}
          </p>
        </div>
      </section>

      <section id="connect" class="mt-20 scroll-mt-8 border-t border-(--opn-line) pt-9 sm:mt-24">
        <h2 class="opn-heading text-3xl font-semibold tracking-tight">Connect over MCP</h2>
        <p class="mt-2 text-(--opn-muted)">Connect once, then sign in to give the agent access to your workspace.</p>
        <div class="mt-5 max-w-3xl rounded-xl border border-(--opn-line) bg-(--opn-surface) p-4 sm:p-5">
          <UTabs v-model="selectedClient" :items="clients" :content="false" :ui="{ list: 'w-full sm:w-fit' }" aria-label="Agent client" />
          <div class="mt-4 rounded-lg border border-(--opn-line) bg-(--opn-paper)">
            <div class="flex items-center justify-between border-b border-(--opn-line) px-4 py-2">
              <span class="text-sm text-(--opn-muted)">{{ selectedClient === 'cursor' ? 'MCP settings' : 'Terminal' }}</span>
              <UButton size="xs" color="neutral" variant="ghost" icon="i-lucide-copy" :label="copied && copiedText === connectionCode ? 'Copied' : 'Copy setup'" @click="copy(connectionCode)" />
            </div>
            <pre class="overflow-x-auto px-4 py-4 text-sm"><code>{{ connectionCode }}</code></pre>
          </div>
          <p class="mt-4 text-sm leading-relaxed text-(--opn-muted)">
            {{ connectionHint }}
            <NuxtLink to="/mcp" class="font-medium text-(--opn-ink) underline underline-offset-4">More about OpnForm MCP</NuxtLink>
          </p>
        </div>
      </section>

      <section id="workflows" class="mt-16 scroll-mt-8 border-t border-(--opn-line) pt-9">
        <h2 class="opn-heading text-3xl font-semibold tracking-tight">Build, test, and collect feedback</h2>
        <p class="mt-2 text-(--opn-muted)">Screenshots from a demo workspace using sample data.</p>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <article v-for="(workflow, index) in workflows" :key="workflow.title" class="flex min-w-0 flex-col rounded-xl border border-(--opn-line) bg-(--opn-surface) p-5">
            <h3 class="opn-heading text-lg font-semibold">{{ workflow.title }}</h3>
            <p class="mt-2 text-sm leading-relaxed text-(--opn-muted)">{{ workflow.description }}</p>
            <figure class="mb-4 mt-4">
              <a
                :href="workflow.image"
                :aria-label="`Open screenshot for ${workflow.title} in a new tab`"
                target="_blank"
                rel="noopener"
                class="group relative block overflow-hidden rounded-lg border border-(--opn-line) bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2"
              >
                <img
                  :src="workflow.image"
                  :alt="workflow.imageAlt"
                  width="960"
                  height="600"
                  loading="lazy"
                  decoding="async"
                  class="block aspect-[8/5] w-full object-contain"
                >
                <span aria-hidden="true" class="absolute end-2 top-2 grid size-7 place-items-center rounded-md border border-neutral-200 bg-white font-mono text-base font-semibold leading-none text-neutral-700 shadow-sm transition-colors group-hover:bg-neutral-100">↗</span>
              </a>
              <figcaption class="mt-2 text-xs leading-relaxed text-(--opn-muted)">{{ workflow.caption }}</figcaption>
            </figure>
            <div class="mt-auto">
              <ul class="mb-4 flex flex-wrap gap-2" aria-label="MCP tools">
                <li v-for="tool in workflow.tools" :key="tool" class="min-w-0">
                  <code class="block break-all rounded-md bg-(--opn-paper) px-2 py-1 text-xs">{{ tool }}</code>
                </li>
              </ul>
              <UButton color="neutral" variant="outline" icon="i-lucide-copy" :label="copied && copiedText === prompts[index] ? 'Copied' : 'Copy prompt'" @click="copy(prompts[index])" />
            </div>
          </article>
        </div>
        <div class="mt-5 flex flex-wrap items-center gap-3">
          <UButton v-if="!isAuthenticated" to="/login" color="neutral" variant="outline" label="Log in to create a feedback form" @click="rememberPage" />
          <UButton v-else color="neutral" variant="outline" icon="i-lucide-plus" label="Create feedback form" :loading="feedback.isPending.value" :disabled="!workspaceId" @click="createFeedback" />
          <p v-if="feedbackError" role="alert" class="text-sm text-red-700 dark:text-red-400">{{ feedbackError }}</p>
        </div>
      </section>

      <section class="mt-14 grid gap-8 border-t border-(--opn-line) pt-9 sm:grid-cols-2">
        <div>
          <h2 class="opn-heading text-2xl font-semibold">Submit with your own UI</h2>
          <p class="mt-2 max-w-sm text-sm leading-relaxed text-(--opn-muted)">
            Use the public JSON endpoint returned by <code>get_form_integration</code>. Send a POST request with field IDs as keys and keep account credentials out of browser code.
          </p>
        </div>
        <div>
          <h2 class="opn-heading text-2xl font-semibold">Embed a hosted form</h2>
          <p class="mt-2 max-w-sm text-sm leading-relaxed text-(--opn-muted)">
            Use the hosted form or embed for uploads, CAPTCHA, passwords, payments, and signatures. Start from the form’s Share screen to get the embed code.
          </p>
        </div>
      </section>
    </main>
    <OpenFormFooter :show-cta="false" />
  </div>
</template>

<script setup>
import { useMutation, useQueryClient } from '@tanstack/vue-query'
import { useClipboard } from '@vueuse/core'
import { formsApi } from '~/api/forms'

useOpnSeoMeta({
  title: 'For Agents | Connect Codex, Claude Code & Cursor to OpnForm',
  description: 'Connect a website form with OpnForm MCP, test actual submissions and email status, and collect feedback from preview builds.',
})
useHead({
  link: [{ rel: 'alternate', type: 'text/markdown', href: '/for-agents.md' }],
})

const apiBase = useRuntimeConfig().public.apiBase
const endpoint = /^https?:\/\//.test(apiBase)
  ? new URL('/mcp', apiBase).href
  : 'https://api.opnform.com/mcp'
const selectedClient = ref('codex')
const clients = [
  { label: 'Codex', value: 'codex' },
  { label: 'Claude Code', value: 'claude-code' },
  { label: 'Cursor', value: 'cursor' },
]
const connectionCode = computed(() => ({
  codex: `codex mcp add opnform --url ${endpoint}\ncodex mcp login opnform`,
  'claude-code': `claude mcp add --transport http opnform ${endpoint}`,
  cursor: JSON.stringify({ mcpServers: { opnform: { url: endpoint } } }, null, 2),
}[selectedClient.value]))
const connectionHint = computed(() => ({
  codex: 'Run the commands, authorize OpnForm, and start a fresh Codex session.',
  'claude-code': 'Run the command, then open /mcp in Claude Code to authenticate.',
  cursor: 'Add the configuration in Cursor’s MCP settings, then authenticate OpnForm.',
}[selectedClient.value]))

const prompts = [
  'Connect the existing contact form in this project to OpnForm and keep its layout. Find or create the form in my workspace, confirm before publishing, then use get_form_integration for the submission URL and field IDs. Check the form in a preview build.',
  'Generate a fresh UUID for this test. Use the browser to submit synthetic values once through the preview form. Include the UUID as agent_test_id in the JSON request, then call get_form_test_result with the form ID and UUID. Report browser submission, stored receipt, and recorded email status separately. Do not submit again while the result is pending.',
  'Create a preview feedback draft in my OpnForm workspace. Show me the review link and confirm before publishing. Once testers respond, read the submissions for this form and use their preview URL, build version, reproduction steps, and screenshot to locate the relevant code.',
]
const workflows = [
  {
    title: 'Connect an existing form',
    description: 'Publish or select an OpnForm form, map the fields from your repository, and keep the page you built.',
    tools: ['get_form_integration'],
    image: '/img/pages/for-agents/connected-contact-form.webp',
    imageAlt: 'The Studio Demo website shows a completed inquiry form and confirms that the inquiry was submitted.',
    caption: 'The studio site submits an inquiry to OpnForm with its original design.',
  },
  {
    title: 'Verify a test submission',
    description: 'Submit once from a preview build and look up exactly that record, including any recorded email status.',
    tools: ['get_form_test_result'],
    image: '/img/pages/for-agents/verified-submission.webp',
    imageAlt: 'Contact Form Tester shows the Studio contact form, its test ID, a stored submission, and email notification status.',
    caption: 'The same inquiry appears in Contact Form Tester under its test ID.',
  },
  {
    title: 'Collect preview feedback',
    description: 'Share a form that captures the preview page, build version, steps, and a screenshot. Read the feedback in your agent.',
    tools: ['create_preview_feedback_form', 'list_submissions'],
    image: '/img/pages/for-agents/preview-feedback.webp',
    imageAlt: 'A tester fills in the preview page, build version, and reproduction steps in OpnForm, with a screenshot attached.',
    caption: 'A tester sends a preview report with the build, reproduction steps, and an attached screenshot.',
  },
]

const { copy, copied, text: copiedText } = useClipboard({ legacy: true })
const { isAuthenticated } = useIsAuthenticated()
const { currentId: workspaceId } = useCurrentWorkspace()
const intendedPage = useCookie('intended_url')
const nuxtApp = useNuxtApp()
const queryClient = useQueryClient()
const feedbackError = ref('')
const feedback = useMutation({
  mutationFn: () => nuxtApp.runWithContext(() => formsApi.agent.createFeedback({ workspace_id: workspaceId.value })),
  onSuccess: (result) => {
    queryClient.invalidateQueries({ queryKey: ['forms', 'list', result.form.workspace_id] })
    return nuxtApp.runWithContext(() => navigateTo(result.editor_url, { external: true }))
  },
})

function createFeedback() {
  feedbackError.value = ''
  feedback.mutateAsync().catch((error) => {
    feedbackError.value = error.data?.message || 'The draft could not be created. Check that you can edit this workspace.'
  })
}

function rememberPage() {
  intendedPage.value = '/for-agents'
}
</script>
