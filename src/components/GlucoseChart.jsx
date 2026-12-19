import { CartesianGrid, Line, LineChart, ReferenceLine, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'

const LOW_THRESHOLD = 4.0
const HIGH_THRESHOLD = 10.0

/** @param {{active: boolean, payload: Array, label: string}} props */
function ChartTooltip({ active, payload }) {
  if (!active || !payload?.length) return null
  const point = payload[0].payload
  const time = new Date(point.captured_at).toLocaleString('en-GB', {
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
  return (
    <div className="card card--tooltip">
      <strong>
        {point.value} {point.unit}
      </strong>
      {point.trend && <span className="muted-text"> {point.trend}</span>}
      <div className="muted-text">{time}</div>
    </div>
  )
}

/**
 * Time-series line of recent glucose readings, with a shaded 4-10 mmol/L target
 * band for context. Single series, so no legend box - the card title names it.
 * @param {{readings: Array<{captured_at: string, value: number, unit: string, trend: string|null}>}} props
 */
export default function GlucoseChart({ readings }) {
  if (readings.length === 0) {
    return <p className="empty-state">No readings yet.</p>
  }

  const latest = readings[readings.length - 1]

  return (
    <ResponsiveContainer width="100%" height={320}>
      <LineChart data={readings} margin={{ top: 16, right: 24, left: 0, bottom: 0 }}>
        <CartesianGrid stroke="var(--colour-border)" strokeWidth={1} vertical={false} />
        <XAxis
          dataKey="captured_at"
          tickFormatter={(value) =>
            new Date(value).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })
          }
          stroke="var(--colour-text-muted)"
          tick={{ fill: 'var(--colour-text-muted)', fontSize: 12 }}
        />
        <YAxis
          domain={[0, 'dataMax + 2']}
          stroke="var(--colour-text-muted)"
          tick={{ fill: 'var(--colour-text-muted)', fontSize: 12 }}
          label={{ value: latest.unit, angle: -90, position: 'insideLeft', fill: 'var(--colour-text-muted)' }}
        />
        <ReferenceLine
          y={LOW_THRESHOLD}
          stroke="var(--colour-warning)"
          strokeDasharray="4 4"
          label={{ value: 'low', position: 'insideBottomLeft', fill: 'var(--colour-text-muted)', fontSize: 11 }}
        />
        <ReferenceLine
          y={HIGH_THRESHOLD}
          stroke="var(--colour-warning)"
          strokeDasharray="4 4"
          label={{ value: 'high', position: 'insideTopLeft', fill: 'var(--colour-text-muted)', fontSize: 11 }}
        />
        <Tooltip content={<ChartTooltip />} />
        <Line
          type="monotone"
          dataKey="value"
          stroke="var(--colour-primary)"
          strokeWidth={2}
          dot={false}
          activeDot={{ r: 4, stroke: 'var(--colour-surface)', strokeWidth: 2 }}
          isAnimationActive={false}
        />
      </LineChart>
    </ResponsiveContainer>
  )
}
