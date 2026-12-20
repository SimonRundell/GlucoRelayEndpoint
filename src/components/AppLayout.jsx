import { Link, Outlet } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

/** Shared header (nav + sign out) wrapping every protected page. */
export default function AppLayout() {
  const { user, logout } = useAuth()

  return (
    <div className="app-shell">
      <header className="app-header">
        <div className="app-header__brand">
          <img src="/favicon.svg" className="dashboard-logo" alt="GlucoRelay Logo" />
          <h1 className="app-header__title">GlucoRelay</h1>
        </div>
        <nav className="app-header__nav">
          <Link to="/" className="nav-link">
            Dashboard
          </Link>
          <Link to="/devices" className="nav-link">
            Devices
          </Link>
          <Link to="/about" className="nav-link">
            About
          </Link>
          {user?.role === 'admin' && (
            <Link to="/admin/users" className="nav-link">
              Admin
            </Link>
          )}
          <Link to="/account" className="nav-link">
            {user?.displayName}
          </Link>
          <button type="button" className="btn btn--secondary nav-link" onClick={logout}>
            Sign out
          </button>
        </nav>
      </header>
      <main className="app-main">
        <Outlet />
      </main>
    </div>
  )
}
