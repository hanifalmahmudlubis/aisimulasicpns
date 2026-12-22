import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { api, ApiError } from './api'
import { ME } from './query'
import type { Permission, User } from './types'

export function useSession() {
  return useQuery<User | null>({
    queryKey: ME,
    staleTime: 5 * 60_000,
    queryFn: () => api.get<User>('/me').catch((error) => {
      if (error instanceof ApiError && error.status === 401) return null
      throw error
    }),
  })
}

/** Hanya dipakai di dalam rute yang sudah dijaga. */
export function useUser() {
  const { data } = useSession()
  if (!data) throw new Error('useUser dipakai di luar rute yang dijaga')
  return data
}

export const can = (user: User | null | undefined, permission: Permission) => !!user?.permissions.includes(permission)
export const isStaff = (user: User | null | undefined) => !!user?.permissions.length

export function useLogout() {
  const client = useQueryClient()
  const navigate = useNavigate()
  return async () => {
    await api.post('/auth/logout').catch((error) => {
      if (!(error instanceof ApiError && error.status === 401)) throw error
    })
    await navigate('/masuk', { replace: true })
    client.clear()
    client.setQueryData(ME, null)
  }
}
