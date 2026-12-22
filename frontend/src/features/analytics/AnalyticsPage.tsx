import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { MasteryBar, TrendChart } from '@/components/charts'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { EmptyState, PageHeader, Panel, QueryView } from '@/components/ui/display'
import { api } from '@/lib/api'
import { formatNumber } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { Analytics } from '@/lib/types'
import { ReadinessBreakdown, ReadinessSummary } from './Readiness'

export function AnalyticsPage() {
  const query = useQuery({ queryKey: ['analytics'], queryFn: () => api.get<Analytics>('/analytics') })
  useTitle('Analitik')
  return (
    <div className="grid gap-6">
      <PageHeader title="Analitik belajar" />
      <QueryView query={query}>
        {(data) => (data.totals.questions_answered === 0
          ? <EmptyState title="Belum ada jawaban yang bisa dianalisis" action={<Button asChild><Link to="/ujian">Pilih paket simulasi</Link></Button>}>Setelah satu simulasi atau latihan selesai, halaman ini menampilkan penguasaan tiap submateri.</EmptyState>
          : <AnalyticsView data={data} />)}
      </QueryView>
    </div>
  )
}

function AnalyticsView({ data }: { data: Analytics }) {
  const { readiness, mastery, trend, totals } = data
  const categories = [...Map.groupBy(mastery, (row) => row.category_code)]
  return (
    <>
      <p className="text-ink-soft">Dari <strong className="text-ink">{formatNumber(totals.questions_answered)} jawaban</strong> di {totals.exams} simulasi dan {totals.practices} latihan.</p>

      <Panel className="on-dark panel-brand border-transparent bg-brand-deep text-white grid gap-8 lg:grid-cols-2">
        <div><ReadinessSummary readiness={readiness} /></div>
        {readiness.score !== null && <ReadinessBreakdown readiness={readiness} />}
      </Panel>

      {trend.length > 1 && <Panel><h2 className="mb-4 text-heading font-bold">Nilai total tiap simulasi</h2><TrendChart points={trend} /></Panel>}

      <section className="grid gap-4">
        <div>
          <h2 className="text-heading font-bold">Penguasaan submateri</h2>
          <p className="text-small text-ink-soft">Dihitung dari 40 jawaban terakhir. Garis tegak menandai target. Ditandai perlu diperkuat setelah minimal 5 jawaban.</p>
        </div>
        <div className="grid items-start gap-6 lg:grid-cols-3">
          {categories.map(([code, rows]) => {
            const weak = rows.filter((row) => row.is_weak)
            return (
              <Panel key={code} className="grid gap-5">
                <h3><SubtestTag code={code} className="text-body" /></h3>
                {[...Map.groupBy(rows, (row) => row.group_name)].map(([group, items]) => (
                  <div key={group ?? code} className="grid gap-4">
                    {group && <p className="text-small font-semibold text-ink-soft">{group}</p>}
                    {items.map((row) => <MasteryBar key={row.subcategory_id} row={row} />)}
                  </div>
                ))}
                {weak.length > 0 && <Button asChild variant="secondary"><Link to={`/latihan?materi=${weak.map((row) => row.subcategory_id).join(',')}`}>Latih {weak.length} yang lemah</Link></Button>}
              </Panel>
            )
          })}
        </div>
      </section>
    </>
  )
}
