import { Badge, PageHeader } from '@/components/ui/display'
import { useTitle } from '@/lib/hooks'
import { Crud, type Draft } from './Crud'
import { useAll } from './shared'
import type { AdminCategory, AdminSubcategory, ExamType } from './types'
import type { PassingGrade, ScoringMethod } from '@/lib/types'

const METHOD: Record<ScoringMethod, string> = { binary: 'Benar atau salah', weighted: 'Berbobot 1 sampai 5' }
const num = (value: string | boolean) => (value === '' ? null : Number(value))
const text = (value: string | boolean) => (value === '' ? null : String(value))
const yesNo = (value: boolean) => <Badge tone={value ? 'good' : 'neutral'}>{value ? 'Ya' : 'Tidak'}</Badge>

export function CategoriesPage() {
  useTitle('Kategori')
  const { data: types = [] } = useAll<ExamType[]>('/admin/exam-types')
  const typeName = (id: number) => types.find((type) => type.id === id)?.code ?? id

  return (
    <div className="grid gap-8">
      <PageHeader title="Kategori" description="Jenis ujian dan subtes di dalamnya." />
      <Crud<ExamType>
        path="/admin/exam-types"
        noun="jenis ujian"
        title="Jenis ujian"
        deletable={false}
        head={['Kode', 'Nama', 'Aktif']}
        cells={(type) => [type.code, type.name, yesNo(type.is_active)]}
        label={(type) => type.name}
        toDraft={(type) => ({ code: type?.code ?? '', name: type?.name ?? '', is_active: type?.is_active ?? true })}
        toBody={(draft) => draft}
        fields={() => [{ name: 'code', label: 'Kode' }, { name: 'name', label: 'Nama' }, { name: 'is_active', label: 'Aktif', type: 'checkbox' }]}
      />
      <Crud<AdminCategory>
        path="/admin/categories"
        noun="subtes"
        title="Subtes"
        head={['Kode', 'Nama', 'Jenis ujian', 'Penilaian', 'Target penguasaan', 'Urutan']}
        cells={(item) => [item.code, item.name, typeName(item.exam_type_id), METHOD[item.scoring_method], `${Math.round(Number(item.mastery_target) * 100)}%`, item.position]}
        label={(item) => item.name}
        toDraft={(item) => ({
          exam_type_id: String(item?.exam_type_id ?? types[0]?.id ?? ''), code: item?.code ?? '', name: item?.name ?? '',
          scoring_method: item?.scoring_method ?? 'binary', mastery_target: String(Math.round(Number(item?.mastery_target ?? 0.65) * 100)), position: String(item?.position ?? 1),
        })}
        toBody={(draft) => ({ ...draft, exam_type_id: num(draft.exam_type_id), position: num(draft.position), mastery_target: Number(draft.mastery_target) / 100 })}
        fields={() => [
          { name: 'exam_type_id', label: 'Jenis ujian', type: 'select', options: types.map((type) => [type.id, type.name]) },
          { name: 'code', label: 'Kode' },
          { name: 'name', label: 'Nama' },
          { name: 'scoring_method', label: 'Metode penilaian', type: 'select', options: Object.entries(METHOD) },
          { name: 'mastery_target', label: 'Target penguasaan (persen)', type: 'number' },
          { name: 'position', label: 'Urutan', type: 'number' },
        ]}
      />
    </div>
  )
}

