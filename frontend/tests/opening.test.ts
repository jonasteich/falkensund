import { describe, expect, it } from 'vitest'
import { isOpenAt, weekPlan } from '../shared/opening'

const office = {
  openingHours: [{ weekday: 4, opens: '14:00', closes: '18:00' }, { weekday: 4, opens: '09:00', closes: '12:00' }],
  exceptions: [{ day: '2026-12-24', opens: '', closes: '', note: 'Heiligabend' }, { day: '2026-12-25', opens: '10:00', closes: '11:00', note: '' }],
}
describe('isOpenAt', () => {
  it.each([
    ['2026-12-17T07:59:00Z', false], ['2026-12-17T08:00:00Z', true], ['2026-12-17T11:00:00Z', false], ['2026-12-17T13:00:00Z', true],
    ['2026-07-16T07:00:00Z', true], // summer time: 09:00
    ['2026-12-24T09:00:00Z', false], ['2026-12-25T09:30:00Z', true], ['2026-12-18T09:00:00Z', false],
  ])('%s → %s', (moment, expected) => expect(isOpenAt(office, new Date(moment))).toBe(expected))
})
it('shows seven days, sorted', () => {
  const plan = weekPlan(office.openingHours)
  expect(plan).toHaveLength(7)
  expect(plan[3]!.ranges.map((range) => range.opens)).toEqual(['09:00', '14:00'])
})
