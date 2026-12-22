import { useQuery } from '@tanstack/react-query'
import { ChevronLeft, ChevronRight } from 'lucide-react'
import { useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router'
import { AnswerGrid } from '@/components/answer-grid'
import { OptionReview, QuestionContent } from '@/components/question'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { Badge, EmptyState, Notice, PageHeader, Panel, QueryView } from '@/components/ui/display'
import { Field, Select } from '@/components/ui/field'
import { api, ApiError } from '@/lib/api'
import { DIFFICULTY, formatDuration } from '@/lib/format'
import { useLocalSetting, useTitle } from '@/lib/hooks'
import type { ReviewItem } from '@/lib/types'
import { Discussion } from './Discussion'
import { SimilarQuestions } from './SimilarQuestions'

const FILTERS = {
  all: { label: 'Semua soal', match: () => true },
  missed: { label: 'Yang belum nilai penuh', match: (item: ReviewItem) => item.outcome !== 'correct' },
  flagged: { label: 'Yang ditandai ragu-ragu', match: (item: ReviewItem) => item.is_flagged },
}

export function ReviewPage() {
  const id = useParams().id!
  const query = useQuery({ queryKey: ['review', id], queryFn: () => api.get<ReviewItem[]>(`/exam-sessions/${id}/review`), staleTime: 5 * 60_000 })
  useTitle('Pembahasan')

  if (query.error instanceof ApiError && query.error.status === 423) {
    return <EmptyState title="Pembahasan terkunci sementara" action={<Button asChild><Link to="/dasbor">Ke simulasi yang berjalan</Link></Button>}>{query.error.message} Aturan ini menjaga simulasi Anda tetap jujur.</EmptyState>
  }
  return <QueryView query={query}>{(items) => <Review sessionId={id} items={items} />}</QueryView>
}

function Review({ sessionId, items }: { sessionId: string; items: ReviewItem[] }) {
  const [params, setParams] = useSearchParams()
  const [filter, setFilter] = useState<keyof typeof FILTERS>('all')
  const [fontSize] = useLocalSetting('kisi:ukuran-soal', 18)
  const shown = items.filter(FILTERS[filter].match)
  const requested = Number(params.get('soal'))
  const index = Math.max(0, shown.findIndex((item) => item.position === requested))
  const item = shown[index]
  const go = (position: number) => {
    setParams({ soal: String(position) }, { replace: true, preventScrollReset: true })
    document.getElementById('soal')?.scrollIntoView({ block: 'start' })
    document.getElementById('soal')?.focus({ preventScroll: true })
  }

  return (
    <div className="grid gap-6">
      <PageHeader title="Pembahasan" actions={<Button asChild variant="secondary"><Link to={`/sesi/${sessionId}/hasil`}>Kembali ke hasil</Link></Button>} />
      <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_19.5rem]">
        {item ? (
          <div id="soal" tabIndex={-1} className="grid scroll-mt-20 gap-6 outline-none">
            <Panel className="grid gap-5">
              <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                <h2 className="text-heading font-bold">Soal {item.position}</h2>
                <SubtestTag code={item.category.code} name={item.subcategory.name} />
              </div>
              {item.is_ai && <Notice tone="warn">Soal ini dibuat AI dan belum diperiksa peninjau. Kuncinya bisa keliru.</Notice>}
              <div className="grid gap-5 leading-[1.65]" style={{ fontSize }}>
                <QuestionContent question={item} />
                <OptionReview options={item.options} selected={item.selected_option_id} method={item.options.some((option) => option.weight > 1) ? 'weighted' : 'binary'} />
              </div>
              <div className="flex flex-wrap gap-2">
                <Badge tone={item.outcome === 'correct' ? 'good' : item.outcome === 'wrong' ? 'bad' : 'neutral'}>Nilai {item.score}</Badge>
                {item.outcome === 'blank' && <Badge>Tidak dijawab</Badge>}
                {item.is_flagged && <Badge tone="warn">Ditandai ragu-ragu</Badge>}
                <Badge>{DIFFICULTY[item.difficulty]}</Badge>
                <Badge>{formatDuration(item.seconds_spent)}</Badge>
              </div>
              <section className="border-t border-line pt-5">
                <h3 className="font-bold">Pembahasan</h3>
                <p className="mt-2 max-w-[72ch] font-reading leading-relaxed whitespace-pre-line">{item.explanation}</p>
                {item.source && <p className="mt-3 text-small text-ink-soft">Sumber: {item.source}</p>}
              </section>
              <div className="flex justify-between gap-3">
                <Button variant="secondary" disabled={index === 0} onClick={() => go(shown[index - 1].position)}><ChevronLeft aria-hidden />Sebelumnya</Button>
                <Button variant="secondary" disabled={index === shown.length - 1} onClick={() => go(shown[index + 1].position)}>Berikutnya<ChevronRight aria-hidden /></Button>
              </div>
            </Panel>
            <Discussion key={`diskusi-${item.position}`} sessionId={sessionId} position={item.position} />
            {item.can_generate_similar && <SimilarQuestions key={`serupa-${item.position}`} sessionId={sessionId} item={item} />}
          </div>
        ) : (
          <EmptyState title="Tidak ada soal di saringan ini" action={<Button variant="secondary" onClick={() => setFilter('all')}>Tampilkan semua soal</Button>} />
        )}
        <Panel className="grid gap-5 max-lg:order-first lg:sticky lg:top-22 lg:max-h-[calc(100dvh-7rem)] lg:overflow-y-auto">
          <Field label="Tampilkan"><Select value={filter} onChange={(event) => setFilter(event.target.value as keyof typeof FILTERS)}>
            {Object.entries(FILTERS).map(([key, { label, match }]) => <option key={key} value={key}>{label} ({items.filter(match).length})</option>)}
          </Select></Field>
          <details className="lg:hidden"><summary className="min-h-11 content-center font-semibold text-brand">Pilih nomor soal</summary><div className="pt-3"><Grid items={shown} current={item?.position} onSelect={go} /></div></details>
          <div className="max-lg:hidden"><Grid items={shown} current={item?.position} onSelect={go} /></div>
        </Panel>
      </div>
    </div>
  )
}

const Grid = ({ items, current, onSelect }: { items: ReviewItem[]; current?: number; onSelect: (position: number) => void }) => (
  <AnswerGrid outcome current={current} onSelect={onSelect} cells={items.map((item) => ({ position: item.position, group: item.category.code, state: item.outcome }))} />
)
