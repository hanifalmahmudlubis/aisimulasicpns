import { Link } from 'react-router'
import { Button } from '@/components/ui/button'
import { Notice } from '@/components/ui/display'
import { Field, Input } from '@/components/ui/field'
import { api } from '@/lib/api'
import { formValues, useSubmit } from '@/lib/form'
import { useTitle } from '@/lib/hooks'

export function ForgotPasswordPage() {
  useTitle('Lupa kata sandi')
  const forgot = useSubmit((values: Record<string, string>) => api.post('/auth/forgot-password', values))

  return (
    <>
      <h1 className="text-title font-bold">Lupa kata sandi</h1>
      {forgot.isSuccess ? (
        <Notice tone="good" className="mt-5" title="Periksa email Anda">Bila {forgot.variables.email} terdaftar, tautan untuk membuat kata sandi baru sudah dikirim. Periksa juga folder spam.</Notice>
      ) : (
        <>
          <p className="mt-1.5 text-ink-soft">Kami kirim tautan untuk membuat kata sandi baru.</p>
          <form onSubmit={(event) => forgot.mutate(formValues(event))} className="mt-6 grid gap-5">
            <Field label="Email" error={forgot.errors.email}><Input name="email" type="email" autoComplete="email" required /></Field>
            <Button type="submit" loading={forgot.isPending}>Kirim tautan</Button>
          </form>
        </>
      )}
      <p className="mt-6"><Link to="/masuk" className="font-semibold text-brand hover:underline">Kembali ke halaman masuk</Link></p>
    </>
  )
}
