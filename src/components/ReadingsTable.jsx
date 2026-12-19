/**
 * Plain table view of readings - always reachable without hovering the chart,
 * most recent first.
 * @param {{readings: Array<{id: number, captured_at: string, value: number, unit: string, trend: string|null, device_label: string}>}} props
 */
export default function ReadingsTable({ readings }) {
  if (readings.length === 0) {
    return <p className="empty-state">No readings yet.</p>
  }

  const mostRecentFirst = [...readings].reverse()

  return (
    <div className="table-wrap">
      <table className="table">
        <thead>
          <tr>
            <th>Time</th>
            <th>Value</th>
            <th>Trend</th>
            <th>Device</th>
          </tr>
        </thead>
        <tbody>
          {mostRecentFirst.map((reading) => (
            <tr key={reading.id}>
              <td>{new Date(reading.captured_at).toLocaleString('en-GB')}</td>
              <td className="numeric">
                {reading.value} {reading.unit}
              </td>
              <td>{reading.trend ?? '—'}</td>
              <td>{reading.device_label}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
