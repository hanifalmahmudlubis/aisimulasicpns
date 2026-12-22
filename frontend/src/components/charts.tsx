import { Check, X } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { formatDate, formatPercent } from '@/lib/format'
import type { Mastery, ResultSection, TrendPoint } from '@/lib/types'
import { cn } from '@/lib/utils'
import { SubtestTag, subtestColor } from './subtest'

/** Nilai satu subtes dengan garis ambang batas. */
export function ScoreBar({ section }: { section: ResultSection }) {
  const { score, max_score: max, min_score: min, passed } = section
  return (
    <div className="grid gap-1.5">
      <div className="flex flex-wrap items-baseline justify-between gap-x-4">
        <SubtestTag code={section.category_code} name={section.category_name} />
        <span className="tabular-nums"><strong className="text-heading">{score}</strong><span className="text-small text-ink-soft"> dari {max}</span></span>
      </div>
      <div className="relative h-3 rounded-full bg-line">
        <div className="h-full rounded-full" style={{ width: `${(score / max) * 100}%`, background: subtestColor(section.category_code) }} />
        {min !== null && <span aria-hidden className="absolute -inset-y-1 w-0.5 bg-ink ring-2 ring-surface" style={{ left: `${(min / max) * 100}%` }} />}
      </div>
      {min !== null && (
        <p className={cn('flex items-center gap-1.5 text-small font-medium', passed ? 'text-good' : 'text-bad')}>
          {passed ? <Check className="size-4" aria-hidden /> : <X className="size-4" aria-hidden />}
          {passed ? `Memenuhi ambang ${min}` : `Kurang ${min - score} dari ambang ${min}`}
        </p>
      )}
    </div>
  )
}

/** Penguasaan satu submateri terhadap targetnya. */
export function MasteryBar({ row }: { row: Mastery }) {
  return (
    <div className="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1">
      <span className="truncate font-medium">{row.name}</span>
      <span className={cn('text-small tabular-nums', row.is_weak ? 'font-semibold text-bad' : 'text-ink-soft')}>
        {row.mastery === null ? 'Belum ada data' : `${formatPercent(row.mastery)}${row.is_weak ? ', perlu diperkuat' : ''}`}
      </span>
      <div className="relative col-span-2 h-2 rounded-full bg-line">
        <div className="h-full rounded-full" style={{ width: formatPercent(row.mastery ?? 0), background: subtestColor(row.category_code) }} />
        <span aria-hidden className="absolute -inset-y-0.5 w-0.5 bg-ink ring-1 ring-surface" style={{ left: formatPercent(row.target) }} />
      </div>
    </div>
  )
}

function useWidth() {
  const ref = useRef<HTMLDivElement>(null)
  const [width, setWidth] = useState(0)
  useEffect(() => {
    const observer = new ResizeObserver(([entry]) => setWidth(entry.contentRect.width))
    if (ref.current) observer.observe(ref.current)
    return () => observer.disconnect()
  }, [])
  return [ref, width] as const
}

const HEIGHT = 220
const PAD = { top: 24, right: 20, bottom: 28, left: 40 }

