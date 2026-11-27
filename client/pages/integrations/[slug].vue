<template>
  <div class="min-h-full bg-white">
    <template v-if="integration">
      <section class="relative overflow-hidden border-b border-neutral-200">
        <div class="pointer-events-none absolute inset-0 bg-linear-to-b from-white from-35% via-blue-50 via-60% to-white to-85%" />
        <div class="relative z-2 px-5 py-10 sm:px-8 sm:py-16 lg:px-12">
          <div class="mx-auto max-w-4xl">
            <UButton
              :to="{ name: 'integrations' }"
              variant="ghost"
              color="neutral"
              icon="i-heroicons-arrow-left"
              class="-ml-3 mb-10 animate-fade-in-up"
            >
              All integrations
            </UButton>

            <div class="text-center">
              <div class="relative mx-auto mb-8 inline-flex animate-integration-float">
                <div
                  class="relative flex h-20 w-20 items-center justify-center rounded-[28px] shadow-lg ring-4 sm:h-24 sm:w-24"
                  :class="integration.logo ? 'bg-white ring-neutral-200/80' : [colorClasses.iconBg, colorClasses.iconText, colorClasses.ring]"
                >
                  <img
                    v-if="integration.logo"
                    :src="integration.logo"
                    alt=""
                    width="48"
                    height="48"
                    class="size-11 object-contain sm:size-12"
                  >
                  <UIcon
                    v-else
                    :name="integration.icon"
                    class="h-10 w-10 sm:h-11 sm:w-11"
                  />
                </div>
              </div>

              <h1 class="mt-7 text-4xl font-semibold leading-tight tracking-[-1.2%] text-neutral-950 sm:text-5xl lg:text-[56px] lg:leading-[1.1]">
                {{ integration.title }}
              </h1>

              <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-neutral-600 sm:text-xl">
                {{ integration.summary }}
              </p>

              <div class="mt-8 flex flex-col items-center justify-center gap-4 sm:flex-row">
                <UButton
                  :to="{ name: authenticated ? 'forms-create' : 'forms-create-guest' }"
                  size="lg"
                  trailing-icon="i-heroicons-arrow-up-right-20-solid"
                  label="Create a form"
                  class="w-fit rounded-[12px] py-2.5 pl-4 pr-3.5 text-base font-medium leading-7 tracking-[-1.1%]"
                />
                <UButton
                  :to="{ name: 'integrations' }"
                  size="lg"
                  variant="outline"
                  color="neutral"
                  label="View all integrations"
                  class="w-fit rounded-[12px] px-4 py-2.5 text-base font-medium leading-7 tracking-[-1.1%]"
                />
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="px-5 py-12 sm:px-8 sm:py-16 lg:px-12">
        <figure
          v-if="integration.heroImage"
          class="mx-auto mb-12 max-w-4xl overflow-hidden rounded-2xl border border-neutral-200 bg-white sm:mb-16"
        >
          <img
            :src="integration.heroImage"
            :alt="integration.heroImageAlt || integration.title"
            width="1536"
            height="1024"
            class="h-auto w-full"
            decoding="async"
          />
        </figure>
        <div
          class="mx-auto"
          :class="isKickoffGuide ? 'max-w-6xl lg:grid lg:grid-cols-[minmax(0,1fr)_13rem] lg:items-start lg:gap-10' : 'max-w-3xl'"
        >
          <aside v-if="isKickoffGuide" class="mb-6 lg:sticky lg:top-20 lg:order-2 lg:mb-0">
            <nav aria-label="On this page" class="text-sm text-neutral-700">
              <p class="mb-2 font-semibold text-neutral-950">On this page</p>
              <ul class="flex flex-wrap gap-x-4 gap-y-2 lg:flex-col">
                <li v-for="item in kickoffContents" :key="item.id">
                  <a :href="`#${item.id}`" class="underline underline-offset-4">{{ item.text }}</a>
                  <ul v-if="item.children?.length" class="mt-1 hidden space-y-1 pl-3 lg:block">
                    <li v-for="child in item.children" :key="child.id">
                      <a :href="`#${child.id}`" class="underline underline-offset-4">{{ child.text }}</a>
                    </li>
                  </ul>
                </li>
                <li><a :href="`${kickoffGuide.path}.md`" class="underline underline-offset-4">View as Markdown</a></li>
              </ul>
            </nav>
          </aside>
          <article class="min-w-0 animate-fade-in-up animation-delay-200 lg:order-1">
            <CollectionAgentPrompt
              v-if="isKickoffGuide"
              :prompt="collectionPrompt(kickoffGuide.prompt, kickoffCanonical)"
              class="mb-8"
            />
            <ContentRenderer :value="integration" class="integration-content" />
            <template v-if="isKickoffGuide">
              <section id="common-questions" class="mt-9 space-y-3 scroll-mt-24">
                <h2 class="text-2xl font-semibold text-neutral-950">Common questions</h2>
                <h3 :id="kickoffGuide.faq.id" class="scroll-mt-24 font-semibold text-neutral-950">{{ kickoffGuide.faq.question }}</h3>
                <p class="text-neutral-700">{{ kickoffGuide.faq.answer }}</p>
                <p class="text-sm text-neutral-700">
                  Read the <NuxtLink to="/integrations/webhook" class="underline">Webhook integration guide</NuxtLink>
                  or explore the <NuxtLink to="/integrations/make" class="underline">Make integration</NuxtLink>.
                </p>
              </section>
              <UButton :to="kickoffGuide.actionPath" size="lg" class="mt-8" trailing-icon="i-heroicons-arrow-right">
                {{ kickoffGuide.actionLabel }}
              </UButton>
            </template>
          </article>
        </div>
      </section>

      <section
        v-if="otherIntegrations.length"
        class="border-t border-neutral-200 px-5 py-12 sm:px-8 sm:py-16 lg:px-12"
      >
        <div class="mx-auto max-w-7xl">
          <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
              <p class="text-sm font-semibold uppercase tracking-[0.16em] text-blue-600">
                Keep exploring
              </p>
              <h2 class="mt-3 text-3xl font-semibold tracking-[-1%] text-neutral-950">
                More integrations
              </h2>
            </div>
            <UButton
              :to="{ name: 'integrations' }"
              color="neutral"
              variant="outline"
              label="View all integrations"
            />
          </div>

          <div class="mt-8 grid gap-5 sm:grid-cols-3">
            <IntegrationCard
              v-for="otherIntegration in otherIntegrations"
              :key="otherIntegration.slug"
              :integration="otherIntegration"
            />
          </div>
        </div>
      </section>
    </template>

    <section
      v-else
      class="px-5 py-20 sm:px-8 lg:px-12"
    >
      <div class="mx-auto max-w-2xl rounded-[32px] border border-neutral-200 bg-neutral-50 p-8 text-center sm:p-12">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-neutral-950">
          <UIcon
            name="i-heroicons-magnifying-glass"
            class="h-7 w-7"
          />
        </div>
        <h1 class="mt-6 text-3xl font-semibold tracking-[-1%] text-neutral-950">
          Integration not found
        </h1>
        <p class="mt-4 text-base leading-7 text-neutral-600">
          This integration guide may have moved, or the content has not been published yet.
        </p>
        <UButton
          :to="{ name: 'integrations' }"
          label="Browse all integrations"
          class="mt-7 rounded-xl"
        />
      </div>
    </section>

    <OpenFormFooter class="border-t" />
  </div>
