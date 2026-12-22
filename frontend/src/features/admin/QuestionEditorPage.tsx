import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useId, useRef, useState } from 'react'
import { Link, useBlocker, useNavigate, useParams } from 'react-router'
import { OptionList, QuestionContent } from '@/components/question'
import { Button } from '@/components/ui/button'
import { ConfirmDialog } from '@/components/ui/dialog'
import { ErrorState, Loading, Notice, PageHeader, Panel, QueryView } from '@/components/ui/display'
import { Field, Input, Select, Textarea } from '@/components/ui/field'
import { api } from '@/lib/api'
import { can, useUser } from '@/lib/auth'
import { DIFFICULTY, LETTERS } from '@/lib/format'
import { toastError, useSubmit } from '@/lib/form'
import { useTitle } from '@/lib/hooks'
import type { Category, Difficulty } from '@/lib/types'
import { QuestionFlags } from './QuestionsPage'
import { ConfirmButton, rethrow, StatusBadge, SubcategoryOptions, useAll, useRefresh, useTaxonomy } from './shared'
import type { AdminQuestion } from './types'

type Image = { image_path: string | null; image_url: string | null }
type OptionDraft = Image & { content: string; weight: number }
type Draft = Image & { subcategory_id: string; difficulty: Difficulty; pattern_year: string; content: string; explanation: string; source: string; license: string; options: OptionDraft[] }

const toDraft = (question?: AdminQuestion): Draft => ({
  subcategory_id: String(question?.subcategory.id ?? ''),
  difficulty: question?.difficulty ?? 'medium',
  pattern_year: String(question?.pattern_year ?? ''),
  content: question?.content ?? '',
  image_path: question?.image_path ?? null,
  image_url: question?.image_url ?? null,
  explanation: question?.explanation ?? '',
  source: question?.source ?? '',
  license: question?.license ?? '',
  options: LETTERS.map((_, index) => {
    const option = question?.options[index]
    return { content: option?.content ?? '', image_path: option?.image_path ?? null, image_url: option?.image_url ?? null, weight: option?.weight ?? 0 }
  }),
})

export function QuestionEditorPage() {
  const { id } = useParams()
  useTitle(id ? 'Ubah soal' : 'Soal baru')
  const question = useAll<AdminQuestion>(`/admin/questions/${id}`, !!id)
  const taxonomy = useTaxonomy()

  return (
    <QueryView query={taxonomy}>
      {(categories) => {
        if (!id) return <Editor key="baru" categories={categories} />
        if (question.error) return <ErrorState error={question.error} onRetry={() => void question.refetch()} />
        return question.data ? <Editor key={question.data.id} question={question.data} categories={categories} /> : <Loading />
      }}
    </QueryView>
  )
}

