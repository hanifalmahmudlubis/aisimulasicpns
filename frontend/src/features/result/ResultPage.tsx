import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Check, Sparkles, X } from 'lucide-react'
import { Link, useLocation, useNavigate, useParams } from 'react-router'
import { AnswerGrid } from '@/components/answer-grid'
import { ScoreBar } from '@/components/charts'
import { AiText } from '@/components/markdown'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { Notice, Panel, QueryView } from '@/components/ui/display'
import { useStart } from '@/features/exam/use-start'
import { api } from '@/lib/api'
import { toastError } from '@/lib/form'
import { formatDateTime, formatDuration, formatPercent, MODE } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { Result } from '@/lib/types'
import { cn } from '@/lib/utils'

function headline(result: Result) {
  if (result.passed === true) return 'Memenuhi semua ambang batas'
  if (result.passed === null) return `${result.correct_count} dari ${result.map.length} soal benar`
  const failed = result.sections.filter((section) => section.passed === false).map((section) => section.category_code)
  return failed.length ? `Belum memenuhi ambang batas ${new Intl.ListFormat('id').format(failed)}` : 'Belum memenuhi nilai total minimal'
}

export function ResultPage() {
  const id = useParams().id!
  const query = useQuery({ queryKey: ['result', id], queryFn: () => api.get<Result>(`/exam-sessions/${id}/result`) })
  useTitle('Hasil')
  return <QueryView query={query}>{(result) => <ResultView result={result} />}</QueryView>
}

