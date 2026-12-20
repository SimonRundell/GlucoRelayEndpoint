import { useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import apiClient from '../api/client'
import EyeToggleButton from '../components/EyeToggleButton'

/** Consumes the reset_password token from the emailed link and sets a new password. */
export default function ResetPasswordPage() {
  const [searchParams] = useSearchParams()
  const token = searchParams.get('token') ?? ''

  const [newPassword, setNewPassword] = useState('')
  const [confirmPassword, setConfirmPassword] = useState('')
  const [passwordVisible, setPasswordVisible] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  /** @param {import('react').FormEvent} event */
  async function handleSubmit(event) {
    event.preventDefault()
    setError('')
    if (newPassword !== confirmPassword) {
      setError('Passwords do not match.')
      return
    }
    setIsSubmitting(true)
    try {
      const response = await apiClient.post('/auth/reset-password.php', { token, new_password: newPassword })
      setMessage(response.data.message)
    } catch (err) {
      setError(err.response?.data?.error ?? 'Could not reset password.')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <div className="login-shell">
      <div className="card login-card">
        <img className="logo" src="/favicon.svg" alt="GlucoRelay Logo" />
        <h1 className="card-title">Reset password</h1>
        {!token ? (
          <p className="error-text" role="alert">
            No reset token was provided.
          </p>
        ) : message ? (
          <>
            <p className="muted-text">{message}</p>
            <Link to="/login" className="nav-link">
              Go to sign in
            </Link>
          </>
        ) : (
          <form className="form" onSubmit={handleSubmit}>
            <div className="form-field">
              <label htmlFor="newPassword">New password</label>
              <div className="form-field__input-row">
                <input
                  id="newPassword"
                  type={passwordVisible ? 'text' : 'password'}
                  autoComplete="new-password"
                  required
                  minLength={8}
                  value={newPassword}
                  onChange={(event) => setNewPassword(event.target.value)}
                />
                <EyeToggleButton visible={passwordVisible} onToggle={() => setPasswordVisible((v) => !v)} />
              </div>
            </div>
            <div className="form-field">
              <label htmlFor="confirmPassword">Confirm new password</label>
              <div className="form-field__input-row">
                <input
                  id="confirmPassword"
                  type={passwordVisible ? 'text' : 'password'}
                  autoComplete="new-password"
                  required
                  minLength={8}
                  value={confirmPassword}
                  onChange={(event) => setConfirmPassword(event.target.value)}
                />
              </div>
            </div>
            {error && (
              <p className="error-text" role="alert">
                {error}
              </p>
            )}
            <button type="submit" className="btn btn--primary" disabled={isSubmitting}>
              {isSubmitting ? 'Saving…' : 'Reset password'}
            </button>
          </form>
        )}
      </div>
    </div>
  )
}
