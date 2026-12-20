import { useState } from 'react'
import { Link } from 'react-router-dom'
import apiClient from '../api/client'
import EyeToggleButton from '../components/EyeToggleButton'

/** Public self-registration - account is created unverified; see VerifyEmailPage. */
export default function RegisterPage() {
  const [displayName, setDisplayName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [passwordVisible, setPasswordVisible] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  /** @param {import('react').FormEvent} event */
  async function handleSubmit(event) {
    event.preventDefault()
    setError('')
    setMessage('')
    setIsSubmitting(true)
    try {
      const response = await apiClient.post('/auth/register.php', {
        email,
        password,
        display_name: displayName,
      })
      setMessage(response.data.message)
    } catch (err) {
      setError(err.response?.data?.error ?? 'Could not register.')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <div className="login-shell">
      <div className="card login-card">
        <img className="logo" src="/favicon.svg" alt="GlucoRelay Logo" />
        <h1 className="card-title">Create an account</h1>
        {message ? (
          <>
            <p className="muted-text">{message}</p>
            <Link to="/login" className="nav-link">
              Back to sign in
            </Link>
          </>
        ) : (
          <form className="form" onSubmit={handleSubmit}>
            <div className="form-field">
              <label htmlFor="displayName">Name</label>
              <div className="form-field__input-row">
                <input
                  id="displayName"
                  type="text"
                  required
                  value={displayName}
                  onChange={(event) => setDisplayName(event.target.value)}
                />
              </div>
            </div>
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
                  autoComplete="new-password"
                  required
                  minLength={8}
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
              {isSubmitting ? 'Creating account…' : 'Create account'}
            </button>
            <Link to="/login" className="muted-text">
              Already have an account? Sign in
            </Link>
          </form>
        )}
      </div>
    </div>
  )
}
