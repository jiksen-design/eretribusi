<?php
/**
 * Escape output untuk mencegah XSS
 */
function e($str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Format Rupiah
 */
function formatRupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

/**
 * Set & ambil flash message
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Konversi WKT POINT(lng lat) -> ['lat' => float, 'lng' => float]
 */
function wktPointToLatLng(?string $wkt): ?array
{
    if (!$wkt) return null;
    if (preg_match('/POINT\s*\(\s*([-\d\.]+)\s+([-\d\.]+)\s*\)/i', $wkt, $m)) {
        return [
            'lng' => (float)$m[1],
            'lat' => (float)$m[2],
        ];
    }
    return null;
}

/**
 * Konversi WKT POLYGON((lng lat, ...)) -> [[lat, lng], ...] untuk Leaflet
 */
function wktPolygonToLatLngs(?string $wkt): array
{
    if (!$wkt) return [];
    if (preg_match('/POLYGON\s*\(\(\s*(.+?)\s*\)\)/i', $wkt, $m)) {
        $pairs = explode(',', $m[1]);
        $coords = [];
        foreach ($pairs as $pair) {
            $parts = preg_split('/\s+/', trim($pair));
            if (count($parts) >= 2) {
                $coords[] = [(float)$parts[1], (float)$parts[0]]; // [lat, lng]
            }
        }
        return $coords;
    }
    return [];
}

/**
 * Konversi JSON koordinat [[lat, lng], ...] -> WKT POLYGON((lng lat, ...))
 * Otomatis menutup ring poligon jika titik awal != titik akhir
 */
function jsonToWktPolygon(string $json): ?string
{
    $points = json_decode($json, true);
    if (!is_array($points) || count($points) < 3) {
        return null;
    }
    $wktParts = [];
    foreach ($points as $pt) {
        if (!is_array($pt) || count($pt) < 2 || !is_numeric($pt[0]) || !is_numeric($pt[1])) {
            return null;
        }
        $lat = (float)$pt[0];
        $lng = (float)$pt[1];
        $wktParts[] = $lng . ' ' . $lat;
    }
    // Pastikan titik akhir sama dengan titik awal (syarat POLYGON valid)
    if ($wktParts[0] !== end($wktParts)) {
        $wktParts[] = $wktParts[0];
    }
    return 'POLYGON((' . implode(', ', $wktParts) . '))';
}

/**
 * Konversi lat, lng -> WKT POINT(lng lat)
 */
function latLngToWktPoint($lat, $lng): ?string
{
    if (!is_numeric($lat) || !is_numeric($lng)) {
        return null;
    }
    return 'POINT(' . (float)$lng . ' ' . (float)$lat . ')';
}