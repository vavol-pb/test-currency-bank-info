export type QueryValue = string | number | string[] | null | undefined

export function createSearchParams(params: Record<string, QueryValue>) {
  const searchParams = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (Array.isArray(value)) {
      if (value.length > 0) {
        searchParams.set(key, value.join(','))
      }
    } else if (value !== null && value !== undefined && value !== '') {
      searchParams.set(key, String(value))
    }
  })

  return searchParams
}
