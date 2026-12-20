import { Navigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

/**
 * Redirects to / unless the signed-in user is an admin. This is a UI
 * convenience only - every admin endpoint re-checks the role server-side
 * against the database, so this can't be bypassed by forging a client-side
 * role claim.
 * @param {{children: import('react').ReactNode}} props
 */
export default function AdminRoute({ children }) {
  const { user } = useAuth()

  if (user?.role !== 'admin') return <Navigate to="/" replace />
  return children
}
