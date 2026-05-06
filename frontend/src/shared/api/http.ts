const API_BASE_URL = import.meta.env.VITE_API_URL ?? '/api'

export class ApiError extends Error {
  readonly status: number
  readonly errors?: Record<string, string[]>

  constructor(message: string, status: number, errors?: Record<string, string[]>) {
    super(message)
    this.status = status
    this.errors = errors
  }
}

type RequestOptions = Omit<RequestInit, 'body'> & {
  body?: unknown
}

export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    ...options,
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...options.headers,
    },
    body: options.body === undefined ? undefined : JSON.stringify(options.body),
  })

  const payload = await readJson(response)

  if (!response.ok) {
    const message = typeof payload?.message === 'string' ? payload.message : 'Request failed'
    const errors = isValidationErrors(payload?.errors) ? payload.errors : undefined

    throw new ApiError(message, response.status, errors)
  }

  return unwrapApiEnvelope(payload) as T
}

async function readJson(response: Response): Promise<Record<string, unknown> | null> {
  const text = await response.text()

  if (!text) {
    return null
  }

  try {
    return JSON.parse(text) as Record<string, unknown>
  } catch {
    return null
  }
}

function isValidationErrors(value: unknown): value is Record<string, string[]> {
  if (typeof value !== 'object' || value === null) {
    return false
  }

  return Object.values(value).every(
    (fieldErrors) =>
      Array.isArray(fieldErrors) && fieldErrors.every((fieldError) => typeof fieldError === 'string'),
  )
}

function unwrapApiEnvelope(payload: Record<string, unknown> | null): unknown {
  if (!isApiEnvelope(payload)) {
    return payload
  }

  const data = payload.data
  const meta = isRecord(payload.meta) ? payload.meta : {}
  const message = typeof payload.message === 'string' ? payload.message : null
  const pagination = isRecord(meta.pagination) ? meta.pagination : null

  if (pagination) {
    return {
      data,
      ...pagination,
      meta,
      message,
    }
  }

  if (Array.isArray(data)) {
    return {
      data,
      meta,
      message,
    }
  }

  if (isRecord(data)) {
    return {
      ...data,
      ...meta,
      meta,
      message,
    }
  }

  return {
    data,
    meta,
    message,
  }
}

function isApiEnvelope(value: unknown): value is Record<string, unknown> {
  return isRecord(value) && typeof value.success === 'boolean' && 'data' in value && 'meta' in value
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}
