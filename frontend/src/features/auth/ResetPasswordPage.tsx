import { Link, useNavigate, useSearchParams } from 'react-router'
import { Button } from '@/components/ui/button'
import { Notice } from '@/components/ui/display'
import { Field, PasswordInput } from '@/components/ui/field'
import { api } from '@/lib/api'
import { formValues, useSubmit } from '@/lib/form'
import { useTitle } from '@/lib/hooks'

export function ResetPasswordPage() {
  useTitle('Buat kata sandi baru')
  const [params] = useSearchParams()
  const navigate = useNavigate()
  const token = params.get('token')
  const email = params.get('email')
  const reset = useSubmit(
    (values: Record<string, string>) => api.post('/auth/reset-password', { token, email, password: values.password, password_confirmation: values.password }),
    { onSuccess: () => navigate('/masuk', { state: { reset: true } }) },
  )

  return (
    <>
      <h1 className="text-title font-bold">Buat kata sandi baru</h1>
      {token && email ? (
        <form onSubmit={(event) => reset.mutate(formValues(event))} className="mt-6 grid gap-5">
          {reset.errors.email && <Notice tone="bad">{reset.errors.email[0]}</Notice>}
          <Field label="Kata sandi baru" hint={`Untuk akun ${email}. Minimal 8 karakter, berisi huruf dan angka.`} error={reset.errors.password}><PasswordInput name="password" autoComplete="new-password" minLength={8} required /></Field>
          <Button type="submit" loading={reset.isPending}>Simpan kata sandi</Button>
        </form>
      ) : (
        <Notice tone="bad" className="mt-5" title="Tautan tidak lengkap">Buka tautan langsung dari email, atau <Link to="/lupa-sandi" className="font-semibold text-brand underline">minta tautan baru</Link>.</Notice>
      )}
    </>
  )
}
