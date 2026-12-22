import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Button } from '@/components/ui/button'
import { Badge, PageHeader, Panel, QueryView } from '@/components/ui/display'
import { Field, Input, Select } from '@/components/ui/field'
import { api } from '@/lib/api'
import { useSubmit } from '@/lib/form'
import { formatDate, formatDay, toDateInput } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { StudyPlan } from '@/lib/types'
import { cn } from '@/lib/utils'
import { PlanItemRow } from './PlanItemRow'

const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']
const MINUTES = [15, 30, 45, 60, 90, 120, 150, 180, 240, 300]

export function StudyPlanPage() {
  const query = useQuery({ queryKey: ['study-plan'], queryFn: () => api.get<StudyPlan | null>('/study-plan') })
  const [editing, setEditing] = useState(false)
  useTitle('Rencana belajar')

  return (
    <div className="grid gap-6">
      <PageHeader title="Rencana belajar" description="Jadwal empat minggu ke depan, disusun dari submateri terlemah Anda." actions={query.data && !editing && <Button variant="secondary" onClick={() => setEditing(true)}>Susun ulang</Button>} />
      <QueryView query={query}>{(plan) => (plan && !editing ? <PlanView plan={plan} /> : <PlanForm plan={plan} onDone={() => setEditing(false)} />)}</QueryView>
    </div>
  )
}

function PlanForm({ plan, onDone }: { plan: StudyPlan | null; onDone: () => void }) {
  const client = useQueryClient()
  const [days, setDays] = useState(plan?.study_days ?? [1, 2, 3, 4, 5, 6])
  const tomorrow = toDateInput(new Date(Date.now() + 86_400_000))
  const create = useSubmit((values: { exam_date: string; daily_minutes: number; study_days: number[] }) => api.post<StudyPlan>('/study-plan', values), {
    success: 'Rencana belajar siap',
    onSuccess: (data) => { client.setQueryData(['study-plan'], data); onDone() },
  })

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    create.mutate({ exam_date: String(form.get('exam_date')), daily_minutes: Number(form.get('daily_minutes')), study_days: days })
  }

  return (
    <Panel className="max-w-2xl">
      <form onSubmit={submit} className="grid gap-6">
        <div className="grid gap-5 sm:grid-cols-2">
          <Field label="Tanggal ujian" hint="Belum diumumkan? Isi perkiraan, nanti bisa diganti." error={create.errors.exam_date}><Input name="exam_date" type="date" min={tomorrow} defaultValue={plan && plan.exam_date >= tomorrow ? plan.exam_date : undefined} required /></Field>
          <Field label="Waktu belajar per hari" hint="Simulasi penuh dijadwalkan bila waktunya minimal 100 menit." error={create.errors.daily_minutes}><Select name="daily_minutes" defaultValue={plan?.daily_minutes ?? 60}>{MINUTES.map((value) => <option key={value} value={value}>{value} menit</option>)}</Select></Field>
        </div>
        <fieldset aria-describedby={create.errors.study_days ? 'hari-salah' : undefined}>
          <legend className="text-small font-semibold">Hari belajar</legend>
          <div className="mt-2 flex flex-wrap gap-2">
            {DAYS.map((label, index) => {
              const day = index + 1
              const on = days.includes(day)
              return (
                <label key={label} className={cn('flex min-h-11 cursor-pointer items-center rounded-control border px-4 font-semibold has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand', on ? 'border-brand bg-brand text-white' : 'border-line-strong bg-surface')}>
                  <input type="checkbox" className="sr-only" checked={on} onChange={() => setDays(on ? days.filter((value) => value !== day) : [...days, day].sort())} />{label}
                </label>
              )
            })}
          </div>
          {create.errors.study_days && <p id="hari-salah" role="alert" className="mt-2 text-small font-medium text-bad">{create.errors.study_days[0]}</p>}
        </fieldset>
        {plan && <p className="text-small text-ink-soft">Rencana lama diganti. Tanda selesai di rencana lama tidak ikut terbawa.</p>}
        <div className="flex flex-wrap gap-3">
          <Button type="submit" loading={create.isPending} disabled={days.length === 0}>{create.isPending ? 'Menyusun rencana' : 'Buat rencana'}</Button>
          {plan && <Button variant="ghost" onClick={onDone} disabled={create.isPending}>Batal</Button>}
        </div>
      </form>
    </Panel>
  )
}

function PlanView({ plan }: { plan: StudyPlan }) {
  const today = toDateInput(new Date())
  const [showPast, setShowPast] = useState(false)
  const groups = [...Map.groupBy(plan.items, (item) => item.date)]
  const past = groups.filter(([date]) => date < today)
  const done = plan.items.filter((item) => item.done_at).length

  return (
    <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
      <div className="grid gap-4">
        {past.length > 0 && <Button variant="ghost" size="sm" className="justify-self-start" onClick={() => setShowPast(!showPast)}>{showPast ? 'Sembunyikan' : 'Tampilkan'} {past.length} hari yang lewat</Button>}
        {(showPast ? groups : groups.filter(([date]) => date >= today)).map(([date, items]) => (
          <section key={date} className={cn('rounded-panel border bg-surface px-5 py-4', date === today ? 'border-2 border-brand' : 'border-line')}>
            <h2 className="flex items-center gap-3 font-bold">{formatDay(date)}{date === today && <Badge tone="brand">Hari ini</Badge>}</h2>
            <ul className="mt-1 divide-y divide-line">{items.map((item) => <PlanItemRow key={item.id} item={item} />)}</ul>
          </section>
        ))}
        {groups.every(([date]) => date < today) && <p className="text-ink-soft">Semua jadwal sudah lewat. Susun ulang agar mengikuti kemampuan terbaru Anda.</p>}
      </div>
      <Panel className="grid gap-4 max-lg:order-first lg:sticky lg:top-22">
        <h2 className="text-heading font-bold">Ujian {formatDate(`${plan.exam_date}T00:00:00`)}</h2>
        <p>{plan.summary}</p>
        <div>
          <div role="progressbar" aria-label="Sesi selesai" aria-valuenow={done} aria-valuemin={0} aria-valuemax={plan.items.length} className="h-2 rounded-full bg-line"><div className="h-full rounded-full bg-brand" style={{ width: `${(done / plan.items.length) * 100}%` }} /></div>
          <p className="mt-2 text-small text-ink-soft">{done} dari {plan.items.length} sesi selesai</p>
        </div>
        <p className="border-t border-line pt-4 text-small text-ink-soft">{plan.source === 'ai' ? 'Tanggal dan durasi dihitung sistem. Ringkasan dan fokus belajar ditulis AI.' : 'Disusun otomatis dari data penguasaan Anda.'}</p>
      </Panel>
    </div>
  )
}