function ResultView({ result }: { result: Result }) {
  const navigate = useNavigate()
  const { state } = useLocation()
  const start = useStart()
  const practice = result.mode === 'practice'
  const weighted = practice && result.sections.every((section) => section.scoring_method === 'weighted')
  const lowest = result.subcategories.map((row) => ({ ...row, ratio: row.score / row.max_score })).filter((row) => row.ratio < 0.8).sort((a, b) => a.ratio - b.ratio).slice(0, 4)

  return (
    <div className="grid gap-6">
      <header className={cn('rounded-panel p-5 md:p-7', result.passed === null ? 'bg-brand-deep text-white' : result.passed ? 'bg-good text-white' : 'border-2 border-bad bg-surface')}>
        <p className={cn('text-small', result.passed === false ? 'text-ink-soft' : 'text-white/85')}>{result.title}, {formatDateTime(result.finished_at)}</p>
        <h1 className="mt-2 flex items-start gap-3 text-title font-bold tracking-tight">
          {result.passed !== null && (result.passed ? <Check className="mt-1 size-6 shrink-0" strokeWidth={3} aria-hidden /> : <X className="mt-1 size-6 shrink-0 text-bad" strokeWidth={3} aria-hidden />)}
          {weighted ? `Nilai ${result.total_score} dari ${result.max_score}` : headline(result)}
        </h1>
        {!practice && (
          <p className="mt-4 tabular-nums">
            <span className="text-[2.5rem] leading-none font-extrabold">{result.total_score}</span> dari {result.max_score}
            {result.min_total !== null && <span className="block pt-2 text-small">Total minimal {result.min_total} untuk {result.passing_grade_name}</span>}
          </p>
        )}
      </header>

      {result.finish_reason === 'timeout' && <Notice tone="info">Waktu habis, jadi jawaban yang sudah tersimpan dikumpulkan otomatis.</Notice>}
      {result.finish_reason === 'admin' && <Notice tone="info">Sesi ini dikumpulkan oleh pengelola.</Notice>}

      <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <Panel className="grid content-start gap-6">
          <h2 className="text-heading font-bold">{practice ? 'Hasil per subtes' : `Nilai per subtes${result.passing_grade_name ? `, jalur ${result.passing_grade_name}` : ''}`}</h2>
          {result.sections.map((section) => <ScoreBar key={section.category_code} section={section} />)}
          <dl className="grid grid-cols-2 gap-x-6 gap-y-3 border-t border-line pt-5 text-small sm:grid-cols-3">
            {[
              ['Mode', MODE[result.mode]],
              ['Waktu pengerjaan', formatDuration(result.duration_seconds)],
              ['Benar', result.correct_count],
              [result.sections.some((section) => section.scoring_method === 'weighted') ? 'Salah atau nilai sebagian' : 'Salah', result.wrong_count],
              ['Tidak dijawab', result.blank_count],
              ...(result.mode === 'pressure' ? [['Meninggalkan layar', `${result.focus_losses} kali`]] : []),
            ].map(([label, value]) => <div key={label}><dt className="text-ink-soft">{label}</dt><dd className="font-semibold tabular-nums">{value}</dd></div>)}
          </dl>
        </Panel>

        <Panel className="grid content-start gap-5">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 className="text-heading font-bold">Peta jawaban</h2>
            <Button asChild size="sm"><Link to={`/sesi/${result.session_id}/pembahasan`}>Buka pembahasan</Link></Button>
          </div>
          <p className="text-small text-ink-soft">Pilih nomor untuk membaca pembahasannya.</p>
          <AnswerGrid outcome animate={!!state?.fresh} cells={result.map.map((item) => ({ position: item.position, group: item.category_code, state: item.outcome }))} onSelect={(position) => void navigate(`/sesi/${result.session_id}/pembahasan?soal=${position}`)} />
        </Panel>
      </div>

      <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <Panel>
          <h2 className="text-heading font-bold">Perlu diperkuat</h2>
          {lowest.length === 0 && <p className="mt-2 text-ink-soft">Semua submateri mencapai 80% atau lebih di sesi ini.</p>}
          <ul className="mt-3 divide-y divide-line">
            {lowest.map((row) => (
              <li key={row.subcategory_id} className="flex flex-wrap items-center gap-x-4 gap-y-2 py-3">
                <div className="min-w-40 flex-1"><p className="font-semibold">{row.name}</p><SubtestTag code={row.category_code} className="text-ink-soft" /></div>
                <span className="text-small tabular-nums">{row.score}/{row.max_score} ({formatPercent(row.ratio)})</span>
                <Button size="sm" variant="secondary" disabled={start.isPending} onClick={() => start.mutate({ kind: 'practice', subcategory_ids: [row.subcategory_id], count: 10 })} aria-label={`Latih 10 soal ${row.name}`}>Latih 10 soal</Button>
              </li>
            ))}
          </ul>
        </Panel>
        <Insight result={result} />
      </div>
    </div>
  )
}

function Insight({ result }: { result: Result }) {
  const client = useQueryClient()
  const create = useMutation({
    mutationFn: () => api.post<Pick<Result, 'insight' | 'insight_at'>>(`/exam-sessions/${result.session_id}/insight`),
    onSuccess: (insight) => client.setQueryData<Result>(['result', result.session_id], (old) => old && { ...old, ...insight }),
    onError: toastError,
  })

  return (
    <Panel aria-busy={create.isPending}>
      <h2 className="flex items-center gap-2 text-heading font-bold"><Sparkles className="size-5 text-brand" strokeWidth={1.75} aria-hidden />Analisis AI</h2>
      {result.insight ? (
        <><AiText className="mt-3">{result.insight}</AiText><p className="mt-4 text-small text-ink-soft">Ditulis AI dari angka di halaman ini. Gunakan sebagai saran belajar, bukan prediksi kelulusan.</p></>
      ) : (
        <div className="mt-2 grid justify-items-start gap-4">
          <p className="text-ink-soft">Penjelasan posisi Anda terhadap ambang batas dan prioritas belajar berikutnya.</p>
          <Button variant="secondary" loading={create.isPending} onClick={() => create.mutate()}>{create.isPending ? 'Menulis analisis' : 'Buat analisis'}</Button>
        </div>
      )}
    </Panel>
  )
}
