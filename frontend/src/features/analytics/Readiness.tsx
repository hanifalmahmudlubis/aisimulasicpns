import { Link } from 'react-router'
import { Button } from '@/components/ui/button'
import type { Analytics } from '@/lib/types'

type Props = { readiness: Analytics['readiness'] }

function level(score: number) {
  if (score >= 80) return 'Siap, jaga ritme'
  if (score >= 60) return 'Hampir siap'
  if (score >= 40) return 'Masih perlu latihan'
  return 'Baru mulai terbentuk'
}

export function ReadinessSummary({ readiness }: Props) {
  if (readiness.score === null) {
    return (
      <>
        <h2 className="text-heading font-bold">Skor kesiapan</h2>
        <p className="mt-2 text-ink-soft">Butuh {readiness.exams_needed} simulasi lagi supaya estimasinya masuk akal.</p>
        <Button asChild variant="secondary" className="mt-4"><Link to="/ujian">Pilih paket simulasi</Link></Button>
      </>
    )
  }
  return (
    <>
      <h2 className="text-heading font-bold">Skor kesiapan</h2>
      <p className="mt-3 flex items-baseline gap-3"><span className="text-[3.25rem] leading-none font-extrabold tracking-tight tabular-nums">{readiness.score}</span><span className="font-semibold">{level(readiness.score)}</span></p>
      <div aria-hidden className="mt-4 h-3 rounded-full bg-line"><div className="h-full rounded-full bg-brand" style={{ width: `${readiness.score}%` }} /></div>
      {readiness.is_capped && <p className="mt-3 text-small font-medium">Dibatasi karena simulasi terakhir belum memenuhi ambang batas.</p>}
      <p className="mt-3 text-small text-ink-soft">Estimasi dari latihan Anda, bukan prediksi resmi kelulusan.</p>
    </>
  )
}

export function ReadinessBreakdown({ readiness }: Props) {
  return (
    <dl className="grid gap-4">
      {readiness.components.map((component) => (
        <div key={component.key} className="grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1">
          <dt className="font-medium">{component.label}<span className="text-small text-ink-soft"> (bobot {component.weight}%)</span></dt>
          <dd className="font-bold tabular-nums">{component.score}</dd>
          <div aria-hidden className="col-span-2 h-2 rounded-full bg-line"><div className="h-full rounded-full bg-brand" style={{ width: `${component.score}%` }} /></div>
        </div>
      ))}
    </dl>
  )
}
