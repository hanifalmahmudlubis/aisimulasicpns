import { cva, type VariantProps } from 'class-variance-authority'
import { ChevronLeft, ChevronRight, CircleAlert, CircleCheck, Info, TriangleAlert } from 'lucide-react'
import { Switch as SwitchBase, Tabs as TabsBase } from 'radix-ui'
import type { ComponentProps, ReactNode } from 'react'
import { ApiError, type Page } from '@/lib/api'
import { formatNumber } from '@/lib/format'
import { cn } from '@/lib/utils'
import { Button } from './button'

const badge = cva('inline-flex items-center gap-1 rounded-cell px-2 py-0.5 text-[0.8125rem] leading-5 font-semibold whitespace-nowrap [&_svg]:size-3.5', {
  variants: {
    tone: {
      neutral: 'bg-canvas text-ink-soft ring-1 ring-line ring-inset',
      brand: 'bg-brand-wash text-brand',
      good: 'bg-good-wash text-good',
      bad: 'bg-bad-wash text-bad',
      warn: 'bg-doubt-wash text-[#7a5200]',
    },
  },
  defaultVariants: { tone: 'neutral' },
})

export function Badge({ tone, className, ...props }: ComponentProps<'span'> & VariantProps<typeof badge>) {
  return <span className={cn(badge({ tone }), className)} {...props} />
}

export function Panel({ className, ...props }: ComponentProps<'section'>) {
  return <section className={cn('rounded-panel border border-line bg-surface p-5 md:p-6', className)} {...props} />
}

export function PageHeader({ title, description, actions, className }: { title: string; description?: ReactNode; actions?: ReactNode; className?: string }) {
  return (
    <header className={cn('flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between', className)}>
      <div className="max-w-2xl">
        <h1 className="text-title font-bold tracking-tight">{title}</h1>
        {description && <p className="mt-1.5 text-ink-soft">{description}</p>}
      </div>
      {actions && <div className="flex flex-wrap gap-3">{actions}</div>}
    </header>
  )
}

const NOTICE = {
  info: { icon: Info, className: 'border-brand/25 bg-brand-wash' },
  good: { icon: CircleCheck, className: 'border-good/25 bg-good-wash' },
  warn: { icon: TriangleAlert, className: 'border-doubt bg-doubt-wash' },
  bad: { icon: CircleAlert, className: 'border-bad/25 bg-bad-wash' },
}

export function Notice({ tone = 'info', title, children, action, className }: { tone?: keyof typeof NOTICE; title?: string; children?: ReactNode; action?: ReactNode; className?: string }) {
  const { icon: Icon, className: colors } = NOTICE[tone]
  return (
    <div className={cn('flex flex-wrap items-center gap-x-4 gap-y-3 rounded-panel border p-4', colors, className)}>
      <div className="flex min-w-60 flex-1 gap-3">
        <Icon className="mt-0.5 size-5 shrink-0" strokeWidth={1.75} aria-hidden />
        <div>
          {title && <p className="font-semibold">{title}</p>}
          {children && <div className={cn(title && 'text-small', 'text-ink')}>{children}</div>}
        </div>
      </div>
      {action}
    </div>
  )
}

export function Skeleton({ className }: { className?: string }) {
  return <div aria-hidden className={cn('animate-pulse rounded-control bg-line/70', className)} />
}

/** Penampung saat memuat, diumumkan sekali ke pembaca layar. */
export function Loading({ children, className }: { children?: ReactNode; className?: string }) {
  return (
    <div role="status" className={cn('grid gap-4', className)}>
      <span className="sr-only">Memuat</span>
      {children ?? <><Skeleton className="h-9 w-64" /><Skeleton className="h-40" /><Skeleton className="h-40" /></>}
    </div>
  )
}

export function EmptyState({ title, children, action, className }: { title: string; children?: ReactNode; action?: ReactNode; className?: string }) {
  return (
    <div className={cn('grid justify-items-start gap-3 rounded-panel border border-dashed border-line-strong/60 p-6 md:p-8', className)}>
      <p className="text-heading font-bold">{title}</p>
      {children && <p className="max-w-prose text-ink-soft">{children}</p>}
      {action}
    </div>
  )
}

