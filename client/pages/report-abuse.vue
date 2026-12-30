<template>
  <div>
    <div
      class="h-screen w-screen mt-4"
      style="height: 100%;"
    >
      <h1 class="text-center text-3xl font-semibold">Report abuse</h1>
      <iframe
        title="Report abuse on opnform.com"
        id="opnform-form-abuse-report-wnociq"
        style="border:none;width:100%;min-height: 1000px;"
        src="https://opnform.com/forms/opnform-form-abuse-report-wnociq"
      />
    </div>
    <open-form-footer />
  </div>
</template>

<script setup>
useOpnSeoMeta({
  description: "Use the embedded form hosted by opnform.com to report suspected misuse of an OpnForm form.",
  title: "Report Abuse",
})
definePageMeta({
  middleware: ["self-hosted"]
})
defineRouteRules({
  swr: 3600,
})

useHead({
  script: [
    {
      src: 'https://opnform.com/widgets/iframe.min.js',
      onload: "initEmbed('opnform-form-abuse-report-wnociq')"
    }
  ]
})
</script>
