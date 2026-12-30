<template>
  <div v-if="sliderTemplates.length" class="mx-auto max-w-266">
    <div class="max-w-lg mx-auto text-center md:px-1">
      <!-- <p class="text-lg font-semibold leading-8 tracking-tight text-blue-500">
        Single or multi-page forms
      </p> -->
      <h2
        class="text-3xl sm:text-5xl sm:leading-14 font-semibold text-gray-950 tracking-[-1%]"
      >
        Templates for financial services
      </h2>
      <p
        class="mt-4 text-base font-normal text-gray-600 leading-7 tracking-[-1.1%]"
      >
        All templates are fully customizable — adapt them to your compliance and
        brand requirements in minutes.
      </p>
    </div>

    <div
      v-if="sliderTemplates && sliderTemplates.length"
      class="mt-12 grid gap-6 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3"
    >

      <single-template
        v-for="template in sliderTemplates"
        :key="template.slug"
        :template="template"
      />
    </div>
  </div>
</template>

<script setup>
import SingleTemplate from "../templates/SingleTemplate.vue"

const { list } = useTemplates()
const { data: templates } = list()
const sliderTemplates = computed(() => Array.isArray(templates.value)
  ? templates.value.filter(item => item?.slug && item?.name).slice(0, 10)
  : [])
</script>
