import { Link } from 'react-router'
import { BRAND } from '@/lib/brand'
import { cn } from '@/lib/utils'

export function Logo({ to = '/', className }: { to?: string; className?: string }) {
  return (
    <Link to={to} className={cn('inline-flex items-center gap-2.5 rounded-control text-xl font-extrabold tracking-tight', className)}>
      <img src="/favicon.svg" alt="" className="size-8" />
      {BRAND}
    </Link>
  )
}
