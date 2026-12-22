import { useQueryClient } from '@tanstack/react-query'
import { Link, useLocation } from 'react-router'
import { Button } from '@/components/ui/button'
import { Notice } from '@/components/ui/display'
import { Checkbox, Field, Input, PasswordInput } from '@/components/ui/field'
import { api } from '@/lib/api'
import { formValues, useSubmit } from '@/lib/form'
import { useTitle } from '@/lib/hooks'
import { ME } from '@/lib/query'
import type { User } from '@/lib/types'

export function LoginPage() {
  const client = useQueryClient()
  useTitle('Masuk')
  const { search, state } = useLocation()
  // Penjaga rute mengarahkan ke tujuan semula begitu data pengguna terisi.
  const login = useSubmit((values: Record<string, string>) => api.post<User>('/auth/login', { ...values, remember: values.remember === 'on' }), { onSuccess: (user) => client.setQueryData(ME, user) })

  return (
    <>
      <h1 className="text-title font-bold">Masuk</h1>
      <p className="mt-1.5 text-ink-soft">Lanjutkan latihan Anda.</p>
      {state?.reset && <Notice tone="good" className="mt-5">Kata sandi sudah diganti. Masuk dengan kata sandi baru.</Notice>}
      <form onSubmit={(event) => login.mutate(formValues(event))} className="mt-6 grid gap-5">
        <Field label="Email" error={login.errors.email}><Input name="email" type="email" autoComplete="email" required /></Field>
        <Field label="Kata sandi" error={login.errors.password}><PasswordInput name="password" autoComplete="current-password" required /></Field>
        <div className="flex flex-wrap items-center justify-between gap-x-4">
          <Checkbox name="remember" label="Ingat saya" />
          <Link to="/lupa-sandi" className="font-semibold text-brand hover:underline">Lupa kata sandi?</Link>
        </div>
        <Button type="submit" loading={login.isPending}>Masuk</Button>
      </form>
      <p className="mt-6">Belum punya akun? <Link to={`/daftar${search}`} className="font-semibold text-brand hover:underline">Daftar</Link></p>
    </>
  )
}
