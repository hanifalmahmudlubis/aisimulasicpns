import { CircleCheck, CircleDashed, TriangleAlert } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Button } from '@/components/ui/button'
import { Badge, EmptyState, Notice, PageHeader, Panel, QueryView } from '@/components/ui/display'
import { Checkbox, Field, Input, Select, Textarea } from '@/components/ui/field'
import { api } from '@/lib/api'
import { formatNumber, stockFor } from '@/lib/format'
import { useSubmit } from '@/lib/form'
import { useTitle } from '@/lib/hooks'
import { ConfirmButton, DataTable, rethrow, useAll, useFilters, useList, useRefresh, useTaxonomy } from './shared'
import type { AdminCategory, AdminPackage, AdminSubcategory, ExamType } from './types'

type Rule = { subcategory_id: string; question_count: string }
type Section = { category_id: string; correct_score: string; wrong_score: string; blank_score: string; rules: Rule[] }

const newRule = (): Rule => ({ subcategory_id: '', question_count: '1' })
const newSection = (): Section => ({ category_id: '', correct_score: '5', wrong_score: '0', blank_score: '0', rules: [newRule()] })
const num = (value: string) => (value === '' ? null : Number(value))

export function PackagesPage() {
  useTitle('Paket ujian')
  const { values, set } = useFilters()
  const query = useList<AdminPackage>('/admin/exam-packages', { page: values.page })
  const refresh = useRefresh()
  const edit = (id: number | string) => set({ page: values.page, ubah: id })
  const close = () => set({ page: values.page, ubah: '' })
  const add = <Button size="sm" onClick={() => edit('baru')}>Buat paket</Button>

  // Berpindah daftar/formulir menghapus tombol yang ditekan; jangan biarkan fokus jatuh ke body.
  useEffect(() => { if (document.activeElement === document.body) document.getElementById('konten')?.focus() }, [values.ubah])

  if (values.ubah) {
    return (
      <QueryView query={query}>
        {({ data }) => {
          const current = data.find((item) => String(item.id) === values.ubah)
          if (values.ubah !== 'baru' && !current) return <EmptyState title="Paket tidak ada di halaman ini." action={<Button size="sm" onClick={close}>Ke daftar paket</Button>} />
          return <Editor key={values.ubah} initial={current} onClose={close} />
        }}
      </QueryView>
    )
  }

  return (
    <div className="grid grid-cols-1 gap-5">
      <PageHeader title="Paket ujian" actions={add} />
      <DataTable
        query={query}
        caption="Daftar paket ujian"
        head={['Nama', 'Status', 'Durasi', 'Soal', 'Nilai maksimum', 'Tindakan']}
        onPage={(page) => set({ page })}
        empty={<EmptyState title="Belum ada paket." action={add} />}
        row={(item) => (
          <tr key={item.id}>
            <td className="min-w-48 font-semibold">{item.name}</td>
            <td>{item.is_published ? <Badge tone="good"><CircleCheck aria-hidden />Terbit</Badge> : <Badge><CircleDashed aria-hidden />Draf</Badge>}</td>
            <td className="whitespace-nowrap">{item.duration_minutes} menit</td>
            <td className="tabular-nums">{item.question_count}</td>
            <td className="tabular-nums">{formatNumber(item.max_score)}</td>
            <td>
              <div className="flex gap-1">
                <Button size="sm" variant="ghost" aria-label={`Ubah ${item.name}`} onClick={() => edit(item.id)}>Ubah</Button>
                <ConfirmButton label="Hapus" ariaLabel={`Hapus ${item.name}`} title={`Hapus ${item.name}?`} action="Hapus paket" description="Peserta tidak bisa memulai paket ini lagi. Hasil yang sudah ada tetap tersimpan." onConfirm={() => api.delete(`/admin/exam-packages/${item.id}`).then(refresh, rethrow)} />
              </div>
            </td>
          </tr>
        )}
      />
    </div>
  )
}

