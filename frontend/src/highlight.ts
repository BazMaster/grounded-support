export interface HighlightParts {
  before: string
  match: string
  after: string
}

/**
 * Finds the quote in the text and cuts the text around it.
 * Letter case, line breaks and the style of quote marks may differ.
 */
export function splitByQuote(text: string, quote: string): HighlightParts | null {
  if (quote.trim() === '') return null

  const pattern = quote
    .trim()
    .replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
    .replace(/\s+/g, '\\s+')
    .replace(/['‘’]/g, "['‘’]")
    .replace(/["“”]/g, '["“”]')
  const found = new RegExp(pattern, 'i').exec(text)
  if (!found) return null

  const end = found.index + found[0].length
  return { before: text.slice(0, found.index), match: found[0], after: text.slice(end) }
}
