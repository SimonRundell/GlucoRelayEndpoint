/** Today's date as YYYY-MM-DD in UTC - matches how the backend buckets "a day" (captured_at is UTC). */
export function todayUtc() {
  return new Date().toISOString().slice(0, 10)
}

/** @param {string} dayString YYYY-MM-DD @param {number} delta days to shift, signed */
export function shiftDay(dayString, delta) {
  const date = new Date(`${dayString}T00:00:00Z`)
  date.setUTCDate(date.getUTCDate() + delta)
  return date.toISOString().slice(0, 10)
}

function formatDayLabel(dayString) {
  if (dayString === todayUtc()) return 'Today'
  if (dayString === shiftDay(todayUtc(), -1)) return 'Yesterday'
  return new Date(`${dayString}T00:00:00Z`).toLocaleDateString('en-GB', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    timeZone: 'UTC',
  })
}

/**
 * Prev/next controls for paging the readings table one calendar day (UTC) at a time.
 * @param {{day: string, onPrev: () => void, onNext: () => void, disableNext: boolean}} props
 */
export default function DayPager({ day, onPrev, onNext, disableNext }) {
  return (
    <div className="day-pager">
      <button
        type="button"
        className="btn btn--secondary day-pager__button"
        onClick={onPrev}
        aria-label="Previous day"
      >
        ‹
      </button>
      <span className="day-pager__label">{formatDayLabel(day)}</span>
      <button
        type="button"
        className="btn btn--secondary day-pager__button"
        onClick={onNext}
        disabled={disableNext}
        aria-label="Next day"
      >
        ›
      </button>
    </div>
  )
}
