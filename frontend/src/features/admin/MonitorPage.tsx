import { useEffect, useState } from 'react'
import { EmptyState, PageHeader } from '@/components/ui/display'
import { api } from '@/lib/api'
import { formatClock, formatDateTime, MODE } from '@/lib/format'
import { useTitle } from '@/lib/hooks'
import { ConfirmButton, DataTable, rethrow, useFilters, useList, useRefresh } from './shared'
import type { ActiveSession } from './types'

export function MonitorPage() {
  useTitle('Pemantauan')
  const refresh = useRefresh()
  const { values, set } = useFilters()
  const query = useList<ActiveSession>('/admin/exam-sessions', values, () => 10_000)
  const [now, setNow] = useState(Date.now)
  useEffect(() => {
    const timer = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(timer)
  }, [])

  return (
    <div className="grid grid-cols-1 gap-5">
      <PageHeader title="Pemantauan" description="Sesi simulasi yang sedang berjalan. Diperbarui tiap 10 detik." />
      <DataTable
        query={query}
        caption="Sesi ujian aktif"
        head={['Peserta', 'Ujian', 'Terjawab', 'Pindah tab', 'Sisa waktu', 'Tindakan']}
        onPage={(page) => set({ page })}
        empty={<EmptyState title="Tidak ada sesi yang berjalan.">Sesi baru muncul di sini dengan sendirinya.</EmptyState>}
        row={(session) => (
          <tr key={session.id}>
            <td className="font-semibold">{session.user.name}</td>
            <td className="min-w-48">{session.title}<span className="block text-ink-soft">{MODE[session.mode]}, mulai {formatDateTime(session.started_at)}</span></td>
            <td className="tabular-nums">{session.answered}/{session.total}</td>
            <td className="tabular-nums">{session.focus_losses}</td>
            <td className="tabular-nums">{session.status === 'paused' ? 'Dijeda' : session.ends_at ? formatClock((Date.parse(session.ends_at) - now) / 1000) : 'Tanpa batas'}</td>
            <td>
              <ConfirmButton
                label="Kumpulkan paksa"
                ariaLabel={`Kumpulkan paksa sesi ${session.user.name}`}
                title={`Kumpulkan paksa sesi ${session.user.name}?`}
                description="Jawaban yang sudah tersimpan langsung dinilai dan peserta tidak bisa melanjutkan."
                onConfirm={() => api.post(`/admin/exam-sessions/${session.id}/finish`).then(refresh, rethrow)}
              />
            </td>
          </tr>
        )}
      />
    </div>
  )
}