function Editor({ initial, onClose }: { initial?: AdminPackage; onClose: () => void }) {
  const refresh = useRefresh()
  const types = useAll<ExamType[]>('/admin/exam-types').data ?? []
  const categories = useAll<AdminCategory[]>('/admin/categories').data ?? []
  const subcategories = useAll<AdminSubcategory[]>('/admin/subcategories').data ?? []
  const taxonomy = useTaxonomy().data
  const [form, setForm] = useState(() => ({
    exam_type_id: String(initial?.exam_type_id ?? ''),
    name: initial?.name ?? '',
    pattern_year: String(initial?.pattern_year ?? ''),
    description: initial?.description ?? '',
    duration_minutes: String(initial?.duration_minutes ?? 100),
    extended_duration_minutes: String(initial?.extended_duration_minutes ?? ''),
    shuffle_questions: initial?.shuffle_questions ?? true,
    shuffle_options: initial?.shuffle_options ?? true,
    is_published: initial?.is_published ?? false,
  }))
  const [sections, setSections] = useState<Section[]>(() => initial?.sections.map((section) => ({
    category_id: String(section.category_id),
    correct_score: String(section.correct_score), wrong_score: String(section.wrong_score), blank_score: String(section.blank_score),
    rules: section.rules.map((rule) => ({ subcategory_id: String(rule.subcategory_id), question_count: String(rule.question_count) })),
  })) ?? [newSection()])
  const typeId = form.exam_type_id || String(types[0]?.id ?? '')

  const patch = (change: Partial<typeof form>) => setForm({ ...form, ...change })
  const setSection = (index: number, change: Partial<Section>) => setSections(sections.map((section, i) => (i === index ? { ...section, ...change } : section)))
  const stockOf = (id: string) => {
    const row = taxonomy?.flatMap((category) => category.subcategories).find((item) => String(item.id) === id)
    return row && stockFor(row, form.pattern_year)
  }
  const weighted = (section: Section) => categories.find((item) => String(item.id) === section.category_id)?.scoring_method === 'weighted'
  const countOf = (section: Section) => section.rules.reduce((sum, rule) => sum + Number(rule.question_count), 0)
  const scoreOf = (section: Section) => countOf(section) * (weighted(section) ? 5 : Number(section.correct_score))

  const save = useSubmit(() => {
    const body = {
      ...form,
      exam_type_id: Number(typeId),
      description: form.description || null,
      pattern_year: num(form.pattern_year),
      duration_minutes: num(form.duration_minutes),
      extended_duration_minutes: num(form.extended_duration_minutes),
      sections: sections.map((section) => ({
        category_id: num(section.category_id),
        ...(!weighted(section) && { correct_score: num(section.correct_score), wrong_score: num(section.wrong_score), blank_score: num(section.blank_score) }),
        rules: section.rules.map((rule) => ({ subcategory_id: num(rule.subcategory_id), question_count: num(rule.question_count) })),
      })),
    }
    return initial ? api.put(`/admin/exam-packages/${initial.id}`, body) : api.post('/admin/exam-packages', body)
  }, { success: 'Paket disimpan.', onSuccess: async () => { await refresh(); onClose() } })
  const errors = save.errors
  const general = [...(errors.is_published ?? []), ...(errors.sections ?? [])]

  return (
    <form onSubmit={(event) => { event.preventDefault(); save.mutate() }} className="grid max-w-3xl grid-cols-1 gap-5">
      <PageHeader title={initial ? `Ubah ${initial.name}` : 'Paket baru'} actions={<Button size="sm" variant="ghost" onClick={onClose}>Kembali ke daftar paket</Button>} />
      <Panel className="grid gap-4 sm:grid-cols-2">
        <Field label="Nama paket" error={errors.name}><Input required value={form.name} onChange={(event) => patch({ name: event.target.value })} /></Field>
        <Field label="Jenis ujian" error={errors.exam_type_id}>
          <Select value={typeId} onChange={(event) => { patch({ exam_type_id: event.target.value }); setSections([newSection()]) }}>
            {types.map((type) => <option key={type.id} value={type.id}>{type.name}</option>)}
          </Select>
        </Field>
        <Field label="Deskripsi" optional error={errors.description} className="sm:col-span-2"><Textarea value={form.description} onChange={(event) => patch({ description: event.target.value })} /></Field>
        <Field label="Tahun pola" optional hint="Hanya memakai soal tahun ini dan soal tanpa tahun. Kosong berarti semua soal." error={errors.pattern_year} className="sm:col-span-2"><Input type="number" min={2000} max={2100} value={form.pattern_year} onChange={(event) => patch({ pattern_year: event.target.value })} /></Field>
        <Field label="Durasi (menit)" error={errors.duration_minutes}><Input type="number" min={1} required value={form.duration_minutes} onChange={(event) => patch({ duration_minutes: event.target.value })} /></Field>
        <Field label="Durasi akomodasi (menit)" optional error={errors.extended_duration_minutes}><Input type="number" min={1} value={form.extended_duration_minutes} onChange={(event) => patch({ extended_duration_minutes: event.target.value })} /></Field>
        <Checkbox label="Acak urutan soal" checked={form.shuffle_questions} onChange={(event) => patch({ shuffle_questions: event.target.checked })} />
        <Checkbox label="Acak urutan opsi" checked={form.shuffle_options} onChange={(event) => patch({ shuffle_options: event.target.checked })} />
      </Panel>

      {sections.map((section, i) => (
        <Panel key={i} aria-label={`Seksi ${i + 1}`} className="grid gap-4">
          <div className="flex flex-wrap items-end gap-3">
            <Field label={`Subtes seksi ${i + 1}`} error={errors[`sections.${i}.category_id`]} className="min-w-0 flex-1">
              <Select required value={section.category_id} onChange={(event) => setSection(i, { category_id: event.target.value, rules: [newRule()] })}>
                <option value="">Pilih subtes</option>
                {categories.filter((item) => String(item.exam_type_id) === typeId).map((item) => <option key={item.id} value={item.id}>{item.code}: {item.name}</option>)}
              </Select>
            </Field>
            {sections.length > 1 && <Button size="sm" variant="ghost" className="h-11" onClick={() => setSections(sections.filter((_, index) => index !== i))}>Buang seksi</Button>}
          </div>
          {weighted(section) ? <p className="text-small text-ink-soft">Subtes berbobot: tiap soal bernilai 1 sampai 5 sesuai opsi yang dipilih.</p> : (
            <div className="grid grid-cols-3 gap-3">
              {([['correct_score', 'Skor benar'], ['wrong_score', 'Skor salah'], ['blank_score', 'Skor kosong']] as const).map(([key, label]) => (
                <Field key={key} label={label} error={errors[`sections.${i}.${key}`]}><Input type="number" required value={section[key]} onChange={(event) => setSection(i, { [key]: event.target.value })} /></Field>
              ))}
            </div>
          )}
          {errors[`sections.${i}.rules`] && <p role="alert" className="text-small font-medium text-bad">{errors[`sections.${i}.rules`][0]}</p>}
          {section.rules.map((rule, j) => {
            const stock = stockOf(rule.subcategory_id)
            const setRule = (change: Partial<Rule>) => setSection(i, { rules: section.rules.map((item, index) => (index === j ? { ...item, ...change } : item)) })
            return (
              <div key={j} className="grid grid-cols-[minmax(0,1fr)_6rem] items-start gap-3 border-t border-line pt-3 sm:grid-cols-[minmax(0,1fr)_6rem_10rem_auto]">
                <Field label="Submateri" error={errors[`sections.${i}.rules.${j}.subcategory_id`]}>
                  <Select required value={rule.subcategory_id} onChange={(event) => setRule({ subcategory_id: event.target.value })}>
                    <option value="">Pilih submateri</option>
                    {subcategories.filter((item) => String(item.category_id) === section.category_id).map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
                  </Select>
                </Field>
                <Field label="Jumlah" error={errors[`sections.${i}.rules.${j}.question_count`]}><Input type="number" min={1} max={200} required value={rule.question_count} onChange={(event) => setRule({ question_count: event.target.value })} /></Field>
                <p className="self-center text-small sm:pt-5">
                  {stock === undefined ? <span className="text-ink-soft">Stok: pilih submateri</span>
                    : stock < Number(rule.question_count) ? <Badge tone="bad"><TriangleAlert aria-hidden />Stok {stock}, kurang</Badge>
                    : <span>Stok {stock}</span>}
                </p>
                {section.rules.length > 1 && <Button size="sm" variant="ghost" className="justify-self-end sm:mt-7" aria-label={`Buang aturan ${j + 1} seksi ${i + 1}`} onClick={() => setSection(i, { rules: section.rules.filter((_, index) => index !== j) })}>Buang</Button>}
              </div>
            )
          })}
          <div className="flex flex-wrap items-center justify-between gap-3">
            <Button size="sm" variant="secondary" onClick={() => setSection(i, { rules: [...section.rules, newRule()] })}>Tambah aturan</Button>
            <p className="font-semibold tabular-nums">{countOf(section)} soal, nilai maksimum {formatNumber(scoreOf(section))}</p>
          </div>
        </Panel>
      ))}
      <Button size="sm" variant="secondary" className="justify-self-start" onClick={() => setSections([...sections, newSection()])}>Tambah seksi</Button>

      <Panel className="grid gap-3">
        <p className="text-heading font-bold tabular-nums" aria-live="polite">Total {sections.reduce((sum, item) => sum + countOf(item), 0)} soal, nilai maksimum {formatNumber(sections.reduce((sum, item) => sum + scoreOf(item), 0))}</p>
        <Checkbox label="Terbitkan paket (peserta bisa memulainya)" checked={form.is_published} onChange={(event) => patch({ is_published: event.target.checked })} />
        {general.length > 0 && <Notice tone="bad"><ul role="alert">{general.map((message) => <li key={message}>{message}</li>)}</ul></Notice>}
        <Button type="submit" size="sm" className="justify-self-start" loading={save.isPending}>{form.is_published ? 'Simpan dan terbitkan' : 'Simpan sebagai draf'}</Button>
      </Panel>
    </form>
  )
}
