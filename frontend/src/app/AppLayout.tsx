import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Bell, CalendarCheck, ChartColumn, ClipboardList, Ellipsis, History, House, LogOut, PencilLine, Settings, ShieldCheck, Trophy, UserRound } from 'lucide-react'
import { useState } from 'react'
import { Link, NavLink, Outlet, useLocation } from 'react-router'
import { Logo } from '@/components/brand'
import { Button } from '@/components/ui/button'
import { Notice } from '@/components/ui/display'
import { Sheet } from '@/components/ui/dialog'
import { useActiveExam } from '@/features/exam/use-active-exam'
import { Menu, MenuContent, MenuItem, MenuSeparator, MenuTrigger } from '@/components/ui/menu'
import { api } from '@/lib/api'
import { isStaff, useLogout, useUser } from '@/lib/auth'
import { formatDateTime } from '@/lib/format'
import type { Notification } from '@/lib/types'
import { cn } from '@/lib/utils'

const MAIN = [
  { to: '/dasbor', label: 'Dasbor', icon: House },
  { to: '/ujian', label: 'Ujian', icon: ClipboardList },
  { to: '/latihan', label: 'Latihan', icon: PencilLine },
  { to: '/analitik', label: 'Analitik', icon: ChartColumn },
]
const MORE = [
  { to: '/rencana-belajar', label: 'Rencana belajar', icon: CalendarCheck },
  { to: '/riwayat', label: 'Riwayat', icon: History },
  { to: '/peringkat', label: 'Peringkat', icon: Trophy },
]
const ACCOUNT = [
  { to: '/profil', label: 'Profil', icon: UserRound },
  { to: '/pengaturan', label: 'Pengaturan', icon: Settings },
]

function Notifications() {
  const client = useQueryClient()
  const { data = [] } = useQuery({ queryKey: ['notifications'], queryFn: () => api.get<Notification[]>('/notifications'), refetchInterval: 5 * 60_000 })
  const unread = data.filter((item) => !item.read_at).length

  function markRead(open: boolean) {
    if (open || !unread) return
    void api.post('/notifications/read').then(() => client.invalidateQueries({ queryKey: ['notifications'] })).catch(() => {})
  }

  return (
    <Menu onOpenChange={markRead}>
      <MenuTrigger asChild>
        <Button variant="ghost" size="icon" aria-label={unread ? `Notifikasi, ${unread} belum dibaca` : 'Notifikasi'} className="relative">
          <Bell aria-hidden />
          {unread > 0 && <span aria-hidden className="absolute top-2 right-2 size-2.5 rounded-full border-2 border-surface bg-bad" />}
        </Button>
      </MenuTrigger>
      <MenuContent className="max-h-96 w-80 overflow-y-auto">
        {data.length === 0 && <MenuItem disabled className="p-3 text-ink-soft data-disabled:cursor-default data-disabled:opacity-100">Belum ada notifikasi.</MenuItem>}
        {data.map((item) => (
          <MenuItem key={item.id} asChild={!!item.url} className="grid gap-0.5 py-2.5" onSelect={item.url ? undefined : (event) => event.preventDefault()}>
            {item.url ? <Link to={item.url}><NotificationText item={item} /></Link> : <NotificationText item={item} />}
          </MenuItem>
        ))}
      </MenuContent>
    </Menu>
  )
}

const NotificationText = ({ item }: { item: Notification }) => (
  <>
    <span className="font-semibold">{item.title}</span>
    <span className="font-normal">{item.body}</span>
    <span className="font-normal text-ink-soft">{formatDateTime(item.created_at)}</span>
  </>
)

function UserMenu() {
  const user = useUser()
  const logout = useLogout()
  return (
    <Menu>
      <MenuTrigger asChild>
        <Button variant="ghost" size="icon" aria-label={`Menu akun ${user.name}`}>
          <span aria-hidden className="grid size-8 place-items-center rounded-full bg-brand-deep text-small font-bold text-white">{user.name[0]?.toUpperCase()}</span>
        </Button>
      </MenuTrigger>
      <MenuContent>
        <p className="px-3 py-2 text-small"><span className="block font-semibold">{user.name}</span><span className="break-all text-ink-soft">{user.email}</span></p>
        <MenuSeparator />
        {ACCOUNT.map(({ to, label, icon: Icon }) => <MenuItem key={to} asChild><Link to={to}><Icon aria-hidden />{label}</Link></MenuItem>)}
        {isStaff(user) && <MenuItem asChild><Link to="/admin"><ShieldCheck aria-hidden />Panel admin</Link></MenuItem>}
        <MenuSeparator />
        <MenuItem onSelect={() => void logout()}><LogOut aria-hidden />Keluar</MenuItem>
      </MenuContent>
    </Menu>
  )
}

