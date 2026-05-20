<?php
/**
 * @return array<int, array<string, mixed>>
 */
function le_fetch_public_listings(PDO $conn): array {
    $sql = 'SELECT l.id, l.title, l.region, l.woreda, l.gps_lat, l.gps_lng, l.land_size_hectares,
            l.soil_type, l.water_availability, l.land_condition, l.description, l.created_at
            FROM land_listings l
            INNER JOIN users u ON u.id = l.farmer_id
            WHERE l.status = ? AND u.user_type = ?
            ORDER BY l.created_at DESC';
    $st = $conn->prepare($sql);
    $st->execute(['active', 'farmer']);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        return [];
    }
    $ids = array_column($rows, 'id');
    $in = implode(',', array_map('intval', $ids));
    $imgSt = $conn->query(
        "SELECT listing_id, file_path FROM land_listing_images WHERE listing_id IN ($in) ORDER BY sort_order ASC, id ASC"
    );
    $byL = [];
    if ($imgSt) {
        while ($im = $imgSt->fetch(PDO::FETCH_ASSOC)) {
            $lid = (int) $im['listing_id'];
            if (!isset($byL[$lid])) {
                $byL[$lid] = [];
            }
            $byL[$lid][] = $im['file_path'];
        }
    }
    foreach ($rows as &$r) {
        $id = (int) $r['id'];
        $r['images'] = $byL[$id] ?? [];
    }
    unset($r);
    return $rows;
}
