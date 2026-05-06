export interface MapPoint {
  latitude: number
  longitude: number
}

export interface WorldPoint {
  x: number
  y: number
}

export interface MapSize {
  width: number
  height: number
}

export interface MapBounds {
  minLat: number
  maxLat: number
  minLng: number
  maxLng: number
}

export interface MapTile {
  key: string
  left: number
  top: number
  url: string
}

export type ViewportChangeReason = 'resize' | 'pan' | 'zoom'

export interface BranchMapViewportPayload {
  center: MapPoint
  zoom: number
  bounds: {
    north: number
    south: number
    east: number
    west: number
  }
  radiusKm: number
  size: MapSize
  reason: ViewportChangeReason
}

export interface BranchMapMarkerPoint {
  latitude: number | string | null
  longitude: number | string | null
}

export const maxZoom = 18
export const minZoom = 3
export const minUserLocationZoom = 13
export const tileSize = 256

export function getTiles(center: MapPoint, zoom: number, mapSize: MapSize): MapTile[] {
  if (mapSize.width === 0 || mapSize.height === 0) {
    return []
  }

  const centerPixel = latLngToPixel(center, zoom)
  const startX = centerPixel.x - mapSize.width / 2
  const startY = centerPixel.y - mapSize.height / 2
  const firstTileX = Math.floor(startX / tileSize)
  const lastTileX = Math.floor((startX + mapSize.width) / tileSize)
  const firstTileY = Math.floor(startY / tileSize)
  const lastTileY = Math.floor((startY + mapSize.height) / tileSize)
  const maxTile = 2 ** zoom
  const result: MapTile[] = []

  for (let x = firstTileX; x <= lastTileX; x += 1) {
    for (let y = firstTileY; y <= lastTileY; y += 1) {
      if (y < 0 || y >= maxTile) {
        continue
      }

      const wrappedX = ((x % maxTile) + maxTile) % maxTile

      result.push({
        key: `${zoom}-${x}-${y}`,
        left: x * tileSize - startX,
        top: y * tileSize - startY,
        url: `https://tile.openstreetmap.org/${zoom}/${wrappedX}/${y}.png`,
      })
    }
  }

  return result
}

export function getBounds(mapPoints: MapPoint[]): MapBounds {
  const points = mapPoints.map((point) => ({
    latitude: clampLatitude(point.latitude),
    longitude: point.longitude,
  }))

  if (points.length === 0) {
    return { minLat: 0, maxLat: 1, minLng: 0, maxLng: 1 }
  }

  const latitudes = points.map((point) => point.latitude)
  const longitudes = points.map((point) => point.longitude)
  const minLat = Math.min(...latitudes)
  const maxLat = Math.max(...latitudes)
  const minLng = Math.min(...longitudes)
  const maxLng = Math.max(...longitudes)
  const latPadding = Math.max((maxLat - minLat) * 0.12, 0.01)
  const lngPadding = Math.max((maxLng - minLng) * 0.12, 0.01)

  return {
    minLat: minLat - latPadding,
    maxLat: maxLat + latPadding,
    minLng: minLng - lngPadding,
    maxLng: maxLng + lngPadding,
  }
}

export function getMarkerStyle(point: BranchMapMarkerPoint, center: MapPoint, zoom: number, mapSize: MapSize) {
  const markerPixel = latLngToPixel(
    {
      latitude: Number(point.latitude),
      longitude: Number(point.longitude),
    },
    zoom,
  )
  const centerPixel = latLngToPixel(center, zoom)
  const left = mapSize.width / 2 + markerPixel.x - centerPixel.x
  const top = mapSize.height / 2 + markerPixel.y - centerPixel.y

  return {
    left: `${left}px`,
    top: `${top}px`,
  }
}

export function getFitZoom(bounds: MapBounds, mapSize: MapSize) {
  for (let candidateZoom = maxZoom; candidateZoom >= minZoom; candidateZoom -= 1) {
    const northWest = latLngToPixel({ latitude: bounds.maxLat, longitude: bounds.minLng }, candidateZoom)
    const southEast = latLngToPixel({ latitude: bounds.minLat, longitude: bounds.maxLng }, candidateZoom)
    const width = Math.abs(southEast.x - northWest.x)
    const height = Math.abs(southEast.y - northWest.y)

    if (width <= mapSize.width * 0.82 && height <= mapSize.height * 0.82) {
      return candidateZoom
    }
  }

  return minZoom
}

