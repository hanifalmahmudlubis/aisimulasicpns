import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { ApiError } from '@/lib/api'
import type { SavedAnswer } from '@/lib/types'
import { AnswerStore, type AnswerPayload } from './answer-store'

function memory(initial: Record<string, string> = {}) {
  const data = new Map(Object.entries(initial))
  return { data, getItem: (key: string) => data.get(key) ?? null, setItem: (key: string, value: string) => void data.set(key, value), removeItem: (key: string) => void data.delete(key) }
}

/** Server tiruan dengan aturan revisi yang sama dengan SaveAnswer.php. */
function server() {
  const rows = new Map<number, SavedAnswer>()
  const calls: [number, AnswerPayload][] = []
  let failures: (ApiError | 'lost')[] = []
  return {
    rows,
    calls,
    fail: (...errors: (ApiError | 'lost')[]) => { failures = errors },
    send: async (position: number, payload: AnswerPayload) => {
      calls.push([position, payload])
      const failure = failures.shift()
      if (failure instanceof ApiError) throw failure
      const row = rows.get(position) ?? { position, selected_option_id: null, is_flagged: false, revision: 0, feedback: null }
      if (payload.revision > row.revision) rows.set(position, { ...row, selected_option_id: payload.option_id, is_flagged: payload.is_flagged, revision: payload.revision })
      if (failure === 'lost') throw new ApiError(0, 'putus') // Tersimpan, tetapi responsnya hilang.
      return rows.get(position) ?? row
    },
  }
}

const questions = [1, 2, 3].map((position) => ({ position, selected_option_id: null, is_flagged: false, revision: 0 }))
const offline = () => new ApiError(0, 'putus')

describe('AnswerStore', () => {
  beforeEach(() => void vi.useFakeTimers())
  afterEach(() => void vi.useRealTimers())

  function setup(storage = memory(), api = server()) {
    const onEnded = vi.fn()
    return { api, storage, onEnded, store: new AnswerStore({ sessionId: 's', questions, send: api.send, onEnded, storage }) }
  }

  it('menyimpan lalu mengosongkan salinan lokal', async () => {
    const { store, api, storage } = setup()
    store.change(1, { option: 10 }, 12.4)
    expect(store.getSnapshot().state).toBe('saving')
    expect(storage.data.size).toBe(1)
    await vi.runAllTimersAsync()

    expect(api.rows.get(1)).toMatchObject({ selected_option_id: 10, revision: 1 })
    expect(api.calls[0][1].seconds_spent).toBe(12)
    expect(store.getSnapshot().state).toBe('saved')
    expect(storage.data.size).toBe(0)
  })

  it('mencoba lagi saat koneksi putus dan tidak menghitung waktu dua kali', async () => {
    const { store, api } = setup()
    api.fail(offline(), 'lost', new ApiError(500, 'x'))
    store.change(2, { option: 20 }, 5)
    await vi.advanceTimersByTimeAsync(0)
    expect(store.getSnapshot().state).toBe('offline')
    await vi.runAllTimersAsync()

    expect(api.calls.map(([, payload]) => payload.revision)).toEqual([1, 1, 1, 1])
    expect(store.getSnapshot().state).toBe('saved')
    expect(store.getSnapshot().answers.get(2)).toMatchObject({ option: 20, seconds: 0, dirty: false })
  })

  it('mengirim pilihan terakhir bila diubah saat pengiriman berlangsung', async () => {
    const { store, api } = setup()
    store.change(1, { option: 10 })
    store.change(1, { option: 11 })
    store.change(1, { flagged: true })
    await vi.runAllTimersAsync()

    expect(api.rows.get(1)).toMatchObject({ selected_option_id: 11, is_flagged: true, revision: 3 })
  })

  it('memulihkan jawaban yang belum terkirim setelah halaman dimuat ulang', async () => {
    const first = setup()
    first.api.fail(offline(), offline(), offline(), offline())
    first.store.change(3, { option: 30 }, 7)
    await vi.advanceTimersByTimeAsync(10)
    first.store.stop()

    const second = setup(first.storage)
    expect(second.store.getSnapshot().answers.get(3)).toMatchObject({ option: 30, dirty: true })
    second.store.start()
    await vi.runAllTimersAsync()
    expect(second.api.rows.get(3)?.selected_option_id).toBe(30)
    expect(first.storage.data.size).toBe(0)
  })

  it('mengabaikan salinan lokal yang lebih tua daripada server', () => {
    const storage = memory({ 'kisi:jawaban:s': JSON.stringify([[1, { option: 1, flagged: false, revision: 2, seconds: 0, dirty: true }]]) })
    const store = new AnswerStore({ sessionId: 's', questions: [{ position: 1, selected_option_id: 9, is_flagged: false, revision: 5 }], send: server().send, onEnded: vi.fn(), storage })
    expect(store.getSnapshot().answers.get(1)).toMatchObject({ option: 9, dirty: false })
  })

  it('menang atas tab lain bila pilihannya lebih baru di layar ini', async () => {
    const { store, api } = setup()
    api.rows.set(1, { position: 1, selected_option_id: 99, is_flagged: false, revision: 8, feedback: null })
    store.change(1, { option: 10 })
    await vi.runAllTimersAsync()

    expect(api.rows.get(1)).toMatchObject({ selected_option_id: 10, revision: 9 })
    expect(store.hasPending).toBe(false)
  })

  it('berhenti dan memberi tahu saat sesi selesai, tanpa membuang salinan lokal', async () => {
    const { store, api, onEnded, storage } = setup()
    api.fail(new ApiError(409, 'selesai', 'session_finished'))
    store.change(1, { option: 10 })
    store.change(2, { option: 20 })
    await vi.runAllTimersAsync()

    expect(onEnded).toHaveBeenCalledOnce()
    expect(api.calls).toHaveLength(1)
    expect(storage.data.size).toBe(1)
  })

  it('tidak tersumbat oleh kiriman yang ditolak', async () => {
    const { store, api } = setup()
    api.fail(new ApiError(422, 'opsi salah'))
    store.change(1, { option: 777 })
    store.change(2, { option: 20 })
    await vi.runAllTimersAsync()

    expect(api.rows.get(2)?.selected_option_id).toBe(20)
    expect(store.hasPending).toBe(false)
  })

  it('flush menunggu antrean kosong, tetapi tidak selamanya', async () => {
    const { store, api } = setup()
    store.change(1, { option: 10 })
    const done = vi.fn()
    void store.flush(3000).then(done)
    await vi.advanceTimersByTimeAsync(1)
    expect(done).toHaveBeenCalled()

    api.fail(...Array.from({ length: 20 }, offline))
    store.change(2, { option: 20 })
    const late = vi.fn()
    void store.flush(3000).then(late)
    await vi.advanceTimersByTimeAsync(2900)
    expect(late).not.toHaveBeenCalled()
    await vi.advanceTimersByTimeAsync(200)
    expect(late).toHaveBeenCalled()
    store.stop()
  })
})
