import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Pause } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { Link, Navigate, useParams } from 'react-router'
import { Logo } from '@/components/brand'
import { Button } from '@/components/ui/button'
import { ErrorState, Loading, Skeleton } from '@/components/ui/display'
import { api, ApiError } from '@/lib/api'
import { toastError } from '@/lib/form'
import { formatClock } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { Attempt } from '@/lib/types'
import { PracticeRoom } from '@/features/practice/PracticeRoom'
import { ExamRoom } from './ExamRoom'

const attemptKey = (id: string) => ['attempt', id] as const

export function SessionPage() {
  const id = useParams().id!
  const client = useQueryClient()
  // Selama ujian, layar inilah sumber jawabannya; server hanya dibaca saat halaman dibuka.
  const { data: attempt, error, refetch } = useQuery({
    queryKey: attemptKey(id),
    queryFn: () => api.get<Attempt>(`/exam-sessions/${id}`),
    staleTime: Infinity,
    gcTime: 0,
    refetchOnReconnect: false,
    refetchOnWindowFocus: false,
  })
  useTitle(attempt?.title ?? 'Sesi')

  if (error && !attempt) {
    const locked = error instanceof ApiError && error.code === 'exam_in_progress'
    return (
      <main id="konten" tabIndex={-1} className="mx-auto grid max-w-xl gap-6 p-6 pt-16 outline-none">
        <Logo to="/dasbor" />
        <ErrorState error={error} onRetry={() => void refetch()} />
        <Button asChild variant={locked ? 'primary' : 'secondary'}><Link to="/dasbor">{locked ? 'Ke simulasi yang berjalan' : 'Ke dasbor'}</Link></Button>
      </main>
    )
  }
  if (!attempt) return <Loading className="mx-auto max-w-4xl p-6"><Skeleton className="h-12" /><Skeleton className="h-72" /></Loading>
  if (attempt.status === 'finished') return <Navigate to={`/sesi/${id}/hasil`} replace />
  if (attempt.mode === 'practice') return <PracticeRoom key={id} attempt={attempt} />

  const setAttempt = (next: Attempt) => client.setQueryData(attemptKey(id), next)
  if (attempt.status === 'paused') return <PausedScreen attempt={attempt} onResume={setAttempt} />
  return <ExamRoom key={`${id}-${attempt.ends_at}`} attempt={attempt} onPaused={setAttempt} />
}

function PausedScreen({ attempt, onResume }: { attempt: Attempt; onResume: (attempt: Attempt) => void }) {
  const [resuming, setResuming] = useState(false)
  const heading = useRef<HTMLHeadingElement>(null)
  useEffect(() => heading.current?.focus(), [])
  const resume = () => {
    setResuming(true)
    return api.post<Attempt>(`/exam-sessions/${attempt.id}/resume`).then(onResume, (error) => { setResuming(false); toastError(error) })
  }
  return (
    <main id="konten" tabIndex={-1} className="mx-auto grid min-h-dvh max-w-md content-center justify-items-start gap-4 p-6 outline-none">
      <Pause className="size-9 text-brand" strokeWidth={1.75} aria-hidden />
      <h1 ref={heading} tabIndex={-1} className="text-title font-bold outline-none">Simulasi dijeda</h1>
      <p className="text-ink-soft">Sisa waktu <strong className="text-ink tabular-nums">{formatClock(attempt.remaining_seconds ?? 0)}</strong> disimpan. Soal disembunyikan sampai Anda melanjutkan.</p>
      <div className="flex flex-wrap gap-3">
        <Button loading={resuming} onClick={() => void resume()}>Lanjutkan simulasi</Button>
        <Button asChild variant="secondary"><Link to="/dasbor">Ke dasbor</Link></Button>
      </div>
    </main>
  )
}
