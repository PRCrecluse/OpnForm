// Simulate delayed SSR head rendering after the request's Nuxt context has ended.
import assert from 'node:assert/strict'
import { useJsonLd } from '../composables/useJsonLd.js'
import { buildWebPageSchema, buildSchemaGraph, buildBreadcrumbSchema } from '../composables/useOpnSchema.js'

const capture = (origin, path) => {
  globalThis.useRuntimeConfig = () => ({ public: { appUrl: origin + '/' } })
  globalThis.useHead = render => render
  const render = useJsonLd('test', () => buildSchemaGraph([
    buildWebPageSchema({ path, name: 'Form & integration' }),
    buildBreadcrumbSchema([{ path, name: 'Home' }]),
    { url: 'https://opnform.com/docs', name: 'https://opnform.com/' },
  ]))
  globalThis.useRuntimeConfig = () => { throw new Error('Nuxt context expired') }
  return () => {
    const text = render().script[0].textContent
    const [page, crumbs, external] = JSON.parse(text)['@graph']
    assert.equal(page.url, origin + path)
    assert.equal(page.isPartOf['@id'], origin + '/#website')
    assert.equal(page.about['@id'], origin + '/#software')
    assert.equal(crumbs.itemListElement[0].item, page.url)
    assert.equal(external.url, 'https://opnform.com/docs')
    assert.equal(external.name, 'https://opnform.com/')
    assert.ok(!text.includes('&'))
  }
}

const home = capture('https://forms.example.org', '/')
const integrations = capture('https://forms.example.net', '/integrations')
const detail = capture('https://forms.example.com', '/integrations/email')
detail()
home()
integrations()
