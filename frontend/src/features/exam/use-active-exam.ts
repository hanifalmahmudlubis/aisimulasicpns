import { useQuery } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { SessionRow } from '@/lib/types'

export function useActiveExam() {
  return useQuery({ queryKey: ['active-exam'], queryFn: () => api.get<SessionRow | null>('/exam-sessions/active'), staleTime: 0 })
}
