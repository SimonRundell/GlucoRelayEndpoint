import { useState } from 'react'
import { Link } from 'react-router-dom'
import apiClient from '../api/client'

/**
 * Requests a password reset email. Always shows the same generic response
 * the backend returns, regardless of whether the email exists (see
 * api/auth/forgot-password.php) - this page never reveals account existence.
 */
export default function ForgotPasswordPage() {
  const [email, setEmail] = useState('')
  const [message, setMessage] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  /** @param {import('react').FormEvent} event */
  async function handleSubmit(event) {
    event.preventDefault()
    setIsSubmitting(true)
    try {
      const response = await apiClient.post('/auth/forgot-password.php', { email })
      setMessage(response.data.message)
    } catch {
      setMessage('Something went wrong - please try again.')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <div className="login-shell">
      <div className="card login-card">
        <img className="logo" src="/favicon.svg" alt="GlucoRelay Logo" />
        <h1 className="card-title">Forgot password</h1>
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
            <button type="submit" className="btn btn--primary" disabled={isSubmitting}>
              {isSubmitting ? 'Sending…' : 'Send reset link'}
            </button>
            <Link to="/login" className="muted-text">
              Back to sign in
            </Link>
          </form>
        )}
      </div>
    </div>
  )
}