</template>

<script setup>
import CollectionAgentPrompt from '~/components/pages/collections/CollectionAgentPrompt.vue'
import { collectionPrompt, kickoffGuide } from '~/lib/client-collection-tools'
import { filterPublishedIntegrations, getIntegrationColorClasses, getOtherIntegrations, normalizeIntegration, sortIntegrations } from '~/lib/integrations.js'

defineRouteRules({
  swr: 3600,
})

const route = useRoute()
const slug = computed(() => String(route.params.slug ?? ''))
const { isAuthenticated: authenticated } = useIsAuthenticated()
const isKickoffGuide = computed(() => slug.value === 'n8n')
const configuredUrl = useRuntimeConfig().public.appUrl
const siteUrl = configuredUrl?.startsWith('http') ? configuredUrl : useRequestURL().origin
const kickoffCanonical = new URL(kickoffGuide.path, siteUrl).href

const { data: integration } = await useAsyncData(`integration-${slug.value}`, () => {
  return queryCollection('integrations')
    .path(`/integrations/${slug.value}`)
    .first()
    .then((document) => {
      if (!document) return null
      const normalized = normalizeIntegration(document)
      if (!normalized || normalized.published === false) return null
      return normalized
    })
})

const { data: allIntegrations } = await useAsyncData('integrations-related-list', () => {
  return queryCollection('integrations').all().then((documents) => {
    return filterPublishedIntegrations(documents).sort(sortIntegrations)
  })
})

const kickoffContents = computed(() => [
  { id: 'agent-prompt', text: 'Agent prompt' },
  ...(integration.value?.body?.toc?.links ?? []),
  { id: 'common-questions', text: 'Common questions', children: [{ id: kickoffGuide.faq.id, text: kickoffGuide.faq.question }] },
])
const colorClasses = computed(() => getIntegrationColorClasses(integration.value?.color))
const otherIntegrations = computed(() => getOtherIntegrations(integration.value, allIntegrations.value ?? []))

useOpnSeoMeta({
  title: () => integration.value?.seoTitle ?? integration.value?.title ?? 'Integrations',
  description: () => integration.value?.seoDescription ?? integration.value?.summary ?? 'Connect OpnForm with your existing tools and workflows.',
})

useHead(() => ({
  link: isKickoffGuide.value
    ? [{ rel: 'alternate', type: 'text/markdown', href: `${kickoffCanonical}.md` }]
    : [],
}))

const integrationSchema = computed(() => {
  if (!integration.value) return null

  const description = integration.value.seoDescription
    ?? integration.value.summary
    ?? 'Connect OpnForm with your existing tools and workflows.'

  return buildSchemaGraph([
    buildWebPageSchema({
      name: integration.value.title,
      description,
      path: route.path,
    }),
    buildBreadcrumbSchema([
      { name: 'Home', path: '/' },
      { name: 'Integrations', path: '/integrations' },
      { name: integration.value.title, path: route.path },
    ]),
    isKickoffGuide.value ? {
      '@type': 'FAQPage',
      '@id': `${kickoffCanonical}#common-questions`,
      url: kickoffCanonical,
      mainEntity: [{
        '@type': 'Question',
        '@id': `${kickoffCanonical}#${kickoffGuide.faq.id}`,
        name: kickoffGuide.faq.question,
        acceptedAnswer: { '@type': 'Answer', text: kickoffGuide.faq.answer },
      }],
    } : null,
  ])
})

useJsonLd('integration-schema', integrationSchema)
</script>
