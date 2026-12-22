import { useMutation, useQueryClient } from '@tanstack/react-query'
import { ChevronLeft, ChevronRight, Sparkles } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { Logo } from '@/components/brand'
import { OptionList, OptionReview, QuestionContent } from '@/components/question'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { Notice } from '@/components/ui/display'
import { ConfirmDialog } from '@/components/ui/dialog'
import { api } from '@/lib/api'
import { toastError } from '@/lib/form'
import { useLocalSetting } from '@/lib/hooks'
import type { Attempt, AttemptQuestion, Result, SavedAnswer } from '@/lib/types'
import { cn } from '@/lib/utils'

const methodOf = (weights: Record<string, number>) => (Math.max(...Object.values(weights)) > 1 ? 'weighted' : 'binary')

function verdict(question: AttemptQuestion) {
  const weights = question.feedback!.weights
  const weight = weights[question.selected_option_id!]
  const best = Math.max(...Object.values(weights))
  if (methodOf(weights) === 'weighted') return { tone: weight === best ? 'good' as const : 'info' as const, text: weight === best ? 'Pilihan terbaik, nilai 5' : `Nilai ${weight} dari 5` }
  return weight === best ? { tone: 'good' as const, text: 'Jawaban Anda benar' } : { tone: 'bad' as const, text: 'Jawaban Anda belum tepat' }
}

