import type { Score } from './api'

export const percent = (share: number) => `${Math.round(share * 100)}%`

export const scorePercent = ({ passed, total }: Score) =>
  total === 0 ? 'no questions' : percent(passed / total)

export const seconds = (ms: number) => `${(ms / 1000).toFixed(1)} s`

export const wholeNumber = (value: number) => value.toLocaleString('en')

export const dollars = (value: number) =>
  value === 0 ? '$0' : `$${value.toLocaleString('en', { maximumSignificantDigits: 2 })}`
