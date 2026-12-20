import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import apiClient from '../api/client'

/** Consumes the verify_email token from the emailed link (see register.php). */
export default function VerifyEmailPage() {
  const [searchParams] = useSearchParams()
  const token = searchParams.get('token') ?? ''
  // 'pending' | 'ok' | 'error' - derived from the token's presence up front, so the
  // effect below never needs to setState synchronously in its own body (just in
  // response to the async request it kicks off).
  const [status, setStatus] = useState(token ? 'pending' : 'error')
  const [message, setMessage] = useState(token ? '' : 'No verification token was provided.')

  useEffect(() => {
    if (!token) return
    let cancelled = false
    apiClient
      .post('/auth/verify-email.php', { token })
      .then((response) => {
        if (!cancelled) {
          setStatus('ok')
          setMessage(response.data.message)
        }
      })
      .catch((error) => {
        if (!cancelled) {
          setStatus('error')
          setMessage(error.response?.data?.error ?? 'Could not verify email.')
        }
      })
    return () => {
      cancelled = true
    }
  }, [token])

  return (
    <div className="login-shell">
      <div className="card login-card">
        <img className="logo" src="/favicon.svg" alt="GlucoRelay Logo" />
        <h1 className="card-title">Email verification</h1>
        {status === 'pending' && <p className="muted-text">Verifying…</p>}
        {status === 'ok' && <p className="muted-text">{message}</p>}
        {status === 'error' && (
          <p className="error-text" role="alert">
            {message}
          </p>
        )}
        <Link to="/login" className="nav-link">
          Go to sign in
        </Link>
      </div>
    </div>
  )
}
