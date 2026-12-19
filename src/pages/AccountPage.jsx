import { useState } from 'react'
import apiClient from '../api/client'
import { useAuth } from '../context/AuthContext'
import EyeToggleButton from '../components/EyeToggleButton'

/** Self-service profile (name, email) and password change for the signed-in user. */
export default function AccountPage() {
  const { user, updateUserFromToken } = useAuth()

  const [displayName, setDisplayName] = useState(user?.displayName ?? '')
  const [email, setEmail] = useState(user?.email ?? '')
  const [profileError, setProfileError] = useState('')
  const [profileSuccess, setProfileSuccess] = useState('')
  const [isSavingProfile, setIsSavingProfile] = useState(false)

  const [currentPassword, setCurrentPassword] = useState('')
  const [newPassword, setNewPassword] = useState('')
  const [confirmPassword, setConfirmPassword] = useState('')
  const [showCurrentPassword, setShowCurrentPassword] = useState(false)
  const [showNewPassword, setShowNewPassword] = useState(false)
  const [passwordError, setPasswordError] = useState('')
  const [passwordSuccess, setPasswordSuccess] = useState('')
  const [isSavingPassword, setIsSavingPassword] = useState(false)

  /** @param {import('react').FormEvent} event */
  async function handleProfileSubmit(event) {
    event.preventDefault()
    if (isSavingProfile) return // re-entry guard
    setProfileError('')
    setProfileSuccess('')
    setIsSavingProfile(true)
    try {
      const response = await apiClient.post('/auth/update-profile.php', {
        display_name: displayName,
        email,
      })
      updateUserFromToken(response.data.token)
      setProfileSuccess('Profile updated.')
    } catch (error) {
      setProfileError(error.response?.data?.error ?? 'Could not update profile.')
    } finally {
      setIsSavingProfile(false)
    }
  }

  /** @param {import('react').FormEvent} event */
  async function handlePasswordSubmit(event) {
    event.preventDefault()
    if (isSavingPassword) return // re-entry guard
    setPasswordError('')
    setPasswordSuccess('')
    if (newPassword !== confirmPassword) {
      setPasswordError('New passwords do not match.')
      return
    }
    setIsSavingPassword(true)
    try {
      await apiClient.post('/auth/change-password.php', {
        current_password: currentPassword,
        new_password: newPassword,
      })
      setCurrentPassword('')
      setNewPassword('')
      setConfirmPassword('')
      setPasswordSuccess('Password changed.')
    } catch (error) {
      setPasswordError(error.response?.data?.error ?? 'Could not change password.')
    } finally {
      setIsSavingPassword(false)
    }
  }

  return (
    <>
      <div className="card">
        <h2 className="card-title">Your profile</h2>
        <form className="form" onSubmit={handleProfileSubmit}>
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
            <label htmlFor="accountEmail">Email</label>
            <div className="form-field__input-row">
              <input
                id="accountEmail"
                type="email"
                autoComplete="username"
                required
                value={email}
                onChange={(event) => setEmail(event.target.value)}
              />
            </div>
          </div>
          {profileError && (
            <p className="error-text" role="alert">
              {profileError}
            </p>
          )}
          {profileSuccess && <p className="muted-text">{profileSuccess}</p>}
          <button type="submit" className="btn btn--primary" disabled={isSavingProfile}>
            {isSavingProfile ? 'Saving…' : 'Save profile'}
          </button>
        </form>
      </div>

      <div className="card">
        <h2 className="card-title">Change password</h2>
        <form className="form" onSubmit={handlePasswordSubmit}>
          <div className="form-field">
            <label htmlFor="currentPassword">Current password</label>
            <div className="form-field__input-row">
              <input
                id="currentPassword"
                type={showCurrentPassword ? 'text' : 'password'}
                autoComplete="current-password"
                required
                value={currentPassword}
                onChange={(event) => setCurrentPassword(event.target.value)}
              />
              <EyeToggleButton visible={showCurrentPassword} onToggle={() => setShowCurrentPassword((v) => !v)} />
            </div>
          </div>
          <div className="form-field">
            <label htmlFor="newPassword">New password</label>
            <div className="form-field__input-row">
              <input
                id="newPassword"
                type={showNewPassword ? 'text' : 'password'}
                autoComplete="new-password"
                required
                minLength={8}
                value={newPassword}
                onChange={(event) => setNewPassword(event.target.value)}
              />
              <EyeToggleButton visible={showNewPassword} onToggle={() => setShowNewPassword((v) => !v)} />
            </div>
          </div>
          <div className="form-field">
            <label htmlFor="confirmPassword">Confirm new password</label>
            <div className="form-field__input-row">
              <input
                id="confirmPassword"
                type={showNewPassword ? 'text' : 'password'}
                autoComplete="new-password"
                required
                minLength={8}
                value={confirmPassword}
                onChange={(event) => setConfirmPassword(event.target.value)}
              />
            </div>
          </div>
          {passwordError && (
            <p className="error-text" role="alert">
              {passwordError}
            </p>
          )}
          {passwordSuccess && <p className="muted-text">{passwordSuccess}</p>}
          <button type="submit" className="btn btn--primary" disabled={isSavingPassword}>
            {isSavingPassword ? 'Saving…' : 'Change password'}
          </button>
        </form>
      </div>
    </>
  )
}
