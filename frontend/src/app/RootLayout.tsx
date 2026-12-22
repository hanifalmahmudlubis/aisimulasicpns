import { useEffect } from 'react'
import { Outlet, ScrollRestoration, useLocation, useNavigation } from 'react-router'

/** Penanda perpindahan halaman, gulir, dan fokus untuk pembaca layar. */
export function RootLayout() {
  const { state } = useNavigation()
  const { pathname } = useLocation()

  useEffect(() => {
    document.getElementById('konten')?.focus({ preventScroll: true })
  }, [pathname])

  return (
    <>
      {state === 'loading' && <div aria-hidden className="fixed inset-x-0 top-0 z-60 h-0.5 animate-pulse bg-brand" />}
      <Outlet />
      <ScrollRestoration />
    </>
  )
}
