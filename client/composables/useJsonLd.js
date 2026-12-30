import { toValue } from "vue"

export function serializeJsonLd(schema, origin = "") {
  // Only relocate IDs and links that describe pages on this instance.
  return JSON.stringify(schema, (key, value) => {
    if (!origin || typeof value !== "string" || !["@id", "url", "item"].includes(key)) return value
    return value.replace(/^https:\/\/opnform\.com(?=\/(?:#|$|integrations(?:[\/#]|$))|$)/, () => origin)
  })
    .replace(/</g, "\\u003C")
    .replace(/>/g, "\\u003E")
    .replace(/&/g, "\\u0026")
    .replace(/\u2028/g, "\\u2028")
    .replace(/\u2029/g, "\\u2029")
}

export function useJsonLd(key, schema) {
  // Capture config during Vue setup. Head rendering can run after Nuxt releases its context.
  const configured = useRuntimeConfig().public.appUrl
  let origin = ""
  if (/^https?:\/\//i.test(configured)) {
    try {
      origin = new URL(configured).origin
    } catch {
      // Ignore malformed origins without breaking page rendering.
    }
  }
  return useHead(() => {
    const value = toValue(schema)
    const schemas = (Array.isArray(value) ? value : [value]).filter(Boolean)

    if (schemas.length === 0) {
      return {}
    }

    return {
      script: schemas.map((item, index) => ({
        key: schemas.length === 1 ? key : `${key}-${index}`,
        type: "application/ld+json",
        textContent: serializeJsonLd(item, origin),
      })),
    }
  })
}
