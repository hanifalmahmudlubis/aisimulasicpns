import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { api } from '@/lib/api'
import { toastError } from '@/lib/form'
import type { Attempt, Difficulty } from '@/lib/types'

type Start =
  | { kind: 'exam'; mode: 'tryout' | 'pressure'; package: string; passing_grade_id?: number }
  | { kind: 'practice'; subcategory_ids: number[]; count: number; difficulty?: Difficulty; pattern_year?: number }
  | { kind: 'practice'; ai_generation_id: number }

/** Mulai ujian atau latihan lalu buka layarnya. */
export function useStart() {
  const client = useQueryClient()
  const navigate = useNavigate()
  return useMutation({
    mutationFn: ({ kind, ...body }: Start) => api.post<Attempt>(kind === 'exam' ? '/exam-sessions' : '/practice-sessions', body),
    onSuccess: async (attempt) => {
      client.setQueryData(['attempt', attempt.id], attempt)
      void client.invalidateQueries({ queryKey: ['active-exam'] })
      void client.invalidateQueries({ queryKey: ['sessions'] })
      await navigate(`/sesi/${attempt.id}`)
    },
    onError: toastError,
  })
}