/** Simulasi yang masih berjalan selalu terlihat, karena waktunya terus berkurang. */
function ActiveExamBanner() {
  const { data } = useActiveExam()
  if (!data) return null
  return (
    <Notice
      tone="warn"
      className="mb-6"
      title={data.status === 'paused' ? `${data.title} sedang dijeda` : `${data.title} masih berjalan`}
      action={<Button asChild size="sm"><Link to={`/sesi/${data.id}`}>Lanjutkan simulasi</Link></Button>}
    >
      {data.status === 'paused' ? 'Pembahasan dan latihan terkunci sampai simulasi selesai.' : 'Waktu tetap berjalan. Pembahasan dan latihan terkunci sampai selesai.'}
    </Notice>
  )
}

export function AppLayout() {
  const { pathname } = useLocation()
  const [more, setMore] = useState(false)
  const inMore = [...MORE, ...ACCOUNT].some(({ to }) => pathname.startsWith(to))
  const tab = 'flex min-h-14 flex-1 flex-col items-center justify-center gap-0.5 rounded-control text-[0.75rem] font-semibold'

  return (
    <div className="min-h-dvh pb-20 lg:pb-0">
      <a href="#konten" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-60 focus:rounded-control focus:bg-surface focus:p-3">Lewati ke isi</a>
      <header className="sticky top-0 z-30 border-b border-line bg-surface">
        <div className="mx-auto flex h-16 max-w-6xl items-center gap-2 px-4 md:px-6">
          <Logo to="/dasbor" className="mr-4" />
          <nav aria-label="Utama" className="hidden h-full items-stretch gap-1 lg:flex">
            {[...MAIN, ...MORE].map(({ to, label }) => (
              <NavLink key={to} to={to} className={({ isActive }) => cn('flex items-center border-b-2 border-transparent px-2.5 text-small font-semibold text-ink-soft hover:text-ink', isActive && 'border-brand text-ink')}>{label}</NavLink>
            ))}
          </nav>
          <div className="ml-auto flex items-center"><Notifications /><UserMenu /></div>
        </div>
      </header>

      <main id="konten" tabIndex={-1} className="mx-auto max-w-6xl px-4 py-6 outline-none md:px-6 md:py-8">
        <ActiveExamBanner />
        <Outlet />
      </main>

      <nav aria-label="Utama" className="fixed inset-x-0 bottom-0 z-30 flex border-t border-line bg-surface px-1 pb-[env(safe-area-inset-bottom)] lg:hidden">
        {MAIN.map(({ to, label, icon: Icon }) => (
          <NavLink key={to} to={to} className={({ isActive }) => cn(tab, isActive ? 'text-brand' : 'text-ink-soft')}><Icon className="size-5.5" strokeWidth={1.75} aria-hidden />{label}</NavLink>
        ))}
        <button type="button" onClick={() => setMore(true)} aria-haspopup="dialog" className={cn(tab, inMore ? 'text-brand' : 'text-ink-soft')}><Ellipsis className="size-5.5" strokeWidth={1.75} aria-hidden />Lainnya</button>
      </nav>
      <Sheet open={more} onOpenChange={setMore} title="Lainnya">
        <div className="grid gap-1 p-3 pt-0">
          {[...MORE, ...ACCOUNT].map(({ to, label, icon: Icon }) => (
            <Link key={to} to={to} onClick={() => setMore(false)} className="flex min-h-12 items-center gap-3 rounded-control px-3 font-semibold hover:bg-brand-wash"><Icon className="size-5" strokeWidth={1.75} aria-hidden />{label}</Link>
          ))}
        </div>
      </Sheet>
    </div>
  )
}
