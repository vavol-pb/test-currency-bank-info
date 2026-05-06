export interface Bank {
  id: number
  slug: string
  name: string
  description: string | null
  logo_url: string | null
  rating: number | null
  phone: string | null
  email: string | null
  legal_address: string | null
  website_url: string | null
  is_active: boolean | number
  created_at: string | null
  updated_at: string | null
  branches_count?: number
  current_rates_count?: number
}

export interface Currency {
  id: number
  code: string
  name: string
  symbol: string | null
}

export interface ExchangeRate {
  id: number
  bank_id: number | null
  rate_type: string
  buy_rate: string | number | null
  sell_rate: string | number | null
  official_rate: string | number | null
  mid_rate: string | number | null
  effective_at: string
  fetched_at: string
  currency_code: string
  source_code: string
  bank_slug: string | null
  bank_name: string | null
}

export interface BankBranch {
  id: number
  name: string
  address: string | null
  latitude: number | null
  longitude: number | null
  phone: string | null
  last_synced_at: string | null
  distance_km?: number
  bank_id?: number
  bank_slug?: string
  bank_name?: string
  bank_logo_url?: string | null
}

export interface BankDetails {
  bank: Bank & Record<string, unknown>
  current_rates: ExchangeRate[]
  branches: BankBranch[]
}

export interface StatisticsChart {
  labels: string[]
  datasets: Array<{
    label: string
    data: Array<string | number | null>
  }>
}

export interface CurrentRateGroup {
  key: string
  currency_code: string
  average_buy_rate: string | number | null
  average_sell_rate: string | number | null
  average_mid_rate: string | number | null
  banks_count: number
  latest_effective_at: string | null
  bank_rates: ExchangeRate[]
}

export interface PaginatedResponse<T> {
  data: T[]
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export type ChartSource = 'average' | 'nbu'

export interface ChartFilters {
  date_from: string
  date_to: string
  source: ChartSource
  currency?: string | string[] | null
}

export interface NearestBranchesFilters {
  latitude: number
  longitude: number
  bank?: string | null
  radius_km?: number | null
  limit?: number | null
  page?: number | null
  per_page?: number | null
}

export interface NearestBranchesResponse {
  count?: number
  data: BankBranch[] | NearestBranchesPayload
  current_page?: number
  last_page?: number
  per_page?: number
  total?: number
  meta?: {
    count?: number
    pagination?: {
      current_page: number
      last_page: number
      per_page: number
      total: number
    }
  }
}

export interface NearestBranchesPayload {
  data: BankBranch[]
  map?: {
    center: {
      latitude: number
      longitude: number
    }
  }
}

export interface RatesFilters {
  bank?: string | string[] | null
  currency?: string | string[] | null
}
