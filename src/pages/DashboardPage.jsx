import { lazy, Suspense, useEffect, useState } from 'react'
import apiClient from '../api/client'
import DayPager, { shiftDay, todayUtc } from '../components/DayPager'
import ReadingsTable from '../components/ReadingsTable'
import StatsSummary from '../components/StatsSummary'
import TimeRangeSlider, { RANGES } from '../components/TimeRangeSlider'

// recharts is a fairly heavy dependency - split it into its own chunk rather
// than loading it eagerly for every page (login, devices) that doesn't need it.
const GlucoseChart = lazy(() => import('../components/GlucoseChart'))

const DEFAULT_RANGE_INDEX = 1 // 7 days

/** Stats + trend chart + table of the signed-in user's glucose readings across all their devices. */
export default function DashboardPage() {
  const [rangeIndex, setRangeIndex] = useState(DEFAULT_RANGE_INDEX)
  const range = RANGES[rangeIndex]

  const [selectedDay, setSelectedDay] = useState(todayUtc())

  const [tableReadings, setTableReadings] = useState([])
  const [isTableLoading, setIsTableLoading] = useState(true)
  const [tableError, setTableError] = useState('')

  const [chartReadings, setChartReadings] = useState([])
  const [isChartLoading, setIsChartLoading] = useState(true)
  const [chartError, setChartError] = useState('')

  const [stats, setStats] = useState(null)
  const [statsError, setStatsError] = useState('')

  // The readings table pages one calendar day (UTC) at a time, rather than a
  // fixed recent-N list - otherwise it grows unbounded as readings accumulate
  // over weeks/months.
  useEffect(() => {
    let cancelled = false
    setIsTableLoading(true)
    apiClient
      .get('/readings/list.php', { params: { day: selectedDay } })
      .then((response) => {
        if (!cancelled) setTableReadings(response.data.readings)
      })
      .catch(() => {
        if (!cancelled) setTableError('Could not load readings.')
      })
      .finally(() => {
        if (!cancelled) setIsTableLoading(false)
      })
    return () => {
      cancelled = true
    }
  }, [selectedDay])

  // Chart and stats share the slider's selected lookback window.
  useEffect(() => {
    let cancelled = false
    setIsChartLoading(true)

    apiClient
      .get('/readings/list.php', { params: { hours: range.hours } })
      .then((response) => {
        if (!cancelled) setChartReadings(response.data.readings)
      })
      .catch(() => {
        if (!cancelled) setChartError('Could not load the chart.')
      })
      .finally(() => {
        if (!cancelled) setIsChartLoading(false)
      })

    apiClient
      .get('/readings/stats.php', { params: { hours: range.hours } })
      .then((response) => {
        if (!cancelled) setStats(response.data)
      })
      .catch(() => {
        if (!cancelled) setStatsError('Could not load stats.')
      })

    return () => {
      cancelled = true
    }
  }, [range.hours])

  return (
    <>
      <div className="card">
        <div className="card-title-row">
          <h2 className="card-title">{range.title}</h2>
          <TimeRangeSlider selectedIndex={rangeIndex} onChange={setRangeIndex} />
        </div>
        {statsError ? (
          <p className="error-text">{statsError}</p>
        ) : stats ? (
          <StatsSummary stats={stats} />
        ) : (
          <p className="muted-text">Loading…</p>
        )}
      </div>
      <div className="card">
        <h2 className="card-title">Glucose trend</h2>
        {isChartLoading ? (
          <p className="muted-text">Loading…</p>
        ) : chartError ? (
          <p className="error-text">{chartError}</p>
        ) : (
          <Suspense fallback={<p className="muted-text">Loading chart…</p>}>
            <GlucoseChart readings={chartReadings} />
          </Suspense>
        )}
      </div>
      <div className="card">
        <div className="card-title-row">
          <h2 className="card-title">Readings</h2>
          <DayPager
            day={selectedDay}
            onPrev={() => setSelectedDay((day) => shiftDay(day, -1))}
            onNext={() => setSelectedDay((day) => shiftDay(day, 1))}
            disableNext={selectedDay >= todayUtc()}
          />
        </div>
        {isTableLoading ? (
          <p className="muted-text">Loading…</p>
        ) : tableError ? (
          <p className="error-text">{tableError}</p>
        ) : (
          <ReadingsTable readings={tableReadings} />
        )}
      </div>
    </>
  )
}
