import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import { OptionReview, QuestionContent } from '@/components/question'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { EmptyState, PageHeader, Panel, QueryView } from '@/components/ui/display'
import { Field, Textarea } from '@/components/ui/field'
import { api, ApiError } from '@/lib/api'
import { DIFFICULTY } from '@/lib/format'
import { useSubmit } from '@/lib/form'
import { useTitle } from '@/lib/hooks'
import { QuestionFlags } from './QuestionsPage'
import { useList, useRefresh } from './shared'
import type { AdminQuestion } from './types'

export function ReviewQueuePage() {
  useTitle('Tinjauan')
  const [page, setPage] = useState(1)
  const query = useList<AdminQuestion>('/admin/questions', { status: 'in_review', per_page: 1, page })

  return (
    <div className="grid max-w-3xl grid-cols-1 gap-5">
      <PageHeader title="Tinjauan" description="Soal yang menunggu persetujuan, satu per satu." />
      <QueryView query={query}>
        {({ data: [question], meta }) => {
          if (question) return <Review key={question.id} question={question} total={meta.total} page={page} onPage={setPage} />
          if (page > 1) return <Button size="sm" variant="secondary" className="justify-self-start" onClick={() => setPage(1)}>Kembali ke awal antrean</Button>
          return <EmptyState title="Antrean tinjauan kosong." action={<Button asChild size="sm" variant="secondary"><Link to="/admin/soal">Lihat bank soal</Link></Button>} />
        }}
      </QueryView>
    </div>
  )
}

function Review({ question, total, page, onPage }: { question: AdminQuestion; total: number; page: number; onPage: (page: number) => void }) {
  const refresh = useRefresh()
  const [note, setNote] = useState('')
  // Keputusan atau "Lewati" mengganti seluruh kartu; fokus dikembalikan ke isi halaman.
  useEffect(() => { if (document.activeElement === document.body) document.getElementById('konten')?.focus() }, [])
  const review = useSubmit((decision: 'approve' | 'reject') => api.post(`/admin/questions/${question.id}/review`, { decision, note: note.trim() || null, version: question.version }).catch(async (error) => {
    if (error instanceof ApiError && error.code === 'content_changed') await refresh()
    throw error
  }), {
    onSuccess: async () => {
      await refresh()
      window.scrollTo({ top: 0 })
    },
    success: 'Keputusan disimpan.',
  })

  return (
    <Panel className="grid min-w-0 gap-5">
      <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
        <p className="font-semibold tabular-nums">Antrean {page} dari {total}</p>
        <SubtestTag code={question.category.code} name={question.subcategory.name} />
        <span className="text-small">{DIFFICULTY[question.difficulty]}</span>
        <QuestionFlags question={question} />
      </div>
      <QuestionContent question={{ position: 1, content: question.content, image_url: question.image_url }} />
      <OptionReview options={question.options} selected={null} method={question.category.scoring_method} />
      <div>
        <h2 className="font-bold">Pembahasan</h2>
        <p className="mt-1 max-w-[72ch] font-reading whitespace-pre-line">{question.explanation}</p>
      </div>
      <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-small">
        <dt className="text-ink-soft">Sumber</dt><dd>{question.source}</dd>
        <dt className="text-ink-soft">Lisensi</dt><dd>{question.license}</dd>
        <dt className="text-ink-soft">Pembuat</dt><dd>{question.created_by ?? 'Sistem'}</dd>
      </dl>
      <Field label="Catatan peninjau" hint="Wajib diisi bila menolak." error={review.errors.note}>
        <Textarea value={note} onChange={(event) => setNote(event.target.value)} />
      </Field>
      <div className="flex flex-wrap gap-2">
        <Button size="sm" loading={review.isPending && review.variables === 'approve'} disabled={review.isPending} onClick={() => review.mutate('approve')}>Setujui dan terbitkan</Button>
        <Button size="sm" variant="danger" loading={review.isPending && review.variables === 'reject'} disabled={review.isPending} onClick={() => review.mutate('reject')}>Tolak soal</Button>
        <Button size="sm" variant="secondary" disabled={page >= total} onClick={() => onPage(page + 1)}>Lewati dulu</Button>
        {page > 1 && <Button size="sm" variant="ghost" onClick={() => onPage(page - 1)}>Soal sebelumnya</Button>}
      </div>
    </Panel>
  )
}
