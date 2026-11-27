import { pathToFileURL } from 'node:url'

// Nitro's entry chunk can load dependencies that read this before the entry body runs.
globalThis._importMeta_ ??= {
  env: process.env,
  url: process.argv[1] ? pathToFileURL(process.argv[1]).href : import.meta.url,
}
