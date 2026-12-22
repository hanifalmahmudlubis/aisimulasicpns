import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { MessageCircleQuestion, SendHorizontal } from 'lucide-react'
import { useState, type ReactNode } from 'react'
import { AiText } from '@/components/markdown'
import { Button } from '@/components/ui/button'
import { ErrorState, Panel, Skeleton } from '@/components/ui/display'
import { Field, Textarea } from '@/components/ui/field'
import { api, ApiError } from '@/lib/api'
import type { AiMessage } from '@/lib/types'
import { cn } from '@/lib/utils'

type Thread = { messages: AiMessage[]; remaining_today: number }

const SUGGESTIONS = ['Mengapa jawabannya itu?', 'Di mana letak keliru pilihan saya?', 'Apa cara cepat mengenali soal seperti ini?']

/** Hanya ada di halaman pembahasan. Server menolak diskusi selama tes belum selesai. */
export function Discussion({ sessionId, position }: { sessionId: string; position: number }) {
  const [open, setOpen] = useState(false)
  return (
    <Panel>
      <h2 className="flex items-center gap-2 text-heading font-bold"><MessageCircleQuestion className="size-5 text-brand" strokeWidth={1.75} aria-hidden />Diskusi dengan AI</h2>
      {open ? <Conversation sessionId={sessionId} position={position} /> : (
        <div className="mt-2 grid justify-items-start gap-4">
          <p className="text-ink-soft">Tanyakan mengapa sebuah opsi benar atau salah. AI melihat soal, kunci, dan jawaban Anda, tetapi tidak nama atau email Anda.</p>
          <Button variant="secondary" onClick={() => setOpen(true)}>Mulai diskusi</Button>
        </div>
      )}
    </Panel>
  )
}

function Conversation({ sessionId, position }: { sessionId: string; position: number }) {
  const client = useQueryClient()
  const path = `/exam-sessions/${sessionId}/answers/${position}/discussion`
  const key = ['discussion', sessionId, position]
  const [draft, setDraft] = useState('')
  const thread = useQuery({ queryKey: key, queryFn: () => api.get<Thread>(path), staleTime: Infinity })
  const ask = useMutation({
    mutationFn: (message: string) => api.post<AiMessage>(path, { message }),
    onSuccess: (reply, message) => {
      setDraft('')
      client.setQueryData<Thread>(key, (old) => old && {
        messages: [...old.messages, { id: -reply.id, role: 'user', content: message, created_at: reply.created_at }, reply],
        remaining_today: Math.max(0, old.remaining_today - 1),
      })
    },
  })

  if (thread.error) return <ErrorState className="mt-4" error={thread.error} onRetry={() => void thread.refetch()} />
  if (!thread.data) return <Skeleton className="mt-4 h-24" />
  const { messages, remaining_today: remaining } = thread.data
  const send = (message: string) => message.trim() && !ask.isPending && ask.mutate(message.trim())

  return (
    <div className="mt-4 grid gap-5">
      {messages.length > 0 && (
        <ol aria-label="Percakapan" className="grid gap-4">
          {messages.map((message) => <Bubble key={message.id} mine={message.role === 'user'}>{message.role === 'user' ? message.content : <AiText>{message.content}</AiText>}</Bubble>)}
          {ask.isPending && <Bubble mine>{ask.variables}</Bubble>}
        </ol>
      )}
      <div role="status">{ask.isPending && <p className="animate-pulse text-small text-ink-soft">AI sedang menulis jawaban</p>}</div>
      {ask.error && <p role="alert" className="text-small font-medium text-bad">{ask.error instanceof ApiError ? ask.error.message : 'Gagal mengirim.'} Pertanyaan Anda masih ada di kolom di bawah.</p>}

      {remaining === 0 ? <p className="text-small text-ink-soft">Batas diskusi hari ini sudah habis. Kembali lagi besok.</p> : (
        <>
          {messages.length === 0 && !ask.isPending && (
            <div className="flex flex-wrap gap-2">{SUGGESTIONS.map((text) => <Button key={text} variant="secondary" size="sm" className="h-auto min-h-9 py-1.5 whitespace-normal" onClick={() => { setDraft(text); send(text) }}>{text}</Button>)}</div>
          )}
          <form onSubmit={(event) => { event.preventDefault(); send(draft) }} className="grid gap-3">
            <Field label="Pertanyaan Anda" hint={`Sisa ${remaining} pertanyaan hari ini. AI bisa keliru; bandingkan dengan pembahasan.`}>
              <Textarea
                value={draft}
                onChange={(event) => setDraft(event.target.value)}
                onKeyDown={(event) => { if (event.key === 'Enter' && !event.shiftKey && !event.nativeEvent.isComposing) { event.preventDefault(); send(draft) } }}
                maxLength={1000}
                className="min-h-20"
              />
            </Field>
            <Button type="submit" loading={ask.isPending} disabled={!draft.trim()} className="justify-self-start"><SendHorizontal aria-hidden />Kirim pertanyaan</Button>
          </form>
        </>
      )}
    </div>
  )
}

const Bubble = ({ mine, children }: { mine: boolean; children: ReactNode }) => (
  <li className={cn('max-w-[72ch]', mine && 'justify-self-end rounded-panel bg-brand-wash px-4 py-2.5')}>
    <span className="sr-only">{mine ? 'Anda' : 'AI'}: </span>
    {mine ? <span className="whitespace-pre-wrap">{children}</span> : children}
  </li>
)
