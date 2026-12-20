import { createContext, useCallback, useContext, useMemo, useState } from 'react'
import apiClient from '../api/client'

const AuthContext = createContext(null)

const TOKEN_KEY = 'glucorelay_token'

/**
 * Decodes a JWT payload without verifying its signature - fine for reading our
 * own freshly-issued token's claims client-side, never used for security decisions
 * (the server always re-verifies the signature on every request).
 * @param {string} token
 * @returns {object|null}
 */
function decodeJwtPayload(token) {
  try {
    const payload = token.split('.')[1]
    const json = atob(payload.replace(/-/g, '+').replace(/_/g, '/'))
    return JSON.parse(json)
  } catch {
    return null
  }
}

/**
 * Provides login state (current user + JWT) to the whole app, backed by
 * localStorage so a refresh doesn't log the user out.
 * @param {{children: import('react').ReactNode}} props
 */
export function AuthProvider({ children }) {
  // Lazy initializer, not an effect: reading localStorage is synchronous, so there's
  // nothing to "subscribe" to - this runs once before the first render.
  const [user, setUser] = useState(() => {
    const token = localStorage.getItem(TOKEN_KEY)
    if (!token) return null
    const claims = decodeJwtPayload(token)
    if (claims && claims.exp * 1000 > Date.now()) {
      return { id: claims.sub, email: claims.email, displayName: claims.display_name, role: claims.role }
    }
    localStorage.removeItem(TOKEN_KEY)
    return null
  })

  /** Stores a freshly-issued token and updates `user` from its claims. */
  const applyToken = useCallback((token) => {
    localStorage.setItem(TOKEN_KEY, token)
    const claims = decodeJwtPayload(token)
    setUser({ id: claims.sub, email: claims.email, displayName: claims.display_name, role: claims.role })
  }, [])

  /**
   * @param {string} email
   * @param {string} password
   */
  const login = useCallback(
    async (email, password) => {
      const response = await apiClient.post('/auth/login.php', { email, password })
      applyToken(response.data.token)
    },
    [applyToken],
  )

  const logout = useCallback(() => {
    localStorage.removeItem(TOKEN_KEY)
    setUser(null)
  }, [])

  const value = useMemo(
    () => ({ user, login, logout, updateUserFromToken: applyToken }),
    [user, login, logout, applyToken],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const context = useContext(AuthContext)
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider')
  }
  return context
}
