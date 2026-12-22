import { QueryCache, QueryClient } from '@tanstack/react-query'
import { ApiError } from './api'

export const ME = ['me'] as const

export const queryClient: QueryClient = new QueryClient({
  queryCache: new QueryCache({
    // Sesi berakhir di tengah pemakaian: penjaga rute lalu mengarahkan ke halaman masuk.
    onError: (error) => {
      if (error instanceof ApiError && error.status === 401) queryClient.setQueryData(ME, null)
    },
  }),
  defaultOptions: {
    queries: {
      staleTime: 30_000,
      retry: (count, error) => count < 2 && error instanceof ApiError && (error.status === 0 || error.status >= 500) && error.status !== 503,
    },
  },
})
