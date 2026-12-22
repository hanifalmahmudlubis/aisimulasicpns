import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { PageHeader, Panel, QueryView, Table } from '@/components/ui/display'
import { Field, Select } from '@/components/ui/field'
import { useActiveExam } from '@/features/exam/use-active-exam'
import { useStart } from '@/features/exam/use-start'
import { api } from '@/lib/api'
import { useUser } from '@/lib/auth'
import { durationFor } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { ExamPackage, PassingGrade } from '@/lib/types'
import { cn } from '@/lib/utils'

const MODES = [
  { value: 'tryout', name: 'Simulasi', points: ['Boleh dijeda, tetapi sesi yang dijeda tidak masuk peringkat', 'Lanjut setelah koneksi putus', 'Cocok untuk mengukur kemampuan'] },
  { value: 'pressure', name: 'Tekanan ujian', points: ['Layar penuh, tanpa jeda', 'Pindah tab dicatat di hasil', 'Cocok menjelang hari ujian'] },
] as const

export function PackagePage() {
  const slug = useParams().slug!
  const query = useQuery({ queryKey: ['packages', slug], queryFn: () => api.get<ExamPackage>(`/exam-packages/${slug}`) })
  return <QueryView query={query}>{(pack) => <PackageView pack={pack} />}</QueryView>
}

function PackageView({ pack }: { pack: ExamPackage }) {
  const user = useUser()
  const { data: active } = useActiveExam()
  const { data: grades = [] } = useQuery({ queryKey: ['passing-grades'], queryFn: () => api.get<PassingGrade[]>('/passing-grades'), staleTime: Infinity })
  const [mode, setMode] = useState<'tryout' | 'pressure'>('tryout')
  const [chosen, setChosen] = useState<number>()
  const start = useStart()
  useTitle(pack.name)

  const grade = grades.find((row) => row.id === (chosen ?? user.default_passing_grade_id)) ?? grades.find((row) => row.is_default)
  const minimum = (categoryId: number) => grade?.items.find((item) => item.category_id === categoryId)?.min_score
  const wrongIsZero = pack.sections.every((section) => section.wrong_score === 0)

  return (
    <div className="grid gap-6">
      <PageHeader title={pack.name} description={pack.description} />
      <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div className="grid gap-6">
          <Table caption={`Susunan ${pack.name}`}>
            <thead><tr><th scope="col">Subtes</th><th scope="col" className="text-right">Soal</th><th scope="col" className="text-right max-sm:hidden">Nilai maksimal</th><th scope="col" className="text-right">Ambang</th></tr></thead>
            <tbody className="tabular-nums">
              {pack.sections.map((section) => (
                <tr key={section.category_id}>
                  <td className="sm:min-w-52"><SubtestTag code={section.category_code} name={section.category_name} />
                    <p className="mt-1 text-ink-soft">{section.rules.map((rule) => `${rule.subcategory_name} (${rule.question_count})`).join(', ')}</p>
                  </td>
                  <td className="text-right align-top">{section.question_count}</td>
                  <td className="text-right align-top max-sm:hidden">{section.max_score}</td>
                  <td className="text-right align-top font-semibold">{minimum(section.category_id) ?? <span aria-label="tidak ada">-</span>}</td>
                </tr>
              ))}
              <tr className="font-bold"><td>Total</td><td className="text-right">{pack.question_count}</td><td className="text-right max-sm:hidden">{pack.max_score}</td><td className="text-right">{grade?.min_total ?? <span aria-label="tidak ada">-</span>}</td></tr>
            </tbody>
          </Table>
          <section>
            <h2 className="text-heading font-bold">Aturan penilaian</h2>
            <ul className="mt-2 list-disc space-y-1 pl-5 text-ink-soft">
              <li>TWK dan TIU: benar 5, {wrongIsZero ? 'salah atau kosong 0. Tidak ada nilai minus, jadi jawab semua soal' : 'salah mengurangi nilai'}.</li>
              <li>TKP: setiap opsi bernilai 1 sampai 5, kosong 0.</li>
              <li>Jawaban tersimpan otomatis dan dikumpulkan sendiri saat waktu habis.</li>
              <li>Pembahasan dan diskusi AI terbuka setelah tes dikumpulkan.</li>
            </ul>
          </section>
        </div>

        <Panel className="grid gap-5 max-lg:order-first lg:sticky lg:top-22">
          <p><span className="text-[2.5rem] leading-none font-extrabold tabular-nums">{durationFor(pack, user.extended_time)}</span> menit untuk {pack.question_count} soal
            {user.extended_time && pack.extended_duration_minutes && <span className="mt-1 block text-small text-ink-soft">Termasuk akomodasi waktu dari profil Anda.</span>}</p>
          {active ? (
            <><p className="text-ink-soft">Anda masih punya simulasi yang belum selesai. Selesaikan dulu sebelum memulai yang baru.</p><Button asChild><Link to={`/sesi/${active.id}`}>Lanjutkan {active.title}</Link></Button></>
          ) : (
            <>
              <fieldset className="grid gap-3">
                <legend className="mb-1.5 text-small font-semibold">Mode</legend>
                {MODES.map((item) => (
                  <label key={item.value} className={cn('flex cursor-pointer gap-3 rounded-control border p-3 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand', mode === item.value ? 'border-brand bg-brand-wash' : 'border-line hover:border-line-strong')}>
                    <input type="radio" name="mode" value={item.value} checked={mode === item.value} onChange={() => setMode(item.value)} className="mt-1 size-4 shrink-0 accent-brand" />
                    <span><span className="font-semibold">{item.name}</span><span className="mt-1 block text-small text-ink-soft">{item.points.join('. ')}.</span></span>
                  </label>
                ))}
              </fieldset>
              {grades.length > 0 && (
                <Field label="Jalur formasi" hint={grade?.description}>
                  <Select value={grade?.id} onChange={(event) => setChosen(Number(event.target.value))}>{grades.map((row) => <option key={row.id} value={row.id}>{row.name}</option>)}</Select>
                </Field>
              )}
              <Button loading={start.isPending} onClick={() => start.mutate({ kind: 'exam', mode, package: pack.slug, passing_grade_id: grade?.id })}>Mulai {mode === 'pressure' ? 'mode tekanan' : 'simulasi'}</Button>
              <p className="text-small text-ink-soft">Waktu berjalan begitu tombol ditekan.</p>
            </>
          )}
        </Panel>
      </div>
    </div>
  )
}
