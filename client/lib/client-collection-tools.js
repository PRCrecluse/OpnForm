export const collectionTools = {
  questionnaire: {
    path: '/tools/website-design-questionnaire-generator',
    title: 'Website Design Questionnaire Generator',
    description: 'Generate a client questionnaire for a new website, redesign, or online store. Preview the questions, edit them, and turn them into a private collection link.',
    primaryLabel: 'Create client collection',
    actionLabel: 'Open the questionnaire generator',
    prompt: 'Ask me whether the site is new, a redesign, or a store, and ask for the project goals. Draft a checklist of required and optional questions for copy, logos, photos, and references. Give me a reviewable questionnaire and point me to this tool to edit it and create the client link.',
    sections: [
      {
        id: 'how-it-works',
        title: 'Build a questionnaire for your project',
        text: 'Select a project type to generate a checklist covering goals, copy, brand assets, and references. Redesigns also ask for the current site and what should change. Online stores ask about the product catalog. When AI generation is available, signed-in users can describe extra requirements and review suggested questions before sharing.',
      },
      {
        id: 'collect-and-handoff',
        title: 'Turn the questionnaire into a kickoff brief',
        text: 'Sign in to create a client link. Each client can use the same link across devices to save their progress. When all required items are received, OpnForm creates a kickoff brief in your workspace.',
      },
    ],
    next: ['/tools/file-collection-link', 'Create a files-only collection'],
  },
  files: {
    path: '/tools/file-collection-link',
    title: 'No-Login File Collection Link',
    description: 'Create a private upload link for logos, photos, and other project files. Clients can upload in batches from their phone or computer without an account.',
    primaryLabel: 'Create file collection link',
    actionLabel: 'Open the file collection tool',
    prompt: 'Ask me for the project name, the files we need before kickoff, and any optional files. Return a checklist grouped into required and optional categories. Use this tool to prepare the link, and ask me before setting a recipient or deadline.',
    sections: [
      {
        id: 'how-it-works',
        title: 'Set up a private upload link',
        text: 'Name the request and add the file categories you need. Sign in to create the link, then copy it or share it through Messages on supported devices. Anyone with the link can access the request.',
      },
      {
        id: 'track-files',
        title: 'Track missing files',
        text: 'Mark the file categories you need before kickoff as required. OpnForm shows what came in and what is missing. When email delivery is enabled, set a deadline and an email address to remind the client about the missing required items.',
      },
    ],
    next: ['/tools/website-design-questionnaire-generator', 'Generate a full website questionnaire'],
  },
}

export const collectionGuideIndex = '/client-materials.md'

export const kickoffGuide = {
  path: '/integrations/n8n',
  title: 'n8n Integration',
  actionLabel: 'Create a website design questionnaire',
  actionPath: collectionTools.questionnaire.path,
  prompt: 'Help me connect an OpnForm client collection to n8n. Ask whether I am testing the sample or connecting a real collection. For a sample, have me import and run the JSON without credentials. For a live collection, map kickoff_brief, dashboard_url, and collection_key, keep test and production URLs separate, and wait for my approval before enabling external delivery. Return the steps and a test checklist.',
  faq: {
    id: 'can-i-use-a-generic-webhook-instead',
    question: 'Can I use a generic webhook instead?',
    answer: "Yes. The sample uses OpnForm's Webhook Notification integration and n8n's Webhook node. Paste the receiving URL into OpnForm and capture a test payload before mapping fields.",
  },
}

export function collectionPrompt(instructions, pageUrl) {
  return `${instructions} Tool or reference page: ${pageUrl}`
}

export const projectTypes = [
  { label: 'New website', value: 'new' },
  { label: 'Website redesign', value: 'redesign' },
  { label: 'Online store', value: 'store' },
]

export function generateCollectionFields(type) {
  const assets = [
    { name: 'Logo files', type: 'files', required: true, help: 'Upload the primary logo and any alternate versions.' },
    { name: 'Brand photos and graphics', type: 'files', required: type === 'files', help: 'Upload files you have permission to use on the website.' },
  ]
  if (type === 'files') return assets

  const questions = [
    { name: 'Business and website goals', type: 'paragraph', required: true, help: 'What do you do and what should visitors do on the site?' },
    { name: 'Target customers', type: 'paragraph', required: true, help: 'Who should the site reach?' },
    { name: 'Page list and website copy', type: 'paragraph', required: true, help: 'Paste approved copy or include a link to a shared document.' },
    ...assets,
    { name: 'Reference website', type: 'url', required: false, help: 'Share a site you like, then explain what you like about it in the project notes.' },
    { name: 'Project notes', type: 'paragraph', required: false, help: 'Include launch dates, accessibility needs, approvals, and any other context.' },
  ]
  if (type === 'redesign') {
    questions.unshift(
      { name: 'Current website', type: 'url', required: true },
      { name: 'What should change?', type: 'paragraph', required: true, help: 'Explain what works today, what needs fixing, and what should be carried over.' },
    )
  }
  if (type === 'store') {
    questions.unshift(
      { name: 'Catalog and fulfillment', type: 'paragraph', required: true, help: 'Describe your products, variants, payment methods, and shipping regions.' },
      { name: 'Product catalog files', type: 'files', required: false },
    )
  }
  return questions
}
