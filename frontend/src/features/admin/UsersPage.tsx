import { CircleCheck, CircleX } from 'lucide-react'
import { useState } from 'react'
import { ConfirmDialog } from '@/components/ui/dialog'
import { Badge, EmptyState, PageHeader } from '@/components/ui/display'
import { Select } from '@/components/ui/field'
import { api } from '@/lib/api'
import { useUser } from '@/lib/auth'
import { formatDate } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import type { Role, User } from '@/lib/types'
import { ConfirmButton, DataTable, FilterInput, Filters, FilterSelect, rethrow, useFilters, useList, useRefresh } from './shared'

const ROLES: Record<Role, string> = { peserta: 'Peserta', editor: 'Editor', peninjau: 'Peninjau', admin: 'Admin' }
const STATUSES = { active: 'Aktif', suspended: 'Ditangguhkan' }

export function UsersPage() {
  useTitle('Pengguna')
  const me = useUser()
  const refresh = useRefresh()
  const { values, set, active } = useFilters()
  const query = useList<User>('/admin/users', values)
  const [change, setChange] = useState<{ user: User; role: Role }>()
  const update = (user: User, body: { role?: Role; status?: User['status'] }) => api.patch(`/admin/users/${user.id}`, body).then(refresh, rethrow)

  return (
    <div className="grid grid-cols-1 gap-5">
      <PageHeader title="Pengguna" />
      <Filters onApply={set} onReset={active ? () => set({ search: '', role: '', status: '' }) : undefined}>
        <FilterInput label="Cari nama atau email" name="search" defaultValue={values.search} />
        <FilterSelect label="Peran" name="role" value={values.role} options={ROLES} />
        <FilterSelect label="Status" name="status" value={values.status} options={STATUSES} />
      </Filters>
      <DataTable
        query={query}
        caption="Daftar pengguna"
        head={['Pengguna', 'Peran', 'Status', 'Terdaftar', 'Tindakan']}
        onPage={(page) => set({ page })}
        empty={<EmptyState title="Tidak ada pengguna yang cocok.">Ubah atau hapus saringan.</EmptyState>}
        row={(user) => (
          <tr key={user.id}>
            <td className="min-w-48"><span className="font-semibold">{user.name}</span><span className="block text-ink-soft">{user.email}</span></td>
            <td>
              <Select aria-label={`Peran ${user.name}`} className="h-9 min-w-32 text-small" value={user.roles[0] ?? 'peserta'} disabled={user.id === me.id} onChange={(event) => setChange({ user, role: event.target.value as Role })}>
                {Object.entries(ROLES).map(([key, label]) => <option key={key} value={key}>{label}</option>)}
              </Select>
            </td>
            <td>{user.status === 'active' ? <Badge tone="good"><CircleCheck aria-hidden />Aktif</Badge> : <Badge tone="bad"><CircleX aria-hidden />Ditangguhkan</Badge>}</td>
            <td className="whitespace-nowrap">{formatDate(user.created_at)}</td>
            <td>
              {user.id === me.id ? <span className="text-ink-soft">Akun Anda</span> : user.status === 'active' ? (
                <ConfirmButton label="Tangguhkan" ariaLabel={`Tangguhkan ${user.name}`} title={`Tangguhkan ${user.name}?`} action="Tangguhkan akun" description="Pengguna tidak bisa masuk dan sesi aktifnya langsung ditolak." onConfirm={() => update(user, { status: 'suspended' })} />
              ) : (
                <ConfirmButton label="Aktifkan" ariaLabel={`Aktifkan ${user.name}`} title={`Aktifkan ${user.name}?`} action="Aktifkan akun" confirmVariant="primary" onConfirm={() => update(user, { status: 'active' })} />
              )}
            </td>
          </tr>
        )}
      />
      <ConfirmDialog
        open={!!change}
        onOpenChange={(open) => !open && setChange(undefined)}
        title="Ubah peran?"
        description={change && `${change.user.name} akan menjadi ${ROLES[change.role]}.`}
        action="Ubah peran"
        variant="primary"
        onConfirm={() => update(change!.user, { role: change!.role })}
      />
    </div>
  )
}
