import { keepPreviousData, useQuery, useQueryClient } from '@tanstack/react-query'
import { Archive, CircleCheck, CircleDashed, CircleX, Clock } from 'lucide-react'
import { useState, type ComponentProps, type FormEvent, type ReactNode } from 'react'
import { useSearchParams } from 'react-router'
import { Button } from '@/components/ui/button'
import { ConfirmDialog } from '@/components/ui/dialog'
import { Badge, Pagination, QueryView, Table } from '@/components/ui/display'
import { Field, Input, Select } from '@/components/ui/field'
import { api, type Page } from '@/lib/api'
import { formValues, toastError } from '@/lib/form'
import type { Category } from '@/lib/types'
import type { JobStatus, Origin, QuestionStatus } from './types'

/** Semua kunci query admin diawali "admin", jadi satu invalidasi menyegarkan daftar dan hitungan. */
export function useRefresh() {
  const client = useQueryClient()
  return () => client.invalidateQueries({ queryKey: ['admin'] })
}

/** Untuk tindakan dalam dialog konfirmasi: tampilkan alasannya dan biarkan dialog terbuka. */
export function rethrow(error: unknown): never {
  toastError(error)
  throw error
}

export function useAll<T>(path: string, enabled = true) {
  return useQuery({ queryKey: ['admin', path], queryFn: () => api.get<T>(path), enabled })
}

export function useList<T>(path: string, params: Record<string, string | number | undefined> = {}, refetchInterval?: (data?: Page<T>) => number | false) {
  return useQuery<Page<T>>({
    queryKey: ['admin', path, params],
    queryFn: () => api.page<T>(path, params),
    placeholderData: keepPreviousData,
    refetchInterval: refetchInterval && ((query) => refetchInterval(query.state.data)),
  })
}

/** Submateri per subtes beserta stok soal terbit. */
export const useTaxonomy = () => useAll<Category[]>('/taxonomy')

/** Saringan dan nomor halaman disimpan di URL agar bisa dibagikan dan bertahan saat kembali. */
export function useFilters() {
  const [params, setParams] = useSearchParams()
  const values: Record<string, string | undefined> = Object.fromEntries(params)
  function set(patch: Record<string, string | number | undefined>) {
    const next = Object.entries({ ...values, page: undefined, ...patch }).filter(([, value]) => value !== undefined && value !== '')
    setParams(next.map(([key, value]): [string, string] => [key, String(value)]), { replace: true })
  }
  return { values, set, active: Object.keys(values).some((key) => key !== 'page') }
}

/** Formulir saringan: diterapkan saat tombol ditekan atau Enter. */
export function Filters({ onApply, onReset, children }: { onApply: (values: Record<string, string>) => void; onReset?: () => void; children: ReactNode }) {
  const [round, setRound] = useState(0)
  return (
    <form key={round} onSubmit={(event: FormEvent<HTMLFormElement>) => onApply(formValues(event))} className="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-4">
      {children}
      <div className="flex gap-2">
        <Button type="submit" size="sm" variant="secondary" className="h-11">Terapkan saringan</Button>
        {onReset && <Button size="sm" variant="ghost" className="h-11" onClick={() => { onReset(); setRound(round + 1) }}>Hapus saringan</Button>}
      </div>
    </form>
  )
}

export function FilterSelect({ label, name, value, options, all = 'Semua' }: { label: string; name: string; value?: string; options: Record<string, string> | [string | number, string][]; all?: string }) {
  const entries = Array.isArray(options) ? options : Object.entries(options)
  // Kunci ikut jumlah opsi: pilihan dari URL tetap terpasang setelah opsinya selesai dimuat.
  return (
    <Field label={label}>
      <Select key={entries.length} name={name} defaultValue={value ?? ''}>
        <option value="">{all}</option>
        {entries.map(([key, text]) => <option key={key} value={key}>{text}</option>)}
      </Select>
    </Field>
  )
}

export const FilterInput = ({ label, ...props }: ComponentProps<typeof Input> & { label: string }) => <Field label={label}><Input {...props} /></Field>

export function SubcategoryOptions({ categories, imageless }: { categories: Category[]; imageless?: boolean }) {
  return categories.map((category) => (
    <optgroup key={category.id} label={`${category.code}: ${category.name}`}>
      {category.subcategories.filter((item) => !imageless || !item.requires_image).map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
    </optgroup>
  ))
}

/** Tabel dengan keadaan memuat, gagal, kosong, dan halaman. */
export function DataTable<T>({ query, caption, head, row, empty, onPage }: {
  query: { data: T[] | Page<T> | undefined; error: unknown; refetch: () => unknown }
  caption: string
  head: string[]
  row: (item: T) => ReactNode
  empty: ReactNode
  onPage?: (page: number) => void
}) {
  return (
    <QueryView query={query}>
      {(data) => {
        const items = Array.isArray(data) ? data : data.data
        const meta = Array.isArray(data) ? undefined : data.meta
        // Halaman terakhir bisa kosong setelah barisnya dihapus.
        if (!items.length && meta && meta.current_page > 1) return <Button variant="secondary" size="sm" onClick={() => onPage?.(1)}>Ke halaman pertama</Button>
        if (!items.length) return empty
        return (
          <div className="grid gap-3">
            <Table caption={caption}>
              <thead><tr>{head.map((title) => <th key={title} scope="col">{title}</th>)}</tr></thead>
              <tbody>{items.map(row)}</tbody>
            </Table>
            {meta && onPage && <Pagination meta={meta} onPage={onPage} />}
          </div>
        )
      }}
    </QueryView>
  )
}

export function ConfirmButton({ label, title = `${label}?`, description, action = label, onConfirm, variant = 'ghost', confirmVariant, disabled, ariaLabel }: {
  label: string
  title?: string
  description?: ReactNode
  action?: string
  onConfirm: () => Promise<unknown>
  variant?: ComponentProps<typeof Button>['variant']
  confirmVariant?: ComponentProps<typeof Button>['variant']
  disabled?: boolean
  ariaLabel?: string
}) {
  const [open, setOpen] = useState(false)
  return (
    <>
      <Button size="sm" variant={variant} disabled={disabled} aria-label={ariaLabel} onClick={() => setOpen(true)}>{label}</Button>
      <ConfirmDialog open={open} onOpenChange={setOpen} title={title} description={description} action={action} variant={confirmVariant} onConfirm={onConfirm} />
    </>
  )
}

export const STATUS: Record<QuestionStatus, string> = { draft: 'Draf', in_review: 'Menunggu tinjauan', published: 'Terbit', rejected: 'Ditolak', archived: 'Diarsipkan' }
export const ORIGIN: Record<Origin, string> = { manual: 'Manual', import: 'Impor', ai: 'Buatan AI' }
const JOB: Record<JobStatus, string> = { pending: 'Menunggu', processing: 'Diproses', done: 'Selesai', failed: 'Gagal' }
export const running = (items?: { status: JobStatus }[]) => !!items?.some((item) => item.status === 'pending' || item.status === 'processing')

const LOOK = {
  draft: ['neutral', CircleDashed], in_review: ['warn', Clock], published: ['good', CircleCheck], rejected: ['bad', CircleX], archived: ['neutral', Archive],
  pending: ['neutral', CircleDashed], processing: ['warn', Clock], done: ['good', CircleCheck], failed: ['bad', CircleX],
} as const

export function StatusBadge({ status }: { status: QuestionStatus | JobStatus }) {
  const [tone, Icon] = LOOK[status]
  return <Badge tone={tone}><Icon aria-hidden />{{ ...STATUS, ...JOB }[status]}</Badge>
}
