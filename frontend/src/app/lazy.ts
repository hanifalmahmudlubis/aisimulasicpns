import type { ComponentType } from 'react'

/** Muat halaman saat dibuka saja. Modul mengekspor halaman dengan nama. */
export function page<K extends string>(load: () => Promise<Record<K, ComponentType>>, name: K) {
  return async () => ({ Component: (await load())[name] })
}
