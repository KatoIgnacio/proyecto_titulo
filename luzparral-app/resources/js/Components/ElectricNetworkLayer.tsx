import axios from 'axios';
import type { Feature, FeatureCollection, LineString, MultiLineString } from 'geojson';
import { canvas, latLngBounds, type LatLngBounds, type Renderer } from 'leaflet';
import { useEffect, useMemo, useRef, useState } from 'react';
import { GeoJSON, LayerGroup, LayersControl, Pane, useMap } from 'react-leaflet';

type NetworkArea = {
    bounds: LatLngBounds;
    data: Feature<MultiLineString>;
};

const paneName = 'electric-network';

export type NetworkSector = { id: string; name: string };

type SectorStatus = (sectorId: string, message: string | null) => void;

export default function ElectricNetworkLayers({ sectors, onStatus }: {
    sectors: NetworkSector[];
    onStatus: SectorStatus;
}) {
    const renderer = useMemo(() => canvas({ pane: paneName }), []);

    return (
        <>
            <Pane name={paneName} style={{ zIndex: 390, pointerEvents: 'none' }} />
            {sectors.map(({ id, name }) => (
                <SectorOverlay key={id} id={id} name={name} renderer={renderer} onStatus={onStatus} />
            ))}
        </>
    );
}

function SectorOverlay({ id, name, renderer, onStatus }: NetworkSector & {
    renderer: Renderer;
    onStatus: SectorStatus;
}) {
    const map = useMap();
    const cache = useRef<NetworkArea[]>([]);
    const [enabled, setEnabled] = useState(false);
    const [visibleArea, setVisibleArea] = useState<NetworkArea | null>(null);

    useEffect(() => {
        if (!enabled) return;

        let pending: AbortController | undefined;

        const display = (area: NetworkArea) => {
            setVisibleArea(area);
            onStatus(id, area.data.geometry.coordinates.length ? null : `No hay tramos de ${name} en esta zona.`);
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
                onStatus(id, `Acerca el mapa para ver ${name}.`);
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
            onStatus(id, `Cargando ${name}…`);

            try {
                const response = await axios.get<FeatureCollection<LineString>>(route('contingencies.map.electric-network'), {
                    params: {
                        sector: id,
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

                const area: NetworkArea = {
                    bounds,
                    data: {
                        type: 'Feature',
                        properties: null,
                        geometry: {
                            type: 'MultiLineString',
                            coordinates: response.data.features.map((feature) => feature.geometry.coordinates),
                        },
                    },
                };
                cache.current = [area, ...cache.current.slice(0, 3)];
                display(area);
            } catch {
                if (request.signal.aborted) return;
                setVisibleArea(null);
                onStatus(id, `No se pudo cargar ${name}. Mueve el mapa o vuelve a activar la capa.`);
            }
        };

        map.on('moveend', load);
        void load();

        return () => {
            map.off('moveend', load);
            pending?.abort();
            onStatus(id, null);
        };
    }, [enabled, id, map, name, onStatus]);

    const overlayEvents = useMemo(() => ({
        add: () => setEnabled(true),
        remove: () => setEnabled(false),
    }), []);

    return (
        <LayersControl.Overlay name={name}>
            <LayerGroup eventHandlers={overlayEvents}>
                {enabled && visibleArea && visibleArea.data.geometry.coordinates.length > 0 && (
                    <GeoJSON
                        key={visibleArea.bounds.toBBoxString()}
                        data={visibleArea.data}
                        interactive={false}
                        style={{ renderer, color: '#4b5563', weight: 2, opacity: 0.8 }}
                    />
                )}
            </LayerGroup>
        </LayersControl.Overlay>
    );
}
