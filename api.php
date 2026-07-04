<?php
/**
 * ══════════════════════════════════════════════════════
 *  HARASA COFFEE & EATERY — API Backend (PHP 8.0+)
 *  File: api.php
 *  Taruh di: /public/api.php (atau /api/index.php)
 * ══════════════════════════════════════════════════════
 */

declare(strict_types=1);

// ── TIMEZONE INDONESIA ──────────────────────────
date_default_timezone_set('Asia/Jakarta');

// ── CONFIG ──────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'harasa_presensi');
define('DB_USER', 'root');
define('DB_PASS', '');
define('JWT_SECRET', 'GANTI_DENGAN_SECRET_PANJANG_RANDOM');
define('QR_EXPIRE_MINUTES', 30); // QR valid 30 menit

// ── HEADERS ─────────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, ngrok-skip-browser-warning');
header('ngrok-skip-browser-warning: true');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ── PARSE BODY LEBIH AWAL agar tersedia di authUser() ──
$body = json_decode(file_get_contents('php://input'), true) ?? [];

// ── DB CONNECTION ────────────────────────────────────
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// ── RESPONSE HELPERS ────────────────────────────────
function ok(array $data = [], string $msg = 'OK', int $code = 200): void {
    http_response_code($code);
    echo json_encode(['ok' => true, 'message' => $msg, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['ok' => false, 'message' => $msg, 'data' => null], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── SIMPLE JWT ────────────────────────────────────────
function jwtEncode(array $payload): string {
    $h = base64url(json_encode(['alg'=>'HS256','typ'=>'JWT']));
    $p = base64url(json_encode(array_merge($payload, ['iat'=>time(),'exp'=>time()+86400])));
    $sig = base64url(hash_hmac('sha256', "$h.$p", JWT_SECRET, true));
    return "$h.$p.$sig";
}
function jwtDecode(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$h, $p, $sig] = $parts;
    $expected = base64url(hash_hmac('sha256', "$h.$p", JWT_SECRET, true));
    if (!hash_equals($expected, $sig)) return null;
    $payload = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
    if (!$payload || $payload['exp'] < time()) return null;
    return $payload;
}
function base64url(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
function authUser(): array {
    // 1. Cek HTTP_AUTHORIZATION langsung
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    // 2. Apache redirect
    if (!$auth && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $auth = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }
    // 3. apache_request_headers() fallback
    if (!$auth && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }
    // 4. Fallback: token dari query string ?_token=xxx (untuk ngrok yang strip header)
    if (!$auth && !empty($_GET['_token'])) {
        $auth = 'Bearer ' . $_GET['_token'];
    }
    // 5. Fallback: token dari body JSON
    global $body;
    if (!$auth && !empty($body['_token'])) {
        $auth = 'Bearer ' . $body['_token'];
    }
    if (!str_starts_with($auth, 'Bearer ')) fail('Unauthorized', 401);
    $payload = jwtDecode(substr($auth, 7));
    if (!$payload) fail('Token expired atau tidak valid', 401);
    return $payload;
}

// ── ROUTER ────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];
$path   = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
// $body sudah diparse lebih awal di atas
// Strip base path - handle /api.php/route dan /APLIKASI KP/api.php/route
if (preg_match('#api\.php/(.*)#', $path, $m)) {
    $remainder = $m[1];
} elseif (preg_match('#/api/(.*)#', $path, $m)) {
    $remainder = $m[1];
} else {
    $remainder = preg_replace('#^[^/]*/api/?#', '', $path);
}
$segments = explode('/', trim($remainder, '/'));
$route    = $segments[0] ?? '';
$sub      = $segments[1] ?? '';

match (true) {
    // ── AUTH ──────────────────────────────────────────
    $method === 'POST' && $route === 'auth' && $sub === 'login'  => authLogin($body),
    $method === 'POST' && $route === 'auth' && $sub === 'logout' => authLogout(),

    // ── QR ────────────────────────────────────────────
    $method === 'POST' && $route === 'qr' && $sub === 'generate' => qrGenerate(),
    $method === 'POST' && $route === 'qr' && $sub === 'validate' => qrValidate($body),
    $method === 'POST' && $route === 'create_qr'                => create_qr(),

    // ── PRESENSI ─────────────────────────────────────
    $method === 'POST' && $route === 'presensi' && $sub === 'checkin'  => presensiCheckIn(),
    $method === 'POST' && $route === 'presensi' && $sub === 'checkout' => presensiCheckOut(),
    $method === 'GET'  && $route === 'presensi'                        => presensiList(),
    $method === 'GET'  && $route === 'presensi' && $sub === 'kalender' => presensiKalender(),

    // ── REGULASI ─────────────────────────────────────
    $method === 'POST' && $route === 'regulasi'                        => regulasiBuat($body),
    $method === 'GET'  && $route === 'regulasi'                        => regulasiList(),
    $method === 'PUT'  && $route === 'regulasi' && is_numeric($sub)    => regulasiProses((int)$sub, $body),

    // ── MANAJER ──────────────────────────────────────
    $method === 'GET'  && $route === 'manajer' && $sub === 'regulasi'    => manajerRegulasi(),
    $method === 'GET'  && $route === 'manajer' && $sub === 'notifikasi'  => manajerNotifikasi(),
    $method === 'GET'  && $route === 'manajer' && $sub === 'rekap'       => manajerRekap(),
    $method === 'GET'  && $route === 'manajer' && $sub === 'karyawan'    => manajerKaryawan(),

    // ── STATISTIK KARYAWAN ───────────────────────────
    $method === 'GET'  && $route === 'statistik'                       => karyawanStatistik(),

    // ── UTILITAS ─────────────────────────────────────
    $method === 'GET'  && $route === 'server_ip'                       => serverIp(),

    default => fail('Endpoint tidak ditemukan', 404),
};

// ════════════════════════════════════════════════════
//  AUTH HANDLERS
// ════════════════════════════════════════════════════
function authLogin(array $b): void {
    $username = trim($b['username'] ?? '');
    $password = $b['password'] ?? '';
    $role     = $b['role'] ?? '';
    if (!$username || !$password || !$role) fail('Lengkapi username, password, dan role');

    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || $user['password'] !== $password) fail('Username atau password salah', 401);
    if ($user['role'] !== $role) fail('Peran tidak sesuai', 403);

    $token = jwtEncode(['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']]);
    auditLog($user['id'], 'LOGIN', 'Login berhasil sebagai '.$user['role']);
    ok(['token' => $token, 'user' => ['id'=>$user['id'],'nama'=>$user['nama'],'jabatan'=>$user['jabatan'],'role'=>$user['role']]]);
}
function authLogout(): void {
    $user = authUser();
    auditLog($user['id'], 'LOGOUT');
    ok([], 'Logout berhasil');
}

// ════════════════════════════════════════════════════
//  QR HANDLERS
// ════════════════════════════════════════════════════
function qrGenerate(): void {
    // Hanya manajer atau sistem yg boleh generate QR
    $user = authUser();
    if ($user['role'] !== 'manajer') fail('Hanya manajer yang bisa generate QR', 403);

    $token   = bin2hex(random_bytes(24));
    $expired = date('Y-m-d H:i:s', time() + QR_EXPIRE_MINUTES * 60);

    db()->prepare('INSERT INTO qr_sessions (token, expired_at) VALUES (?, ?)')
        ->execute([$token, $expired]);

    $url = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/login?token=' . $token;
    ok(['token' => $token, 'url' => $url, 'expires_at' => $expired]);
}

function qrValidate(array $b): void {
    $token = trim($b['token'] ?? '');
    if (!$token) fail('Token tidak boleh kosong');

    $stmt = db()->prepare('SELECT * FROM qr_sessions WHERE token = ? LIMIT 1');
    $stmt->execute([$token]);
    $qr = $stmt->fetch();

    if (!$qr)                                     fail('QR tidak valid', 404);
    if ($qr['is_used'])                           fail('QR sudah pernah digunakan', 410);
    if (strtotime($qr['expired_at']) < time())    fail('QR sudah kedaluwarsa', 410);

    // Tandai sebagai telah divalidasi (bukan consumed, hanya dicek)
    ok(['valid' => true, 'message' => 'QR valid, silakan login']);
}

function create_qr(): void {
    // create_qr dipanggil dari cover screen (sebelum login)
    // Baca body dari input karena sudah diparse di atas ($body)
    global $body;
    $data = $body;
    
    if (empty($data['token'])) fail('Token tidak ditemukan');

    $token = preg_replace('/[^A-Z0-9]/', '', strtoupper($data['token']));
    if (strlen($token) < 6) fail('Format token tidak valid');

    // Cek apakah token sudah ada (hindari duplikat)
    $check = db()->prepare("SELECT id FROM qr_sessions WHERE token = ? LIMIT 1");
    $check->execute([$token]);
    if ($check->fetch()) {
        ok(['message' => 'Token sudah terdaftar']);
        return;
    }

    $expired = date('Y-m-d H:i:s', time() + QR_EXPIRE_MINUTES * 60);
    
    $stmt = db()->prepare("INSERT INTO qr_sessions (token, expired_at, is_used) VALUES (?, ?, 0)");
    $stmt->execute([$token, $expired]);
    
    ok(['message' => 'Token berhasil didaftarkan ke database', 'expires_at' => $expired]);
}

// ════════════════════════════════════════════════════
//  PRESENSI HANDLERS
// ════════════════════════════════════════════════════
function presensiCheckIn(): void {
    global $body;
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (str_starts_with($auth, 'Bearer ')) {
        $user = authUser();
    } else {
        $uid = $body['user_id'] ?? null;
        if (!$uid) fail('Unauthorized', 401);
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$uid]);
        $user = $stmt->fetch();
        if (!$user) fail('User tidak ditemukan', 404);
    }

    $today  = date('Y-m-d');
    $now    = date('Y-m-d H:i:s');
    $ip     = $_SERVER['REMOTE_ADDR'] ?? null;
    
    // Jika ada QR token, validasi terlebih dahulu
    $qrToken = trim($body['qr_token'] ?? '');
    if ($qrToken) {
        $qrStmt = db()->prepare('SELECT * FROM qr_sessions WHERE token = ? LIMIT 1');
        $qrStmt->execute([$qrToken]);
        $qr = $qrStmt->fetch();

        if (!$qr)                                  fail('QR tidak valid', 400);
        if ($qr['is_used'])                        fail('QR sudah pernah digunakan', 410);
        if (strtotime($qr['expired_at']) < time()) fail('QR sudah kedaluwarsa', 410);

        // Tandai QR sebagai sudah digunakan
        db()->prepare('UPDATE qr_sessions SET is_used = 1 WHERE id = ?')
            ->execute([$qr['id']]);
    }

    // Cek apakah sudah check-in hari ini
    $stmt = db()->prepare('SELECT * FROM presensi WHERE user_id = ? AND tanggal = ? LIMIT 1');
    $stmt->execute([$user['id'], $today]);
    $existing = $stmt->fetch();
    if ($existing && $existing['status'] !== 'belum') fail('Anda sudah check-in hari ini');

    if ($existing) {
        db()->prepare('UPDATE presensi SET checkin_at = ?, status = "checkin", ip_address = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$now, $ip, $existing['id']]);
        $presId = $existing['id'];
    } else {
        $stmt = db()->prepare('INSERT INTO presensi (user_id, tanggal, checkin_at, status, ip_address) VALUES (?, ?, ?, "checkin", ?)');
        $stmt->execute([$user['id'], $today, $now, $ip]);
        $presId = db()->lastInsertId();
    }

    auditLog($user['id'], 'CHECK_IN', 'Check-in pukul '.$now);
    ok(['presensi_id' => $presId, 'checkin_at' => $now], 'Check-in berhasil');
}

