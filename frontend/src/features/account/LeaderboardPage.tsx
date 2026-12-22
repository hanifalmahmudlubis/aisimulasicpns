import { useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router'
import { Button } from '@/components/ui/button'
import { Badge, EmptyState, PageHeader, QueryView, Table } from '@/components/ui/display'
import { Field, Select } from '@/components/ui/field'
import { api } from '@/lib/api'
import { useUser } from '@/lib/auth'
import { formatDate } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { ExamPackage, LeaderboardRow } from '@/lib/types'
import { cn } from '@/lib/utils'

export function LeaderboardPage() {
  const user = useUser()
  const [params, setParams] = useSearchParams()
  const packages = useQuery({ queryKey: ['packages'], queryFn: () => api.get<ExamPackage[]>('/exam-packages') })
  const pack = packages.data?.find((row) => row.slug === params.get('paket')) ?? packages.data?.[0]
  const board = useQuery({ queryKey: ['leaderboard', pack?.slug], queryFn: () => api.get<LeaderboardRow[]>('/leaderboard', { package: pack!.slug }), enabled: !!pack })
  useTitle('Peringkat')

  return (
    <div className="grid gap-6">
      <PageHeader
        title="Peringkat"
        description={<>Nilai terbaik tiap peserta. Nilai sama diurutkan dari TKP, TIU, lalu TWK, seperti aturan seleksi. Simulasi yang dijeda tidak dihitung. {user.show_on_leaderboard ? 'Nama Anda ditampilkan.' : 'Nama Anda disembunyikan.'} <Link to="/pengaturan" className="font-semibold text-brand hover:underline">Ubah</Link></>}
        actions={packages.data && packages.data.length > 1 && <Field label="Paket"><Select value={pack?.slug} onChange={(event) => setParams({ paket: event.target.value })}>{packages.data.map((row) => <option key={row.id} value={row.slug}>{row.name}</option>)}</Select></Field>}
      />
      <QueryView query={pack ? board : packages.data ? { ...board, data: [] } : { ...packages, data: undefined }}>
        {(rows) => rows.length === 0
          ? <EmptyState title="Belum ada peserta di peringkat ini" action={<Button asChild><Link to="/ujian">Pilih paket simulasi</Link></Button>}>Selesaikan satu simulasi tanpa jeda untuk menjadi yang pertama.</EmptyState>
          : (
            <Table caption={`Peringkat ${pack?.name}`}>
              <thead><tr><th scope="col">No.</th><th scope="col">Peserta</th><th scope="col" className="text-right">Total</th>{Object.keys(rows[0].sections).map((code) => <th key={code} scope="col" className="text-right">{code}</th>)}<th scope="col">Tanggal</th></tr></thead>
              <tbody className="tabular-nums">
                {rows.map((row) => (
                  <tr key={row.rank} className={cn(row.is_me && 'bg-brand-wash font-semibold')}>
                    <td>{row.rank}</td>
                    <td className="min-w-40">{row.name}{row.is_me && <Badge tone="brand" className="ml-2">Anda</Badge>}</td>
                    <td className="text-right text-body font-bold">{row.total_score}</td>
                    {Object.entries(row.sections).map(([code, score]) => <td key={code} className="text-right">{score}</td>)}
                    <td className="whitespace-nowrap text-ink-soft">{formatDate(row.finished_at)}</td>
                  </tr>
                ))}
              </tbody>
            </Table>
          )}
      </QueryView>
    </div>
  )
}
