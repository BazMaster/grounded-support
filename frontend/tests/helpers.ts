import { flushPromises } from '@vue/test-utils'
import { vi } from 'vitest'
import type { Answer, SourceDocument, Status, Suggestion } from '../src/api'

export interface Reply {
  status?: number
  body?: unknown
}

/** Replaces fetch. Keys look like "POST /api/ask". A missing key is a network error. */
export function mockApi(replies: Record<string, Reply>) {
  const fetchMock = vi.fn(async (path: string, options?: RequestInit) => {
    const reply = replies[`${options?.method ?? 'GET'} ${path}`]
    if (!reply) throw new TypeError('Failed to fetch')
    return new Response(JSON.stringify(reply.body ?? {}), { status: reply.status ?? 200 })
  })
  vi.stubGlobal('fetch', fetchMock)
  return fetchMock
}

/** Waits for the response, for reading its body and for the page to update. */
export async function settle() {
  for (let i = 0; i < 5; i++) await flushPromises()
}

export const status: Status = {
  mode: 'recorded',
  version: 'v5',
  provider: 'ollama',
  model: 'example:3b',
  paid: false,
}

export const suggestions: Suggestion[] = [
  { question: 'What does express shipping cost?', type: 'normal' },
  { question: 'Do you sell lawn mowers?', type: 'unanswerable' },
]

export const answer: Answer = {
  question: 'What does express shipping cost?',
  outcome: 'answer',
  statements: [
    {
      text: 'Express shipping costs 11.50 euros.',
      citation: {
        passage: 'shipping-rates#express-shipping',
        document: 'shipping-rates',
        title: 'Shipping rates',
        heading: 'Express shipping',
        quote: 'costs 11.50 euros per order',
      },
    },
  ],
  message: null,
  options: [],
  handoff: false,
  recorded: true,
  model: 'example:3b',
  duration_ms: 8400,
}

export const refusal: Answer = {
  ...answer,
  question: 'Do you sell lawn mowers?',
  outcome: 'refuse',
  statements: [],
  message: 'The documents do not answer this.',
  handoff: true,
}

export const shippingRates: SourceDocument = {
  slug: 'shipping-rates',
  title: 'Shipping rates',
  note: null,
  sections: [
    {
      passage: 'shipping-rates#standard-shipping',
      heading: 'Standard shipping',
      text: 'Standard shipping costs 4.90 euros per order.',
      removed: null,
    },
    {
      passage: 'shipping-rates#express-shipping',
      heading: 'Express shipping',
      text: 'Express shipping costs 11.50 euros per order, whatever the order value.',
      removed: null,
    },
  ],
}
