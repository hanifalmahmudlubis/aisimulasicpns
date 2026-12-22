import { TriangleAlert } from 'lucide-react'
import { SubtestTag } from '@/components/subtest'
import { Badge, EmptyState, PageHeader, Panel, QueryView, Table } from '@/components/ui/display'
import { formatDate, formatNumber, localDate } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import { useAll } from './shared'
import type { Dashboard } from './types'

const HATCH = 'border border-ink bg-[repeating-linear-gradient(45deg,var(--color-surface)_0_3px,var(--color-ink)_3px_4px)]'

function Activity({ daily }: { daily: Dashboard['daily'] }) {
  const max = Math.max(1, ...daily.flatMap((day) => [day.exams, day.practices]))
  const short = (date: string) => localDate(date).getDate()
  return (
    <Panel aria-labelledby="aktivitas">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 id="aktivitas" className="text-heading font-bold">Aktivitas harian</h2>
        <ul className="flex gap-4 text-small">
          <li className="flex items-center gap-2"><span aria-hidden className="size-3 bg-brand" />Simulasi</li>
          <li className="flex items-center gap-2"><span aria-hidden className={`size-3 ${HATCH}`} />Latihan (arsir)</li>
        </ul>
      </div>
      <p className="mt-2 text-small text-ink-soft">{daily.some((day) => day.exams || day.practices) ? `Nilai tertinggi ${formatNumber(max)} sesi.` : 'Belum ada sesi selesai dalam 14 hari terakhir.'}</p>
      <div aria-hidden className="mt-2 flex h-40 items-end gap-1 border-b border-line-strong">
        {daily.map((day) => (
          <div key={day.date} title={`${formatDate(day.date)}: ${day.exams} simulasi, ${day.practices} latihan`} className="flex h-full min-w-0 flex-1 items-end justify-center gap-px">
            <span className="w-1/2 max-w-4 bg-brand" style={{ height: `${(day.exams / max) * 100}%` }} />
            <span className={`w-1/2 max-w-4 ${day.practices ? HATCH : ''}`} style={{ height: `${(day.practices / max) * 100}%` }} />
          </div>
        ))}
      </div>
      <div aria-hidden className="mt-1 flex gap-1 text-[0.75rem] text-ink-soft tabular-nums">
        {daily.map((day) => <span key={day.date} className="min-w-0 flex-1 text-center">{short(day.date)}</span>)}
      </div>
      <table className="sr-only">
        <caption>Aktivitas harian</caption>
        <thead><tr><th>Tanggal</th><th>Simulasi</th><th>Latihan</th></tr></thead>
        <tbody>{daily.map((day) => <tr key={day.date}><td>{formatDate(day.date)}</td><td>{day.exams}</td><td>{day.practices}</td></tr>)}</tbody>
      </table>
    </Panel>
  )
}

export function DashboardPage() {
  useTitle('Dasbor admin')
  const query = useAll<Dashboard>('/admin/dashboard')

  return (
    <div className="grid grid-cols-1 gap-6">
      <PageHeader title="Dasbor" />
      <QueryView query={query}>
        {(data) => {
          const figures = [
            ['Pengguna', data.users], ['Sesi aktif', data.active_sessions], ['Simulasi hari ini', data.exams_today],
            ['Soal terbit', data.questions_published], ['Menunggu tinjauan', data.questions_in_review],
          ] as const
          const short = data.bank.filter((row) => row.published < row.needed).length
          return (
            <>
              <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-panel border border-line bg-line lg:grid-cols-5">
                {figures.map(([label, value]) => (
                  <div key={label} className="bg-surface p-4 last:col-span-2 lg:last:col-span-1">
                    <dt className="text-small text-ink-soft">{label}</dt>
                    <dd className="text-title font-bold tabular-nums">{formatNumber(value)}</dd>
                  </div>
                ))}
              </dl>
              <Activity daily={data.daily} />
              <section className="grid gap-3" aria-labelledby="stok">
                <div>
                  <h2 id="stok" className="text-heading font-bold">Stok bank soal</h2>
                  <p className="text-small text-ink-soft">Kebutuhan dihitung untuk dua simulasi tanpa soal berulang. {short ? `${short} submateri masih kurang.` : 'Semua submateri tercukupi.'}</p>
                </div>
                {data.bank.length === 0 ? <EmptyState title="Belum ada submateri.">Tambahkan subtes dan submateri di menu Bank soal.</EmptyState> : (
                  <Table caption="Stok bank soal per submateri">
                    <thead><tr><th>Subtes</th><th>Submateri</th><th>Terbit</th><th>Dibutuhkan</th><th>Keadaan</th></tr></thead>
                    <tbody>
                      {data.bank.map((row) => {
                        const lack = row.needed - row.published
                        return (
                          <tr key={`${row.category_code}-${row.subcategory}`} className={lack > 0 ? 'bg-bad-wash' : undefined}>
                            <td><SubtestTag code={row.category_code} /></td>
                            <td>{row.subcategory}</td>
                            <td className="tabular-nums">{row.published}</td>
                            <td className="tabular-nums">{row.needed}</td>
                            <td>{lack > 0 ? <Badge tone="bad"><TriangleAlert aria-hidden />Kurang {lack}</Badge> : <Badge tone="good">Cukup</Badge>}</td>
                          </tr>
                        )
                      })}
                    </tbody>
                  </Table>
                )}
              </section>
            </>
          )
        }}
      </QueryView>
    </div>
  )
}
