import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router'
import { Button } from '@/components/ui/button'
import { Badge, EmptyState, PageHeader, Pagination, QueryView } from '@/components/ui/display'
import { Field, Select } from '@/components/ui/field'
import { api } from '@/lib/api'
import { formatDateTime, MODE } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { SessionRow } from '@/lib/types'

export function HistoryPage() {
  const [params, setParams] = useSearchParams()
  const mode = params.get('mode') ?? ''
  const page = Number(params.get('hal')) || 1
  const query = useQuery({ queryKey: ['sessions', { mode, page }], queryFn: () => api.page<SessionRow>('/exam-sessions', { mode, page }), placeholderData: keepPreviousData })
  useTitle('Riwayat')

  return (
    <div className="grid gap-6">
      <PageHeader title="Riwayat" actions={<Field label="Tampilkan"><Select value={mode} onChange={(event) => setParams(event.target.value ? { mode: event.target.value } : {})}><option value="">Semua mode</option>{Object.entries(MODE).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</Select></Field>} />
      <QueryView query={query}>
        {({ data, meta }) => data.length === 0
          ? <EmptyState title="Belum ada riwayat" action={<Button asChild><Link to="/ujian">Pilih paket simulasi</Link></Button>}>Simulasi dan latihan yang Anda kerjakan tersimpan di sini.</EmptyState>
          : (
            <>
              <ul className="divide-y divide-line rounded-panel border border-line bg-surface">
                {data.map((row) => (
                  <li key={row.id} className="flex flex-wrap items-center gap-x-6 gap-y-3 p-4 md:px-6">
                    <div className="min-w-52 flex-1"><p className="font-semibold">{row.title}</p><p className="text-small text-ink-soft">{MODE[row.mode]}, {formatDateTime(row.started_at)}</p></div>
                    {row.status === 'finished'
                      ? <><Badge tone={row.passed === null ? 'neutral' : row.passed ? 'good' : 'bad'}>{row.passed === null ? 'Latihan' : row.passed ? 'Memenuhi ambang' : 'Belum memenuhi'}</Badge><p className="w-20 text-right font-bold tabular-nums">{row.total_score}<span className="text-small font-normal text-ink-soft">/{row.max_score}</span></p></>
                      : <Badge tone="warn">{row.status === 'paused' ? 'Dijeda' : 'Belum selesai'}</Badge>}
                    <div className="flex gap-2">
                      {row.status === 'finished'
                        ? <><Button asChild variant="secondary" size="sm"><Link to={`/sesi/${row.id}/hasil`} aria-label={`Hasil ${row.title}`}>Hasil</Link></Button><Button asChild variant="secondary" size="sm"><Link to={`/sesi/${row.id}/pembahasan`} aria-label={`Pembahasan ${row.title}`}>Pembahasan</Link></Button></>
                        : <Button asChild size="sm"><Link to={`/sesi/${row.id}`}>Lanjutkan</Link></Button>}
                    </div>
                  </li>
                ))}
              </ul>
              <Pagination meta={meta} onPage={(next) => setParams({ ...(mode && { mode }), hal: String(next) })} />
            </>
          )}
      </QueryView>
    </div>
  )
}
