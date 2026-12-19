import { Navigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

/**
 * Redirects to /login unless a user is signed in. AuthContext resolves the
 * initial auth state synchronously (from localStorage) before the first render,
 * so there's no loading flash to guard against here.
 * @param {{children: import('react').ReactNode}} props
 */
export default function ProtectedRoute({ children }) {
  const { user } = useAuth()

  if (!user) return <Navigate to="/login" replace />
  return children
}
