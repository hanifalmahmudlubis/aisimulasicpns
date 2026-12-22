import type { CategoryCode } from '@/lib/types'
import { cn } from '@/lib/utils'

/** Warna subtes selalu didampingi kodenya, jadi tidak pernah menjadi satu-satunya penanda. */
const COLOR: Record<string, string> = { TWK: 'var(--color-twk)', TIU: 'var(--color-tiu)', TKP: 'var(--color-tkp)' }

export const subtestColor = (code: CategoryCode | null | undefined) => COLOR[code ?? ''] ?? 'var(--color-ink-soft)'

export function SubtestTag({ code, name, className }: { code: CategoryCode; name?: string; className?: string }) {
  return (
    <span className={cn('inline-flex items-center gap-2 text-small font-semibold', className)}>
      <span aria-hidden className="size-2.5 rounded-[3px]" style={{ background: subtestColor(code) }} />
      {code}
      {name && <span className="font-medium text-ink-soft">{name}</span>}
    </span>
  )
}
