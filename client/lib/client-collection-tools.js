export const collectionTools = {
  questionnaire: {
    path: '/tools/website-design-questionnaire-generator',
    title: 'Website Design Questionnaire Generator',
    description: 'Generate a client questionnaire for a new website, redesign, or online store. Preview the questions, edit them, and turn them into a private collection link.',
    primaryLabel: 'Create client collection',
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
    sections: [
      {
        id: 'how-it-works',
        title: 'Set up a private upload link',
        text: 'Name the request and add the file categories you need. Sign in to create the link, then copy it or share it through Messages on supported devices. Anyone with the link can access the request.',
      },
      {
        id: 'track-files',
        title: 'Track missing files',
        text: 'Mark the file categories you need before kickoff as required. OpnForm shows what came in and what is missing. If you set a deadline and an email address, the reminder lists only the missing required items.',
      },
    ],
    next: ['/tools/website-design-questionnaire-generator', 'Generate a full website questionnaire'],
  },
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