export function ErrorState({ error, onRetry, className }: { error: unknown; onRetry?: () => void; className?: string }) {
  const missing = error instanceof ApiError && error.status === 404
  return (
    <div role="alert" className={cn('grid justify-items-start gap-3 rounded-panel border border-bad/25 bg-bad-wash p-6', className)}>
      <p className="text-heading font-bold">{missing ? 'Tidak ditemukan' : 'Gagal memuat'}</p>
      <p>{missing ? 'Data ini tidak ada atau sudah dihapus.' : error instanceof ApiError ? error.message : 'Terjadi kesalahan pada halaman ini.'}</p>
      {onRetry && !missing && <Button variant="secondary" size="sm" onClick={onRetry}>Coba lagi</Button>}
    </div>
  )
}

/** Tiga keadaan sebuah query dalam satu tempat: memuat, gagal, dan isi. */
export function QueryView<T>({ query, loading, children }: {
  query: { data: T | undefined; error: unknown; refetch: () => unknown }
  loading?: ReactNode
  children: (data: T) => ReactNode
}) {
  if (query.data !== undefined) return children(query.data)
  if (query.error) return <ErrorState error={query.error} onRetry={() => void query.refetch()} />
  return <Loading>{loading}</Loading>
}

export function Pagination({ meta, onPage }: { meta: Page<unknown>['meta']; onPage: (page: number) => void }) {
  if (meta.last_page <= 1) return null
  return (
    <nav aria-label="Halaman" className="flex items-center justify-between gap-4 text-small text-ink-soft">
      <span className="tabular-nums">Halaman {meta.current_page} dari {meta.last_page}, {formatNumber(meta.total)} data</span>
      <span className="flex gap-2">
        <Button variant="secondary" size="icon-sm" aria-label="Halaman sebelumnya" disabled={meta.current_page === 1} onClick={() => onPage(meta.current_page - 1)}><ChevronLeft aria-hidden /></Button>
        <Button variant="secondary" size="icon-sm" aria-label="Halaman berikutnya" disabled={meta.current_page === meta.last_page} onClick={() => onPage(meta.current_page + 1)}><ChevronRight aria-hidden /></Button>
      </span>
    </nav>
  )
}

export function Switch({ className, ...props }: ComponentProps<typeof SwitchBase.Root>) {
  return (
    <SwitchBase.Root className={cn('relative h-7 w-12 shrink-0 rounded-full bg-line-strong transition-colors data-[state=checked]:bg-brand disabled:opacity-50', className)} {...props}>
      <SwitchBase.Thumb className="block size-5 translate-x-1 rounded-full bg-white transition-transform data-[state=checked]:translate-x-6" />
    </SwitchBase.Root>
  )
}

export const Tabs = TabsBase.Root
export const TabsContent = TabsBase.Content

export function TabsList({ className, ...props }: ComponentProps<typeof TabsBase.List>) {
  return <TabsBase.List className={cn('flex gap-6 overflow-x-auto border-b border-line', className)} {...props} />
}

export function TabsTrigger({ className, ...props }: ComponentProps<typeof TabsBase.Trigger>) {
  return (
    <TabsBase.Trigger
      className={cn('-mb-px min-h-11 border-b-2 border-transparent font-semibold whitespace-nowrap text-ink-soft hover:text-ink data-[state=active]:border-brand data-[state=active]:text-ink', className)}
      {...props}
    />
  )
}

/** Tabel yang bisa digeser mendatar di layar sempit. */
export function Table({ caption, className, children, ...props }: ComponentProps<'table'> & { caption: string }) {
  return (
    <div className="overflow-x-auto rounded-panel border border-line bg-surface" tabIndex={0} role="region" aria-label={caption}>
      <table className={cn('w-full text-left text-small [&_td]:border-t [&_td]:border-line [&_td]:px-4 [&_td]:py-3 [&_th]:px-4 [&_th]:py-3 [&_th]:font-semibold [&_th]:whitespace-nowrap [&_thead_th]:text-ink-soft', className)} {...props}>
        <caption className="sr-only">{caption}</caption>
        {children}
      </table>
    </div>
  )
}
