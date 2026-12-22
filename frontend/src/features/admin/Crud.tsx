import { useState, type ReactNode } from 'react'
import { Button } from '@/components/ui/button'
import { Dialog } from '@/components/ui/dialog'
import { EmptyState } from '@/components/ui/display'
import { Checkbox, Field, Input, Select, Textarea } from '@/components/ui/field'
import { api } from '@/lib/api'
import { useSubmit } from '@/lib/form'
import { ConfirmButton, DataTable, rethrow, useAll, useRefresh } from './shared'

export type Draft = Record<string, string | boolean>

export type FieldDef = {
  name: string
  label: string
  type?: 'text' | 'number' | 'select' | 'checkbox' | 'textarea'
  options?: [string | number, string][]
  hint?: string
  optional?: boolean
  errorKey?: string
}

/** Daftar + dialog tambah/ubah + hapus untuk data katalog yang tidak berhalaman. */
export function Crud<T extends { id: number }>({ path, noun, title, fields, head, cells, label, toDraft, toBody, method = 'patch', deletable = true }: {
  path: string
  noun: string
  title: string
  fields: (draft: Draft) => FieldDef[]
  head: string[]
  cells: (item: T) => ReactNode[]
  label: (item: T) => string
  toDraft: (item?: T) => Draft
  toBody: (draft: Draft) => object
  method?: 'patch' | 'put'
  deletable?: boolean
}) {
  const query = useAll<T[]>(path)
  const refresh = useRefresh()
  const [editing, setEditing] = useState<{ id?: number; draft: Draft }>()
  const add = <Button size="sm" onClick={() => setEditing({ draft: toDraft() })}>Tambah {noun}</Button>

  return (
    <section className="grid gap-3" aria-label={title}>
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-heading font-bold">{title}</h2>
        {add}
      </div>
      <DataTable
        query={query}
        caption={title}
        head={[...head, 'Tindakan']}
        empty={<EmptyState title={`Belum ada ${noun}.`} action={add} />}
        row={(item) => (
          <tr key={item.id}>
            {cells(item).map((cell, index) => <td key={index}>{cell}</td>)}
            <td>
              <div className="flex gap-1">
                <Button size="sm" variant="ghost" aria-label={`Ubah ${label(item)}`} onClick={() => setEditing({ id: item.id, draft: toDraft(item) })}>Ubah</Button>
                {deletable && (
                  <ConfirmButton
                    label="Hapus"
                    ariaLabel={`Hapus ${label(item)}`}
                    title={`Hapus ${label(item)}?`}
                    action={`Hapus ${noun}`}
                    description="Tindakan ini tidak bisa dibatalkan."
                    onConfirm={() => api.delete(`${path}/${item.id}`).then(refresh, rethrow)}
                  />
                )}
              </div>
            </td>
          </tr>
        )}
      />
      <Dialog open={!!editing} onOpenChange={(open) => !open && setEditing(undefined)} title={`${editing?.id ? 'Ubah' : 'Tambah'} ${noun}`}>
        {editing && <CrudForm {...{ path, noun, fields, toBody, method }} id={editing.id} initial={editing.draft} onDone={() => setEditing(undefined)} />}
      </Dialog>
    </section>
  )
}

function CrudForm({ path, noun, fields, toBody, method, id, initial, onDone }: {
  path: string
  noun: string
  fields: (draft: Draft) => FieldDef[]
  toBody: (draft: Draft) => object
  method: 'patch' | 'put'
  id?: number
  initial: Draft
  onDone: () => void
}) {
  const [draft, setDraft] = useState(initial)
  const refresh = useRefresh()
  const save = useSubmit(() => (id ? api[method](`${path}/${id}`, toBody(draft)) : api.post(path, toBody(draft))), {
    success: 'Perubahan disimpan.',
    onSuccess: () => { onDone(); return refresh() },
  })
  const list = fields(draft)
  const known = list.map((field) => field.errorKey ?? field.name)
  const other = Object.entries(save.errors).filter(([key]) => !known.includes(key)).flatMap(([, messages]) => messages)

  return (
    <form onSubmit={(event) => { event.preventDefault(); save.mutate() }} className="grid gap-4">
      {other.length > 0 && <p role="alert" className="text-small font-medium text-bad">{other.join(' ')}</p>}
      {list.map(({ name, label, type = 'text', options, hint, optional, errorKey }) => {
        const error = save.errors[errorKey ?? name]
        const value = String(draft[name] ?? '')
        const change = (next: string | boolean) => setDraft({ ...draft, [name]: next })
        if (type === 'checkbox') {
          return (
            <div key={name}>
              <Checkbox label={label} checked={!!draft[name]} onChange={(event) => change(event.target.checked)} />
              {error && <p role="alert" className="text-small font-medium text-bad">{error[0]}</p>}
            </div>
          )
        }
        return (
          <Field key={name} label={label} hint={hint} optional={optional} error={error}>
            {type === 'select' ? (
              <Select value={value} required={!optional} onChange={(event) => change(event.target.value)}>
                <option value="">Pilih</option>
                {options?.map(([key, text]) => <option key={key} value={key}>{text}</option>)}
              </Select>
            ) : type === 'textarea' ? (
              <Textarea value={value} required={!optional} onChange={(event) => change(event.target.value)} />
            ) : (
              <Input type={type} value={value} required={!optional} onChange={(event) => change(event.target.value)} />
            )}
          </Field>
        )
      })}
      <Button type="submit" size="sm" loading={save.isPending} className="justify-self-end">{id ? `Simpan ${noun}` : `Tambah ${noun}`}</Button>
    </form>
  )
}
