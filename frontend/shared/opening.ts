export interface Range { opens: string, closes: string }
export interface OpeningHours {
  /** weekday: 1 = Monday … 7 = Sunday */
  openingHours: ({ weekday: number } & Range)[]
  exceptions: { day: string, opens: string, closes: string, note: string }[]
}

export function weekPlan(hours: OpeningHours['openingHours']): { weekday: number, ranges: Range[] }[] {
  return [1, 2, 3, 4, 5, 6, 7].map((weekday) => ({
    weekday,
    ranges: hours.filter((entry) => Number(entry.weekday) === weekday).toSorted((a, b) => a.opens.localeCompare(b.opens)),
  }))
}

/** Opening hours are local times of the town, wherever the visitor or the server is. */
export function isOpenAt(location: OpeningHours, moment: Date): boolean {
  const parts = Object.fromEntries(
    new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Berlin', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
      .formatToParts(moment).map((part) => [part.type, part.value]),
  )
  const day = `${parts.year}-${parts.month}-${parts.day}`
  const clock = `${parts.hour}:${parts.minute}`
  const exception = location.exceptions.find((entry) => entry.day.slice(0, 10) === day)
  if (exception) return exception.opens !== '' && exception.closes !== '' && exception.opens <= clock && clock < exception.closes
  const weekday = new Date(`${day}T12:00:00Z`).getUTCDay() || 7
  return location.openingHours.some((entry) => Number(entry.weekday) === weekday && entry.opens <= clock && clock < entry.closes)
}
