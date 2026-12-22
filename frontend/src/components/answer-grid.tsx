import { Check, X } from 'lucide-react'
import { memo, useState, type KeyboardEvent } from 'react'
import { OUTCOME } from '@/lib/format'
import type { CategoryCode, Outcome } from '@/lib/types'
import { cn } from '@/lib/utils'
import { SubtestTag } from './subtest'

export type CellState = 'answered' | 'blank' | Outcome
export type Cell = { position: number; group: CategoryCode; state: CellState; flagged?: boolean }

const LABEL: Record<CellState, string> = { ...OUTCOME, answered: 'terjawab', blank: 'belum dijawab' }

const LOOK: Record<CellState, string> = {
  answered: 'bg-brand text-white',
  blank: 'border border-dashed border-line-strong bg-surface text-ink',
  correct: 'bg-good text-white',
  // Nilai TKP 2 sampai 4: terisi setengah.
  partial: 'text-ink ring-1 ring-good ring-inset bg-[linear-gradient(135deg,var(--color-surface)_50%,#bfe3d0_50%)]',
  wrong: 'bg-bad text-white',
}

const GridCell = memo(function GridCell({ cell, current, focusable, onSelect, outcome, delay }: {
  cell: Cell; current: boolean; focusable: boolean; outcome: boolean; delay?: number; onSelect: (position: number) => void
}) {
  const label = outcome && cell.state === 'blank' ? OUTCOME.blank : LABEL[cell.state]
  return (
    <button
      type="button"
      data-position={cell.position}
      tabIndex={focusable ? 0 : -1}
      aria-current={current ? 'step' : undefined}
      aria-label={`Soal ${cell.position}, ${cell.flagged ? `ragu-ragu, ${label}` : label}`}
      onClick={() => onSelect(cell.position)}
      style={delay === undefined ? undefined : { animationDelay: `${delay}ms` }}
      className={cn(
        'relative grid size-10 place-items-center rounded-cell text-small font-semibold tabular-nums transition-transform hover:scale-105',
        cell.flagged && !outcome ? 'cell-flagged bg-doubt text-ink' : LOOK[cell.state],
        delay !== undefined && 'animate-cell-in',
      )}
    >
      {cell.position}
      {outcome && cell.state === 'correct' && <Check className="absolute right-0.5 bottom-0.5 size-2.5" strokeWidth={4} aria-hidden />}
      {outcome && cell.state === 'wrong' && <X className="absolute right-0.5 bottom-0.5 size-2.5" strokeWidth={4} aria-hidden />}
      {current && <span aria-hidden className="absolute inset-0.5 rounded-[2px] ring-2 ring-ink ring-inset" />}
    </button>
  )
})

/** Tanda khas produk: satu sel satu soal, dikelompokkan per subtes seperti di layar CAT. */
export function AnswerGrid({ cells, current, onSelect, animate, outcome = false, className }: {
  cells: Cell[]
  current?: number
  onSelect: (position: number) => void
  animate?: boolean
  outcome?: boolean
  className?: string
}) {
  const [focused, setFocused] = useState<number>()
  const tabStop = focused ?? current ?? cells[0]?.position
  const groups = Map.groupBy(cells, (cell) => cell.group)

  // Satu pemberhentian Tab untuk seluruh petak; panah memindahkan fokus di dalamnya.
  function onKeyDown(event: KeyboardEvent<HTMLElement>) {
    const from = Number((event.target as HTMLElement).dataset.position)
    const step = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: 5, ArrowUp: -5 }[event.key]
    if (!from || !step) return
    event.preventDefault()
    event.stopPropagation()
    const next = event.currentTarget.querySelector<HTMLElement>(`[data-position="${from + step}"]`)
    if (next) {
      setFocused(from + step)
      next.focus()
    }
  }

  return (
    <div onKeyDown={onKeyDown} onBlur={() => setFocused(undefined)} className={cn('grid gap-5', className)}>
      {[...groups].map(([group, items]) => (
        <section key={group} aria-label={`Petak soal ${group}`}>
          <div className="mb-2 flex items-center justify-between">
            <SubtestTag code={group} />
            <span className="text-small text-ink-soft tabular-nums">
              {outcome
                ? `${items.filter((cell) => cell.state === 'correct').length} ${items.some((cell) => cell.state === 'partial') ? 'nilai penuh' : 'benar'} dari ${items.length}`
                : `${items.filter((cell) => cell.state !== 'blank').length}/${items.length}`}
            </span>
          </div>
          <div className="flex flex-wrap gap-1.5">
            {items.map((cell) => (
              <GridCell
                key={cell.position}
                cell={cell}
                current={cell.position === current}
                focusable={cell.position === tabStop}
                outcome={outcome}
                delay={animate ? (cell.position / cells.length) * 600 : undefined}
                onSelect={onSelect}
              />
            ))}
          </div>
        </section>
      ))}
    </div>
  )
}
