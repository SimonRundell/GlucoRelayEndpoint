import { lazy, Suspense, useEffect, useState } from 'react'
import apiClient from '../api/client'
import ReadingsTable from '../components/ReadingsTable'
import StatsSummary from '../components/StatsSummary'

// recharts is a fairly heavy dependency - split it into its own chunk rather
// than loading it eagerly for every page (login, devices) that doesn't need it.
const GlucoseChart = lazy(() => import('../components/GlucoseChart'))

/** Stats + trend chart + table of the signed-in user's glucose readings across all their devices. */
export default function DashboardPage() {
  const [readings, setReadings] = useState([])
  const [isLoading, setIsLoading] = useState(true)
  const [error, setError] = useState('')

  const [stats, setStats] = useState(null)
  const [statsError, setStatsError] = useState('')

  useEffect(() => {
    let cancelled = false
    apiClient
      .get('/readings/list.php', { params: { limit: 288 } }) // ~24h at a 5-min cadence
      .then((response) => {
        if (!cancelled) setReadings(response.data.readings)
      })
      .catch(() => {
        if (!cancelled) setError('Could not load readings.')
      })
      .finally(() => {
        if (!cancelled) setIsLoading(false)
      })

    apiClient
      .get('/readings/stats.php', { params: { hours: 24 } })
      .then((response) => {
        if (!cancelled) setStats(response.data)
      })
      .catch(() => {
        if (!cancelled) setStatsError('Could not load stats.')
      })

    return () => {
      cancelled = true
    }
  }, [])

  return (
    <>
      <div className="card">
        <h2 className="card-title">Last 24 hours</h2>
        {statsError ? (
          <p className="error-text">{statsError}</p>
        ) : stats ? (
          <StatsSummary stats={stats} />
        ) : (
          <p className="muted-text">Loading…</p>
        )}
      </div>
      <div className="card">
        <h2 className="card-title">Recent glucose</h2>
        {isLoading ? (
          <p className="muted-text">Loading…</p>
        ) : error ? (
          <p className="error-text">{error}</p>
        ) : (
          <Suspense fallback={<p className="muted-text">Loading chart…</p>}>
            <GlucoseChart readings={readings} />
          </Suspense>
        )}
      </div>
      <div className="card">
        <h2 className="card-title">Readings</h2>
        {!isLoading && !error && <ReadingsTable readings={readings} />}
      </div>
    </>
  )
}
