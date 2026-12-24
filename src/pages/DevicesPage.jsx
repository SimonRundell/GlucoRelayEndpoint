import { useEffect, useState } from 'react'
import apiClient from '../api/client'
import ConfirmModal from '../components/ConfirmModal'

/**
 * Manage GlucoRelay devices: create one to get an API key for the Android app's
 * Settings screen, see when each last reported in, and revoke/delete.
 */
export default function DevicesPage() {
  const [devices, setDevices] = useState([])
  const [isLoading, setIsLoading] = useState(true)
  const [label, setLabel] = useState('')
  const [error, setError] = useState('')
  const [isCreating, setIsCreating] = useState(false)
  const [deletingIds, setDeletingIds] = useState(() => new Set())
  const [pendingDelete, setPendingDelete] = useState(null) // device awaiting confirmation

  // Only the first load shows the "Loading…" state; a refetch after create/delete
  // just swaps the data in once it arrives, keeping the existing list on screen.
  function loadDevices() {
    apiClient
      .get('/devices/list.php')
      .then((response) => setDevices(response.data.devices))
      .catch(() => setError('Could not load devices.'))
      .finally(() => setIsLoading(false))
  }

  useEffect(() => {
    loadDevices()
  }, [])

  /** @param {import('react').FormEvent} event */
  async function handleCreate(event) {
    event.preventDefault()
    if (isCreating) return // re-entry guard: ignore a second submit while one is in flight
    setError('')
    setIsCreating(true)
    try {
      await apiClient.post('/devices/create.php', { label })
      setLabel('')
      loadDevices()
    } catch {
      setError('Could not create device.')
    } finally {
      setIsCreating(false)
    }
  }

  /** @param {number} id */
  async function handleDelete(id) {
    setPendingDelete(null)
    if (deletingIds.has(id)) return // re-entry guard: ignore a second click mid-request
    setDeletingIds((prev) => new Set(prev).add(id))
    try {
      await apiClient.post('/devices/delete.php', { id })
      loadDevices()
    } catch {
      setError('Could not delete device.')
    } finally {
      setDeletingIds((prev) => {
        const next = new Set(prev)
        next.delete(id)
        return next
      })
    }
  }

  return (
    <>
      <div className="card">
        <h2 className="card-title">Add a device</h2>
        <form className="form" onSubmit={handleCreate}>
          <div className="form-field">
            <label htmlFor="label">Label</label>
            <div className="form-field__input-row">
              <input
                id="label"
                type="text"
                placeholder="e.g. Pixel 10 Pro Fold"
                required
                value={label}
                onChange={(event) => setLabel(event.target.value)}
              />
            </div>
          </div>
          <button type="submit" className="btn btn--primary" disabled={isCreating}>
            {isCreating ? 'Creating…' : 'Create device'}
          </button>
        </form>
        <p className="muted-text">
          Paste the generated API key into GlucoRelay&rsquo;s Settings screen (API key field),
          and set its Endpoint URL to this server&rsquo;s <code>/api/glucose-readings.php</code>.
        </p>
      </div>

      <div className="card">
        <h2 className="card-title">Your devices</h2>
        {error && <p className="error-text">{error}</p>}
        {isLoading ? (
          <p className="muted-text">Loading…</p>
        ) : devices.length === 0 ? (
          <p className="empty-state">No devices yet - add one above.</p>
        ) : (
          <div className="devices-list">
            {devices.map((device) => (
              <div className="device-row" key={device.id}>
                <div>
                  <strong>{device.label}</strong>
                  <div className="muted-text">
                    {device.device_uuid ? `Linked to install ${device.device_uuid.slice(0, 8)}…` : 'Never connected yet'}
                    {device.last_seen_at && ` · last seen ${new Date(device.last_seen_at).toLocaleString('en-GB')}`}
                  </div>
                  <div className="api-key-reveal">{device.api_key}</div>
                </div>
                <button
                  type="button"
                  className="btn btn--danger"
                  disabled={deletingIds.has(device.id)}
                  onClick={() => setPendingDelete(device)}
                >
                  {deletingIds.has(device.id) ? 'Deleting…' : 'Delete'}
                </button>
              </div>
            ))}
          </div>
        )}
      </div>

      {pendingDelete && (
        <ConfirmModal
          title="Delete device?"
          confirmLabel="Delete device"
          onConfirm={() => handleDelete(pendingDelete.id)}
          onCancel={() => setPendingDelete(null)}
        >
          Delete <strong>{pendingDelete.label}</strong>? Its readings will be deleted too. This cannot be undone.
        </ConfirmModal>
      )}
    </>
  )
}
