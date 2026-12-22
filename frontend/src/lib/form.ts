import { useMutation } from '@tanstack/react-query'
import type { FormEvent } from 'react'
import { toast } from 'sonner'
import { ApiError } from './api'

/** Kirim formulir: kesalahan kolom dari server tampil di kolomnya, sisanya lewat toast. */
export function useSubmit<T, V = void>(action: (values: V) => Promise<T>, options: { onSuccess?: (data: T, values: V) => unknown; success?: string } = {}) {
  const mutation = useMutation({
    mutationFn: action,
    onSuccess: (data, values) => {
      if (options.success) toast.success(options.success)
      return options.onSuccess?.(data, values)
    },
    onError: (error) => {
      if (!(error instanceof ApiError && Object.keys(error.errors).length)) toastError(error)
    },
  })

  return { ...mutation, errors: mutation.error instanceof ApiError ? mutation.error.errors : ({} as Record<string, string[]>) }
}

export function toastError(error: unknown) {
  toast.error(error instanceof ApiError ? error.message : 'Terjadi kesalahan. Coba lagi.')
}

/** Isi formulir sebagai objek string. */
export function formValues(event: FormEvent<HTMLFormElement>) {
  event.preventDefault()
  return Object.fromEntries(new FormData(event.currentTarget)) as Record<string, string>
}
