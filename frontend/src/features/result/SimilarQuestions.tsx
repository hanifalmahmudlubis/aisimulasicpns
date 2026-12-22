import { useMutation, useQuery } from '@tanstack/react-query'
import { Copy } from 'lucide-react'
import { useState } from 'react'
import { Button } from '@/components/ui/button'
import { Notice, Panel } from '@/components/ui/display'
import { Field, Select } from '@/components/ui/field'
import { useStart } from '@/features/exam/use-start'
import { api } from '@/lib/api'
import { toastError } from '@/lib/form'
import { DIFFICULTY } from '@/lib/format'
import type { Generation, ReviewItem } from '@/lib/types'

export function SimilarQuestions({ sessionId, item }: { sessionId: string; item: ReviewItem }) {
  const [count, setCount] = useState(3)
  const start = useStart()
  const request = useMutation({ mutationFn: () => api.post<Generation>(`/exam-sessions/${sessionId}/answers/${item.position}/similar`, { count }), onError: toastError })
  const id = request.data?.id
  const { data: generation = request.data } = useQuery({
    queryKey: ['generation', id],
    queryFn: () => api.get<Generation>(`/ai-generations/${id}`),
    enabled: !!id,
    refetchInterval: ({ state }) => (state.data?.status === 'done' || state.data?.status === 'failed' ? false : 3000),
  })
  const working = request.isPending || generation?.status === 'pending' || generation?.status === 'processing'

  return (
    <Panel>
      <h2 className="flex items-center gap-2 text-heading font-bold"><Copy className="size-5 text-brand" strokeWidth={1.75} aria-hidden />Soal serupa</h2>
      <p className="mt-2 text-ink-soft">AI membuat soal baru tentang {item.subcategory.name} dengan tingkat {DIFFICULTY[item.difficulty].toLowerCase()}. Hanya Anda yang melihatnya, dan kuncinya belum diperiksa peninjau.</p>
      <div className="mt-4 grid gap-4" aria-live="polite">
        {generation?.status === 'done' ? (
          <Notice tone="good" title={`${generation.created_count} soal siap dilatih`} action={<Button size="sm" loading={start.isPending} onClick={() => start.mutate({ kind: 'practice', ai_generation_id: generation.id })}>Mulai latihan</Button>} />
        ) : (
          <>
            {generation?.status === 'failed' && <Notice tone="bad">{generation.error}</Notice>}
            <div className="flex flex-wrap items-end gap-3">
              <Field label="Jumlah soal"><Select value={count} onChange={(event) => setCount(Number(event.target.value))} disabled={working}>{[1, 2, 3, 4, 5].map((value) => <option key={value}>{value}</option>)}</Select></Field>
              <Button variant="secondary" loading={working} onClick={() => request.mutate()}>{working ? 'Membuat soal' : 'Buat soal serupa'}</Button>
            </div>
            {working && <p className="text-small text-ink-soft">Biasanya kurang dari satu menit. Anda boleh membaca soal lain; hasilnya ada di sini.</p>}
          </>
        )}
      </div>
    </Panel>
  )
}
