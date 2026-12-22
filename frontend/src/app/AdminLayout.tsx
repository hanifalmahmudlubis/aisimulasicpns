import { ArrowLeftRight, Menu as MenuIcon } from 'lucide-react'
import { useState } from 'react'
import { Link, NavLink, Outlet } from 'react-router'
import { Logo } from '@/components/brand'
import { Button } from '@/components/ui/button'
import { Sheet } from '@/components/ui/dialog'
import { can, useUser } from '@/lib/auth'
import type { Permission } from '@/lib/types'
import { cn } from '@/lib/utils'
import { ADMIN_PAGES } from './admin-routes'

const GROUPS = ['Ringkasan', 'Bank soal', 'Ujian', 'Peserta', 'Sistem']

function Nav({ onNavigate }: { onNavigate?: () => void }) {
  const user = useUser()
  const allowed = (permission?: Permission) => !permission || can(user, permission)
  return (
    <>
      <nav aria-label="Admin" className="grid gap-4 px-3">
        {GROUPS.map((group) => {
          const items = ADMIN_PAGES.filter((item) => item.group === group && allowed(item.permission))
          if (!items.length) return null
          return (
            <div key={group} role="group" aria-label={group}>
              <p className="px-3 pb-1 text-small text-white/65">{group}</p>
              {items.map((item) => (
                <NavLink
                  key={item.path}
                  to={item.path ? `/admin/${item.path}` : '/admin'}
                  end={!item.path}
                  onClick={onNavigate}
                  className={({ isActive }) => cn('flex min-h-9 items-center rounded-control border-l-4 border-transparent px-3 text-small font-semibold text-white/85 hover:bg-white/10', isActive && 'border-white bg-white/15 text-white')}
                >
                  {item.label}
                </NavLink>
              ))}
            </div>
          )
        })}
      </nav>
      <Link to="/dasbor" className="m-3 mt-4 flex min-h-11 items-center gap-2 rounded-control px-3 text-small font-semibold text-white/85 hover:bg-white/10">
        <ArrowLeftRight className="size-4.5" strokeWidth={1.75} aria-hidden />Ke tampilan peserta
      </Link>
    </>
  )
}

export function AdminLayout() {
  const [open, setOpen] = useState(false)
  return (
    <div className="min-h-dvh lg:grid lg:grid-cols-[15rem_minmax(0,1fr)]">
      <a href="#konten" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-60 focus:rounded-control focus:bg-surface focus:p-3">Lewati ke isi</a>
      <aside className="on-dark hidden bg-brand-deep text-white lg:block">
        <div className="sticky top-0 max-h-dvh overflow-y-auto">
          <Logo to="/admin" className="m-4" />
          <Nav />
        </div>
      </aside>
      <header className="on-dark sticky top-0 z-30 flex h-14 items-center justify-between bg-brand-deep px-4 text-white lg:hidden">
        <Logo to="/admin" />
        <Button variant="ghost" size="icon" className="text-white hover:bg-white/10" aria-label="Buka menu admin" aria-haspopup="dialog" onClick={() => setOpen(true)}><MenuIcon aria-hidden /></Button>
      </header>
      <Sheet open={open} onOpenChange={setOpen} title="Menu admin" side="left" className="on-dark bg-brand-deep text-white [&_button]:hover:bg-white/10">
        <Nav onNavigate={() => setOpen(false)} />
      </Sheet>
      <main id="konten" tabIndex={-1} className="min-w-0 p-4 outline-none md:p-6">
        <Outlet />
      </main>
    </div>
  )
}