export function SubcategoriesPage() {
  useTitle('Submateri')
  const { data: categories = [] } = useAll<AdminCategory[]>('/admin/categories')

  return (
    <div className="grid gap-6">
      <PageHeader title="Submateri" />
      <Crud<AdminSubcategory>
        path="/admin/subcategories"
        noun="submateri"
        title="Daftar submateri"
        head={['Subtes', 'Kode', 'Nama', 'Kelompok', 'Wajib gambar', 'Masih diujikan', 'Urutan']}
        cells={(item) => [categories.find((category) => category.id === item.category_id)?.code, item.code, item.name, item.group_name, yesNo(item.requires_image), yesNo(item.is_current), item.position]}
        label={(item) => item.name}
        toDraft={(item) => ({
          category_id: String(item?.category_id ?? ''), code: item?.code ?? '', name: item?.name ?? '', group_name: item?.group_name ?? '',
          description: item?.description ?? '', requires_image: item?.requires_image ?? false, is_current: item?.is_current ?? true, position: String(item?.position ?? 1),
        })}
        toBody={(draft) => ({ ...draft, category_id: num(draft.category_id), position: num(draft.position), group_name: text(draft.group_name), description: text(draft.description) })}
        fields={() => [
          { name: 'category_id', label: 'Subtes', type: 'select', options: categories.map((item) => [item.id, `${item.code}: ${item.name}`]) },
          { name: 'code', label: 'Kode' },
          { name: 'name', label: 'Nama' },
          { name: 'group_name', label: 'Kelompok', optional: true },
          { name: 'description', label: 'Deskripsi', type: 'textarea', optional: true },
          { name: 'requires_image', label: 'Soal wajib bergambar', type: 'checkbox' },
          { name: 'is_current', label: 'Masih diujikan (dihitung di kesiapan dan rencana belajar)', type: 'checkbox' },
          { name: 'position', label: 'Urutan', type: 'number' },
        ]}
      />
    </div>
  )
}

export function PassingGradesPage() {
  useTitle('Ambang batas')
  const { data: types = [] } = useAll<ExamType[]>('/admin/exam-types')
  const { data: categories = [] } = useAll<AdminCategory[]>('/admin/categories')
  const ofType = (draft: Draft) => categories.filter((category) => String(category.exam_type_id) === draft.exam_type_id)
  const filled = (draft: Draft) => ofType(draft).filter((category) => draft[`item_${category.id}`])

  return (
    <div className="grid gap-6">
      <PageHeader title="Ambang batas" description="Nilai minimum per jalur formasi." />
      <Crud<PassingGrade & { exam_type_id: number }>
        path="/admin/passing-grades"
        noun="ambang batas"
        title="Jalur formasi"
        method="put"
        head={['Nama', 'Jenis ujian', 'Minimum per subtes', 'Minimum total', 'Bawaan']}
        cells={(grade) => [
          <><span className="font-semibold">{grade.name}</span><span className="block text-ink-soft">{grade.description}</span></>,
          types.find((type) => type.id === grade.exam_type_id)?.code,
          grade.items.map((item) => `${item.category_code} ${item.min_score}`).join(', '),
          grade.min_total,
          yesNo(grade.is_default),
        ]}
        label={(grade) => grade.name}
        toDraft={(grade) => ({
          exam_type_id: String(grade?.exam_type_id ?? types[0]?.id ?? ''), name: grade?.name ?? '', description: grade?.description ?? '',
          min_total: String(grade?.min_total ?? ''), is_default: grade?.is_default ?? false,
          ...Object.fromEntries(grade?.items.map((item) => [`item_${item.category_id}`, String(item.min_score)]) ?? []),
        })}
        toBody={(draft) => ({
          exam_type_id: num(draft.exam_type_id), name: draft.name, description: text(draft.description), min_total: num(draft.min_total), is_default: draft.is_default,
          items: filled(draft).map((category) => ({ category_id: category.id, min_score: Number(draft[`item_${category.id}`]) })),
        })}
        fields={(draft) => [
          { name: 'exam_type_id', label: 'Jenis ujian', type: 'select', options: types.map((type) => [type.id, type.name]) },
          { name: 'name', label: 'Nama jalur' },
          { name: 'description', label: 'Deskripsi', type: 'textarea', optional: true },
          ...ofType(draft).map((category) => ({
            name: `item_${category.id}`, label: `Minimum ${category.code}`, type: 'number' as const, optional: true,
            errorKey: `items.${filled(draft).indexOf(category)}.min_score`,
          })),
          { name: 'min_total', label: 'Minimum total', type: 'number', optional: true, hint: 'Wajib bila tidak ada minimum per subtes.' },
          { name: 'is_default', label: 'Jadikan ambang bawaan', type: 'checkbox' },
        ]}
      />
    </div>
  )
}
