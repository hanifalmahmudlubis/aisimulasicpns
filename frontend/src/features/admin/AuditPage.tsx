import { Button } from '@/components/ui/button'
import { EmptyState, PageHeader } from '@/components/ui/display'
import { can, useUser } from '@/lib/auth'
import { formatDateTime } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { User } from '@/lib/types'
import { DataTable, FilterInput, Filters, FilterSelect, useFilters, useList } from './shared'
import type { AuditLog } from './types'

const show = (value: unknown) => (value === null || value === '' ? 'kosong' : typeof value === 'object' ? JSON.stringify(value) : String(value))

function Change({ value }: { value: unknown }) {
  if (value && typeof value === 'object' && 'from' in value && 'to' in value) return <>dari <code>{show(value.from)}</code> menjadi <code>{show(value.to)}</code></>
  return <code>{show(value)}</code>
}

export function AuditPage() {
  useTitle('Log audit')
  const me = useUser()
  const { values, set, active } = useFilters()
  const query = useList<AuditLog>('/admin/audit-logs', values)
  // Pelaku hanya pengelola, jadi pilihan pengguna diambil dari tiga peran itu.
  const lists = [
    useList<User>('/admin/users', { role: 'admin', per_page: 100 }),
    useList<User>('/admin/users', { role: 'editor', per_page: 100 }),
    useList<User>('/admin/users', { role: 'peninjau', per_page: 100 }),
  ]
  const staff = lists.flatMap((list) => list.data?.data ?? [])

  return (
    <div className="grid grid-cols-1 gap-5">
      <PageHeader title="Log audit" />
      <Filters onApply={set} onReset={active ? () => set({ action: '', user_id: '' }) : undefined}>
        <FilterInput label="Aksi (awalan, misalnya question)" name="action" defaultValue={values.action} />
        {can(me, 'users.manage') && <FilterSelect label="Pengguna" name="user_id" value={values.user_id} options={staff.map((user) => [user.id, user.name])} />}
      </Filters>
      <DataTable
        query={query}
        caption="Log audit"
        head={['Waktu', 'Pengguna', 'Aksi', 'Objek', 'Perubahan']}
        onPage={(page) => set({ page })}
        empty={<EmptyState title="Tidak ada catatan yang cocok." action={active ? <Button size="sm" variant="secondary" onClick={() => set({ action: '', user_id: '' })}>Hapus saringan</Button> : undefined} />}
        row={(log) => (
          <tr key={log.id}>
            <td className="whitespace-nowrap">{formatDateTime(log.created_at)}</td>
            <td>{log.user?.name ?? 'Sistem'}<span className="block text-ink-soft">{log.ip}</span></td>
            <td><code>{log.action}</code></td>
            <td className="whitespace-nowrap">{log.subject_type} {log.subject_id}</td>
            <td className="max-w-md min-w-56 break-words">
              {log.changes ? (
                <details>
                  <summary className="font-semibold">Lihat rincian</summary>
                  <dl className="mt-2 grid gap-2">
                    {Object.entries(log.changes).map(([key, value]) => <div key={key}><dt className="font-semibold">{key}</dt><dd className="break-all"><Change value={value} /></dd></div>)}
                  </dl>
                </details>
              ) : <span className="text-ink-soft">Tanpa rincian</span>}
            </td>
          </tr>
        )}
      />
    </div>
  )
}
