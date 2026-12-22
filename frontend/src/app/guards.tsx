import { Navigate, Outlet, useLocation, useSearchParams } from 'react-router'
import { ErrorState } from '@/components/ui/display'
import { can, isStaff, useSession } from '@/lib/auth'
import type { Permission } from '@/lib/types'
import { NotFound } from './errors'

const Blank = () => <div role="status" className="min-h-dvh"><span className="sr-only">Memuat</span></div>

/** Hanya jalur di situs ini, agar tautan masuk tidak bisa mengalihkan ke situs lain. */
export const safePath = (value: string | null) => (value && /^\/(?![/\\])/.test(value) ? value : '/dasbor')

export function RequireAuth() {
  const { data: user, error, refetch } = useSession()
  const location = useLocation()

  if (user === undefined) {
    return error ? <div className="mx-auto max-w-lg p-6 pt-24"><ErrorState error={error} onRetry={() => void refetch()} /></div> : <Blank />
  }
  return user ? <Outlet /> : <Navigate to={`/masuk?lanjut=${encodeURIComponent(location.pathname + location.search)}`} replace />
}

export function RequireGuest() {
  const { data: user } = useSession()
  const [params] = useSearchParams()

  return user ? <Navigate to={safePath(params.get('lanjut'))} replace /> : <Outlet />
}

/** Menyembunyikan halaman saja; server tetap memeriksa izin pada setiap permintaan. */
export function RequirePermission({ permission }: { permission?: Permission }) {
  const { data: user } = useSession()
  return (permission ? can(user, permission) : isStaff(user)) ? <Outlet /> : <NotFound />
}
