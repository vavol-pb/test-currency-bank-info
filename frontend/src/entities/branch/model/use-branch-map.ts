import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import type { ComponentPublicInstance, Ref } from 'vue'
import type { BankBranch } from '@/entities/finance'
import {
  getBounds,
  getDistanceKm,
  getFitZoom,
  getFitZoomFromCenter,
  getMarkerStyle,
  getTiles,
  getViewportPayload,
  latLngToPixel,
  maxZoom,
  minUserLocationZoom,
  minZoom,
  pixelToLatLng,
} from './map'
import type { BranchMapMarkerPoint, BranchMapViewportPayload, MapPoint, ViewportChangeReason } from './map'

interface BranchMapOptions {
  branches: Ref<BankBranch[]>
  userLocation: Ref<MapPoint | null | undefined>
  emitViewportChange: (payload: BranchMapViewportPayload) => void
}

export function useBranchMap(options: BranchMapOptions) {
  const mapElement = ref<HTMLElement | null>(null)
  const mapSize = reactive({ width: 0, height: 0 })
  const center = reactive({ latitude: 50.4501, longitude: 30.5234 })
  const zoom = ref(12)
  const hasUserMovedMap = ref(false)
  const drag = reactive({
    active: false,
    pointerId: 0,
    startX: 0,
    startY: 0,
    centerPixel: { x: 0, y: 0 },
  })
  let resizeObserver: ResizeObserver | null = null
  let viewportEmitTimer: ReturnType<typeof window.setTimeout> | null = null

  const visibleBranches = computed(() =>
    options.branches.value
      .filter((branch) => branch.latitude !== null && branch.longitude !== null)
      .slice(0, 120),
  )

  const points = computed<MapPoint[]>(() => [
    ...visibleBranches.value.map((branch) => ({
      latitude: Number(branch.latitude),
      longitude: Number(branch.longitude),
    })),
    ...(options.userLocation.value ? [options.userLocation.value] : []),
  ])

  const tiles = computed(() => getTiles(center, zoom.value, mapSize))

  function setMapElement(element: Element | ComponentPublicInstance | null) {
    mapElement.value = element instanceof HTMLElement ? element : null
  }

  onMounted(() => {
    if (!mapElement.value) {
      return
    }

    resizeObserver = new ResizeObserver(([entry]) => {
      mapSize.width = entry.contentRect.width
      mapSize.height = entry.contentRect.height

      if (!hasUserMovedMap.value) {
        fitToMarkers()
      }

      scheduleViewportChange('resize')
    })
    resizeObserver.observe(mapElement.value)
  })

  onBeforeUnmount(() => {
    resizeObserver?.disconnect()

    if (viewportEmitTimer !== null) {
      window.clearTimeout(viewportEmitTimer)
    }
  })

  watch(
    points,
    () => {
      if (!hasUserMovedMap.value) {
        fitToMarkers()
      }
    },
    { immediate: true },
  )

  function fitToMarkers() {
    if (points.value.length === 0) {
      return
    }

    const userLocation = options.userLocation.value

    if (userLocation) {
      center.latitude = userLocation.latitude
      center.longitude = userLocation.longitude
    } else {
      const bounds = getBounds(points.value)
      center.latitude = (bounds.minLat + bounds.maxLat) / 2
      center.longitude = (bounds.minLng + bounds.maxLng) / 2
    }

    if (mapSize.width > 0 && mapSize.height > 0) {
      zoom.value = userLocation ? getUserLocationZoom(userLocation) : getFitZoom(getBounds(points.value), mapSize)
    }
  }

  function markerStyle(point: BranchMapMarkerPoint) {
    return getMarkerStyle(point, center, zoom.value, mapSize)
  }

  function startPan(event: PointerEvent) {
    if (!mapElement.value || event.button !== 0) {
      return
    }

    drag.active = true
    drag.pointerId = event.pointerId
    drag.startX = event.clientX
    drag.startY = event.clientY
    drag.centerPixel = latLngToPixel(center, zoom.value)
    mapElement.value.setPointerCapture(event.pointerId)
  }

  function pan(event: PointerEvent) {
    if (!drag.active || event.pointerId !== drag.pointerId) {
      return
    }

    const nextCenterPixel = {
      x: drag.centerPixel.x - (event.clientX - drag.startX),
      y: drag.centerPixel.y - (event.clientY - drag.startY),
    }
    const nextCenter = pixelToLatLng(nextCenterPixel, zoom.value)
    center.latitude = nextCenter.latitude
    center.longitude = nextCenter.longitude
  }

  function stopPan(event: PointerEvent) {
    if (!drag.active || event.pointerId !== drag.pointerId) {
      return
    }

    drag.active = false
    hasUserMovedMap.value = true
    mapElement.value?.releasePointerCapture(event.pointerId)
    scheduleViewportChange('pan')
  }

  function handleWheel(event: WheelEvent) {
    const delta = event.deltaY < 0 ? 1 : -1
    setZoom(zoom.value + delta)
  }

  function zoomIn() {
    setZoom(zoom.value + 1)
  }

  function zoomOut() {
    setZoom(zoom.value - 1)
  }

  function setZoom(value: number) {
    const nextZoom = Math.min(Math.max(value, minZoom), maxZoom)

    if (nextZoom === zoom.value) {
      return
    }

    zoom.value = nextZoom
    hasUserMovedMap.value = true
    scheduleViewportChange('zoom')
  }

  function scheduleViewportChange(reason: ViewportChangeReason) {
    if (mapSize.width === 0 || mapSize.height === 0) {
      return
    }

    if (viewportEmitTimer !== null) {
      window.clearTimeout(viewportEmitTimer)
    }

    viewportEmitTimer = window.setTimeout(() => {
      viewportEmitTimer = null
      options.emitViewportChange(getViewportPayload(center, zoom.value, mapSize, reason))
    }, 150)
  }

  function getUserLocationZoom(mapCenter: MapPoint) {
    const nearestPoints = visibleBranches.value
      .map((branch) => ({
        latitude: Number(branch.latitude),
        longitude: Number(branch.longitude),
        distance: getDistanceKm(mapCenter, {
          latitude: Number(branch.latitude),
          longitude: Number(branch.longitude),
        }),
      }))
      .sort((first, second) => first.distance - second.distance)
      .slice(0, 12)

    const fitZoom =
      nearestPoints.length > 0 ? getFitZoomFromCenter([mapCenter, ...nearestPoints], mapCenter, mapSize) : minUserLocationZoom

    return Math.max(fitZoom, minUserLocationZoom)
  }

  return {
    handleWheel,
    markerStyle,
    pan,
    setMapElement,
    startPan,
    stopPan,
    tiles,
    userLocation: options.userLocation,
    visibleBranches,
    zoomIn,
    zoomOut,
  }
}
