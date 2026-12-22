import { ApiError } from '@/lib/api'
import type { AttemptQuestion, SavedAnswer } from '@/lib/types'

export type AnswerPayload = { option_id: number | null; is_flagged: boolean; revision: number; seconds_spent: number }
export type LocalAnswer = { option: number | null; flagged: boolean; revision: number; seconds: number; dirty: boolean }
export type SaveState = 'saved' | 'saving' | 'offline'
type Snapshot = { answers: ReadonlyMap<number, LocalAnswer>; state: SaveState }
type Storage = Pick<globalThis.Storage, 'getItem' | 'setItem' | 'removeItem'>

const RETRY_MS = [1000, 2000, 4000, 8000, 15_000]

export const storageKey = (sessionId: string) => `kisi:jawaban:${sessionId}`

/**
 * Jawaban di layar dan antrean pengirimannya.
 *
 * Setiap perubahan ditulis ke localStorage lebih dulu, lalu dikirim satu per satu dengan `revision` yang naik.
 * Jadi refresh, tab yang tertutup, atau koneksi putus tidak menghilangkan jawaban, dan kiriman ulang tidak merusak apa pun.
 */
export class AnswerStore {
  private readonly key: string
  private readonly send: (position: number, payload: AnswerPayload) => Promise<SavedAnswer>
  private readonly onEnded: (error: ApiError) => void
  private readonly storage: Storage
  private readonly answers: Map<number, LocalAnswer>
  private readonly listeners = new Set<() => void>()
  private snapshot: Snapshot
  private running: Promise<void> | null = null
  private wake: (() => void) | null = null
  private failures = 0
  private stopped = false

  constructor(options: {
    sessionId: string
    questions: Pick<AttemptQuestion, 'position' | 'selected_option_id' | 'is_flagged' | 'revision'>[]
    send: (position: number, payload: AnswerPayload) => Promise<SavedAnswer>
    onEnded: (error: ApiError) => void
    storage?: Storage
  }) {
    this.key = storageKey(options.sessionId)
    this.send = options.send
    this.onEnded = options.onEnded
    this.storage = options.storage ?? localStorage
    this.answers = new Map(options.questions.map((question) => [question.position, {
      option: question.selected_option_id, flagged: question.is_flagged, revision: question.revision, seconds: 0, dirty: false,
    }]))
    this.restore()
    this.snapshot = this.take('saved')
  }

  subscribe = (listener: () => void) => {
    this.listeners.add(listener)
    return () => this.listeners.delete(listener)
  }

  getSnapshot = () => this.snapshot

  get hasPending() {
    return [...this.answers.values()].some((answer) => answer.dirty)
  }

  change(position: number, patch: { option?: number | null; flagged?: boolean }, seconds = 0) {
    const answer = this.answers.get(position)
    if (!answer || this.stopped) return
    this.answers.set(position, { ...answer, ...patch, seconds: answer.seconds + seconds, revision: answer.revision + 1, dirty: true })
    this.persist()
    this.emit('saving')
    this.start()
  }

  /** Kirim semua yang tertunda. Selesai saat antrean kosong atau batas waktu habis. */
  async flush(timeoutMs: number): Promise<void> {
    if (!this.hasPending) return
    this.start()
    this.wake?.()
    await Promise.race([this.running, new Promise((resolve) => setTimeout(resolve, timeoutMs))])
  }

  start() {
    this.running ??= this.drain().finally(() => { this.running = null })
  }

  /** Coba lagi sekarang, misalnya saat koneksi kembali. */
  retryNow = () => {
    this.wake?.()
    if (this.hasPending) this.start()
  }

  stop() {
    this.stopped = true
    this.wake?.()
  }

  clear() {
    this.stop()
    this.storage.removeItem(this.key)
  }

  private async drain() {
    let entry: [number, LocalAnswer] | undefined
    while (!this.stopped && (entry = [...this.answers].find(([, answer]) => answer.dirty))) {
      const [position, sent] = entry
      try {
        const saved = await this.send(position, { option_id: sent.option, is_flagged: sent.flagged, revision: sent.revision, seconds_spent: Math.min(7200, Math.round(sent.seconds)) })
        this.failures = 0
        this.settle(position, sent, saved)
      } catch (error) {
        if (!(error instanceof ApiError)) throw error
        if (error.status === 401 || (error.status === 409 && error.code !== 'answer_locked')) {
          // Sesi ujian atau sesi masuk berakhir. Salinan lokal disimpan untuk percobaan berikutnya.
          this.stopped = true
          this.onEnded(error)
          return
        }
        if (error.status === 422 || error.status === 404 || error.code === 'answer_locked') {
          this.update(position, { dirty: false }) // Tidak akan pernah diterima; jangan menyumbat antrean.
          continue
        }
        this.emit('offline')
        await this.pause(RETRY_MS[Math.min(this.failures++, RETRY_MS.length - 1)])
      }
    }
    if (!this.stopped) this.emit('saved')
  }

  private settle(position: number, sent: LocalAnswer, saved: SavedAnswer) {
    const now = this.answers.get(position)!
    const seconds = Math.max(0, now.seconds - sent.seconds)
    const overtaken = saved.revision > sent.revision || saved.selected_option_id !== sent.option || saved.is_flagged !== sent.flagged

    if (overtaken) {
      // Tab atau perangkat lain sudah menulis. Pilihan terakhir di layar ini yang menang, dengan revisi yang lebih baru.
      this.update(position, { revision: Math.max(now.revision, saved.revision) + 1, dirty: true })
    } else {
      this.update(position, { seconds, dirty: now.revision !== sent.revision })
    }
    this.emit(this.hasPending ? 'saving' : 'saved')
  }

  private update(position: number, patch: Partial<LocalAnswer>) {
    this.answers.set(position, { ...this.answers.get(position)!, ...patch })
    this.persist()
  }

  private pause(ms: number) {
    return new Promise<void>((resolve) => {
      const done = () => {
        clearTimeout(timer)
        this.wake = null
        resolve()
      }
      const timer = setTimeout(done, ms)
      this.wake = done
    })
  }

  private restore() {
    try {
      const saved = JSON.parse(this.storage.getItem(this.key) ?? '[]') as [number, LocalAnswer][]
      for (const [position, local] of saved) {
        const server = this.answers.get(position)
        if (server && local.revision > server.revision) this.answers.set(position, { ...local, dirty: true })
      }
    } catch {
      this.storage.removeItem(this.key)
    }
  }

  private persist() {
    const pending = [...this.answers].filter(([, answer]) => answer.dirty)
    try {
      if (pending.length) this.storage.setItem(this.key, JSON.stringify(pending))
      else this.storage.removeItem(this.key)
    } catch {
      // Penyimpanan penuh atau diblokir (mode privat): antrean di memori tetap berjalan.
    }
  }

  private take(state: SaveState): Snapshot {
    return { answers: new Map(this.answers), state }
  }

  private emit(state: SaveState) {
    this.snapshot = this.take(state)
    this.listeners.forEach((listener) => listener())
  }
}