function ImageInput({ label, value, onChange, error, disabled }: { label: string; value: Image; onChange: (image: Image) => void; error?: string[]; disabled: boolean }) {
  const id = useId()
  const [busy, setBusy] = useState(false)

  async function upload(file?: File) {
    if (!file) return
    setBusy(true)
    try {
      const body = new FormData()
      body.set('image', file)
      const { path, url } = await api.post<{ path: string; url: string }>('/admin/question-images', body)
      onChange({ image_path: path, image_url: url })
    } catch (failure) {
      toastError(failure)
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="grid grid-cols-1 gap-1.5">
      <label htmlFor={id} className="text-small font-semibold">{label} <span className="font-normal text-ink-soft">(PNG, JPG, atau WebP, maksimum 2 MB)</span></label>
      <div className="flex flex-wrap items-center gap-3">
        {value.image_url && <img src={value.image_url} alt={`Pratinjau ${label.toLowerCase()}`} className="h-20 w-auto max-w-full rounded-control border border-line bg-white" />}
        <input id={id} type="file" aria-invalid={error ? true : undefined} aria-describedby={error ? `${id}-error` : undefined} accept="image/png,image/jpeg,image/webp" disabled={disabled || busy} className="w-full min-w-0 text-small sm:w-auto file:mr-3 file:h-9 file:rounded-control file:border file:border-line-strong file:bg-surface file:px-3 file:font-semibold" onChange={(event) => { void upload(event.target.files?.[0]); event.target.value = '' }} />
        {value.image_url && !disabled && <Button size="sm" variant="ghost" onClick={() => onChange({ image_path: null, image_url: null })}>Buang gambar</Button>}
      </div>
      {busy && <p role="status" className="text-small text-ink-soft">Mengunggah gambar</p>}
      {error && <p id={`${id}-error`} role="alert" className="text-small font-medium text-bad">{error[0]}</p>}
    </div>
  )
}

function Similar({ content, exceptId }: { content: string; exceptId?: number }) {
  const [text, setText] = useState(content)
  useEffect(() => {
    const timer = setTimeout(() => setText(content), 600)
    return () => clearTimeout(timer)
  }, [content])
  const { data } = useQuery({
    queryKey: ['admin', 'similar', text, exceptId],
    queryFn: () => api.post<{ id: number; content: string; similarity: number }[]>('/admin/questions/similar', { content: text, except_id: exceptId }),
    enabled: text.trim().length >= 20,
  })
  if (!data?.length) return null
  return (
    <Notice tone="warn" title="Ada soal yang mirip di bank">
      <ul className="mt-1 grid gap-1">
        {data.map((item) => (
          <li key={item.id}>
            <Link to={`/admin/soal/${item.id}`} target="_blank" className="font-semibold text-brand underline">{Math.round(item.similarity * 100)}% mirip</Link> {item.content}
          </li>
        ))}
      </ul>
    </Notice>
  )
}

function Editor({ question, categories }: { question?: AdminQuestion; categories: Category[] }) {
  const user = useUser()
  const navigate = useNavigate()
  const client = useQueryClient()
  const refresh = useRefresh()
  const [saved, setSaved] = useState(() => toDraft(question))
  const [draft, setDraft] = useState(saved)
  const [preview, setPreview] = useState<number | null>(null)
  const dirty = JSON.stringify(draft) !== JSON.stringify(saved)
  const leave = useRef(false)
  const blocker = useBlocker(({ currentLocation, nextLocation }) => dirty && !leave.current && currentLocation.pathname !== nextLocation.pathname)

  useEffect(() => {
    if (!dirty) return
    const warn = (event: BeforeUnloadEvent) => event.preventDefault()
    window.addEventListener('beforeunload', warn)
    return () => window.removeEventListener('beforeunload', warn)
  }, [dirty])

  const manage = can(user, 'questions.manage')
  const locked = !manage || !!question?.is_private
  const category = categories.find((item) => item.subcategories.some((sub) => String(sub.id) === draft.subcategory_id))
  // Taksonomi hanya memuat jenis ujian aktif, jadi metode soal lama diambil dari soalnya.
  const method = category?.scoring_method ?? question?.category.scoring_method ?? 'binary'
  const known = categories.some((item) => item.subcategories.some((sub) => sub.id === question?.subcategory.id))

  const patch = (change: Partial<Draft>) => setDraft((current) => ({ ...current, ...change }))
  const setOption = (index: number, change: Partial<OptionDraft>) =>
    setDraft((current) => ({ ...current, options: current.options.map((option, i) => (i === index ? { ...option, ...change } : option)) }))

  async function open(path: string) {
    leave.current = true
    await navigate(path, { replace: true })
    leave.current = false
  }

  const save = useSubmit(() => {
    const body = {
      subcategory_id: Number(draft.subcategory_id) || null,
      difficulty: draft.difficulty,
      pattern_year: Number(draft.pattern_year) || null,
      content: draft.content,
      image_path: draft.image_path,
      explanation: draft.explanation,
      source: draft.source,
      license: draft.license,
      options: draft.options.map(({ content, image_path, weight }) => ({ content: content || null, image_path, weight: method === 'binary' ? Number(weight === 1) : weight })),
    }
    return question ? api.put<AdminQuestion>(`/admin/questions/${question.id}`, body) : api.post<AdminQuestion>('/admin/questions', body)
  }, {
    success: 'Soal disimpan sebagai draf.',
    onSuccess: async (result) => {
      client.setQueryData(['admin', `/admin/questions/${result.id}`], result)
      const next = toDraft(result)
      setSaved(next)
      setDraft(next)
      if (result.id !== question?.id) await open(`/admin/soal/${result.id}`)
      await refresh()
    },
  })
  const submit = useSubmit(() => api.post<AdminQuestion>(`/admin/questions/${question!.id}/submit`), { success: 'Soal diajukan untuk ditinjau.', onSuccess: refresh })
  const errors = { ...save.errors, ...submit.errors }

  return (
    <div className="grid grid-cols-1 gap-5">
      <PageHeader
        title={question ? `Soal nomor ${question.id}` : 'Soal baru'}
        description={question && (
          <span className="flex flex-wrap items-center gap-2">
            <StatusBadge status={question.status} /><QuestionFlags question={question} />
            <span>Dipakai {question.usage_count} kali</span>
          </span>
        )}
        actions={<Button asChild size="sm" variant="ghost"><Link to="/admin/soal">Kembali ke daftar soal</Link></Button>}
      />
      {question?.review_note && <Notice tone={question.status === 'rejected' ? 'bad' : 'info'} title="Catatan peninjau">{question.review_note}</Notice>}
      {question?.is_private && <Notice>Soal privat peserta hanya bisa ditinjau, tidak bisa diubah.</Notice>}
      {!manage && !question?.is_private && <Notice>Anda hanya bisa membaca soal ini.</Notice>}
      {!locked && question && question.usage_count > 0 && (
        <Notice tone="warn" title="Soal ini sudah dipakai">Menyimpan membuat versi baru berstatus draf dan mengarsipkan versi ini, agar hasil lama tetap benar.</Notice>
      )}
      {!locked && question && !question.usage_count && question.status !== 'draft' && <Notice>Menyimpan perubahan mengembalikan soal ke draf sehingga perlu ditinjau lagi.</Notice>}

      <div className="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <Panel aria-label="Isian soal">
          <form onSubmit={(event) => { event.preventDefault(); submit.reset(); save.mutate() }}>
            <fieldset disabled={locked} className="grid min-w-0 grid-cols-1 gap-5">
              <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <Field label="Submateri" error={errors.subcategory_id}>
                  <Select value={draft.subcategory_id} onChange={(event) => patch({ subcategory_id: event.target.value })}>
                    <option value="">Pilih submateri</option>
                    {question && !known && <option value={question.subcategory.id}>{question.subcategory.name}</option>}
                    <SubcategoryOptions categories={categories} />
                  </Select>
                </Field>
                <Field label="Tahun pola" optional hint="Kosongkan bila cocok untuk semua tahun." error={errors.pattern_year}>
                  <Input type="number" min={2000} max={2100} value={draft.pattern_year} onChange={(event) => patch({ pattern_year: event.target.value })} />
                </Field>
                <Field label="Tingkat kesulitan" error={errors.difficulty}>
                  <Select value={draft.difficulty} onChange={(event) => patch({ difficulty: event.target.value as Difficulty })}>
                    {Object.entries(DIFFICULTY).map(([key, label]) => <option key={key} value={key}>{label}</option>)}
                  </Select>
                </Field>
              </div>
              <Field label="Isi soal" error={errors.content}>
                <Textarea className="font-reading" rows={5} value={draft.content} onChange={(event) => patch({ content: event.target.value })} />
              </Field>
              {!locked && <Similar content={draft.content} exceptId={question?.id} />}
              <ImageInput label="Gambar soal" value={draft} disabled={locked} error={errors.image_path} onChange={patch} />

              <fieldset className="grid min-w-0 grid-cols-1 gap-4">
                <legend className="mb-2 font-bold">{method === 'binary' ? 'Opsi dan kunci jawaban' : 'Opsi dan bobot (1 sampai 5, masing-masing sekali)'}</legend>
                {errors.options && <p role="alert" className="text-small font-medium text-bad">{errors.options[0]}</p>}
                {draft.options.map((option, index) => (
                  <div key={index} className="grid grid-cols-1 gap-2 border-t border-line pt-4">
                    <Field label={`Opsi ${LETTERS[index]}`} error={errors[`options.${index}.content`]}>
                      <Textarea className="min-h-16 font-reading" value={option.content} onChange={(event) => setOption(index, { content: event.target.value })} />
                    </Field>
                    {method === 'binary' ? (
                      <label className="flex min-h-9 items-center gap-2 text-small font-semibold">
                        <input type="radio" name="kunci" className="size-4.5 accent-brand" checked={option.weight === 1} onChange={() => patch({ options: draft.options.map((item, i) => ({ ...item, weight: Number(i === index) })) })} />
                        Opsi {LETTERS[index]} adalah kunci
                      </label>
                    ) : (
                      <Field label={`Bobot opsi ${LETTERS[index]}`} error={errors[`options.${index}.weight`]} className="w-40">
                        <Select value={option.weight || ''} onChange={(event) => setOption(index, { weight: Number(event.target.value) })}>
                          <option value="">Pilih</option>
                          {[1, 2, 3, 4, 5].map((value) => <option key={value}>{value}</option>)}
                        </Select>
                      </Field>
                    )}
                    <ImageInput label={`Gambar opsi ${LETTERS[index]}`} value={option} disabled={locked} error={errors[`options.${index}.image_path`]} onChange={(image) => setOption(index, image)} />
                  </div>
                ))}
              </fieldset>

              <Field label="Pembahasan" error={errors.explanation}>
                <Textarea className="font-reading" rows={5} value={draft.explanation} onChange={(event) => patch({ explanation: event.target.value })} />
              </Field>
              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <Field label="Sumber" error={errors.source}><Input value={draft.source} onChange={(event) => patch({ source: event.target.value })} /></Field>
                <Field label="Lisensi" error={errors.license}><Input value={draft.license} onChange={(event) => patch({ license: event.target.value })} /></Field>
              </div>
              {!locked && <Button type="submit" size="sm" className="justify-self-start" loading={save.isPending} disabled={!dirty}>Simpan soal</Button>}
            </fieldset>
          </form>
        </Panel>

        <div className="grid min-w-0 grid-cols-1 gap-5">
          <Panel aria-labelledby="pratinjau" className="grid gap-4">
            <h2 id="pratinjau" className="text-heading font-bold">Pratinjau peserta</h2>
            <QuestionContent question={{ position: 1, content: draft.content || 'Isi soal belum ditulis.', image_url: draft.image_url }} />
            <OptionList
              question={{ position: 1, options: draft.options.map((option, id) => ({ id, content: option.content, image_url: option.image_url })) }}
              value={preview}
              onChange={setPreview}
            />
          </Panel>
          {question && !question.is_private && (
            <Panel aria-label="Tindakan soal" className="grid gap-3">
              {dirty && <p className="text-small text-ink-soft">Simpan dulu sebelum mengajukan atau mengarsipkan.</p>}
              <div className="flex flex-wrap gap-2">
                {manage && (question.status === 'draft' || question.status === 'rejected') && (
                  <Button size="sm" variant="secondary" loading={submit.isPending} disabled={dirty} onClick={() => submit.mutate()}>Ajukan tinjauan</Button>
                )}
                {can(user, 'questions.review') && question.status === 'published' && (
                  <ConfirmButton variant="secondary" label="Arsipkan soal" disabled={dirty} description="Soal tidak akan dipakai di ujian berikutnya." onConfirm={() => api.post(`/admin/questions/${question.id}/archive`).then(refresh, rethrow)} />
                )}
                {manage && (
                  <ConfirmButton label="Hapus soal" description="Soal dikeluarkan dari bank. Tindakan ini tidak bisa dibatalkan." onConfirm={async () => {
                    await api.delete(`/admin/questions/${question.id}`).catch(rethrow)
                    await open('/admin/soal')
                    client.removeQueries({ queryKey: ['admin', `/admin/questions/${question.id}`] })
                    await refresh()
                  }} />
                )}
              </div>
              {submit.errors.content && <p role="alert" className="text-small font-medium text-bad">{submit.errors.content[0]}</p>}
            </Panel>
          )}
        </div>
      </div>

      <ConfirmDialog
        open={blocker.state === 'blocked'}
        onOpenChange={(value) => !value && blocker.reset?.()}
        title="Tinggalkan halaman?"
        description="Perubahan yang belum disimpan akan hilang."
        action="Buang perubahan"
        onConfirm={() => blocker.proceed?.()}
      />
    </div>
  )
}
