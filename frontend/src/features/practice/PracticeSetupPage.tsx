import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { PageHeader, Panel, QueryView } from '@/components/ui/display'
import { Field, Select } from '@/components/ui/field'
import { useStart } from '@/features/exam/use-start'
import { api } from '@/lib/api'
import { DIFFICULTY, formatPercent, stockFor } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { Analytics, Category, Difficulty } from '@/lib/types'
import { cn } from '@/lib/utils'

const COUNTS = [5, 10, 15, 20, 30, 50]

export function PracticeSetupPage() {
  const query = useQuery({ queryKey: ['taxonomy'], queryFn: () => api.get<Category[]>('/taxonomy'), staleTime: 5 * 60_000 })
  useTitle('Latihan')
  return (
    <div className="grid gap-6">
      <PageHeader title="Latihan per materi" description="Tanpa batas waktu. Kunci dan pembahasan muncul setelah setiap jawaban." />
      <QueryView query={query}>{(categories) => <Setup categories={categories} />}</QueryView>
    </div>
  )
}

function Setup({ categories }: { categories: Category[] }) {
  const all = categories.flatMap((category) => category.subcategories)
  // `?materi=1,2` dari analitik dan rencana belajar hanya mengisi pilihan awal.
  const [params] = useSearchParams()
  const [selected, setSelected] = useState(() => new Set((params.get('materi') ?? '').split(',').map(Number).filter((id) => all.some((row) => row.id === id && row.question_count > 0))))
  const [count, setCount] = useState(10)
  const [difficulty, setDifficulty] = useState('')
  const [year, setYear] = useState('')
  const years = [...new Set(all.flatMap((row) => Object.keys(row.questions_by_year)))].sort().reverse()
  const { data: analytics } = useQuery({ queryKey: ['analytics'], queryFn: () => api.get<Analytics>('/analytics') })
  const start = useStart()

  const mastery = new Map(analytics?.mastery.map((row) => [row.subcategory_id, row]))
  const toggle = (ids: number[], on: boolean) => setSelected(new Set(on ? [...selected, ...ids] : [...selected].filter((id) => !ids.includes(id))))
  const available = all.filter((row) => selected.has(row.id)).reduce((sum, row) => sum + stockFor(row, year), 0)

  return (
    <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
      <div className="grid gap-6">
        {categories.map((category) => {
          const ids = category.subcategories.filter((row) => stockFor(row, year) > 0).map((row) => row.id)
          const full = ids.length > 0 && ids.every((id) => selected.has(id))
          return (
            <fieldset key={category.id} className="rounded-panel border border-line bg-surface p-5 md:p-6">
              <legend className="sr-only">{category.name}</legend>
              <div className="flex flex-wrap items-center justify-between gap-3">
                <SubtestTag code={category.code} name={category.name} className="text-body" />
                <Button variant="ghost" size="sm" className="max-sm:-ml-3" onClick={() => toggle(ids, !full)}>{full ? 'Batalkan semua' : 'Pilih semua'}<span className="sr-only"> {category.code}</span></Button>
              </div>
              <div className="mt-3 grid gap-2.5 sm:grid-cols-2">
                {category.subcategories.map((row) => {
                  const score = mastery.get(row.id)
                  const stock = stockFor(row, year)
                  return (
                    <label key={row.id} className={cn('flex cursor-pointer gap-3 rounded-control border p-3 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand has-disabled:cursor-not-allowed has-disabled:opacity-60', selected.has(row.id) ? 'border-brand bg-brand-wash' : 'border-line hover:border-line-strong')}>
                      <input type="checkbox" checked={selected.has(row.id)} disabled={stock === 0 && !selected.has(row.id)} onChange={(event) => toggle([row.id], event.target.checked)} className="mt-0.5 size-5 shrink-0 accent-brand" />
                      <span className="min-w-0">
                        <span className="font-semibold">{row.name}</span>
                        <span className="mt-0.5 block text-small text-ink-soft">
                          {stock === 0 ? 'Belum ada soal' : `${stock} soal${score?.mastery != null ? `, penguasaan ${formatPercent(score.mastery)}` : ''}`}
                          {!row.is_current && ', tidak diujikan lagi'}
                          {score?.is_weak && <strong className="text-bad"> (perlu diperkuat)</strong>}
                        </span>
                      </span>
                    </label>
                  )
                })}
              </div>
            </fieldset>
          )
        })}
      </div>

      <Panel className="grid gap-5 max-lg:sticky max-lg:bottom-20 max-lg:gap-3 max-lg:p-4 max-lg:shadow-float lg:sticky lg:top-22">
        <p className="font-semibold" role="status">{selected.size === 0 ? 'Pilih minimal satu submateri' : `${selected.size} submateri dipilih`}</p>
        {years.length > 1 && (
          <Field label="Pola tahun" className={cn(selected.size === 0 && 'max-lg:hidden')}>
            <Select value={year} onChange={(event) => setYear(event.target.value)}><option value="">Semua tahun</option>{years.map((value) => <option key={value}>{value}</option>)}</Select>
          </Field>
        )}
        <div className={cn('grid grid-cols-2 gap-3 lg:grid-cols-1 lg:gap-5', selected.size === 0 && 'max-lg:hidden')}>
          <Field label="Jumlah soal"><Select value={count} onChange={(event) => setCount(Number(event.target.value))}>{COUNTS.map((value) => <option key={value}>{value}</option>)}</Select></Field>
          <Field label="Kesulitan"><Select value={difficulty} onChange={(event) => setDifficulty(event.target.value)}><option value="">Campuran</option>{Object.entries(DIFFICULTY).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</Select></Field>
        </div>
        {selected.size > 0 && available < count && <p className="text-small text-ink-soft">Hanya {available} soal tersedia, jadi latihan akan lebih pendek.</p>}
        <Button disabled={available === 0} className={cn(selected.size === 0 && 'max-lg:hidden')} loading={start.isPending} onClick={() => start.mutate({ kind: 'practice', subcategory_ids: [...selected], count, difficulty: (difficulty || undefined) as Difficulty | undefined, pattern_year: Number(year) || undefined })}>Mulai latihan</Button>
      </Panel>
    </div>
  )
}
