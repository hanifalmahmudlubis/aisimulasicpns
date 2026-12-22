import { useQueryClient } from '@tanstack/react-query'
import { ChevronLeft, ChevronRight, CloudOff, Flag, LayoutGrid, LoaderCircle, Maximize, Pause } from 'lucide-react'
import { useCallback, useEffect, useMemo, useRef, useState, useSyncExternalStore } from 'react'
import { useNavigate } from 'react-router'
import { toast } from 'sonner'
import { AnswerGrid, type Cell } from '@/components/answer-grid'
import { OptionList, QuestionContent } from '@/components/question'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { ConfirmDialog, Sheet } from '@/components/ui/dialog'
import { api, ApiError } from '@/lib/api'
import { toastError } from '@/lib/form'
import { useLatest, useLocalSetting } from '@/lib/hooks'
import { ME } from '@/lib/query'
import type { Attempt, Result, SavedAnswer } from '@/lib/types'
import { cn } from '@/lib/utils'
import { AnswerStore, storageKey, type SaveState } from './answer-store'
import { Timer } from './Timer'

function SaveStatus({ state }: { state: SaveState }) {
  return (
    <span role="status" className={cn('flex items-center gap-1.5 text-small font-medium', state === 'offline' ? 'text-bad' : 'text-ink-soft')}>
      {state === 'saving' && <><LoaderCircle className="size-4 animate-spin" aria-hidden /><span className="max-sm:sr-only">Menyimpan</span></>}
      {state === 'saved' && <span className="max-sm:sr-only">Tersimpan</span>}
      {state === 'offline' && <><CloudOff className="size-4" aria-hidden /><span>Belum terkirim<span className="max-sm:hidden">, disimpan di perangkat ini</span></span></>}
    </span>
  )
}

/** Mode tekanan: minta layar penuh dan catat perpindahan tab atau keluar layar penuh. */
function usePressure(active: boolean, sessionId: string) {
  const [fullscreen, setFullscreen] = useState(() => !!document.fullscreenElement)
  const supported = !!document.documentElement.requestFullscreen

  useEffect(() => {
    if (!active) return
    let last = 0
    const report = () => {
      // Pindah tab dan keluar layar penuh sering terjadi bersamaan; dihitung satu kejadian.
      if (Date.now() - last < 2000) return
      last = Date.now()
      void api.post(`/exam-sessions/${sessionId}/focus-loss`).catch(() => {})
      toast.warning('Anda meninggalkan layar ujian. Kejadian ini dicatat di hasil.')
    }
    const onVisibility = () => document.hidden && report()
    const onFullscreen = () => {
      setFullscreen(!!document.fullscreenElement)
      if (!document.fullscreenElement) report()
    }
    document.addEventListener('visibilitychange', onVisibility)
    document.addEventListener('fullscreenchange', onFullscreen)
    return () => {
      document.removeEventListener('visibilitychange', onVisibility)
      document.removeEventListener('fullscreenchange', onFullscreen)
      if (document.fullscreenElement) void document.exitFullscreen().catch(() => {})
    }
  }, [active, sessionId])

  return { needsFullscreen: active && supported && !fullscreen, enter: () => void document.documentElement.requestFullscreen().catch(() => {}) }
}

