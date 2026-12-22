import { useQueryClient } from '@tanstack/react-query'
import { Link, useLocation } from 'react-router'
import { Button } from '@/components/ui/button'
import { Field, Input, PasswordInput } from '@/components/ui/field'
import { api } from '@/lib/api'
import { formValues, useSubmit } from '@/lib/form'
import { useTitle } from '@/lib/hooks'
import { ME } from '@/lib/query'
import type { User } from '@/lib/types'

export function RegisterPage() {
  const client = useQueryClient()
  useTitle('Buat akun')
  const { search } = useLocation()
  // Satu kolom sandi dengan tombol lihat menggantikan konfirmasi yang diketik dua kali.
  const register = useSubmit((values: Record<string, string>) => api.post<User>('/auth/register', { ...values, password_confirmation: values.password }), { onSuccess: (user) => client.setQueryData(ME, user) })

  return (
    <>
      <h1 className="text-title font-bold">Buat akun</h1>
      <p className="mt-1.5 text-ink-soft">Setelah ini Anda bisa langsung mencoba simulasi pertama.</p>
      <form onSubmit={(event) => register.mutate(formValues(event))} className="mt-6 grid gap-5">
        <Field label="Nama" error={register.errors.name}><Input name="name" autoComplete="name" maxLength={100} required /></Field>
        <Field label="Email" error={register.errors.email}><Input name="email" type="email" autoComplete="email" required /></Field>
        <Field label="Kata sandi" hint="Minimal 8 karakter, berisi huruf dan angka." error={register.errors.password}><PasswordInput name="password" autoComplete="new-password" minLength={8} required /></Field>
        <Button type="submit" loading={register.isPending}>Buat akun</Button>
      </form>
      <p className="mt-6">Sudah punya akun? <Link to={`/masuk${search}`} className="font-semibold text-brand hover:underline">Masuk</Link></p>
    </>
  )
}
