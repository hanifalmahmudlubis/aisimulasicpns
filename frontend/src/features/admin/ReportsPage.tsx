import { TriangleAlert } from 'lucide-react'
import { Link } from 'react-router'
import { SubtestTag } from '@/components/subtest'
import { Badge, EmptyState, PageHeader, Panel, QueryView, Table } from '@/components/ui/display'
import { formatNumber, formatPercent } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import { useAll } from './shared'
import type { Report } from './types'

const FLAGS = {
  suspect_key: ['bad', 'Kunci dicurigai', 'satu opsi salah dipilih jauh lebih sering daripada kunci. Periksa kuncinya.'],
  too_easy: ['warn', 'Terlalu mudah', 'lebih dari 95% menjawab benar.'],
  too_hard: ['warn', 'Terlalu sulit', 'kurang dari 15% menjawab benar.'],
} as const

export function ReportsPage() {
  useTitle('Laporan')
  const query = useAll<Report>('/admin/reports')

  return (
    <div className="grid grid-cols-1 gap-5">
      <PageHeader title="Laporan" />
      <QueryView query={query}>
        {(data) => (
          <>
            <Panel aria-label="Ringkasan" className="grid gap-5">
              <dl className="flex flex-wrap gap-x-10 gap-y-3">
                <div><dt className="text-small text-ink-soft">Tingkat kelulusan</dt><dd className="text-title font-bold tabular-nums">{data.pass_rate === null ? 'Belum ada' : formatPercent(data.pass_rate)}</dd></div>
                <div><dt className="text-small text-ink-soft">Rata-rata total</dt><dd className="text-title font-bold tabular-nums">{data.avg_total === null ? 'Belum ada' : formatNumber(data.avg_total)}</dd></div>
                {data.sections.map((section) => (
                  <div key={section.category_code}>
                    <dt className="flex gap-1.5 text-small text-ink-soft">Rata-rata <SubtestTag code={section.category_code} /></dt>
                    <dd className="text-title font-bold tabular-nums">{formatNumber(section.avg)} <span className="text-small font-normal text-ink-soft">dari {section.max}</span></dd>
                  </div>
                ))}
              </dl>
            </Panel>
            <section className="grid gap-3" aria-labelledby="butir">
              <h2 id="butir" className="text-heading font-bold">Butir soal</h2>
              <p className="text-small text-ink-soft">Dihitung setelah minimal 20 jawaban.</p>
              <ul className="grid gap-1 text-small">
                {Object.entries(FLAGS).map(([key, [tone, label, meaning]]) => <li key={key}><Badge tone={tone}><TriangleAlert aria-hidden />{label}</Badge> {meaning}</li>)}
              </ul>
              {data.items.length === 0 ? <EmptyState title="Belum ada butir dengan cukup jawaban." /> : (
                <Table caption="Statistik butir soal">
                  <thead><tr><th>Soal</th><th>Submateri</th><th>Dijawab</th><th>Benar</th><th>Opsi salah teratas</th><th>Tanda</th></tr></thead>
                  <tbody>
                    {data.items.map((item) => (
                      <tr key={item.question_id}>
                        <td className="min-w-64"><Link to={`/admin/soal/${item.question_id}`} className="line-clamp-2 font-semibold text-brand hover:underline">{item.content}</Link></td>
                        <td><SubtestTag code={item.category_code} /><span className="block">{item.subcategory}</span></td>
                        <td className="tabular-nums">{item.answered}</td>
                        <td className="tabular-nums">{formatPercent(item.correct_rate)}</td>
                        <td className="tabular-nums">{formatPercent(item.top_wrong_rate)}</td>
                        <td>{item.flag ? <Badge tone={FLAGS[item.flag][0]}><TriangleAlert aria-hidden />{FLAGS[item.flag][1]}</Badge> : <span className="text-ink-soft">Wajar</span>}</td>
                      </tr>
                    ))}
                  </tbody>
                </Table>
              )}
            </section>
          </>
        )}
      </QueryView>
    </div>
  )
}