/** Latihan: pilih, periksa, baca pembahasan, lanjut. Tanpa batas waktu. */
export function PracticeRoom({ attempt }: { attempt: Attempt }) {
  const client = useQueryClient()
  const navigate = useNavigate()
  const [questions, setQuestions] = useState(attempt.questions)
  const [index, setIndex] = useState(() => Math.max(0, attempt.questions.findIndex((question) => !question.feedback)))
  const [choice, setChoice] = useState<number | null>(null)
  const [leaving, setLeaving] = useState(false)
  const [fontSize] = useLocalSetting('kisi:ukuran-soal', 18)
  const enteredAt = useRef(Date.now())
  const heading = useRef<HTMLHeadingElement>(null)
  const next = useRef<HTMLButtonElement>(null)
  const submitting = useRef(false)
  const question = questions[index]
  const checked = questions.filter((item) => item.feedback).length
  const last = index === questions.length - 1

  const check = useMutation({
    mutationFn: (option: number) => api.put<SavedAnswer>(`/exam-sessions/${attempt.id}/answers/${question.position}`, {
      option_id: option, is_flagged: question.is_flagged, revision: question.revision + 1, seconds_spent: Math.min(7200, Math.round((Date.now() - enteredAt.current) / 1000)),
    }),
    onSuccess: (saved) => {
      setQuestions((all) => all.map((item) => (item.position === saved.position ? { ...item, ...saved } : item)))
      // Tombol "Periksa jawaban" hilang; fokus pindah ke langkah berikutnya, hasilnya dibacakan region aria-live.
      requestAnimationFrame(() => next.current?.focus({ preventScroll: true }))
    },
    onError: toastError,
  })

  function goTo(next: number) {
    setIndex(next)
    setChoice(null)
    enteredAt.current = Date.now()
    window.scrollTo({ top: 0 })
  }

  useEffect(() => { heading.current?.focus({ preventScroll: true }) }, [index])

  async function finish() {
    if (submitting.current) return
    submitting.current = true
    try {
      client.setQueryData(['result', attempt.id], await api.post<Result>(`/exam-sessions/${attempt.id}/submit`))
      for (const key of ['analytics', 'sessions']) void client.invalidateQueries({ queryKey: [key] })
      await navigate(`/sesi/${attempt.id}/hasil`, { replace: true, state: { fresh: true } })
    } catch (error) {
      submitting.current = false
      toastError(error)
      throw error
    }
  }

  const result = question.feedback && verdict(question)

  return (
    <div className="min-h-dvh">
      <header className="sticky top-0 z-20 border-b border-line bg-surface">
        <div className="mx-auto flex h-15 max-w-3xl items-center gap-3 px-4">
          <Logo to="/dasbor" className="max-sm:hidden" />
          <p className="min-w-0 flex-1 truncate font-bold">{attempt.title}</p>
          <Button variant="ghost" size="sm" onClick={() => (checked === questions.length ? void finish().catch(() => {}) : setLeaving(true))}>Selesai</Button>
        </div>
        <div role="progressbar" aria-label="Soal diperiksa" aria-valuemin={0} aria-valuemax={questions.length} aria-valuenow={checked} className="flex gap-1 px-1 pb-1">
          {questions.map((item, i) => (
            <span key={item.position} className={cn('h-1.5 flex-1 rounded-full', item.feedback ? 'bg-brand' : i === index ? 'bg-brand/40' : 'bg-line')} />
          ))}
        </div>
      </header>

      <main id="konten" tabIndex={-1} className="mx-auto grid max-w-3xl grid-cols-1 gap-6 px-4 py-6 outline-none">
        <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
          <h1 key={index} ref={heading} tabIndex={-1} className="text-heading font-bold outline-none">Soal {index + 1} dari {questions.length}</h1>
          <SubtestTag code={question.category.code} name={question.subcategory.name} />
        </div>
        {question.is_ai && <Notice tone="warn"><Sparkles className="mr-1.5 inline size-4" aria-hidden />Soal ini dibuat AI dan belum diperiksa peninjau. Kuncinya bisa keliru.</Notice>}

        <div className="grid grid-cols-1 gap-6 leading-[1.65]" style={{ fontSize }}>
          <QuestionContent question={question} />
          {question.feedback
            ? <OptionReview options={question.options.map((option) => ({ ...option, weight: question.feedback!.weights[option.id] }))} selected={question.selected_option_id} method={methodOf(question.feedback.weights)} />
            : <OptionList question={question} value={choice} onChange={setChoice} disabled={check.isPending} />}
        </div>

        <div aria-live="polite">
          {result && (
            <div className="grid gap-4">
              <Notice tone={result.tone} title={result.text} />
              <section>
                <h2 className="font-bold">Pembahasan</h2>
                <p className="mt-2 max-w-[72ch] font-reading leading-relaxed whitespace-pre-line">{question.feedback!.explanation}</p>
              </section>
            </div>
          )}
        </div>

        <div className="flex items-center gap-3">
          <Button variant="secondary" onClick={() => goTo(index - 1)} disabled={index === 0} aria-label="Soal sebelumnya" className="max-sm:size-11 max-sm:px-0"><ChevronLeft aria-hidden /><span className="max-sm:hidden">Sebelumnya</span></Button>
          {!question.feedback && <Button className="max-sm:flex-1" disabled={choice === null} loading={check.isPending} onClick={() => check.mutate(choice!)}>Periksa jawaban</Button>}
          {!last && <Button ref={question.feedback ? next : undefined} variant={question.feedback ? 'primary' : 'ghost'} onClick={() => goTo(index + 1)} className={cn(question.feedback && 'max-sm:flex-1')}>{question.feedback ? 'Soal berikutnya' : 'Lewati'}<ChevronRight aria-hidden /></Button>}
          {last && question.feedback && <Button ref={next} className="max-sm:flex-1" onClick={() => (checked === questions.length ? void finish().catch(() => {}) : setLeaving(true))}>Lihat hasil</Button>}
        </div>
      </main>

      <ConfirmDialog open={leaving} onOpenChange={setLeaving} variant="primary" title="Selesaikan latihan?" description={`${questions.length - checked} soal belum diperiksa. Soal yang dilewati tidak memengaruhi penguasaan materi.`} action="Selesaikan latihan" onConfirm={finish}>
        <p className="text-small text-ink-soft">Ingin melanjutkan nanti? <Link to="/dasbor" className="font-semibold text-brand underline">Tinggalkan latihan</Link>. Anda bisa membukanya lagi dari riwayat.</p>
      </ConfirmDialog>
    </div>
  )
}