export function getFitZoomFromCenter(mapPoints: MapPoint[], mapCenter: MapPoint, mapSize: MapSize) {
  for (let candidateZoom = maxZoom; candidateZoom >= minZoom; candidateZoom -= 1) {
    const centerPixel = latLngToPixel(mapCenter, candidateZoom)
    const fits = mapPoints.every((point) => {
      const pointPixel = latLngToPixel(point, candidateZoom)

      return (
        Math.abs(pointPixel.x - centerPixel.x) <= mapSize.width * 0.42 &&
        Math.abs(pointPixel.y - centerPixel.y) <= mapSize.height * 0.42
      )
    })

    if (fits) {
      return candidateZoom
    }
  }

  return minZoom
}

export function getViewportPayload(
  center: MapPoint,
  zoom: number,
  mapSize: MapSize,
  reason: ViewportChangeReason,
): BranchMapViewportPayload {
  const halfWidth = mapSize.width / 2
  const halfHeight = mapSize.height / 2
  const centerPixel = latLngToPixel(center, zoom)
  const northWest = pixelToLatLng({ x: centerPixel.x - halfWidth, y: centerPixel.y - halfHeight }, zoom)
  const southEast = pixelToLatLng({ x: centerPixel.x + halfWidth, y: centerPixel.y + halfHeight }, zoom)
  const mapCenter = {
    latitude: center.latitude,
    longitude: center.longitude,
  }
  const radiusKm = Math.max(
    getDistanceKm(mapCenter, northWest),
    getDistanceKm(mapCenter, {
      latitude: northWest.latitude,
      longitude: southEast.longitude,
    }),
    getDistanceKm(mapCenter, southEast),
    getDistanceKm(mapCenter, {
      latitude: southEast.latitude,
      longitude: northWest.longitude,
    }),
  )

  return {
    center: mapCenter,
    zoom,
    bounds: {
      north: northWest.latitude,
      south: southEast.latitude,
      east: southEast.longitude,
      west: northWest.longitude,
    },
    radiusKm,
    size: {
      width: mapSize.width,
      height: mapSize.height,
    },
    reason,
  }
}

export function getDistanceKm(first: MapPoint, second: MapPoint) {
  const earthRadiusKm = 6371
  const latDelta = toRadians(second.latitude - first.latitude)
  const lngDelta = toRadians(second.longitude - first.longitude)
  const firstLat = toRadians(first.latitude)
  const secondLat = toRadians(second.latitude)
  const haversine =
    Math.sin(latDelta / 2) ** 2 + Math.cos(firstLat) * Math.cos(secondLat) * Math.sin(lngDelta / 2) ** 2

  return earthRadiusKm * 2 * Math.atan2(Math.sqrt(haversine), Math.sqrt(1 - haversine))
}

export function latLngToPixel(point: MapPoint, mapZoom: number): WorldPoint {
  const scale = tileSize * 2 ** mapZoom
  const latitude = clampLatitude(point.latitude)
  const sinLatitude = Math.sin((latitude * Math.PI) / 180)

  return {
    x: ((point.longitude + 180) / 360) * scale,
    y: (0.5 - Math.log((1 + sinLatitude) / (1 - sinLatitude)) / (4 * Math.PI)) * scale,
  }
}

export function pixelToLatLng(point: WorldPoint, mapZoom: number): MapPoint {
  const scale = tileSize * 2 ** mapZoom
  const longitude = (point.x / scale) * 360 - 180
  const latitudeRad = Math.atan(Math.sinh(Math.PI * (1 - (2 * point.y) / scale)))

  return {
    latitude: (latitudeRad * 180) / Math.PI,
    longitude,
  }
}

export function clampLatitude(latitude: number) {
  return Math.min(Math.max(latitude, -85.05112878), 85.05112878)
}

function toRadians(value: number) {
  return (value * Math.PI) / 180
}
