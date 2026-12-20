import { useEffect, useState } from 'react'
import apiClient from '../api/client'
import { useAuth } from '../context/AuthContext'

/** Admin-only: list every account, toggle admin/user role, trigger a password reset email. */
export default function AdminUsersPage() {
  const { user: currentUser } = useAuth()
  const [users, setUsers] = useState([])
  const [isLoading, setIsLoading] = useState(true)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [roleChangingIds, setRoleChangingIds] = useState(() => new Set())
  const [resettingIds, setResettingIds] = useState(() => new Set())

  function loadUsers() {
    apiClient
      .get('/admin/users/list.php')
      .then((response) => setUsers(response.data.users))
      .catch(() => setError('Could not load users.'))
      .finally(() => setIsLoading(false))
  }

  useEffect(() => {
    loadUsers()
  }, [])

  /** @param {number} userId @param {'admin'|'user'} nextRole */
  async function handleSetRole(userId, nextRole) {
    if (roleChangingIds.has(userId)) return // re-entry guard
    setError('')
    setMessage('')
    setRoleChangingIds((prev) => new Set(prev).add(userId))
    try {
      await apiClient.post('/admin/users/set-role.php', { user_id: userId, role: nextRole })
      loadUsers()
    } catch (err) {
      setError(err.response?.data?.error ?? 'Could not change role.')
    } finally {
      setRoleChangingIds((prev) => {
        const next = new Set(prev)
        next.delete(userId)
        return next
      })
    }
  }

  /** @param {number} userId */
  async function handleSendReset(userId) {
    if (resettingIds.has(userId)) return // re-entry guard
    setError('')
    setMessage('')
    setResettingIds((prev) => new Set(prev).add(userId))
    try {
      const response = await apiClient.post('/admin/users/send-password-reset.php', { user_id: userId })
      setMessage(response.data.message)
    } catch (err) {
      setError(err.response?.data?.error ?? 'Could not send reset email.')
    } finally {
      setResettingIds((prev) => {
        const next = new Set(prev)
        next.delete(userId)
        return next
      })
    }
  }

  return (
    <div className="card">
      <h2 className="card-title">Users</h2>
      {error && <p className="error-text">{error}</p>}
      {message && <p className="muted-text">{message}</p>}
      {isLoading ? (
        <p className="muted-text">Loading…</p>
      ) : (
        <div className="table-wrap">
          <table className="table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Verified</th>
                <th>Created</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              {users.map((user) => (
                <tr key={user.id}>
                  <td>{user.display_name}</td>
                  <td>{user.email}</td>
                  <td>{user.role}</td>
                  <td>{user.email_verified_at ? 'Yes' : 'No'}</td>
                  <td>{new Date(user.created_at).toLocaleDateString('en-GB')}</td>
                  <td>
                    <button
                      type="button"
                      className="btn btn--secondary"
                      disabled={roleChangingIds.has(user.id)}
                      onClick={() => handleSetRole(user.id, user.role === 'admin' ? 'user' : 'admin')}
                    >
                      {roleChangingIds.has(user.id)
                        ? 'Saving…'
                        : user.role === 'admin'
                          ? 'Make user'
                          : 'Make admin'}
                    </button>{' '}
                    <button
                      type="button"
                      className="btn btn--secondary"
                      disabled={resettingIds.has(user.id)}
                      onClick={() => handleSendReset(user.id)}
                    >
                      {resettingIds.has(user.id) ? 'Sending…' : 'Send password reset'}
                    </button>
                    {user.id === currentUser?.id && <span className="muted-text"> (you)</span>}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  )
}
