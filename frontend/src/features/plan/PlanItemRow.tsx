import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router'
import { SubtestTag } from '@/components/subtest'
import { Button } from '@/components/ui/button'
import { api } from '@/lib/api'
import { toastError } from '@/lib/form'
import type { StudyPlan, StudyPlanItem } from '@/lib/types'

function useTogglePlanItem() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ item, done }: { item: StudyPlanItem; done: boolean }) => api.patch<Pick<StudyPlanItem, 'id' | 'done_at'>>(`/study-plan/items/${item.id}`, { done }),
    onSuccess: (saved) => client.setQueryData<StudyPlan | null>(['study-plan'], (plan) => plan && { ...plan, items: plan.items.map((item) => (item.id === saved.id ? { ...item, ...saved } : item)) }),
    onError: toastError,
  })
}

/** Tujuan yang tepat untuk tiap jenis sesi belajar. */
const planLink = (item: StudyPlanItem) => (item.kind === 'practice' ? `/latihan?materi=${item.subcategory_id}` : item.kind === 'tryout' ? '/ujian' : '/riwayat')

export function PlanItemRow({ item }: { item: StudyPlanItem }) {
  const toggle = useTogglePlanItem()
  const name = item.kind === 'practice' ? item.subcategory_name! : item.kind === 'tryout' ? 'Simulasi penuh' : 'Tinjau pembahasan'
  return (
    <li className="flex items-start gap-3 py-3">
      <input type="checkbox" checked={!!item.done_at} disabled={toggle.isPending} onChange={(event) => toggle.mutate({ item, done: event.target.checked })} aria-label={`Tandai selesai: ${name}`} className="mt-0.5 size-6 shrink-0 accent-brand" />
      <div className="min-w-0 flex-1">
        <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
          <p className={item.done_at ? 'text-ink-soft line-through' : 'font-semibold'}>{name}<span className="font-normal text-ink-soft">, {item.minutes} menit</span></p>
          {item.category_code && <SubtestTag code={item.category_code} />}
        </div>
        <p className="mt-0.5 text-small text-ink-soft">{item.focus}</p>
      </div>
      {!item.done_at && <Button asChild variant="secondary" size="sm"><Link to={planLink(item)} aria-label={`Buka ${name}`}>Buka</Link></Button>}
    </li>
  )
}
