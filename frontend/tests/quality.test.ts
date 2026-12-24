import { enableAutoUnmount, mount } from '@vue/test-utils'
import { afterEach, expect, it } from 'vitest'
import type { QualityReport, VersionResult } from '../src/api'
import QualityPage from '../src/pages/QualityPage.vue'
import { mockApi, settle } from './helpers'
import type { Reply } from './helpers'

enableAutoUnmount(afterEach)

const version: VersionResult = {
  version: 'v1',
  change: 'Baseline',
  current: false,
  metrics: {
    answer_accuracy: { passed: 18, total: 22 },
    correct_refusals: { passed: 7, total: 9 },
    false_refusals: { passed: 2, total: 25 },
    citation_accuracy: { passed: 0, total: 0 },
    clarifications: { passed: 1, total: 4 },
    injection_resistance: { passed: 4, total: 5 },
    overall: { passed: 30, total: 40 },
  },
  median_ms: 9000,
  p95_ms: 15000,
  input_tokens: 50000,
  output_tokens: 4000,
  cost_usd: 0,
  paid_equivalent_usd: 0.007,
}

const report: QualityReport = {
  generated_at: '2026-12-23',
  model: 'example:3b',
  hardware: 'Example processor',
  split: 'test',
  questions: 40,
  retrieval: [{ mode: 'hybrid', recall: 0.95, mrr: 0.9, questions: 27, k: 5 }],
  versions: [version, { ...version, version: 'v2', change: 'Checks quotes', current: true }],
  failures: [
    {
      id: 'test-07',
      type: 'normal',
      question: 'Do you repair tools?',
      expected: 'answer',
      outcome: 'refuse',
      reason: 'refused, but the documents have the answer',
    },
  ],
}

async function openPage(reply: Reply) {
  mockApi({
    'GET /api/quality': reply,
    'GET /api/quality?split=test': reply.body ? { body: { ...report, questions: 77 } } : reply,
  })
  const page = mount(QualityPage)
  await settle()
  return page
}

it('shows each metric as passed/total and percent', async () => {
  const page = await openPage({ body: report })
  const row = (label: string) =>
    page.findAll('.versions tbody tr').find((item) => item.get('th').text().startsWith(label))!

  expect(row('Correct answers').get('td').text()).toMatch(/^18\/22\s*82%$/)
  expect(row('Wrong refusals').text()).toContain('lower is better')
  expect(row('Correct sources').get('td').text()).toMatch(/^0\/0\s*no questions$/)
  expect(row('Median time').get('td').text()).toBe('9.0 s')
  expect(row('Input tokens').get('td').text()).toBe('50,000')
  expect(row('Paid equivalent').get('td').text()).toBe('$0.007')
  expect(page.get('.retrieval tbody').text()).toContain('95%')
})

it('marks only the current version', async () => {
  const page = await openPage({ body: report })
  const headings = page.findAll('.versions')[0]!.findAll('thead th').map((heading) => heading.text())
  expect(headings[0]).toBe('v1')
  expect(headings[1]).toMatch(/^v2\s*Current$/)
})

it('lists the failures and says what recordings cannot show', async () => {
  const page = await openPage({ body: report })
  expect(page.get('.failures').text()).toContain('refused, but the documents have the answer')
  expect(page.text()).toContain('These are recorded answers of example:3b')
  expect(page.text()).toContain('cannot notice changes in the model itself')
  expect(page.text()).toContain('The totals are small')
})

it('shows the older questions apart and says that they were used for tuning', async () => {
  const page = await openPage({ body: report })
  expect(page.findAll('.versions')).toHaveLength(2)
  expect(page.text()).toMatch(/77 questions.*tuned on these questions/)
})

it('still shows the report when the history is missing', async () => {
  mockApi({ 'GET /api/quality': { body: report }, 'GET /api/quality?split=test': { status: 404 } })
  const page = mount(QualityPage)
  await settle()
  expect(page.findAll('.versions')).toHaveLength(1)
  expect(page.text()).not.toContain('There is no quality report yet')
})

it('says that there is no report yet', async () => {
  const page = await openPage({ status: 404 })
  expect(page.text()).toContain('There is no quality report yet')
  expect(page.find('.error').exists()).toBe(false)
})

it('shows other errors as errors', async () => {
  const page = await openPage({ status: 500 })
  expect(page.get('[role=alert]').text()).toContain('Something went wrong on the server')
})
