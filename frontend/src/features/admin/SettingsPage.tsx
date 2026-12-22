import { useState } from 'react'
import { Button } from '@/components/ui/button'
import { PageHeader, Panel, QueryView } from '@/components/ui/display'
import { Field, Input } from '@/components/ui/field'
import { api } from '@/lib/api'
import { useSubmit } from '@/lib/form'
import { useTitle } from '@/lib/hooks'
import { useAll, useRefresh } from './shared'
import type { Settings } from './types'

const NUMBERS = [
  ['ai_daily_messages', 'Pesan diskusi AI per peserta per hari', 500],
  ['ai_daily_generations', 'Pembuatan soal serupa per peserta per hari', 100],
  ['readiness_cap_below_threshold', 'Batas skor kesiapan bila di bawah ambang batas', 100],
] as const
const WEIGHTS: Record<string, string> = { accuracy: 'Akurasi', mastery: 'Penguasaan materi', trend: 'Tren nilai', consistency: 'Konsistensi', speed: 'Kecepatan' }

export function AdminSettingsPage() {
  useTitle('Pengaturan platform')
  const query = useAll<Settings>('/admin/settings')
  return (
    <div className="grid max-w-2xl grid-cols-1 gap-5">
      <PageHeader title="Pengaturan" />
      <QueryView query={query}>{(data) => <Form initial={data} />}</QueryView>
    </div>
  )
}

function Form({ initial }: { initial: Settings }) {
  const refresh = useRefresh()
  const [form, setForm] = useState(initial)
  const total = Object.values(form.readiness_weights).reduce((sum, value) => sum + Number(value), 0)
  const save = useSubmit(() => api.put('/admin/settings', form), { success: 'Pengaturan disimpan.', onSuccess: refresh })

  return (
    <form onSubmit={(event) => { event.preventDefault(); save.mutate() }}>
      <Panel className="grid gap-5">
        {NUMBERS.map(([key, label, max]) => (
          <Field key={key} label={label} error={save.errors[key]}>
            <Input type="number" min={0} max={max} required value={Number.isNaN(form[key]) ? '' : form[key]} onChange={(event) => setForm({ ...form, [key]: event.target.valueAsNumber })} />
          </Field>
        ))}
        <fieldset className="grid gap-3 border-t border-line pt-4 sm:grid-cols-2">
          <legend className="font-bold">Bobot skor kesiapan</legend>
          {Object.entries(form.readiness_weights).map(([key, value]) => (
            <Field key={key} label={WEIGHTS[key] ?? key} error={save.errors[`readiness_weights.${key}`]}>
              <Input type="number" min={0} max={100} required value={Number.isNaN(value) ? '' : value} onChange={(event) => setForm({ ...form, readiness_weights: { ...form.readiness_weights, [key]: event.target.valueAsNumber } })} />
            </Field>
          ))}
        </fieldset>
        <p aria-live="polite" className={total === 100 ? 'text-small font-semibold text-good' : 'text-small font-semibold text-bad'}>
          {total === 100 ? 'Jumlah bobot 100.' : `Jumlah bobot ${total || 0}, harus tepat 100.`}
        </p>
        {save.errors.readiness_weights && <p role="alert" className="text-small font-medium text-bad">{save.errors.readiness_weights[0]}</p>}
        <Button type="submit" size="sm" className="justify-self-start" loading={save.isPending} disabled={total !== 100}>Simpan pengaturan</Button>
      </Panel>
    </form>
  )
}
