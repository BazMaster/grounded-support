import type { Answer } from './api'

/** One question in the conversation, with its answer or error. */
export interface Entry {
  id: number
  question: string
  state: 'loading' | 'done' | 'failed'
  answer?: Answer
  error?: string
}
