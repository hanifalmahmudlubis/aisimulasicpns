import { Lock, Sparkles } from 'lucide-react'
import { Link } from 'react-router'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { Badge, EmptyState, PageHeader } from '@/components/ui/display'
import { can, useUser } from '@/lib/auth'
import { DIFFICULTY } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import { DataTable, FilterInput, Filters, FilterSelect, ORIGIN, STATUS, StatusBadge, useFilters, useList, useTaxonomy } from './shared'
import type { AdminQuestion } from './types'

export function QuestionFlags({ question }: { question: AdminQuestion }) {
  return (
    <>
      {question.origin === 'ai' && <Badge tone="brand"><Sparkles aria-hidden />Buatan AI</Badge>}
      {question.pattern_year && <Badge>Pola {question.pattern_year}</Badge>}
      {question.is_private && <Badge tone="warn"><Lock aria-hidden />Soal privat peserta</Badge>}
    </>
  )
}

export function QuestionsPage() {
  useTitle('Soal')
  const user = useUser()
  const { values, set, active } = useFilters()
  const query = useList<AdminQuestion>('/admin/questions', values)
  const { data: categories = [] } = useTaxonomy()
  const create = can(user, 'questions.manage') && <Button asChild size="sm"><Link to="/admin/soal/baru">Buat soal</Link></Button>

  return (
    <div className="grid grid-cols-1 gap-5">
      <PageHeader title="Soal" actions={create} />
      <Filters onApply={set} onReset={active ? () => set(Object.fromEntries(Object.keys(values).map((key) => [key, '']))) : undefined}>
        <FilterInput label="Cari isi soal" name="search" defaultValue={values.search} />
        <FilterSelect label="Status" name="status" value={values.status} options={STATUS} />
        <FilterSelect label="Subtes" name="category_id" value={values.category_id} options={categories.map((item) => [item.id, item.code])} />
        <FilterSelect label="Submateri" name="subcategory_id" value={values.subcategory_id} options={categories.flatMap((item) => item.subcategories.map((sub): [number, string] => [sub.id, `${item.code}: ${sub.name}`]))} />
        <FilterSelect label="Kesulitan" name="difficulty" value={values.difficulty} options={DIFFICULTY} />
        <FilterInput label="Tahun pola" name="pattern_year" type="number" defaultValue={values.pattern_year} />
        <FilterSelect label="Asal" name="origin" value={values.origin} options={ORIGIN} />
      </Filters>
      <DataTable
        query={query}
        caption="Daftar soal"
        head={['Soal', 'Submateri', 'Kesulitan', 'Status', 'Dipakai']}
        onPage={(page) => set({ page })}
        empty={<EmptyState title={active ? 'Tidak ada soal yang cocok.' : 'Belum ada soal.'} action={create || undefined} />}
        row={(question) => (
          <tr key={question.id}>
            <td className="min-w-64">
              <Link to={`/admin/soal/${question.id}`} className="line-clamp-2 min-h-6 font-semibold text-brand hover:underline">{question.content}</Link>
              <span className="mt-1 flex flex-wrap gap-1"><QuestionFlags question={question} /></span>
            </td>
            <td><SubtestTag code={question.category.code} /><span className="block">{question.subcategory.name}</span></td>
            <td>{DIFFICULTY[question.difficulty]}</td>
            <td><StatusBadge status={question.status} /></td>
            <td className="tabular-nums">{question.usage_count}</td>
          </tr>
        )}
      />
    </div>
  )
}