export function ExamRoom({ attempt, onPaused }: { attempt: Attempt; onPaused: (attempt: Attempt) => void }) {
  const client = useQueryClient()
  const navigate = useNavigate()
  const { id, questions } = attempt
  const [deadline] = useState(() => Date.now() + (attempt.remaining_seconds ?? 0) * 1000)
  const [current, setCurrent] = useState(() => Number(sessionStorage.getItem(`kisi:posisi:${id}`)) || 1)
  const [gridOpen, setGridOpen] = useState(false)
  const [confirming, setConfirming] = useState(false)
  const [finishing, setFinishing] = useState(false)
  const [submitFailed, setSubmitFailed] = useState(false)
  const [fontSize] = useLocalSetting('kisi:ukuran-soal', 18)
  const pressure = usePressure(attempt.mode === 'pressure', id)
  const enteredAt = useRef(Date.now())
  const heading = useRef<HTMLHeadingElement>(null)

  const onEnded = useCallback((error: ApiError) => {
    if (error.status === 401) return client.setQueryData(ME, null)
    if (error.code === 'session_finished') localStorage.removeItem(storageKey(id))
    void client.invalidateQueries({ queryKey: ['attempt', id] })
  }, [client, id])

  const [store] = useState(() => new AnswerStore({
    sessionId: id,
    questions,
    onEnded,
    send: (position, payload) => api.put<SavedAnswer>(`/exam-sessions/${id}/answers/${position}`, payload, { keepalive: true }),
  }))
  const { answers, state } = useSyncExternalStore(store.subscribe, store.getSnapshot)

  const question = questions[Math.min(current, questions.length) - 1]
  const answer = answers.get(question.position)!

  /** Detik sejak soal ini dibuka atau terakhir dicatat. */
  const spent = () => {
    const seconds = (Date.now() - enteredAt.current) / 1000
    enteredAt.current = Date.now()
    return seconds
  }

  const goTo = useCallback((position: number) => {
    setGridOpen(false)
    if (position < 1 || position > questions.length) return
    // Waktu tambahan pada soal yang sudah dijawab dikirim hanya bila berarti, agar tidak membanjiri server.
    const seconds = (Date.now() - enteredAt.current) / 1000
    if (seconds >= 3 && store.getSnapshot().answers.get(current)?.option) store.change(current, {}, seconds)
    enteredAt.current = Date.now()
    sessionStorage.setItem(`kisi:posisi:${id}`, String(position))
    setCurrent(position)
    window.scrollTo({ top: 0 })
  }, [current, id, questions.length, store])

  const choose = (option: number) => option !== answer.option && store.change(question.position, { option }, spent())
  const toggleFlag = () => store.change(question.position, { flagged: !answer.flagged }, spent())

  const finish = useCallback(async () => {
    setFinishing(true)
    setSubmitFailed(false)
    await store.flush(4000)
    try {
      const result = await api.post<Result>(`/exam-sessions/${id}/submit`)
      store.clear()
      sessionStorage.removeItem(`kisi:posisi:${id}`)
      client.setQueryData(['result', id], result)
      client.removeQueries({ queryKey: ['active-exam'] })
      for (const key of ['analytics', 'sessions', 'packages', 'leaderboard']) void client.invalidateQueries({ queryKey: [key] })
      await navigate(`/sesi/${id}/hasil`, { replace: true, state: { fresh: true } })
    } catch (error) {
      setFinishing(false)
      setSubmitFailed(true)
      if (error instanceof ApiError && error.status === 401) client.setQueryData(ME, null)
      throw error
    }
  }, [client, id, navigate, store])

  const [pausing, setPausing] = useState(false)
  async function pause() {
    setPausing(true)
    await store.flush(4000)
    if (store.hasPending) {
      toast.error('Masih ada jawaban yang belum terkirim. Tunggu sampai tersambung sebelum menjeda.')
    } else await api.post<Attempt>(`/exam-sessions/${id}/pause`).then(onPaused).catch(toastError)
    setPausing(false)
  }

  // Fokus ke judul setiap soal berganti, supaya pembaca layar menyebut nomor barunya.
  useEffect(() => { heading.current?.focus({ preventScroll: true }) }, [question.position, pressure.needsFullscreen])

  useEffect(() => {
    store.start()
    const beforeUnload = (event: BeforeUnloadEvent) => { if (store.hasPending) event.preventDefault() }
    window.addEventListener('online', store.retryNow)
    window.addEventListener('beforeunload', beforeUnload)
    return () => {
      window.removeEventListener('online', store.retryNow)
      window.removeEventListener('beforeunload', beforeUnload)
    }
  }, [store])

  const blocked = gridOpen || confirming || finishing || pressure.needsFullscreen
  const onKey = useLatest((event: KeyboardEvent) => {
    if (blocked || event.ctrlKey || event.metaKey || event.altKey) return
    const key = event.key.toLowerCase()
    const index = 'abcde'.includes(key) ? 'abcde'.indexOf(key) : '12345'.indexOf(key)
    if (key.length === 1 && index >= 0 && question.options[index]) choose(question.options[index].id)
    else if (key === 'r') toggleFlag()
    else if (key === 'arrowleft') goTo(current - 1)
    else if (key === 'arrowright') goTo(current + 1)
    else return
    event.preventDefault()
  })
  useEffect(() => {
    // Fase capture: panah kiri/kanan harus pindah soal, bukan menggeser pilihan radio yang sedang fokus.
    const listener = (event: KeyboardEvent) => {
      if (!(event.target instanceof HTMLElement && event.target.dataset.position)) onKey.current(event)
    }
    window.addEventListener('keydown', listener, true)
    return () => window.removeEventListener('keydown', listener, true)
  }, [onKey])

  const cells = useMemo<Cell[]>(() => questions.map(({ position, category }) => {
    const row = answers.get(position)!
    return { position, group: category.code, state: row.option ? 'answered' : 'blank', flagged: row.flagged }
  }), [answers, questions])
  const answered = cells.filter((cell) => cell.state === 'answered').length
  const flagged = cells.filter((cell) => cell.flagged).length

  if (pressure.needsFullscreen) {
    return (
      <main className="mx-auto grid min-h-dvh max-w-md content-center justify-items-start gap-4 p-6">
        <Maximize className="size-9 text-brand" strokeWidth={1.75} aria-hidden />
        <h1 className="text-title font-bold">Mode tekanan memakai layar penuh</h1>
        <p className="text-ink-soft">Waktu tetap berjalan. Keluar dari layar penuh atau pindah tab akan dicatat di hasil.</p>
        <div className="flex flex-wrap items-center gap-3">
          <Button onClick={pressure.enter}>Masuk layar penuh</Button>
          <Timer deadline={deadline} onExpire={() => void finish().catch(() => {})} />
        </div>
      </main>
    )
  }

  const grid = <AnswerGrid cells={cells} current={current} onSelect={goTo} />

  return (
    <div className="flex min-h-dvh flex-col">
      <header className="sticky top-0 z-20 border-b border-line bg-surface">
        <div className="mx-auto flex h-15 max-w-7xl items-center gap-3 px-4 md:px-6">
          <p className="min-w-0 flex-1 truncate font-bold">{attempt.title}</p>
          <SaveStatus state={state} />
          {attempt.mode === 'tryout' && <Button variant="ghost" size="sm" onClick={() => void pause()} disabled={pausing} aria-label="Jeda simulasi"><Pause aria-hidden /><span className="max-sm:hidden">Jeda</span></Button>}
          <Timer deadline={deadline} onExpire={() => void finish().catch(() => {})} />
        </div>
      </header>

      <div className="mx-auto grid w-full max-w-7xl flex-1 grid-cols-1 lg:grid-cols-[minmax(0,1fr)_19.5rem]">
        <main id="konten" tabIndex={-1} className="flex flex-col px-4 py-5 outline-none md:px-6 md:py-7">
          <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <h1 key={question.position} ref={heading} tabIndex={-1} className="text-heading font-bold outline-none">Soal {question.position}</h1>
            <SubtestTag code={question.category.code} name={question.subcategory.name} />
          </div>
          <div className="mt-4 grid grid-cols-1 gap-6 pb-6 leading-[1.65]" style={{ fontSize }}>
            <QuestionContent question={question} />
            <OptionList question={question} value={answer.option} onChange={choose} disabled={finishing} />
          </div>

          <div className="sticky bottom-0 -mx-4 mt-auto flex items-center gap-2 border-t border-line bg-canvas/95 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] md:-mx-6 md:px-6 lg:static lg:mx-0 lg:mt-8 lg:border-0 lg:bg-transparent lg:p-0">
            <Button variant="secondary" onClick={() => goTo(current - 1)} disabled={current === 1} className="max-sm:size-11 max-sm:px-0" aria-label="Soal sebelumnya"><ChevronLeft aria-hidden /><span className="max-sm:hidden">Sebelumnya</span></Button>
            <Button variant="secondary" onClick={toggleFlag} aria-pressed={answer.flagged} className={cn('max-sm:flex-1 max-sm:px-2', answer.flagged && 'border-doubt bg-doubt hover:bg-doubt/90')}><Flag aria-hidden className="max-[23rem]:hidden" />Ragu-ragu</Button>
            <Button variant="secondary" onClick={() => setGridOpen(true)} aria-haspopup="dialog" aria-label={`Petak soal, ${answered} dari ${questions.length} terjawab`} className="tabular-nums max-sm:px-2.5 lg:hidden"><LayoutGrid aria-hidden className="max-[25rem]:hidden" />{answered}/{questions.length}</Button>
            {current < questions.length
              ? <Button onClick={() => goTo(current + 1)} className="max-sm:size-11 max-sm:px-0 lg:ml-auto" aria-label="Soal berikutnya"><span className="max-sm:hidden">Berikutnya</span><ChevronRight aria-hidden /></Button>
              : <Button onClick={() => setConfirming(true)} className="lg:ml-auto">Kumpulkan<span className="max-sm:hidden"> jawaban</span></Button>}
          </div>
        </main>

        <aside aria-label="Petak soal" className="hidden border-l border-line bg-surface lg:block">
          <div className="sticky top-15 grid max-h-[calc(100dvh-3.75rem)] gap-6 overflow-y-auto p-5">
            {grid}
            <Legend />
            <Button variant="secondary" onClick={() => setConfirming(true)}>Kumpulkan jawaban</Button>
          </div>
        </aside>
      </div>

      <Sheet open={gridOpen} onOpenChange={setGridOpen} title={`${answered} dari ${questions.length} terjawab`}>
        <div className="grid gap-6 p-5 pt-1">{grid}<Legend /><Button onClick={() => { setGridOpen(false); setConfirming(true) }}>Kumpulkan jawaban</Button></div>
      </Sheet>

      <ConfirmDialog
        open={confirming}
        onOpenChange={setConfirming}
        title="Kumpulkan jawaban sekarang?"
        description={answered < questions.length || flagged ? 'Setelah dikumpulkan, jawaban tidak bisa diubah.' : 'Semua soal terjawab. Setelah dikumpulkan, jawaban tidak bisa diubah.'}
        action="Kumpulkan jawaban"
        variant="primary"
        onConfirm={finish}
      >
        <dl className="grid grid-cols-3 gap-3 text-small">
          {[['Terjawab', answered], ['Ragu-ragu', flagged], ['Kosong', questions.length - answered]].map(([label, count]) => (
            <div key={label} className="rounded-control bg-canvas p-3"><dt className="text-ink-soft">{label}</dt><dd className="text-heading font-bold tabular-nums">{count}</dd></div>
          ))}
        </dl>
        {submitFailed && <p role="alert" className="mt-4 font-medium text-bad">Belum terkirim karena koneksi bermasalah. Jawaban aman di perangkat ini; coba lagi.</p>}
      </ConfirmDialog>

      {(finishing || (submitFailed && !confirming)) && (
        <div role="alertdialog" aria-modal="true" aria-label="Mengumpulkan jawaban" className="fixed inset-0 z-50 grid place-content-center justify-items-center gap-4 bg-canvas/95 p-6 text-center">
          {finishing
            ? <><LoaderCircle className="size-8 animate-spin text-brand" aria-hidden /><p className="font-semibold">Mengumpulkan jawaban dan menghitung nilai</p></>
            : <><CloudOff className="size-8 text-bad" aria-hidden /><p className="max-w-sm font-semibold">Belum bisa mengumpulkan karena koneksi bermasalah. Jawaban yang sudah sampai ke server tetap dinilai.</p><Button onClick={() => void finish().catch(() => {})}>Coba kumpulkan lagi</Button></>}
        </div>
      )}
    </div>
  )
}

function Legend() {
  return (
    <ul className="flex flex-wrap gap-x-4 gap-y-1.5 text-small text-ink-soft">
      <li className="flex items-center gap-1.5"><span aria-hidden className="size-4 rounded-[3px] bg-brand" />Terjawab</li>
      <li className="flex items-center gap-1.5"><span aria-hidden className="cell-flagged size-4 rounded-[3px] bg-doubt" />Ragu-ragu</li>
      <li className="flex items-center gap-1.5"><span aria-hidden className="size-4 rounded-[3px] border border-dashed border-line-strong bg-surface" />Kosong</li>
    </ul>
  )
}
