import { useQueryClient } from '@tanstack/react-query'
import { useRef } from 'react'
import { Button } from '@/components/ui/button'
import { PageHeader, Panel, Switch } from '@/components/ui/display'
import { Field, PasswordInput, Select } from '@/components/ui/field'
import { api } from '@/lib/api'
import { useUser } from '@/lib/auth'
import { formValues, useSubmit } from '@/lib/form'
import { FONT_SIZES } from '@/lib/format'
import { useLocalSetting, useTitle } from '@/lib/hooks'
import { ME } from '@/lib/query'
import type { User } from '@/lib/types'

export function SettingsPage() {
  const user = useUser()
  const client = useQueryClient()
  const form = useRef<HTMLFormElement>(null)
  const [fontSize, setFontSize] = useLocalSetting('kisi:ukuran-soal', 18)
  const visibility = useSubmit((show: boolean) => api.patch<User>('/me', { show_on_leaderboard: show }), { success: 'Pengaturan disimpan', onSuccess: (data) => client.setQueryData(ME, data) })
  const password = useSubmit((values: Record<string, string>) => api.put('/me/password', { ...values, password_confirmation: values.password }), { success: 'Kata sandi diganti', onSuccess: () => form.current?.reset() })
  useTitle('Pengaturan')

  return (
    <div className="grid max-w-2xl gap-6">
      <PageHeader title="Pengaturan" />
      <Panel>
        <h2 className="text-heading font-bold">Tampilan soal</h2>
        <div className="mt-4 grid gap-4">
          <Field label="Ukuran teks soal" hint="Berlaku di perangkat ini." className="max-w-48"><Select value={fontSize} onChange={(event) => setFontSize(Number(event.target.value))}>{FONT_SIZES.map((size) => <option key={size} value={size}>{size} piksel</option>)}</Select></Field>
          <p className="rounded-control border border-line p-4 font-reading leading-[1.65]" style={{ fontSize }}>Bilangan berikutnya dari deret 3, 5, 9, 17, 33 adalah ...</p>
        </div>
      </Panel>
      <Panel className="flex items-center justify-between gap-6">
        <div><h2 id="peringkat" className="font-bold">Tampilkan nama saya di peringkat</h2><p className="text-small text-ink-soft">Bila dimatikan, Anda tampil sebagai "Peserta anonim".</p></div>
        <Switch aria-labelledby="peringkat" checked={user.show_on_leaderboard} disabled={visibility.isPending} onCheckedChange={(show) => visibility.mutate(show)} />
      </Panel>
      <Panel>
        <h2 className="text-heading font-bold">Ganti kata sandi</h2>
        <form ref={form} onSubmit={(event) => password.mutate(formValues(event))} className="mt-4 grid gap-5">
          <Field label="Kata sandi sekarang" error={password.errors.current_password}><PasswordInput name="current_password" autoComplete="current-password" required /></Field>
          <Field label="Kata sandi baru" hint="Minimal 8 karakter, berisi huruf dan angka." error={password.errors.password}><PasswordInput name="password" autoComplete="new-password" minLength={8} required /></Field>
          <Button type="submit" loading={password.isPending} className="justify-self-start">Ganti kata sandi</Button>
        </form>
      </Panel>
    </div>
  )
}
