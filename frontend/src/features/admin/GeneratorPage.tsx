import { Link } from 'react-router'
import { EmptyState, Notice, PageHeader, Panel } from '@/components/ui/display'
import { Button } from '@/components/ui/button'
import { Field, Input, Select, Textarea } from '@/components/ui/field'
import { api, ApiError } from '@/lib/api'
import { can, useUser } from '@/lib/auth'
import { DIFFICULTY, formatDateTime } from '@/lib/format'
import { formValues, useSubmit } from '@/lib/form'
import { useTitle } from '@/lib/hooks'
import type { Generation } from '@/lib/types'
import { DataTable, running, StatusBadge, SubcategoryOptions, useFilters, useList, useRefresh, useTaxonomy } from './shared'

export function GeneratorPage() {
  useTitle('Generator soal')
  const user = useUser()
  const refresh = useRefresh()
  const { values, set } = useFilters()
  const { data: categories = [] } = useTaxonomy()
  const query = useList<Generation>('/admin/ai-generations', values, (data) => running(data?.data) && 3000)
  const create = useSubmit((input: Record<string, string>) => api.post('/admin/ai-generations', { ...input, subcategory_id: Number(input.subcategory_id), count: Number(input.count) }), {
    success: 'Permintaan diterima.',
    onSuccess: () => { set({}); return refresh() },
  })
  const unavailable = create.error instanceof ApiError && create.error.code === 'ai_unavailable' && create.error.message

  return (
    <div className="grid grid-cols-1 gap-5">
      <PageHeader title="Generator soal" description="Hasil AI selalu masuk antrean tinjauan dan tidak pernah langsung terbit." />
      {unavailable && <Notice tone="bad" title="Generator tidak tersedia">{unavailable}</Notice>}
      <Panel>
        <form onSubmit={(event) => create.mutate(formValues(event))} className="grid gap-4 sm:grid-cols-3">
          <Field label="Submateri" hint="Submateri bergambar tidak bisa dibuat dengan AI." error={create.errors.subcategory_id}>
            <Select name="subcategory_id" required>
              <option value="">Pilih submateri</option>
              <SubcategoryOptions categories={categories} imageless />
            </Select>
          </Field>
          <Field label="Kesulitan" error={create.errors.difficulty}>
            <Select name="difficulty" defaultValue="medium">{Object.entries(DIFFICULTY).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</Select>
          </Field>
          <Field label="Jumlah soal (1 sampai 10)" error={create.errors.count}><Input name="count" type="number" min={1} max={10} defaultValue={5} required /></Field>
          <Field label="Arahan" optional error={create.errors.instructions} className="sm:col-span-3"><Textarea name="instructions" maxLength={1000} /></Field>
          <Button type="submit" size="sm" className="justify-self-start" loading={create.isPending}>Buat soal</Button>
        </form>
      </Panel>
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-heading font-bold">Riwayat permintaan</h2>
        {can(user, 'questions.review') && <Button asChild size="sm" variant="secondary"><Link to="/admin/tinjauan">Buka antrean tinjauan</Link></Button>}
      </div>
      <DataTable
        query={query}
        caption="Riwayat permintaan AI"
        head={['Waktu', 'Submateri', 'Kesulitan', 'Status', 'Soal jadi']}
        onPage={(page) => set({ page })}
        empty={<EmptyState title="Belum ada permintaan.">Isi formulir di atas untuk membuat soal pertama.</EmptyState>}
        row={(item) => (
          <tr key={item.id}>
            <td>{formatDateTime(item.created_at)}</td>
            <td>{item.subcategory.name}</td>
            <td>{DIFFICULTY[item.difficulty]}</td>
            <td><StatusBadge status={item.status} />{item.error && <span className="mt-1 block text-bad">{item.error}</span>}</td>
            <td className="tabular-nums">
              {item.created_count} dari {item.count}
              {item.created_count > 0 && <Link to="/admin/soal?origin=ai&status=in_review" className="ml-2 font-semibold text-brand underline">Lihat</Link>}
            </td>
          </tr>
        )}
      />
    </div>
  )
}
