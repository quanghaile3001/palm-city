<?php
// API chỉ đọc cho đối tác: chỉ trả bảng rổ hàng (căn, trạng thái, diện tích, giá).
// Không trả booking, người giữ chỗ, báo giá hay chương trình khuyến mãi.
// Key đối tác lưu dạng sha256 trong <private>/api-keys.json (ngoài public_html).
declare(strict_types=1);
require __DIR__.'/booking-lib.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=30');
header('Vary: Origin');

function api_out(int $code, array $body): void { http_response_code($code); echo bk_json($body); exit; }

function api_partners(): array {
    $p = bk_private().'/api-keys.json';
    $j = is_file($p) ? json_decode((string)file_get_contents($p), true) : null;
    return is_array($j['partners'] ?? null) ? $j['partners'] : [];
}

function api_cors(array $origins): void {
    $o = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($o !== '' && in_array($o, $origins, true)) {
        header('Access-Control-Allow-Origin: '.$o);
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: X-API-Key');
        header('Access-Control-Max-Age: 600');
    }
}

function api_num(string $s): ?float {
    $s = trim(str_replace(['m²', ' ', ','], ['', '', '.'], $s));
    return $s === '' || !is_numeric($s) ? null : (float)$s;
}
function api_int(string $s): ?int { $s = preg_replace('/\D/', '', $s); return $s === '' ? null : (int)$s; }

const API_STATUS = ['a' => 'available', 'b' => 'booked', 's' => 'sold', 'l' => 'locked'];
const API_STATUS_VI = ['a' => 'Còn hàng', 'b' => 'Đang giữ chỗ', 's' => 'Đã bán', 'l' => 'Khóa'];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$partners = array_filter(api_partners(), fn($x) => is_array($x) && ($x['enabled'] ?? false) === true);

if ($method === 'OPTIONS') {
    $all = [];
    foreach ($partners as $x) $all = array_merge($all, (array)($x['origins'] ?? []));
    api_cors($all);
    http_response_code(204);
    exit;
}
if ($method !== 'GET') api_out(405, ['ok' => false, 'error' => 'GET required']);

$key = (string)($_SERVER['HTTP_X_API_KEY'] ?? '');
if ($key === '' || strlen($key) > 200) api_out(401, ['ok' => false, 'error' => 'Missing API key (header X-API-Key)']);
$hash = hash('sha256', $key);
$partnerId = null;
foreach ($partners as $id => $x) {
    if (is_string($x['key_sha256'] ?? null) && hash_equals($x['key_sha256'], $hash)) { $partnerId = (string)$id; break; }
}
if ($partnerId === null) api_out(401, ['ok' => false, 'error' => 'Invalid API key']);
api_cors((array)($partners[$partnerId]['origins'] ?? []));

// Bộ lọc tùy chọn: ?status=available,booked  ?tower=T3  ?code=T3-05-02
$wantStatus = array_filter(explode(',', strtolower((string)($_GET['status'] ?? ''))));
$wantTower = strtoupper(trim((string)($_GET['tower'] ?? '')));
$wantCode = strtoupper(trim((string)($_GET['code'] ?? '')));
foreach ($wantStatus as $s) if (!in_array($s, API_STATUS, true)) api_out(400, ['ok' => false, 'error' => 'Invalid status filter']);

$db = null;
try {
    $db = bk_db();
    bk_begin($db);
    bk_rate($db, 'api|'.$partnerId, 60, 60);
    $snap = bk_snapshot($db);
    bk_commit($db);
} catch (DomainException $e) {
    if ($db) bk_rollback($db);
    header('Retry-After: 60');
    api_out(429, ['ok' => false, 'error' => 'Rate limit: 60 requests/minute']);
} catch (Throwable $e) {
    if ($db) bk_rollback($db);
    api_out(503, ['ok' => false, 'error' => 'Inventory temporarily unavailable']);
}

$shop = [];
foreach ($snap['shopItems'] as $x) $shop[$x['id']] = true;
$rows = (array)$snap['rows'];

$units = [];
foreach ($snap['units'] as $u) {
    [$tower, $floor, $no, $code, $st] = $u;
    if (!isset(API_STATUS[$st])) continue;
    $status = API_STATUS[$st];
    if ($wantStatus && !in_array($status, $wantStatus, true)) continue;
    if ($wantTower !== '' && !str_starts_with($code, $wantTower.'-')) continue;
    if ($wantCode !== '' && $code !== $wantCode) continue;
    $r = $st === 'a' || $st === 'b' ? ($rows[$code] ?? null) : null;
    $units[] = [
        'code' => $code,
        'tower' => $tower,
        'floor' => (string)$floor,
        'unit_no' => (string)$no,
        'is_shophouse' => isset($shop[$code]),
        'status' => $status,
        'status_label' => API_STATUS_VI[$st],
        'detail' => is_array($r) ? [
            'type' => $r[0],
            'view' => $r[1],
            'area_gross_m2' => api_num($r[2]),
            'area_net_m2' => api_num($r[3]),
            'price_vn_excl_vat' => api_int($r[4]),
            'vat_vn' => api_int($r[5]),
            'price_vn_incl_vat' => api_int($r[6]),
            'price_foreign_excl_vat' => api_int($r[7]),
            'vat_foreign' => api_int($r[8]),
            'price_foreign_incl_vat' => api_int($r[9]),
        ] : null,
    ];
}

api_out(200, [
    'ok' => true,
    'project' => 'Palm River - Palm City',
    'currency' => 'VND',
    'updated_at' => $snap['at'],
    'version' => $snap['version'],
    'count' => count($units),
    'units' => $units,
]);
