import { expect, it } from 'vitest'
import { splitByQuote } from '../src/highlight'

it('finds a quote when line breaks, letter case and quote marks differ', () => {
  expect(splitByQuote("First. It’s free\nover 60 euros. Last.", "it's free over 60 euros.")).toEqual({
    before: 'First. ',
    match: 'It’s free\nover 60 euros.',
    after: ' Last.',
  })
})

it('reads special characters in a quote as plain text', () => {
  expect(splitByQuote('Pots (40 cm) cost 5.00', '(40 cm) cost 5.00')?.before).toBe('Pots ')
  expect(splitByQuote('Pots cost 5x00', '5.00')).toBeNull()
})

it('returns nothing for a quote that is not in the text', () => {
  expect(splitByQuote('Some text', 'other')).toBeNull()
  expect(splitByQuote('Some text', ' ')).toBeNull()
})
