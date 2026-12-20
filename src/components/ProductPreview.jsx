import { lazy, Suspense } from 'react'
import StatsSummary from './StatsSummary'
import { demoReadings, demoStats } from '../data/demoReadings'

// Same lazy-split rationale as DashboardPage - recharts is heavy, so don't
// load it for /login unless this panel is actually on screen.
const GlucoseChart = lazy(() => import('./GlucoseChart'))

/**
 * Illustrates the dashboard's chart + stats on the public login page, using a
 * small bundled sample of real GlucoRelay output rather than a live API call
 * (this page is reachable signed-out) or a static screenshot (which would
 * drift out of sync with the real UI).
 */
export default function ProductPreview() {
  return (
    <div className="card product-preview">
      <div className="product-preview__badge">Sample data</div>
      <StatsSummary stats={demoStats} />
      <Suspense fallback={<p className="muted-text">Loading chart…</p>}>
        <GlucoseChart readings={demoReadings} />
      </Suspense>
    </div>
  )
}
