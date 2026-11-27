import { appendResponseHeader, defineEventHandler, getHeader, getRequestURL, send, setResponseHeader } from 'h3'
import { collectionTools } from '../../lib/client-collection-tools.js'
import n8nContent from '../../content/integrations/n8n.md'

const kickoffPath = '/integrations/n8n'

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
  const explicit = path.endsWith('.md')
  const pagePath = explicit ? path.slice(0, -3) : path
  const tool = Object.values(collectionTools).find(candidate => candidate.path === pagePath)
  if (!tool && pagePath !== kickoffPath) return

  const config = useRuntimeConfig(event)
  if (pagePath === kickoffPath && config.public.selfHosted) return
  const configured = config.public.appUrl
  const canonical = new URL(pagePath, configured?.startsWith('http') ? configured : requestUrl.origin)
  const alternate = `${canonical.href}.md`
  const markdown = explicit || prefersMarkdown(getHeader(event, 'accept'))

  appendResponseHeader(event, 'vary', 'Accept')
  appendResponseHeader(event, 'link', markdown
    ? `<${canonical.href}>; rel="canonical"`
    : `<${alternate}>; rel="alternate"; type="text/markdown"`)
  if (!markdown) return

  const absolute = (path) => new URL(path, canonical).href
  const body = tool
    ? [
      `# ${tool.title}`,
      tool.description,
      `[Open the tool](${canonical.href}#tool)`,
      ...tool.sections.map(section => `## ${section.title}\n\n${section.text}`),
      `[${tool.next[1]}](${absolute(tool.next[0])})`,
      `[Set up the n8n kickoff workflow](${absolute(kickoffPath)}#try-the-client-kickoff-workflow)`,
    ].join('\n\n')
    : '# n8n Integration\n\n' + n8nContent.replace(/^---\r?\n[\s\S]*?\r?\n---\r?\n/, '').trim()
      .replace(/\]\((\/[^)]+)\)/g, (_, path) => `](${absolute(path)})`)

  setResponseHeader(event, 'content-type', 'text/markdown; charset=utf-8')
  return send(event, `${body}\n\nCanonical URL: ${canonical.href}\n`, 'text/markdown; charset=utf-8')
})