function presensiCheckOut(): void {
    global $body;
    $user = [];
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (str_starts_with($auth, 'Bearer ')) {
        $user = authUser();
    } else {
        fail('Unauthorized', 401);
    }
    $today = date('Y-m-d');
    $now   = date('Y-m-d H:i:s');

    $stmt = db()->prepare('SELECT * FROM presensi WHERE user_id = ? AND tanggal = ? LIMIT 1');
    $stmt->execute([$user['id'], $today]);
    $pres = $stmt->fetch();

    if (!$pres || $pres['status'] !== 'checkin') fail('Belum check-in atau sudah check-out');

    db()->prepare('UPDATE presensi SET checkout_at = ?, status = "checkout", updated_at = NOW() WHERE id = ?')
        ->execute([$now, $pres['id']]);

    auditLog($user['id'], 'CHECK_OUT', 'Check-out pukul '.$now);
    ok(['checkout_at' => $now], 'Check-out berhasil');
}

function presensiList(): void {
    $user  = authUser();
    $bulan = $_GET['bulan'] ?? date('Y-m');

    // 1. Ambil semua list presensi karyawan untuk tabel riwayat (Sesuai kode asli kamu)
    $stmt = db()->prepare('SELECT * FROM presensi WHERE user_id = ? AND DATE_FORMAT(tanggal, "%Y-%m") = ? ORDER BY tanggal DESC');
    $stmt->execute([$user['id'], $bulan]);
    $listPresensi = $stmt->fetchAll();

    // 2. Hitung PENDING: Semua regulasi bulan ini yang statusnya masih 'pending'
    $stmtPending = db()->prepare('
        SELECT COUNT(*) AS total 
        FROM regulasi 
        WHERE user_id = ? AND DATE_FORMAT(tanggal, "%Y-%m") = ? AND status = "pending"
    ');
    $stmtPending->execute([$user['id'], $bulan]);
    $pending = (int)($stmtPending->fetch()['total'] ?? 0);

    // 3. Hitung HADIR (PERBAIKAN TOTAL): 
    // Menggabungkan tanggal dari absen biasa (checkout) dan regulasi yang sudah disetujui
    $stmtHadir = db()->prepare('
        SELECT COUNT(DISTINCT tgl) AS total FROM (
            SELECT tanggal AS tgl FROM presensi WHERE user_id = ? AND DATE_FORMAT(tanggal, "%Y-%m") = ? AND status = "checkout"
            UNION
            SELECT tanggal AS tgl FROM regulasi WHERE user_id = ? AND DATE_FORMAT(tanggal, "%Y-%m") = ? AND status = "disetujui"
        ) as gabungan
    ');
    $stmtHadir->execute([$user['id'], $bulan, $user['id'], $bulan]);
    $hadir = (int)($stmtHadir->fetch()['total'] ?? 0);

    // 4. Hitung ABSEN: Hari-hari yang statusnya 'belum' DAN tidak memiliki regulasi (pending/disetujui) di tanggal tersebut
    $stmtAbsen = db()->prepare('
        SELECT COUNT(*) AS total 
        FROM presensi p
        WHERE p.user_id = ? 
          AND DATE_FORMAT(p.tanggal, "%Y-%m") = ? 
          AND p.status = "belum"
          AND NOT EXISTS (
              SELECT 1 FROM regulasi r 
              WHERE r.user_id = p.user_id 
                AND r.tanggal = p.tanggal 
                AND r.status IN ("pending", "disetujui")
          )
    ');
    $stmtAbsen->execute([$user['id'], $bulan]);
    $absen = (int)($stmtAbsen->fetch()['total'] ?? 0);

    // Kirim data yang sudah fix ke frontend
    ok([
        'list' => $listPresensi,
        'statistik' => [
            'hadir'   => $hadir,
            'absen'   => $absen,
            'pending' => $pending
        ]
    ], 'Data presensi dan statistik berhasil dimuat');
}

function presensiKalender(): void {
    $user  = authUser();
    $bulan = $_GET['bulan'] ?? date('Y-m');

    $stmt = db()->prepare('
        SELECT p.tanggal, p.checkin_at, p.checkout_at, p.status, r.status AS reg_status
        FROM presensi p
        LEFT JOIN regulasi r ON r.presensi_id = p.id
        WHERE p.user_id = ? AND DATE_FORMAT(p.tanggal, "%Y-%m") = ?
        ORDER BY p.tanggal ASC
    ');
    $stmt->execute([$user['id'], $bulan]);
    ok($stmt->fetchAll());
}

// ════════════════════════════════════════════════════
//  REGULASI HANDLERS
// ════════════════════════════════════════════════════
function regulasiBuat(array $b): void {
    global $body;
    $b = $body ?: $b;
    $user = authUser(); // authUser() sudah handle semua fallback token
    if ($user['role'] !== 'karyawan') fail('Hanya karyawan yang bisa membuat regulasi');

    $required = ['tanggal','jam_masuk','jam_keluar','jenis'];
    foreach ($required as $f) { if (empty($b[$f])) fail("Field '$f' wajib diisi"); }

    if ($b['jam_masuk'] >= $b['jam_keluar']) fail('Jam keluar harus setelah jam masuk');

    $allowedJenis = ['Hadir Normal','Dinas Luar','Lembur','Izin Resmi'];
    if (!in_array($b['jenis'], $allowedJenis, true)) fail('Jenis tidak valid');

    // Ambil presensi_id jika ada
    $stmt = db()->prepare('SELECT id FROM presensi WHERE user_id = ? AND tanggal = ? LIMIT 1');
    $stmt->execute([$user['id'], $b['tanggal']]);
    $pres = $stmt->fetch();
    $presId = $pres['id'] ?? null;

    // Cegah duplikat regulasi untuk tanggal yang sama (status pending/disetujui)
    $dupCheck = db()->prepare('SELECT id FROM regulasi WHERE user_id = ? AND tanggal = ? AND status IN ("pending","disetujui") LIMIT 1');
    $dupCheck->execute([$user['id'], $b['tanggal']]);
    if ($dupCheck->fetch()) fail('Regulasi untuk tanggal ini sudah ada dan masih aktif');

    $stmt = db()->prepare('
        INSERT INTO regulasi (user_id, presensi_id, tanggal, jam_masuk, jam_keluar, jenis, catatan)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([$user['id'], $presId, $b['tanggal'], $b['jam_masuk'], $b['jam_keluar'], $b['jenis'], $b['catatan'] ?? null]);
    $regId = db()->lastInsertId();

    // Ambil data lengkap user untuk notifikasi
    $stmtU = db()->prepare('SELECT nama, jabatan, manajer_id FROM users WHERE id = ? LIMIT 1');
    $stmtU->execute([$user['id']]);
    $userData = $stmtU->fetch();

    $detail = sprintf(
        'Karyawan %s (%s) mengajukan regulasi #%d untuk tanggal %s jenis %s',
        $userData['nama'] ?? '-',
        $userData['jabatan'] ?? '-',
        $regId,
        $b['tanggal'],
        $b['jenis']
    );
    auditLog($user['id'], 'REGULASI_BUAT', $detail);

    // Catat juga notifikasi di audit_log atas nama manajer (supaya manajer bisa query)
    if (!empty($userData['manajer_id'])) {
        auditLog($user['id'], 'NOTIF_MANAJER', 'Regulasi #'.$regId.' menunggu persetujuan manajer_id='.$userData['manajer_id']);
    }

    ok(['regulasi_id' => $regId], 'Regulasi berhasil dikirim ke manajer');
}

function regulasiList(): void {
    $user  = authUser();
    $bulan = $_GET['bulan'] ?? date('Y-m');

    $stmt = db()->prepare('
        SELECT r.*, u2.nama AS nama_manajer
        FROM regulasi r
        LEFT JOIN users u2 ON r.diproses_oleh = u2.id
        WHERE r.user_id = ? AND DATE_FORMAT(r.tanggal, "%Y-%m") = ?
        ORDER BY r.created_at DESC
    ');
    $stmt->execute([$user['id'], $bulan]);
    ok($stmt->fetchAll());
}

function regulasiProses(int $id, array $b): void {
    $user = authUser();
    if ($user['role'] !== 'manajer') fail('Hanya manajer yang bisa memproses regulasi', 403);

    $allowed = ['disetujui', 'ditolak'];
    $statusInput = strtolower(trim($b['status'] ?? ''));
    if (!in_array($statusInput, $allowed, true)) fail('Status tidak valid');

    $stmt = db()->prepare('SELECT r.*, u.nama AS nama_karyawan, u.jabatan FROM regulasi r JOIN users u ON r.user_id = u.id WHERE r.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $reg = $stmt->fetch();
    if (!$reg) fail('Regulasi tidak ditemukan', 404);
    if ($reg['status'] !== 'pending') fail('Regulasi sudah diproses sebelumnya');

    // 1. Update status di tabel regulasi terlebih dahulu
    db()->prepare('
        UPDATE regulasi
        SET status = ?, diproses_oleh = ?, diproses_at = NOW(), catatan_manajer = ?, updated_at = NOW()
        WHERE id = ?
    ')->execute([$statusInput, $user['id'], $b['catatan_manajer'] ?? null, $id]);

    // 2. JIKA DISETUJUI, OTOMATIS SINKRONISASI JAM MASUK & KELUAR KE TABEL PRESENSI
    if ($statusInput === 'disetujui') {
        $fullCheckInTime  = $reg['tanggal'] . ' ' . $reg['jam_masuk'];
        $fullCheckOutTime = $reg['tanggal'] . ' ' . $reg['jam_keluar'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'via-regulasi';

        if ($reg['presensi_id']) {
            // Jika sebelumnya sudah ada baris presensi, update jam masuk, keluar, dan statusnya
            db()->prepare('
                UPDATE presensi 
                SET checkin_at = ?, checkout_at = ?, status = "checkout", ip_address = ?, updated_at = NOW() 
                WHERE id = ?
            ')->execute([$fullCheckInTime, $fullCheckOutTime, $ip, $reg['presensi_id']]);
        } else {
            // Jika hari itu karyawan lupa absen total (tidak ada presensi_id), buat baris presensi baru
            $stmtInsert = db()->prepare('
                INSERT INTO presensi (user_id, tanggal, checkin_at, checkout_at, status, ip_address, created_at, updated_at) 
                VALUES (?, ?, ?, ?, "checkout", ?, NOW(), NOW())
            ');
            $stmtInsert->execute([$reg['user_id'], $reg['tanggal'], $fullCheckInTime, $fullCheckOutTime, $ip]);
            $newPresId = db()->lastInsertId();

            // Sambungkan id presensi baru tersebut ke data regulasi agar sinkron
            db()->prepare('UPDATE regulasi SET presensi_id = ? WHERE id = ?')
              ->execute([$newPresId, $id]);
        }
    }

    $aksi   = $statusInput === 'disetujui' ? 'REGULASI_SETUJU' : 'REGULASI_TOLAK';
    $detail = sprintf(
        'Regulasi #%d milik %s (%s) tanggal %s — %s',
        $id,
        $reg['nama_karyawan'],
        $reg['jabatan'],
        $reg['tanggal'],
        strtoupper($statusInput)
    );
    auditLog($user['id'], $aksi, $detail);
    
    // Catat riwayat di sisi karyawan
    auditLog((int)$reg['user_id'], 'REGULASI_DIPROSES', 'Regulasi #'.$id.' '.$statusInput.' oleh manajer');

    ok([], 'Regulasi berhasil '.$statusInput);
}

// ════════════════════════════════════════════════════
//  MANAJER HANDLERS
// ════════════════════════════════════════════════════
function manajerRegulasi(): void {
    $user = authUser();
    if ($user['role'] !== 'manajer') fail('Akses ditolak', 403);
    $status = $_GET['status'] ?? 'pending';

    $validStatus = ['pending', 'disetujui', 'ditolak', 'semua'];
    if (!in_array($status, $validStatus)) $status = 'pending';

    if ($status === 'semua') {
        $stmt = db()->prepare('
            SELECT r.*, u.nama, u.jabatan, u.divisi
            FROM regulasi r
            JOIN users u ON r.user_id = u.id
            WHERE u.manajer_id = ?
            ORDER BY FIELD(r.status,"pending","ditolak","disetujui"), r.created_at DESC
        ');
        $stmt->execute([$user['id']]);
    } else {
        $stmt = db()->prepare('
            SELECT r.*, u.nama, u.jabatan, u.divisi
            FROM regulasi r
            JOIN users u ON r.user_id = u.id
            WHERE u.manajer_id = ? AND r.status = ?
            ORDER BY r.created_at DESC
        ');
        $stmt->execute([$user['id'], $status]);
    }
    $rows = $stmt->fetchAll();

    // Hitung badge count per status untuk counter dashboard manajer
    $stmtCount = db()->prepare('
        SELECT r.status, COUNT(*) AS total FROM regulasi r
        JOIN users u ON r.user_id = u.id
        WHERE u.manajer_id = ?
        GROUP BY r.status
    ');
    $stmtCount->execute([$user['id']]);
    $counts = ['pending' => 0, 'disetujui' => 0, 'ditolak' => 0];
    foreach ($stmtCount->fetchAll() as $row) {
        $counts[$row['status']] = (int)$row['total'];
    }

    ok([
        'list'           => $rows,
        'pending_count'  => $counts['pending'],
        'disetujui_count'=> $counts['disetujui'],
        'ditolak_count'  => $counts['ditolak'],
    ]);
}

function manajerNotifikasi(): void {
    $user = authUser();
    if ($user['role'] !== 'manajer') fail('Akses ditolak', 403);

    // Ambil regulasi pending beserta info karyawan
    $stmt = db()->prepare('
        SELECT r.id, r.tanggal, r.jenis, r.created_at,
               u.nama, u.jabatan, u.divisi
        FROM regulasi r
        JOIN users u ON r.user_id = u.id
        WHERE u.manajer_id = ? AND r.status = "pending"
        ORDER BY r.created_at DESC
    ');
    $stmt->execute([$user['id']]);
    $pending = $stmt->fetchAll();

    ok(['pending' => $pending, 'count' => count($pending)]);
}

function manajerRekap(): void {
    $user  = authUser();
    if ($user['role'] !== 'manajer') fail('Akses ditolak', 403);
    $bulan = $_GET['bulan'] ?? date('Y-m');

    // Rekap per karyawan
    $stmt = db()->prepare('
        SELECT u.id, u.nama, u.jabatan,
               COUNT(CASE WHEN p.status = "checkout" THEN 1 END) AS hadir,
               COUNT(CASE WHEN r.status = "pending" THEN 1 END) AS pending_reg
        FROM users u
        LEFT JOIN presensi p ON p.user_id = u.id AND DATE_FORMAT(p.tanggal, "%Y-%m") = ?
        LEFT JOIN regulasi r ON r.user_id = u.id AND r.status = "pending"
        WHERE u.manajer_id = ? AND u.is_active = 1
        GROUP BY u.id, u.nama, u.jabatan
        ORDER BY u.nama ASC
    ');
    $stmt->execute([$bulan, $user['id']]);
    ok($stmt->fetchAll());
}

function manajerKaryawan(): void {
    $user = authUser();
    if ($user['role'] !== 'manajer') fail('Akses ditolak', 403);

    // Status kehadiran hari ini
    $today = date('Y-m-d');
    $stmt  = db()->prepare('
        SELECT u.id, u.nama, u.jabatan, u.divisi,
               COALESCE(p.status, "belum") AS status_hari_ini,
               p.checkin_at, p.checkout_at
        FROM users u
        LEFT JOIN presensi p ON p.user_id = u.id AND p.tanggal = ?
        WHERE u.manajer_id = ? AND u.is_active = 1
        ORDER BY u.nama ASC
    ');
    $stmt->execute([$today, $user['id']]);
    ok($stmt->fetchAll());
}

// ════════════════════════════════════════════════════
//  UTILITIES
// ════════════════════════════════════════════════════

/**
 * Kembalikan IP lokal server agar QR bisa di-scan dari HP.
 * Tidak butuh autentikasi (dipanggil sebelum login).
 */
function serverIp(): void {
    // Prioritas: SERVER_ADDR > HTTP_HOST > gethostbyname
    $ip = $_SERVER['SERVER_ADDR'] ?? null;

    // Kalau SERVER_ADDR adalah 127.0.0.1 / ::1, coba resolve dari hostname
    if (!$ip || $ip === '127.0.0.1' || $ip === '::1') {
        $hostname = gethostname();
        if ($hostname) {
            $resolved = gethostbyname($hostname);
            if ($resolved && $resolved !== $hostname) {
                $ip = $resolved;
            }
        }
    }

    // Fallback ke HTTP_HOST (tanpa port)
    if (!$ip || $ip === '127.0.0.1' || $ip === '::1') {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $ip   = strtok($host, ':'); // hapus port jika ada
    }

    ok(['ip' => $ip ?: '127.0.0.1'], 'OK');
}

function auditLog(int $userId, string $aksi, string $detail = ''): void {
    try {
        db()->prepare('INSERT INTO audit_log (user_id, aksi, detail, ip_address) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $aksi, $detail, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable) { /* audit tidak boleh crash aplikasi */ }
}

// ── STATISTIK KARYAWAN ─────────────────────────────────────────────────────
function karyawanStatistik(): void {
    $user  = authUser();
    $bulan = date('Y-m');

    $db = db();

    // Hadir = regulasi disetujui bulan ini
    $s1 = $db->prepare("SELECT COUNT(*) FROM regulasi WHERE user_id = ? AND status = 'disetujui' AND DATE_FORMAT(tanggal,'%Y-%m') = ?");
    $s1->execute([$user['id'], $bulan]);
    $hadir = (int)$s1->fetchColumn();

    // Pending = regulasi pending bulan ini
    $s2 = $db->prepare("SELECT COUNT(*) FROM regulasi WHERE user_id = ? AND status = 'pending' AND DATE_FORMAT(tanggal,'%Y-%m') = ?");
    $s2->execute([$user['id'], $bulan]);
    $pending = (int)$s2->fetchColumn();

    // Absen = hari yang sudah lewat bulan ini - hadir - pending
    $hariIni = (int)date('j');
    $absen   = max(0, $hariIni - $hadir - $pending);

    ok(['hadir' => $hadir, 'absen' => $absen, 'pending' => $pending]);
}