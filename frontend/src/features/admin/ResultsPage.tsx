import { CircleCheck, CircleX, Download } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Badge, EmptyState, PageHeader } from '@/components/ui/display'
import { query as toQuery } from '@/lib/api'
import { can, useUser } from '@/lib/auth'
import { formatDateTime, formatDuration, MODE } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { ExamPackage } from '@/lib/types'
import { DataTable, FilterInput, Filters, FilterSelect, useAll, useFilters, useList } from './shared'
import type { ResultRow } from './types'

export function ResultsPage() {
  useTitle('Hasil ujian')
  const user = useUser()
  const { values, set, active } = useFilters()
  const results = useList<ResultRow>('/admin/results', values)
  // Daftar paket admin juga memuat paket yang belum terbit.
  const catalog = can(user, 'catalog.manage')
  const all = useList<ExamPackage>('/admin/exam-packages', { per_page: 100 })
  const published = useAll<ExamPackage[]>('/exam-packages', !catalog)
  const packages = (catalog ? all.data?.data : published.data) ?? []
  const { page: _, ...filters } = values

  return (
    <div className="grid grid-cols-1 gap-5">
      <PageHeader
        title="Hasil ujian"
        actions={<Button asChild size="sm" variant="secondary"><a href={`/api/v1/admin/results/export${toQuery(filters)}`} download><Download aria-hidden />Unduh CSV</a></Button>}
      />
      <Filters onApply={set} onReset={active ? () => set({ search: '', package_id: '', passed: '', from: '', to: '' }) : undefined}>
        <FilterInput label="Cari nama atau email" name="search" defaultValue={values.search} />
        <FilterSelect label="Paket" name="package_id" value={values.package_id} options={packages.map((item) => [item.id, item.name])} />
        <FilterSelect label="Kelulusan" name="passed" value={values.passed} options={{ '1': 'Memenuhi', '0': 'Belum memenuhi' }} />
        <FilterInput label="Dari tanggal" name="from" type="date" defaultValue={values.from} />
        <FilterInput label="Sampai tanggal" name="to" type="date" defaultValue={values.to} />
      </Filters>
      <DataTable
        query={results}
        caption="Hasil ujian"
        head={['Peserta', 'Ujian', 'Nilai per subtes', 'Total', 'Status', 'Durasi', 'Selesai']}
        onPage={(page) => set({ page })}
        empty={<EmptyState title="Tidak ada hasil.">{active ? 'Ubah atau hapus saringan.' : 'Hasil muncul setelah peserta menyelesaikan simulasi.'}</EmptyState>}
        row={(row) => (
          <tr key={row.id}>
            <td className="min-w-44"><span className="font-semibold">{row.user.name}</span><span className="block text-ink-soft">{row.user.email}</span></td>
            <td className="min-w-40">{row.title}<span className="block text-ink-soft">{MODE[row.mode]}</span></td>
            <td className="whitespace-nowrap tabular-nums">{Object.entries(row.sections).map(([code, score]) => <span key={code} className="block">{code} {score}</span>)}</td>
            <td className="whitespace-nowrap tabular-nums">{row.total_score} dari {row.max_score}</td>
            <td>{row.passed === null ? <span className="text-ink-soft">Tanpa ambang</span> : row.passed ? <Badge tone="good"><CircleCheck aria-hidden />Memenuhi</Badge> : <Badge tone="bad"><CircleX aria-hidden />Belum memenuhi</Badge>}</td>
            <td className="whitespace-nowrap">{formatDuration(row.duration_seconds)}</td>
            <td className="whitespace-nowrap">{formatDateTime(row.finished_at)}</td>
          </tr>
        )}
      />
    </div>
  )
}
