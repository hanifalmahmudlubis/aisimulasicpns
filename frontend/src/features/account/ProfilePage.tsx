import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Button } from '@/components/ui/button'
import { PageHeader, Panel } from '@/components/ui/display'
import { Checkbox, Field, Input, Select } from '@/components/ui/field'
import { api } from '@/lib/api'
import { useUser } from '@/lib/auth'
import { useSubmit } from '@/lib/form'
import { formatDate } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import { ME } from '@/lib/query'
import type { PassingGrade, User } from '@/lib/types'

export function ProfilePage() {
  const user = useUser()
  const client = useQueryClient()
  const { data: grades = [] } = useQuery({ queryKey: ['passing-grades'], queryFn: () => api.get<PassingGrade[]>('/passing-grades'), staleTime: Infinity })
  const save = useSubmit((values: Partial<User> & { current_password?: string }) => api.patch<User>('/me', values), { success: 'Profil disimpan', onSuccess: (data) => client.setQueryData(ME, data) })
  const [email, setEmail] = useState(user.email)
  useTitle('Profil')

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    save.mutate({
      name: String(form.get('name')),
      email,
      ...(email !== user.email && { current_password: String(form.get('current_password')) }),
      default_passing_grade_id: form.get('grade') ? Number(form.get('grade')) : null,
      extended_time: form.get('extended_time') === 'on',
    })
  }

  return (
    <div className="grid gap-6">
      <PageHeader title="Profil" description={`Bergabung sejak ${formatDate(user.created_at)}`} />
      <Panel className="max-w-2xl">
        <form onSubmit={submit} className="grid gap-5">
          <Field label="Nama" error={save.errors.name}><Input name="name" defaultValue={user.name} autoComplete="name" maxLength={100} required /></Field>
          <Field label="Email" error={save.errors.email}><Input name="email" type="email" value={email} onChange={(event) => setEmail(event.target.value)} autoComplete="email" required /></Field>
          {email !== user.email && <Field label="Kata sandi saat ini" hint="Diperlukan untuk mengganti email." error={save.errors.current_password}><Input name="current_password" type="password" autoComplete="current-password" required /></Field>}
          <Field label="Jalur formasi" hint="Menentukan ambang batas bawaan saat memulai simulasi." error={save.errors.default_passing_grade_id}>
            <Select key={grades.length} name="grade" defaultValue={user.default_passing_grade_id ?? ''}><option value="">Ikuti bawaan sistem</option>{grades.map((grade) => <option key={grade.id} value={grade.id}>{grade.name}</option>)}</Select>
          </Field>
          <Checkbox name="extended_time" defaultChecked={user.extended_time} label={<><span className="font-semibold">Akomodasi waktu</span><span className="block text-small text-ink-soft">Tambahan waktu bagi peserta disabilitas sensorik netra, sesuai ketentuan SKD.</span></>} />
          <Button type="submit" loading={save.isPending} className="justify-self-start">Simpan profil</Button>
        </form>
      </Panel>
    </div>
  )
}
