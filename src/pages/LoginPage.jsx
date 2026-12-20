import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import EyeToggleButton from '../components/EyeToggleButton'
import ProductPreview from '../components/ProductPreview'

/** Email + password sign-in. Single seeded account for now - see db/seed.php. */
export default function LoginPage() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [passwordVisible, setPasswordVisible] = useState(false)
  const [error, setError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  /** @param {import('react').FormEvent} event */
  async function handleSubmit(event) {
    event.preventDefault()
    setError('')
    setIsSubmitting(true)
    try {
      await login(email, password)
      navigate('/')
    } catch (err) {
      setError(err.response?.data?.error ?? 'Incorrect email or password.')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <div className="login-shell">
      <div className="landing-grid">
        <div className="landing-marketing">
          <img className="logo" src="/favicon.svg" alt="GlucoRelay Logo" />
          <h1 className="landing-marketing__headline">See your glucose data, wherever you are.</h1>
          <p className="landing-marketing__subhead">
            GlucoRelay quietly relays your CamAPS FX closed-loop readings from your phone to a
            dashboard you control — live charts, time-in-range stats, and optional AI-agent access,
            all on your own server.
          </p>
          <ul className="feature-list">
            <li>
              <strong>Automatic relay.</strong> The GlucoRelay Android app listens for your CamAPS FX
              notifications and posts each reading straight to your own server - no manual logging.
            </li>
            <li>
              <strong>At-a-glance stats.</strong> Average, range, and time-in-range over the last 24
              hours, plus a live trend chart, the moment you sign in.
            </li>
            <li>
              <strong>Ask an AI agent.</strong> Connect Claude or any MCP-aware agent directly to your
              own data for natural-language questions about your glucose trends.
            </li>
            <li>
              <strong>Your data, your server.</strong> Self-hosted, not a third-party cloud service -
              with multiple accounts and an admin role for managing who has access.
            </li>
          </ul>
          <Link to="/register" className="btn btn--primary">
            Create a free account
          </Link>
          <ProductPreview />
          <p className="muted-text landing-disclaimer">
            Observational data only - not a certified medical device. Never use GlucoRelay to make
            treatment or dosing decisions; always consult your diabetes care team.
          </p>
        </div>
        <div className="card login-card">
          <h2 className="card-title">Sign in</h2>
          <form className="form" onSubmit={handleSubmit}>
            <div className="form-field">
              <label htmlFor="email">Email</label>
              <div className="form-field__input-row">
                <input
                  id="email"
                  type="email"
                  autoComplete="username"
                  required
                  value={email}
                  onChange={(event) => setEmail(event.target.value)}
                />
              </div>
            </div>
            <div className="form-field">
              <label htmlFor="password">Password</label>
              <div className="form-field__input-row">
                <input
                  id="password"
                  type={passwordVisible ? 'text' : 'password'}
                  autoComplete="current-password"
                  required
                  value={password}
                  onChange={(event) => setPassword(event.target.value)}
                />
                <EyeToggleButton visible={passwordVisible} onToggle={() => setPasswordVisible((v) => !v)} />
              </div>
            </div>
            {error && (
              <p className="error-text" role="alert">
                {error}
              </p>
            )}
            <button type="submit" className="btn btn--primary" disabled={isSubmitting}>
              {isSubmitting ? 'Signing in…' : 'Sign in'}
            </button>
            <Link to="/forgot-password" className="muted-text">
              Forgot password?
            </Link>
            <Link to="/register" className="muted-text">
              Create an account
            </Link>
          </form>
        </div>
      </div>
    </div>
  )
}
