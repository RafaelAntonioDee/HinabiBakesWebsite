<?php
/**
 * Migrate all existing product images from external URLs into Supabase Storage
 * and update products.image_url in the database.
 *
 * Usage:
 *   C:\xampp\php\php.exe database/migrate_product_images.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This migration script must be run from the command line.\n");
}

require_once dirname(__DIR__) . '/config/app.php';

use App\Core\Database;
use App\Core\SupabaseStorage;

$storage = new SupabaseStorage();

if (!$storage->isConfigured()) {
    fwrite(STDERR, "ERROR: Supabase Storage API key is not configured.\n");
    fwrite(STDERR, "Set SUPABASE_SERVICE_ROLE_KEY in .env (from Supabase Dashboard -> Project Settings -> API Keys) and re-run this script.\n");
    exit(1);
}

$bucketCheck = $storage->ensureBucketExists();
if (!$bucketCheck['success']) {
    fwrite(STDERR, "ERROR: Could not ensure bucket '{$storage->getBucket()}' exists: {$bucketCheck['error']}\n");
    exit(1);
}

echo "Using Supabase Storage bucket: {$storage->getBucket()}\n";

$db = Database::getConnection();
$stmt = $db->query('SELECT id, name, image_url FROM products ORDER BY id ASC');
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($products)) {
    echo "No products found in database.\n";
    exit(0);
}

$updateStmt = $db->prepare('UPDATE products SET image_url = :image_url WHERE id = :id');

$migrated = 0;
$skipped = 0;
$failed = 0;

foreach ($products as $product) {
    $id = (int)$product['id'];
    $name = (string)$product['name'];
    $url = trim((string)($product['image_url'] ?? ''));

    if ($url === '') {
        echo "[SKIP] #{$id} {$name}: empty image_url\n";
        $skipped++;
        continue;
    }

    if ($storage->isBucketUrl($url)) {
        echo "[SKIP] #{$id} {$name}: already in Supabase Storage\n";
        $skipped++;
        continue;
    }

    echo "[FETCH] #{$id} {$name} <- {$url}\n";
    $download = downloadImage($url);
    if (!$download['success']) {
        echo "  [FAIL] Download failed: {$download['error']}\n";
        $failed++;
        continue;
    }

    $bytes = $download['bytes'];
    $mime = $storage->detectMimeFromBytes($bytes);
    $ext = SupabaseStorage::extensionForMime($mime);

    if ($ext === null) {
        echo "  [FAIL] Unsupported MIME type detected: " . ($mime ?: 'unknown') . "\n";
        $failed++;
        continue;
    }

    $slug = SupabaseStorage::slugifyName($name);
    $objectPath = "products/product-{$id}-{$slug}.{$ext}";

    $upload = $storage->uploadBytes($bytes, $objectPath, $mime);
    if (!$upload['success']) {
        echo "  [FAIL] Upload failed: {$upload['error']}\n";
        $failed++;
        continue;
    }

    $newUrl = $upload['url'];
    $updateStmt->execute([
        ':image_url' => $newUrl,
        ':id'        => $id,
    ]);

    echo "  [OK] Uploaded -> {$newUrl}\n";
    $migrated++;
}

echo "\nMigration complete: {$migrated} migrated, {$skipped} skipped, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);

function downloadImage(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: image/jpeg,image/png,image/webp,image/gif,*/*;q=0.8',
        ],
    ]);

    $bytes = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($bytes === false || $err !== '') {
        return ['success' => false, 'error' => $err ?: 'Unknown cURL error'];
    }
    if ($code < 200 || $code >= 300) {
        return ['success' => false, 'error' => "HTTP {$code}"];
    }
    if (strlen($bytes) === 0) {
        return ['success' => false, 'error' => 'Empty response body'];
    }

    return ['success' => true, 'bytes' => $bytes];
}
