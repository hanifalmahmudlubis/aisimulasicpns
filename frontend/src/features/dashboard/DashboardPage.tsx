import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { MasteryBar } from '@/components/charts'
import { Button } from '@/components/ui/button'
import { EmptyState, PageHeader, Panel, QueryView } from '@/components/ui/display'
import { ReadinessSummary } from '@/features/analytics/Readiness'
import { useStart } from '@/features/exam/use-start'
import { PlanItemRow } from '@/features/plan/PlanItemRow'
import { api } from '@/lib/api'
import { useUser } from '@/lib/auth'
import { formatDate, localDate, MODE, toDateInput } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { Analytics, SessionRow, StudyPlan } from '@/lib/types'

export function DashboardPage() {
  const user = useUser()
  const analytics = useQuery({ queryKey: ['analytics'], queryFn: () => api.get<Analytics>('/analytics') })
  useTitle('Dasbor')

  return (
    <div className="grid grid-cols-1 gap-6">
      <PageHeader title={`Halo, ${user.name.split(' ')[0]}`} />
      <QueryView query={analytics}>
        {(data) => (data.totals.exams === 0 && data.totals.practices === 0 ? <FirstStep /> : <Overview data={data} />)}
      </QueryView>
    </div>
  )
}

/** Akun baru mendapat satu langkah, bukan dasbor penuh angka nol. */
function FirstStep() {
  return (
    <div className="grid gap-6">
      <section className="grid justify-items-start gap-4 rounded-panel bg-brand-deep p-6 text-white md:p-10">
        <h2 className="max-w-xl text-title font-bold">Mulai dengan satu simulasi penuh untuk mengetahui posisi Anda.</h2>
        <p className="max-w-xl text-white/85">110 soal dalam 100 menit, seperti SKD sebenarnya. Hasilnya menunjukkan submateri mana yang perlu dilatih lebih dulu. Anda bisa menjedanya bila perlu.</p>
        <Button asChild variant="light"><Link to="/ujian">Pilih paket simulasi</Link></Button>
      </section>
      <EmptyState title="Belum punya 100 menit?" action={<Button asChild variant="secondary"><Link to="/latihan">Latihan per materi</Link></Button>}>Coba 10 soal dari satu submateri. Pembahasan muncul setelah setiap jawaban.</EmptyState>
    </div>
  )
}

function Overview({ data }: { data: Analytics }) {
  const start = useStart()
  return (
    <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
      <div className="grid grid-cols-1 gap-6">
        <Today />
        <Panel>
          <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 className="text-heading font-bold">Perlu diperkuat</h2>
            <Link to="/analitik" className="py-0.5 text-small font-semibold text-brand hover:underline">Semua submateri</Link>
          </div>
          {data.weaknesses.length === 0 ? <p className="mt-2 text-ink-soft">Belum ada kelemahan yang terbukti. Sistem butuh minimal 5 jawaban di satu submateri untuk menilainya.</p> : (
            <>
              <div className="mt-4 grid gap-4">{data.weaknesses.slice(0, 3).map((row) => <MasteryBar key={row.subcategory_id} row={row} />)}</div>
              <Button variant="secondary" className="mt-5" loading={start.isPending} onClick={() => start.mutate({ kind: 'practice', subcategory_ids: data.weaknesses.slice(0, 3).map((row) => row.subcategory_id), count: 15 })}>Latih 15 soal dari materi ini</Button>
            </>
          )}
        </Panel>
      </div>
      <div className="grid grid-cols-1 gap-6">
        <Panel className="on-dark panel-brand border-transparent bg-brand-deep text-white"><ReadinessSummary readiness={data.readiness} /></Panel>
        <Recent />
      </div>
    </div>
  )
}

function Today() {
  const { data: plan, isPending } = useQuery({ queryKey: ['study-plan'], queryFn: () => api.get<StudyPlan | null>('/study-plan') })
  if (isPending) return null
  if (!plan) return <EmptyState title="Belum ada rencana belajar" action={<Button asChild><Link to="/rencana-belajar">Buat rencana</Link></Button>}>Isi tanggal ujian dan waktu luang Anda. Jadwalnya disusun dari submateri yang paling lemah.</EmptyState>

  const today = toDateInput(new Date())
  const items = plan.items.filter((item) => item.date === today)
  const next = plan.items.find((item) => item.date > today)
  const days = Math.round((localDate(plan.exam_date).getTime() - localDate(today).getTime()) / 86_400_000)

  return (
    <Panel>
      <div className="flex flex-wrap items-baseline justify-between gap-3">
        <h2 className="text-heading font-bold">Belajar hari ini</h2>
        <p className="text-small text-ink-soft">{days > 0 ? <><strong className="text-ink tabular-nums">{days} hari</strong> menuju ujian</> : 'Tanggal ujian sudah tiba'}</p>
      </div>
      {items.length > 0
        ? <ul className="mt-2 divide-y divide-line">{items.map((item) => <PlanItemRow key={item.id} item={item} />)}</ul>
        : <p className="mt-2 text-ink-soft">Tidak ada jadwal hari ini.{next && ` Sesi berikutnya ${formatDate(`${next.date}T00:00:00`)}.`}</p>}
      <Link to="/rencana-belajar" className="mt-2 inline-block py-1 text-small font-semibold text-brand hover:underline">Lihat seluruh rencana</Link>
    </Panel>
  )
}

function Recent() {
  const { data } = useQuery({ queryKey: ['sessions', { page: 1 }], queryFn: () => api.page<SessionRow>('/exam-sessions') })
  if (!data?.data.length) return null
  return (
    <Panel>
      <div className="flex items-center justify-between gap-3"><h2 className="text-heading font-bold">Terakhir dikerjakan</h2><Link to="/riwayat" className="py-0.5 text-small font-semibold text-brand hover:underline">Riwayat</Link></div>
      <ul className="mt-2 divide-y divide-line">
        {data.data.slice(0, 4).map((row) => (
          <li key={row.id}>
            <Link to={row.status === 'finished' ? `/sesi/${row.id}/hasil` : `/sesi/${row.id}`} className="flex items-center justify-between gap-4 rounded-control py-3 hover:text-brand">
              <span className="min-w-0"><span className="block truncate font-semibold">{row.title}</span><span className="text-small text-ink-soft">{MODE[row.mode]}, {formatDate(row.started_at)}</span></span>
              <span className="shrink-0 font-bold tabular-nums">{row.status === 'finished' ? `${row.total_score}/${row.max_score}` : 'Lanjutkan'}</span>
            </Link>
          </li>
        ))}
      </ul>
    </Panel>
  )
}
