import { enableAutoUnmount, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import AnswerView from '../src/components/AnswerView.vue'
import { answer, refusal, settle } from './helpers'

enableAutoUnmount(afterEach)

const originalClipboard = Object.getOwnPropertyDescriptor(navigator, 'clipboard')
afterEach(() => {
  if (originalClipboard) Object.defineProperty(navigator, 'clipboard', originalClipboard)
  else Reflect.deleteProperty(navigator, 'clipboard')
})

function mockClipboard(writeText: ReturnType<typeof vi.fn>) {
  Object.defineProperty(navigator, 'clipboard', { configurable: true, value: { writeText } })
}

describe('copying an answer', () => {
  it('copies statements with numbered source titles and headings and announces success', async () => {
    const writeText = vi.fn().mockResolvedValue(undefined)
    mockClipboard(writeText)
    const first = answer.statements[0]!
    const second = {
      text: 'Standard shipping costs 4.90 euros.',
      citation: {
        passage: 'shipping-rates#standard-shipping',
        document: 'shipping-rates',
        title: 'Shipping rates',
        heading: 'Standard shipping',
        quote: 'costs 4.90 euros per order',
      },
    }
    const view = mount(AnswerView, {
      props: { answer: { ...answer, statements: [first, second, first] }, suggestions: [], busy: false },
      attachTo: document.body,
    })
    const button = view.get('button.copy')
    expect(button.element.tagName).toBe('BUTTON')
    expect(button.attributes('type')).toBe('button')
    ;(button.element as HTMLButtonElement).focus()
    expect(document.activeElement).toBe(button.element)
    await button.trigger('click')
    await settle()
    expect(writeText).toHaveBeenCalledWith(
      'Express shipping costs 11.50 euros. [1]\nStandard shipping costs 4.90 euros. [2]\nExpress shipping costs 11.50 euros. [1]\n\nSources\n[1] Shipping rates: Express shipping\n[2] Shipping rates: Standard shipping',
    )
    expect(view.get('[role=status]').text()).toBe('Answer copied.')
  })

  it('does not offer copying for refusals or other non-answer outcomes', () => {
    for (const outcome of ['refuse', 'clarify', 'not_recorded'] as const) {
      const view = mount(AnswerView, {
        props: { answer: { ...refusal, outcome }, suggestions: [], busy: false },
      })
      expect(view.find('button.copy').exists()).toBe(false)
    }
  })

  it('announces a clipboard failure without claiming success', async () => {
    const writeText = vi.fn().mockRejectedValue(new Error('Permission denied'))
    mockClipboard(writeText)
    const view = mount(AnswerView, { props: { answer, suggestions: [], busy: false } })
    await view.get('button.copy').trigger('click')
    await settle()
    expect(view.get('[role=status]').text()).toBe('Could not copy the answer.')
  })
})
