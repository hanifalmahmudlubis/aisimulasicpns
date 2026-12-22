import { Check, X } from 'lucide-react'
import type { ReactNode } from 'react'
import { LETTERS } from '@/lib/format'
import type { Option, QuestionBody, ScoringMethod } from '@/lib/types'
import { cn } from '@/lib/utils'

/** Gambar soal tidak punya deskripsi di bank, jadi pembaca layar diberi tahu apa adanya. */
export function QuestionContent({ question, className }: { question: Pick<QuestionBody, 'content' | 'image_url' | 'position'>; className?: string }) {
  return (
    <div className={cn('font-reading', className)}>
      <p className="max-w-[72ch] whitespace-pre-line">{question.content}</p>
      {question.image_url && (
        <div className="mt-4 overflow-x-auto">
          <img src={question.image_url} alt={`Gambar untuk soal ${question.position}`} className="h-auto max-w-full min-w-[min(100%,20rem)] rounded-control border border-line bg-white" />
        </div>
      )}
    </div>
  )
}

function OptionBody({ option, letter }: { option: Option; letter: string }) {
  return (
    <span className="min-w-0 flex-1 font-reading">
      {option.content}
      {option.image_url && <img src={option.image_url} alt={`Gambar opsi ${letter}`} className="h-24 w-auto bg-white" />}
    </span>
  )
}

const Letter = ({ children, className }: { children: ReactNode; className?: string }) => (
  <span aria-hidden className={cn('grid size-8 shrink-0 place-items-center rounded-full border border-line-strong text-small font-bold', className)}>{children}</span>
)

export function OptionList({ question, value, onChange, disabled }: {
  question: Pick<QuestionBody, 'position' | 'options'>
  value: number | null
  onChange: (id: number) => void
  disabled?: boolean
}) {
  return (
    <fieldset disabled={disabled} className="grid min-w-0 grid-cols-1 gap-2.5">
      <legend className="sr-only">Pilihan jawaban soal {question.position}</legend>
      {question.options.map((option, index) => (
        <label
          key={option.id}
          className={cn(
            'relative flex min-h-13 cursor-pointer items-center gap-3 rounded-control border bg-surface px-3 py-2.5 transition-colors has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand',
            value === option.id ? 'border-brand bg-brand-wash' : 'border-line hover:border-line-strong',
          )}
        >
          <input type="radio" name={`soal-${question.position}`} checked={value === option.id} onChange={() => onChange(option.id)} className="absolute inset-0 size-full cursor-pointer opacity-0" />
          <Letter className={value === option.id ? 'border-brand bg-brand text-white' : undefined}>{LETTERS[index]}</Letter>
          <OptionBody option={option} letter={LETTERS[index]} />
        </label>
      ))}
    </fieldset>
  )
}

/** Opsi setelah kunci terbuka, di latihan dan pembahasan. */
export function OptionReview({ options, selected, method }: { options: (Option & { weight: number })[]; selected: number | null; method: ScoringMethod }) {
  const best = Math.max(...options.map((option) => option.weight))
  return (
    <ul className="grid grid-cols-1 gap-2.5">
      {options.map((option, index) => {
        const isBest = option.weight === best
        const mine = option.id === selected
        const wrong = mine && !isBest
        return (
          <li key={option.id} className={cn('flex items-center gap-x-3 gap-y-1 rounded-control border bg-surface px-3 py-2.5 max-sm:flex-wrap', isBest ? 'border-good bg-good-wash' : wrong ? (method === 'weighted' ? 'border-brand bg-brand-wash' : 'border-bad bg-bad-wash') : 'border-line')}>
            <Letter className={cn(isBest && 'border-good bg-good text-white', wrong && (method === 'weighted' ? 'border-brand bg-brand text-white' : 'border-bad bg-bad text-white'))}>
              {LETTERS[index]}
            </Letter>
            <OptionBody option={option} letter={LETTERS[index]} />
            <span className="flex shrink-0 gap-x-4 text-small font-semibold max-sm:basis-full max-sm:pl-11 max-sm:empty:hidden sm:flex-col sm:items-end">
              {method === 'weighted' && <span className="tabular-nums">Nilai {option.weight}</span>}
              {method === 'binary' && isBest && <span className="flex items-center gap-1 text-good"><Check aria-hidden className="size-4" strokeWidth={3} />Kunci</span>}
              {mine && <span className={cn('flex items-center gap-1', wrong && method === 'binary' ? 'text-bad' : 'text-ink-soft')}>{wrong && method === 'binary' && <X aria-hidden className="size-4" strokeWidth={3} />}Jawaban Anda</span>}
            </span>
          </li>
        )
      })}
    </ul>
  )
}
