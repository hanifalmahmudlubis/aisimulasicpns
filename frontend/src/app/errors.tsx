import type { ReactNode } from 'react'
import { Link, useRouteError } from 'react-router'
import { Logo } from '@/components/brand'
import { Button } from '@/components/ui/button'
import { useTitle } from '@/lib/hooks'

function Message({ title, children, action }: { title: string; children: string; action: ReactNode }) {
  useTitle(title)
  return (
    <main id="konten" tabIndex={-1} className="mx-auto grid min-h-dvh max-w-lg content-center justify-items-start gap-4 p-6 outline-none">
      <Logo />
      <h1 className="mt-6 text-title font-bold">{title}</h1>
      <p className="text-ink-soft">{children}</p>
      {action}
    </main>
  )
}

export function NotFound() {
  return <Message title="Halaman tidak ditemukan" action={<Button asChild><Link to="/dasbor">Ke dasbor</Link></Button>}>Alamatnya salah, atau halaman ini tidak tersedia untuk akun Anda.</Message>
}

export function RouteError() {
  const error = useRouteError()
  console.error(error)
  // Berkas halaman lama hilang setelah versi baru dirilis; memuat ulang mengambil versi terbaru.
  return <Message title="Halaman gagal ditampilkan" action={<Button onClick={() => window.location.reload()}>Muat ulang</Button>}>Jawaban ujian yang sudah tersimpan tidak hilang. Muat ulang halaman untuk melanjutkan.</Message>
}
