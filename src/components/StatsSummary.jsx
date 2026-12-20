/**
 * Small grid of summary stat tiles - average, range, time-in-range, and
 * reading count - for the dashboard's lookback window.
 * @param {{stats: {count: number, unit: string|null, average: number|null, min: number|null, max: number|null, time_in_range_percent: number|null, range: {low: number, high: number}}}} props
 */
export default function StatsSummary({ stats }) {
  if (stats.count === 0) {
    return <p className="empty-state">No readings yet.</p>
  }

  return (
    <div className="stats-grid">
      <div className="stat-tile">
        <div className="stat-tile__value">
          {stats.average} <span className="stat-tile__unit">{stats.unit}</span>
        </div>
        <div className="stat-tile__label">Average</div>
      </div>
      <div className="stat-tile">
        <div className="stat-tile__value">
          {stats.min}–{stats.max}
        </div>
        <div className="stat-tile__label">Range ({stats.unit})</div>
      </div>
      <div className="stat-tile">
        <div className="stat-tile__value">{stats.time_in_range_percent}%</div>
        <div className="stat-tile__label">
          Time in range ({stats.range.low}–{stats.range.high})
        </div>
      </div>
      <div className="stat-tile">
        <div className="stat-tile__value">{stats.count}</div>
        <div className="stat-tile__label">Readings</div>
      </div>
    </div>
  )
}
