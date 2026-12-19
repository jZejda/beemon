import 'leaflet/dist/leaflet.css';
import type { LayerGroup, Map as LeafletMap, Marker } from 'leaflet';
import { useEffect, useRef, useState } from 'react';

export type MapLocation = {
    id: number;
    name: string;
    latitude: string | null;
    longitude: string | null;
    hives_count: number;
};

type Props = {
    locations: MapLocation[];
    /** Dočasná značka vybraná kliknutím do mapy (nové stanoviště). */
    picked?: { lat: number; lng: number } | null;
    /** Když je zadáno, kliknutí do mapy zavolá tuto funkci se souřadnicemi. */
    onPick?: (lat: number, lng: number) => void;
    className?: string;
};

type Leaflet = typeof import('leaflet');

const HEX =
    '<svg viewBox="0 0 24 24" width="30" height="30" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M12 1 21.5 6.5v11L12 23 2.5 17.5v-11L12 1Zm0 6-4.33 2.5v5L12 17l4.33-2.5v-5L12 7Z" fill="#E69F00" stroke="#7a5200" stroke-width="1"/></svg>';

/**
 * Mapa stanovišť na podkladu OpenStreetMap (Leaflet). Texty z databáze se do popupu vkládají přes
 * textContent, ne jako HTML, takže se nedají zneužít.
 */
export function LocationsMap({ locations, picked, onPick, className }: Props) {
    const container = useRef<HTMLDivElement>(null);
    const leaflet = useRef<{
        L: Leaflet;
        map: LeafletMap;
        layer: LayerGroup;
    } | null>(null);
    const pickMarker = useRef<Marker | null>(null);
    const fitted = useRef(false);
    const onPickRef = useRef(onPick);
    const [ready, setReady] = useState(false);

    useEffect(() => {
        onPickRef.current = onPick;
    }, [onPick]);

    // Inicializace mapy (dynamický import: Leaflet sahá na window, nesmí se načítat při SSR).
    useEffect(() => {
        let disposed = false;

        void import('leaflet').then((L) => {
            if (disposed || !container.current) return;

            const map = L.map(container.current, {
                scrollWheelZoom: false,
            }).setView([49.8, 15.5], 7);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution:
                    '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(map);

            map.on('click', (e) =>
                onPickRef.current?.(e.latlng.lat, e.latlng.lng),
            );
            leaflet.current = { L, map, layer: L.layerGroup().addTo(map) };
            setReady(true);
        });

        return () => {
            disposed = true;
            leaflet.current?.map.remove();
            leaflet.current = null;
            pickMarker.current = null;
            fitted.current = false;
            setReady(false);
        };
    }, []);

    // Značky stanovišť
    useEffect(() => {
        if (!ready || !leaflet.current) return;
        const { L, map, layer } = leaflet.current;

        layer.clearLayers();
        const points: [number, number][] = [];

        for (const loc of locations) {
            if (loc.latitude == null || loc.longitude == null) continue;
            const lat = Number(loc.latitude);
            const lng = Number(loc.longitude);
            points.push([lat, lng]);

            const popup = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = loc.name;
            const meta = document.createElement('div');
            meta.textContent = `Úlů: ${loc.hives_count}`;
            popup.append(title, meta);

            L.marker([lat, lng], {
                icon: L.divIcon({
                    html: HEX,
                    className: '',
                    iconSize: [30, 30],
                    iconAnchor: [15, 15],
                    popupAnchor: [0, -14],
                }),
                title: loc.name,
            })
                .bindPopup(popup)
                .addTo(layer);
        }

        // Zobraz všechna stanoviště; po prvním přizpůsobení mapu neposouvej (uživatel s ní pracuje).
        if (!fitted.current && points.length > 0) {
            map.fitBounds(points, { padding: [40, 40], maxZoom: 14 });
            fitted.current = true;
        }
    }, [ready, locations]);

    // Dočasná značka při výběru souřadnic klikem
    useEffect(() => {
        if (!ready || !leaflet.current) return;
        const { L, map } = leaflet.current;

        pickMarker.current?.remove();
        pickMarker.current = picked
            ? L.marker([picked.lat, picked.lng], { opacity: 0.8 }).addTo(map)
            : null;
    }, [ready, picked]);

    return (
        // isolate: panely Leafletu mají vysoké z-index a jinak by překrývaly dialogy a menu
        <div
            className={`isolate overflow-hidden rounded-xl border ${className ?? 'h-96'} ${onPick ? 'cursor-crosshair' : ''}`}
        >
            <div ref={container} className="size-full" />
        </div>
    );
}
