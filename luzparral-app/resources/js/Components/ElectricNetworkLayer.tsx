import axios from 'axios';
import type { FeatureCollection, LineString } from 'geojson';
import { canvas, latLngBounds, type LatLngBounds } from 'leaflet';
import { useEffect, useMemo, useRef, useState } from 'react';
import { GeoJSON, LayerGroup, LayersControl, Pane, useMap } from 'react-leaflet';

type NetworkArea = {
    bounds: LatLngBounds;
    data: FeatureCollection<LineString>;
};

const paneName = 'electric-network';

export default function ElectricNetworkLayer({ onStatus }: { onStatus: (status: string | null) => void }) {
    const map = useMap();
    const renderer = useMemo(() => canvas({ pane: paneName }), []);
    const cache = useRef<NetworkArea[]>([]);
    const [enabled, setEnabled] = useState(false);
    const [visibleArea, setVisibleArea] = useState<NetworkArea | null>(null);

    useEffect(() => {
        if (!enabled) return;

        let pending: AbortController | undefined;

        const display = (area: NetworkArea) => {
            setVisibleArea(area);
            onStatus(area.data.features.length > 0 ? null : 'No hay tramos de Paso Hondo en esta zona.');
        };

        const load = async () => {
            pending?.abort();
            const viewport = map.getBounds();
            const padded = viewport.pad(0.2);
            const bounds = latLngBounds(
                [Math.max(-90, padded.getSouth()), Math.max(-180, padded.getWest())],
                [Math.min(90, padded.getNorth()), Math.min(180, padded.getEast())],
            );

            if (
                !bounds.contains(viewport)
                || bounds.getNorth() - bounds.getSouth() > 10
                || bounds.getEast() - bounds.getWest() > 10
            ) {
                setVisibleArea(null);
                onStatus('Acerca el mapa para ver la red eléctrica.');
                return;
            }

            const cached = cache.current.find((area) => area.bounds.contains(viewport));

            if (cached) {
                cache.current = [cached, ...cache.current.filter((area) => area !== cached)];
                display(cached);
                return;
            }

            const request = new AbortController();
            pending = request;
            onStatus('Cargando red eléctrica…');

            try {
                const response = await axios.get<FeatureCollection<LineString>>(route('contingencies.map.electric-network'), {
                    params: {
                        north: bounds.getNorth(),
                        south: bounds.getSouth(),
                        east: bounds.getEast(),
                        west: bounds.getWest(),
                    },
                    headers: { Accept: 'application/json' },
                    signal: request.signal,
                });

                if (request.signal.aborted) return;
                if (response.data?.type !== 'FeatureCollection' || !Array.isArray(response.data.features)) {
                    throw new Error('Respuesta cartográfica inválida.');
                }

                const area = { bounds, data: response.data };
                cache.current = [area, ...cache.current.slice(0, 3)];
                display(area);
            } catch {
                if (request.signal.aborted) return;
                setVisibleArea(null);
                onStatus('No se pudo cargar la red eléctrica. Mueve el mapa o vuelve a activar la capa.');
            }
        };

        map.on('moveend', load);
        void load();

        return () => {
            map.off('moveend', load);
            pending?.abort();
            onStatus(null);
        };
    }, [enabled, map, onStatus]);

    const overlayEvents = useMemo(() => ({
        add: () => setEnabled(true),
        remove: () => setEnabled(false),
    }), []);

    return (
        <>
            <Pane name={paneName} style={{ zIndex: 390, pointerEvents: 'none' }} />
            <LayersControl.Overlay name="Red eléctrica Luzparral (Paso Hondo)">
                <LayerGroup eventHandlers={overlayEvents}>
                    {enabled && visibleArea && (
                        <GeoJSON
                            key={visibleArea.bounds.toBBoxString()}
                            data={visibleArea.data}
                            interactive={false}
                            style={{ renderer, color: '#4b5563', weight: 2, opacity: 0.8 }}
                        />
                    )}
                </LayerGroup>
            </LayersControl.Overlay>
        </>
    );
}