/** Nilai total tiap simulasi. Titik terisi berarti memenuhi ambang batas, titik kosong berarti belum. */
export function TrendChart({ points }: { points: TrendPoint[] }) {
  const [ref, width] = useWidth()
  const [active, setActive] = useState<number | null>(null)
  const max = Math.max(...points.map((point) => point.max_score))
  const inner = { width: width - PAD.left - PAD.right, height: HEIGHT - PAD.top - PAD.bottom }
  const x = (index: number) => PAD.left + (points.length === 1 ? inner.width / 2 : (index / (points.length - 1)) * inner.width)
  const y = (score: number) => PAD.top + inner.height * (1 - score / max)
  const ticks = [0, max / 2, max].map(Math.round)
  const shown = active === null ? null : points[active]

  return (
    <figure>
      <div ref={ref} className="relative" onMouseLeave={() => setActive(null)}>
        {width > 0 && (
          <svg width={width} height={HEIGHT} role="img" aria-label={`Tren nilai ${points.length} simulasi, terakhir ${points.at(-1)!.total_score} dari ${max}`}>
            {ticks.map((tick) => (
              <g key={tick}>
                <line x1={PAD.left} x2={width - PAD.right} y1={y(tick)} y2={y(tick)} stroke="var(--color-line)" />
                <text x={PAD.left - 8} y={y(tick)} dy="0.32em" textAnchor="end" fontSize={12} fill="var(--color-ink-soft)">{tick}</text>
              </g>
            ))}
            <polyline points={points.map((point, index) => `${x(index)},${y(point.total_score)}`).join(' ')} fill="none" stroke="var(--color-brand)" strokeWidth={2} strokeLinejoin="round" />
            {points.map((point, index) => (
              <g key={point.session_id} onMouseEnter={() => setActive(index)}>
                <rect x={x(index) - Math.max(12, inner.width / points.length / 2)} y={0} width={Math.max(24, inner.width / points.length)} height={HEIGHT} fill="transparent" />
                <circle cx={x(index)} cy={y(point.total_score)} r={active === index ? 6 : 4.5} fill={point.passed ? 'var(--color-brand)' : 'var(--color-surface)'} stroke="var(--color-brand)" strokeWidth={2} />
              </g>
            ))}
            {active === null && <text x={x(points.length - 1)} y={y(points.at(-1)!.total_score) - 12} textAnchor="end" fontSize={13} fontWeight={700} fill="var(--color-ink)">{points.at(-1)!.total_score}</text>}
            <text x={PAD.left} y={HEIGHT - 6} fontSize={12} fill="var(--color-ink-soft)">{formatDate(points[0].finished_at)}</text>
            {points.length > 1 && <text x={width - PAD.right} y={HEIGHT - 6} textAnchor="end" fontSize={12} fill="var(--color-ink-soft)">{formatDate(points.at(-1)!.finished_at)}</text>}
          </svg>
        )}
        {shown && active !== null && (
          <div className="pointer-events-none absolute z-10 w-52 -translate-x-1/2 rounded-control border border-line bg-surface p-3 text-small shadow-float" style={{ left: Math.min(Math.max(x(active), 104), width - 104), top: y(shown.total_score) > 110 ? 0 : 120 }}>
            <p className="font-semibold">{shown.title}</p>
            <p className="text-ink-soft">{formatDate(shown.finished_at)}</p>
            <p className="mt-1 tabular-nums"><strong>{shown.total_score}</strong> dari {shown.max_score}</p>
            {Object.entries(shown.sections).map(([code, score]) => <p key={code} className="tabular-nums">{code} {score}</p>)}
          </div>
        )}
      </div>
      <figcaption className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-small text-ink-soft">
        <span className="flex items-center gap-1.5"><span aria-hidden className="size-3 rounded-full border-2 border-brand bg-brand" />Memenuhi ambang</span>
        <span className="flex items-center gap-1.5"><span aria-hidden className="size-3 rounded-full border-2 border-brand bg-surface" />Belum memenuhi</span>
      </figcaption>
      <details className="mt-2 text-small">
        <summary className="font-semibold text-brand">Lihat sebagai tabel</summary>
        <div className="mt-2 overflow-x-auto">
          <table className="w-full text-left tabular-nums [&_td]:border-t [&_td]:border-line [&_td]:py-1.5 [&_td]:pr-4 [&_th]:pr-4">
            <thead><tr><th>Tanggal</th><th>Simulasi</th><th>Total</th>{Object.keys(points[0].sections).map((code) => <th key={code}>{code}</th>)}<th>Ambang</th></tr></thead>
            <tbody>{points.map((point) => <tr key={point.session_id}><td>{formatDate(point.finished_at)}</td><td>{point.title}</td><td>{point.total_score}</td>{Object.entries(point.sections).map(([code, score]) => <td key={code}>{score}</td>)}<td>{point.passed === null ? 'Tidak berlaku' : point.passed ? 'Memenuhi' : 'Belum'}</td></tr>)}</tbody>
          </table>
        </div>
      </details>
    </figure>
  )
}
