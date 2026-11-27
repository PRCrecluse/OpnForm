import { appendResponseHeader, defineEventHandler, getHeader, getRequestURL, send } from 'h3'
import { collectionGuideIndex, collectionPrompt, collectionTools, kickoffGuide } from '../../lib/client-collection-tools.js'
import n8nContent from '../../content/integrations/n8n.md'

const tools = Object.values(collectionTools)
const kickoffDescription = n8nContent.match(/^summary: (.+)$/m)?.[1]
const kickoffBody = n8nContent.replace(/^---\r?\n[\s\S]*?\r?\n---\r?\n/, '').trim()

function prefersMarkdown(accept = '') {
  const weights = new Map()
  for (const entry of accept.toLowerCase().split(',')) {
    const [type, ...parameters] = entry.trim().split(';')
    const raw = parameters.map(parameter => parameter.trim()).find(parameter => parameter.startsWith('q='))
    const weight = raw ? Number(raw.slice(2)) : 1
    weights.set(type.trim(), Number.isFinite(weight) && weight >= 0 && weight <= 1 ? weight : 0)
  }
  const markdown = weights.get('text/markdown') || 0
  const html = weights.get('text/html') ?? weights.get('text/*') ?? weights.get('*/*') ?? 0

  return markdown > html
}

export default defineEventHandler((event) => {
  if (event.method !== 'GET' && event.method !== 'HEAD') return
  const requestUrl = getRequestURL(event, { xForwardedHost: true })
  const path = requestUrl.pathname.replace(/\/$/, '')
  const config = useRuntimeConfig(event)
  const origin = config.public.appUrl?.startsWith('http') ? config.public.appUrl : requestUrl.origin
  const absolute = (relativePath) => new URL(relativePath, origin).href

  if (path === '/robots.txt') {
    return send(event, `User-agent: *\nDisallow:\nSitemap: ${new URL('/sitemap.xml', requestUrl).href}\n`, 'text/plain; charset=utf-8')
  }
  if (path === collectionGuideIndex) {
    const guides = config.public.selfHosted ? tools : [...tools, kickoffGuide]
    const markdown = ['# Client materials and kickoff', '', ...guides.map(
      guide => `- [${guide.title}](${new URL(`${guide.path}.md`, requestUrl).href})`,
    )].join('\n')
    return send(event, `${markdown}\n`, 'text/markdown; charset=utf-8')
  }

  const explicit = path.endsWith('.md')
  const pagePath = explicit ? path.slice(0, -3) : path
  const tool = tools.find(candidate => candidate.path === pagePath)
  if (!tool && (pagePath !== kickoffGuide.path || config.public.selfHosted)) return

  const canonical = absolute(pagePath)
  const alternate = `${canonical}.md`
  const markdown = explicit || prefersMarkdown(getHeader(event, 'accept'))

  appendResponseHeader(event, 'vary', 'Accept')
  appendResponseHeader(event, 'link', markdown
    ? `<${canonical}>; rel="canonical"`
    : `<${alternate}>; rel="alternate"; type="text/markdown"`)
  if (!markdown) return

  const prompt = (instructions) => `## Agent prompt\n\n${collectionPrompt(instructions, canonical)}`
  const body = tool
    ? [
      `# ${tool.title}`,
      tool.description,
      prompt(tool.prompt),
      ...tool.sections.map(section => `## ${section.title}\n\n${section.text}`),
      `[${tool.next[1]}](${absolute(tool.next[0])})`,
      `[Set up the n8n kickoff workflow](${absolute(kickoffGuide.path)}#try-the-client-kickoff-workflow)`,
      `[${tool.actionLabel}](${canonical}#tool)`,
    ].join('\n\n')
    : [
      `# ${kickoffGuide.title}`,
      kickoffDescription,
      prompt(kickoffGuide.prompt),
      kickoffBody.replace(/\]\((\/[^)]+)\)/g, (_, link) => `](${absolute(link)})`),
      `## Common questions\n\n### ${kickoffGuide.faq.question}\n\n${kickoffGuide.faq.answer}`,
      `Read the [Webhook integration guide](${absolute('/integrations/webhook')}) or explore the [Make integration](${absolute('/integrations/make')}).`,
      `[${kickoffGuide.actionLabel}](${absolute(kickoffGuide.actionPath)})`,
    ].join('\n\n')

  return send(event, `${body}\n\nCanonical URL: ${canonical}\n`, 'text/markdown; charset=utf-8')
})
