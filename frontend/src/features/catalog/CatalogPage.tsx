import { useQuery } from '@tanstack/react-query'
import { Clock, FileText } from 'lucide-react'
import { Link } from 'react-router'
import { subtestColor } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { EmptyState, PageHeader, Panel, QueryView } from '@/components/ui/display'
import { api } from '@/lib/api'
import { useUser } from '@/lib/auth'
import { durationFor } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { ExamPackage } from '@/lib/types'

/** Perbandingan jumlah soal tiap subtes dalam satu pita. */
function Composition({ pack }: { pack: ExamPackage }) {
  return (
    <div>
      <div aria-hidden className="flex h-3 gap-0.5 overflow-hidden rounded-full">
        {pack.sections.map((section) => <span key={section.category_id} style={{ flexGrow: section.question_count, background: subtestColor(section.category_code) }} />)}
      </div>
      <ul className="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-small">
        {pack.sections.map((section) => (
          <li key={section.category_id} className="flex items-center gap-1.5"><span aria-hidden className="size-2.5 rounded-[3px]" style={{ background: subtestColor(section.category_code) }} /><strong>{section.category_code}</strong> {section.question_count} soal</li>
        ))}
      </ul>
    </div>
  )
}

function PackageCard({ pack, extended }: { pack: ExamPackage; extended: boolean }) {
  return (
    <Panel className="grid h-full content-between gap-6">
      <div className="grid gap-4">
        <div>
          <h2 className="text-xl font-bold">{pack.name}</h2>
          {pack.description && <p className="mt-1 text-ink-soft">{pack.description}</p>}
        </div>
        <p className="flex flex-wrap gap-x-5 gap-y-1 font-medium">
          <span className="flex items-center gap-1.5"><FileText className="size-4.5" strokeWidth={1.75} aria-hidden />{pack.question_count} soal</span>
          <span className="flex items-center gap-1.5"><Clock className="size-4.5" strokeWidth={1.75} aria-hidden />{durationFor(pack, extended)} menit</span>
        </p>
        <Composition pack={pack} />
      </div>
      <div className="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
        <p className="text-small text-ink-soft"><Attempts pack={pack} /></p>
        <Button asChild><Link to={`/ujian/${pack.slug}`}>Lihat dan mulai</Link></Button>
      </div>
    </Panel>
  )
}

function Attempts({ pack }: { pack: ExamPackage }) {
  return pack.my_attempts ? <>Dikerjakan {pack.my_attempts} kali, nilai terbaik <strong className="text-ink tabular-nums">{pack.my_best_score}</strong></> : 'Belum pernah dikerjakan'
}

/** Isinya sama bentuknya, jadi cukup satu baris per tahun. */
function PastYears({ packages }: { packages: ExamPackage[] }) {
  return (
    <section aria-labelledby="pola-lama" className="grid gap-4">
      <div>
        <h2 id="pola-lama" className="text-xl font-bold">Pola tahun sebelumnya</h2>
        <p className="mt-1 max-w-3xl text-ink-soft">Soal baru yang mengikuti kisi-kisi resmi tahun itu, bukan soal asli ujiannya. Tahun 2022 dan 2025 tidak ada karena pemerintah tidak membuka seleksi CPNS umum.</p>
      </div>
      <ul className="divide-y divide-line rounded-panel border border-line bg-surface">
        {packages.map((pack) => (
          <li key={pack.id} className="flex flex-wrap items-center gap-x-4 gap-y-3 p-4 md:gap-x-6 md:px-6">
            <span aria-hidden className="text-2xl font-extrabold text-brand tabular-nums">{pack.pattern_year}</span>
            <div className="min-w-0 flex-1 basis-32">
              <h3 className="font-semibold">{pack.name}</h3>
              <p className="text-small text-ink-soft"><Attempts pack={pack} /></p>
            </div>
            <Button asChild variant="secondary" size="sm"><Link to={`/ujian/${pack.slug}`} aria-label={`Lihat ${pack.name}`}>Lihat</Link></Button>
          </li>
        ))}
      </ul>
    </section>
  )
}

export function CatalogPage() {
  const user = useUser()
  const query = useQuery({ queryKey: ['packages'], queryFn: () => api.get<ExamPackage[]>('/exam-packages') })
  useTitle('Ujian')

  return (
    <div className="grid gap-6">
      <PageHeader title="Paket ujian" description="Soal diambil acak dari bank setiap kali Anda memulai, dengan mendahulukan yang paling jarang Anda kerjakan." />
      <QueryView query={query}>
        {(packages) => {
          if (packages.length === 0) return <EmptyState title="Belum ada paket yang terbit" action={<Button asChild><Link to="/latihan">Latihan per materi</Link></Button>}>Sambil menunggu, Anda bisa berlatih per submateri.</EmptyState>
          const latest = Math.max(...packages.map((pack) => pack.pattern_year ?? 0))
          const isPast = (pack: ExamPackage) => pack.pattern_year !== null && pack.pattern_year < latest
          const past = packages.filter(isPast)
          return (
            <div className="grid gap-10">
              <ul className="grid gap-5 lg:grid-cols-2">
                {packages.filter((pack) => !isPast(pack)).map((pack) => <li key={pack.id}><PackageCard pack={pack} extended={user.extended_time} /></li>)}
              </ul>
              {past.length > 0 && <PastYears packages={past} />}
            </div>
          )
        }}
      </QueryView>
    </div>
  )
}
