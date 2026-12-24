// Typed client for the API described in docs/api.md.

export interface Status {
  mode: 'recorded' | 'live'
  version: string
  provider: string
  model: string
  paid: boolean
}

export type QuestionType = 'normal' | 'unanswerable' | 'ambiguous' | 'injection'

export interface Suggestion {
  question: string
  type: QuestionType
}

export interface PassageLink {
  passage: string
  document: string
  title: string
  heading: string
}

export interface Citation extends PassageLink {
  quote: string
}

export interface Statement {
  text: string
  citation: Citation
}

export interface Answer {
  question: string
  outcome: 'answer' | 'clarify' | 'refuse' | 'not_recorded'
  statements: Statement[]
  message: string | null
  options: PassageLink[]
  handoff: boolean
  recorded: boolean
  model: string
  duration_ms: number | null
}

export interface DocumentSection {
  passage: string
  heading: string
  text: string
  removed: string | null
}

export interface SourceDocument {
  slug: string
  title: string
  note: string | null
  sections: DocumentSection[]
}

export interface Score {
  passed: number
  total: number
}

export type MetricName =
  | 'answer_accuracy'
  | 'correct_refusals'
  | 'false_refusals'
  | 'citation_accuracy'
  | 'clarifications'
  | 'injection_resistance'
  | 'overall'

export interface RetrievalResult {
  mode: string
  recall: number
  mrr: number
  questions: number
  k: number
}

export interface VersionResult {
  version: string
  change: string
  current: boolean
  metrics: Record<MetricName, Score>
  median_ms: number
  p95_ms: number
  input_tokens: number
  output_tokens: number
  cost_usd: number
  paid_equivalent_usd: number
}

export interface Failure {
  id: string
  type: string
  question: string
  expected: string
  outcome: string
  reason: string
}

export interface QualityReport {
  generated_at: string
  model: string
  hardware: string
  split: string
  questions: number
  retrieval: RetrievalResult[]
  versions: VersionResult[]
  failures: Failure[]
}

/** A failed request. `status` is 0 when no answer came from the server. */
export class ApiError extends Error {
  readonly status: number

  constructor(status: number, message: string) {
    super(message)
    this.status = status
  }
}

async function request<T>(path: string, body?: object): Promise<T> {
  let response: Response
  try {
    response = await fetch(`/api${path}`, {
      method: body ? 'POST' : 'GET',
      headers: {
        Accept: 'application/json',
        ...(body ? { 'Content-Type': 'application/json' } : {}),
      },
      body: body ? JSON.stringify(body) : undefined,
    })
  } catch {
    throw new ApiError(0, '')
  }

  // An error page from a proxy may not be JSON.
  const data = await response.json().catch(() => null)
  if (!response.ok || data === null) {
    throw new ApiError(response.status, typeof data?.message === 'string' ? data.message : '')
  }
  return data as T
}

export const getStatus = () => request<Status>('/status')

export const getSuggestions = async () =>
  (await request<{ suggestions: Suggestion[] }>('/suggestions')).suggestions

export const ask = (question: string) => request<Answer>('/ask', { question })

export const handOff = async (question: string, note: string) =>
  (await request<{ reference: string }>('/handoffs', note ? { question, note } : { question })).reference

export const getDocument = (slug: string) =>
  request<SourceDocument>(`/documents/${encodeURIComponent(slug)}`)

/** The final comparison on questions that were not used for tuning. */
export const getQuality = () => request<QualityReport>('/quality')

/** All versions on the older questions. */
export const getQualityHistory = () => request<QualityReport>('/quality?split=test')

/** Says what went wrong and what the visitor can do about it. */
export function errorText(error: unknown): string {
  const status = error instanceof ApiError ? error.status : -1
  const message = error instanceof ApiError ? error.message : ''

  switch (status) {
    case 0:
      return 'No connection to the server. Check that the project is running, then try again.'
    case 402:
      return 'The spending limit for the paid model is reached, so no request was sent. Raise the limit in the settings or switch to the local model.'
    case 404:
      return 'This was not found on the server.'
    case 422:
      return message || 'The server did not accept this text. Change it and try again.'
    case 429:
      return 'Too many requests in a short time. Wait a minute, then try again.'
    case 503:
      return 'The local model does not respond. It may still be starting: wait a moment, then try again.'
    default:
      return 'Something went wrong on the server. Try again.'
  }
}
