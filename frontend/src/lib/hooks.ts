import { useEffect, useRef, useState } from 'react'

/** Pemanggil interval selalu memakai fungsi terbaru tanpa memasang ulang interval. */
export function useLatest<T>(value: T) {
  const ref = useRef(value)
  useEffect(() => { ref.current = value })
  return ref
}

export function useTitle(title: string) {
  useEffect(() => { document.title = `${title} · Kisi` }, [title])
}

/** Setelan tampilan di peramban ini saja. */
export function useLocalSetting(key: string, initial: number) {
  const [value, setValue] = useState<number>(() => {
    try {
      return JSON.parse(localStorage.getItem(key) ?? 'null') ?? initial
    } catch {
      return initial
    }
  })

  return [value, (next: number) => {
    setValue(next)
    try {
      localStorage.setItem(key, JSON.stringify(next))
    } catch {
      // Mode privat: setelan berlaku sampai halaman ditutup.
    }
  }] as const
}
