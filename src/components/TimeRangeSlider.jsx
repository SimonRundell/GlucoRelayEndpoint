export const RANGES = [
  { label: '24H', title: 'Last 24 hours', hours: 24 },
  { label: '7D', title: 'Last 7 days', hours: 24 * 7 },
  { label: '1M', title: 'Last month', hours: 24 * 31 },
  { label: '3M', title: 'Last 3 months', hours: 24 * 93 },
]

/**
 * A 4-step slider for choosing the stats/chart lookback window (24h/7d/1 month/3 months).
 * @param {{selectedIndex: number, onChange: (index: number) => void}} props
 */
export default function TimeRangeSlider({ selectedIndex, onChange }) {
  return (
    <div className="time-range-slider">
      <input
        type="range"
        min={0}
        max={RANGES.length - 1}
        step={1}
        value={selectedIndex}
        onChange={(event) => onChange(Number(event.target.value))}
        className="time-range-slider__input"
        aria-label="Stats time range"
      />
      <div className="time-range-slider__labels">
        {RANGES.map((range, index) => (
          <span
            key={range.label}
            className={
              index === selectedIndex
                ? 'time-range-slider__label time-range-slider__label--active'
                : 'time-range-slider__label'
            }
          >
            {range.label}
          </span>
        ))}
      </div>
    </div>
  )
}
