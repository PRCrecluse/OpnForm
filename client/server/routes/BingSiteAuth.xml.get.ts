// Supply the existing public verification file only on the configured deployment.
export default defineEventHandler((event) => {
  const encoded = process.env.BING_SITE_AUTH_XML_BASE64
  if (!encoded) throw createError({ statusCode: 404, statusMessage: 'Not Found' })
  setResponseHeader(event, 'Content-Type', 'application/xml; charset=utf-8')
  return Buffer.from(encoded, 'base64')
})
