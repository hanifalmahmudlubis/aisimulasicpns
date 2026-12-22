export class ApiError extends Error {
  status: number
  code?: string
  errors: Record<string, string[]>

  constructor(status: number, message: string, code?: string, errors: Record<string, string[]> = {}) {
    super(message)
    this.status = status
    this.code = code
    this.errors = errors
  }
}

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
type Query = Record<string, string | number | boolean | null | undefined>

const OFFLINE = 'Tidak bisa terhubung ke server. Periksa koneksi internet Anda.'

function csrfToken() {
  const cookie = document.cookie.split('; ').find((row) => row.startsWith('XSRF-TOKEN='))
  return cookie && decodeURIComponent(cookie.slice('XSRF-TOKEN='.length))
}

async function send(method: Method, path: string, body: unknown, init: RequestInit): Promise<Response> {
  if (method !== 'GET' && !csrfToken()) await fetch('/sanctum/csrf-cookie')
  const isForm = body instanceof FormData

  return fetch(`/api/v1${path}`, {
    ...init,
    method,
    headers: {
      Accept: 'application/json',
      ...(body !== undefined && !isForm && { 'Content-Type': 'application/json' }),
      ...(method !== 'GET' && { 'X-XSRF-TOKEN': csrfToken() ?? '' }),
    },
    body: body === undefined ? undefined : isForm ? body : JSON.stringify(body),
  })
}

/** Mengembalikan seluruh badan respons. Status 0 berarti jaringan terputus. */
async function request<T>(method: Method, path: string, body?: unknown, init: RequestInit = {}): Promise<T> {
  let response: Response
  try {
    response = await send(method, path, body, init)
    if (response.status === 419) {
      // Token CSRF kedaluwarsa, misalnya setelah laptop lama tertidur.
      await fetch('/sanctum/csrf-cookie')
      response = await send(method, path, body, init)
    }
  } catch {
    throw new ApiError(0, OFFLINE)
  }

  const json = response.status === 204 ? undefined : await response.json().catch(() => undefined)
  if (!response.ok) {
    throw new ApiError(response.status, json?.message || `Terjadi kesalahan di server (${response.status}).`, json?.code, json?.errors)
  }
  return json as T
}

export function query(params: Query = {}) {
  const search = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== null && value !== '') search.set(key, String(value))
  }
  return search.size ? `?${search}` : ''
}

export type Page<T> = { data: T[]; meta: { current_page: number; last_page: number; per_page: number; total: number } }

const unwrap = async <T>(response: Promise<{ data: T } | undefined>) => (await response)?.data as T

export const api = {
  get: <T>(path: string, params?: Query) => unwrap<T>(request('GET', path + query(params))),
  page: <T>(path: string, params?: Query) => request<Page<T>>('GET', path + query(params)),
  post: <T = void>(path: string, body?: unknown, init?: RequestInit) => unwrap<T>(request('POST', path, body, init)),
  put: <T = void>(path: string, body: unknown, init?: RequestInit) => unwrap<T>(request('PUT', path, body, init)),
  patch: <T = void>(path: string, body: unknown) => unwrap<T>(request('PATCH', path, body)),
  delete: <T = void>(path: string) => unwrap<T>(request('DELETE', path)),
}
