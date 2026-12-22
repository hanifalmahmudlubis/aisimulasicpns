import { Download } from 'lucide-react'
import { Link } from 'react-router'
import { Button } from '@/components/ui/button'
import { EmptyState, PageHeader, Panel } from '@/components/ui/display'
import { Field, Input } from '@/components/ui/field'
import { api } from '@/lib/api'
import { formatDateTime } from '@/lib/format'
import { useSubmit } from '@/lib/form'
import { useTitle } from '@/lib/hooks'
import { DataTable, running, StatusBadge, useFilters, useList, useRefresh } from './shared'
import type { QuestionImport } from './types'

export function ImportPage() {
  useTitle('Impor soal')
  const refresh = useRefresh()
  const { values, set } = useFilters()
  const query = useList<QuestionImport>('/admin/question-imports', values, (data) => running(data?.data) && 2000)
  const upload = useSubmit((form: HTMLFormElement) => api.post('/admin/question-imports', new FormData(form)), {
    success: 'Berkas diterima dan sedang diproses.',
    onSuccess: (_, form) => { form.reset(); set({}); return refresh() },
  })

  return (
    <div className="grid grid-cols-1 gap-5">
      <PageHeader
        title="Impor soal"
        description={<>Soal yang berhasil masuk berstatus draf. <Link to="/admin/soal?origin=import&status=draft" className="font-semibold text-brand underline">Lihat draf hasil impor</Link></>}
        actions={<Button asChild size="sm" variant="secondary"><a href="/api/v1/admin/question-imports/template" download><Download aria-hidden />Unduh templat</a></Button>}
      />
      <Panel>
        <form onSubmit={(event) => { event.preventDefault(); upload.mutate(event.currentTarget) }} className="flex flex-wrap items-end gap-3">
          <Field label="Berkas Excel (.xlsx, maksimum 5 MB)" hint="Kolom tahun_pola boleh kosong. Isi bila soal mengikuti kisi-kisi tahun tertentu, misalnya 2024." error={upload.errors.file} className="min-w-0 flex-1 basis-64">
            <Input type="file" name="file" accept=".xlsx" required className="py-2 text-small" />
          </Field>
          <Button type="submit" size="sm" className="h-11" loading={upload.isPending}>Unggah berkas</Button>
        </form>
      </Panel>
      <h2 className="text-heading font-bold">Riwayat impor</h2>
      <DataTable
        query={query}
        caption="Riwayat impor"
        head={['Berkas', 'Status', 'Masuk', 'Kesalahan per baris']}
        onPage={(page) => set({ page })}
        empty={<EmptyState title="Belum ada impor.">Unduh templat, isi, lalu unggah di atas.</EmptyState>}
        row={(item) => (
          <tr key={item.id}>
            <td className="min-w-48"><span className="font-semibold break-all">{item.filename}</span><span className="block text-ink-soft">{item.user.name}, {formatDateTime(item.created_at)}</span></td>
            <td><StatusBadge status={item.status} /></td>
            <td className="whitespace-nowrap tabular-nums">{item.imported_rows} dari {item.total_rows}</td>
            <td className="min-w-64">
              {item.errors.length === 0 ? <span className="text-ink-soft">Tidak ada</span> : (
                <details open={item.status === 'failed'}>
                  <summary className="font-semibold">{item.errors.length} kesalahan</summary>
                  <ul className="mt-2 grid max-h-64 gap-1 overflow-y-auto">
                    {item.errors.map((error, index) => <li key={index}>{error.row !== null && <b>Baris {error.row}: </b>}{error.message}</li>)}
                  </ul>
                </details>
              )}
            </td>
          </tr>
        )}
      />
    </div>
  )
}
