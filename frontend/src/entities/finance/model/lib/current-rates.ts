import type { CurrentRateGroup, ExchangeRate } from '../types'

export type CurrentRatesResponse =
  | { data: CurrentRateGroup[] }
  | { data: Record<string, CurrentRateGroup | ExchangeRate[]> }
  | CurrentRateGroup[]
  | Record<string, CurrentRateGroup | ExchangeRate[]>

export function normalizeCurrentRateGroups(response: CurrentRatesResponse): CurrentRateGroup[] {
  const payload = 'data' in response ? response.data : response
  const rawGroups = Array.isArray(payload)
    ? payload
    : Object.entries(payload).map(([currency, value]) => {
        if (Array.isArray(value)) {
          return {
            currency_code: currency,
            bank_rates: value,
          }
        }

        return {
          ...value,
          currency_code: value.currency_code ?? currency,
        }
      })

  return rawGroups.map((group) => {
    const bankRates = extractBankRates(group)
    const currency = group.currency_code

    return {
      key: currency,
      currency_code: currency,
      average_buy_rate: group.average_buy_rate ?? averageRate(bankRates.map((rate) => rate.buy_rate)),
      average_sell_rate: group.average_sell_rate ?? averageRate(bankRates.map((rate) => rate.sell_rate)),
      average_mid_rate: group.average_mid_rate ?? averageRate(bankRates.map((rate) => rate.mid_rate)),
      banks_count:
        group.banks_count ?? new Set(bankRates.map((rate) => rate.bank_slug ?? rate.bank_name).filter(Boolean)).size,
      latest_effective_at: group.latest_effective_at ?? latestEffectiveAt(bankRates),
      bank_rates: bankRates,
    }
  })
}

function extractBankRates(group: CurrentRateGroup | Partial<CurrentRateGroup> | Record<string, unknown>) {
  const maybeGroup = group as Record<string, unknown>
  const rates = maybeGroup.bank_rates ?? maybeGroup.rates ?? maybeGroup.banks

  return Array.isArray(rates) ? (rates as ExchangeRate[]) : []
}

function averageRate(values: Array<string | number | null | undefined>) {
  const numericValues = values.map((value) => Number(value)).filter((value) => Number.isFinite(value))

  if (numericValues.length === 0) {
    return null
  }

  return numericValues.reduce((sum, value) => sum + value, 0) / numericValues.length
}

function latestEffectiveAt(rates: ExchangeRate[]) {
  const latest = rates.reduce<Date | null>((currentLatest, rate) => {
    const date = new Date(rate.effective_at)

    if (Number.isNaN(date.getTime())) {
      return currentLatest
    }

    if (!currentLatest || date > currentLatest) {
      return date
    }

    return currentLatest
  }, null)

  return latest?.toISOString() ?? null
}
