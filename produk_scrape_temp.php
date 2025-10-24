<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'koneksi.php';
header('Content-Type: application/json; charset=utf-8');

// --- CEK LOGIN ---
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Silakan login.']);
    exit;
}

// --- AMBIL INPUT ---
$urls_raw = trim($_POST['urls'] ?? ($_POST['url'] ?? ''));
$kategori = $_POST['kategori'] ?? 0;

if (empty($urls_raw)) {
    echo json_encode(['success' => false, 'message' => 'URL kosong.']);
    exit;
}

// --- PARSE URL MULTI LINE ---
$urls = preg_split('/[\r\n,]+/', $urls_raw);
$urls = array_filter(array_map('trim', $urls));
if (count($urls) == 0) {
    echo json_encode(['success' => false, 'message' => 'Tidak ada URL valid.']);
    exit;
}

// --- FOLDER UPLOAD ---
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

// --- CURL AMBIL HTML ---
function get_html($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0 Safari/537.36',
        CURLOPT_TIMEOUT => 25,
        CURLOPT_ENCODING => '',
        CURLOPT_REFERER => 'https://www.google.com/',
        CURLOPT_HTTPHEADER => [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language: id,en;q=0.8'
        ]
    ]);
    $html = curl_exec($ch);
    if (curl_errno($ch)) {
        $err = curl_error($ch);
        curl_close($ch);
        return ['error' => "CURL ERROR: $err"];
    }
    curl_close($ch);
    return ['html' => $html];
}

// --- PARSE PRODUK ---
function parse_product($html, $url) {
    $title = '';
    $price = '';
    $images = [];

    // 1️⃣ JSON-LD
    if (preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches)) {
        foreach ($matches[1] as $json_str) {
            $json = json_decode($json_str, true);
            if (isset($json['name'])) {
                $title = $json['name'];
            }
            if (isset($json['offers']['price'])) {
                $price = $json['offers']['price'];
            }
            if (isset($json['image'])) {
                $images = is_array($json['image']) ? $json['image'] : [$json['image']];
            }
        }
    }

    // 2️⃣ META OG
    if (!$title && preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
        $title = $m[1];
    }
    if (empty($images) && preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
        $images[] = $m[1];
    }

    // 3️⃣ FALLBACK TITLE TAG
    if (!$title && preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
        $title = trim(html_entity_decode($m[1]));
    }

    // 4️⃣ FALLBACK HARGA
    if (!$price && preg_match('/Rp\s?([\d\.\,]+)/i', $html, $m)) {
        $price = $m[1];
    }

    $title = trim(preg_replace('/\s+/', ' ', $title));
    if (!$title) $title = 'Produk Tanpa Nama';
    if (!$price) $price = '0';

    return [
        'success' => true,
        'title' => $title,
        'price' => 'Rp ' . $price,
        'images' => $images,
        'description' => '',
        'stock' => rand(5, 200)
    ];
}

// --- LOOP URL ---
$results = [];
foreach ($urls as $u) {
    if (stripos($u, 'http') !== 0) {
        $results[] = ['url' => $u, 'ok' => false, 'message' => 'URL invalid'];
        continue;
    }

    $res = get_html($u);
    if (isset($res['error'])) {
        $results[] = ['url' => $u, 'ok' => false, 'message' => $res['error']];
        continue;
    }

    $parsed = parse_product($res['html'], $u);
    if (empty($parsed['success'])) {
        $results[] = ['url' => $u, 'ok' => false, 'message' => 'Gagal parsing produk.'];
        continue;
    }

    $nama = $parsed['title'];
    $harga_raw = $parsed['price'];
    $harga = (int) preg_replace('/[^\d]/', '', $harga_raw);
    $stok = $parsed['stock'];
    $gambar_filename = null;

    // SIMPAN GAMBAR
    if (!empty($parsed['images'][0])) {
        $img_url = $parsed['images'][0];
        if (filter_var($img_url, FILTER_VALIDATE_URL)) {
            $img_data = @file_get_contents($img_url);
            if ($img_data) {
                $ext = pathinfo(parse_url($img_url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                $gambar_filename = uniqid('prod_') . '.' . $ext;
                file_put_contents($uploadDir . '/' . $gambar_filename, $img_data);
            }
        }
    }

    // KODE PRODUK
    $kode = rand(1000, 9999);

    // SIMPAN DB
    $stmt = $koneksi->prepare("INSERT INTO barang 
        (barang_kode, barang_nama, barang_kategori, barang_harga_jual, barang_stok, barang_gambar, barang_status) 
        VALUES (?, ?, ?, ?, ?, ?, 1)");

    if (!$stmt) {
        $results[] = ['url' => $u, 'ok' => false, 'message' => 'DB error: ' . $koneksi->error];
        continue;
    }

    // ⚙️ Pastikan tipe sesuai struktur tabel kamu
    $stmt->bind_param("sssiis", $kode, $nama, $kategori, $harga, $stok, $gambar_filename);
    $ok = $stmt->execute();

    if ($ok) {
        $results[] = [
            'url' => $u,
            'ok' => true,
            'nama' => $nama,
            'harga' => $harga_raw,
            'gambar' => $gambar_filename
        ];
    } else {
        $results[] = ['url' => $u, 'ok' => false, 'message' => 'DB exec error: ' . $stmt->error];
    }

    $stmt->close();
    sleep(1);
}

echo json_encode(['success' => true, 'results' => $results], JSON_UNESCAPED_UNICODE);
