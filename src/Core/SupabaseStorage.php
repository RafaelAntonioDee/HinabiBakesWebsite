<?php

namespace App\Core;

class SupabaseStorage {
    private string $baseUrl;
    private string $apiKey;
    private string $bucket;

    private const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5 MB

    private const ALLOWED_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    public function __construct(?string $bucket = null) {
        $this->baseUrl = rtrim((string)env('SUPABASE_URL', ''), '/');
        $serviceKey = trim((string)env('SUPABASE_SERVICE_ROLE_KEY', ''));
        if ($serviceKey === '' || $this->isPlaceholder($serviceKey)) {
            $serviceKey = trim((string)env('SUPABASE_SECRET_KEY', ''));
        }
        if ($serviceKey === '' || $this->isPlaceholder($serviceKey)) {
            $anonKey = trim((string)env('SUPABASE_ANON_KEY', ''));
            $serviceKey = $this->isPlaceholder($anonKey) ? '' : $anonKey;
        }
        $this->apiKey = $serviceKey;
        $this->bucket = $bucket ?? trim((string)env('SUPABASE_STORAGE_BUCKET', 'product-images'));
    }

    private function isPlaceholder(string $value): bool {
        if ($value === '') {
            return true;
        }
        $lower = strtolower($value);
        return str_starts_with($lower, 'your_') || str_contains($lower, 'placeholder');
    }

    public function isConfigured(): bool {
        return $this->baseUrl !== '' && $this->apiKey !== '' && $this->bucket !== '';
    }

    public function getBucket(): string {
        return $this->bucket;
    }

    public function getPublicUrl(string $objectPath): string {
        $encodedPath = $this->encodeObjectPath($objectPath);
        return "{$this->baseUrl}/storage/v1/object/public/{$this->bucket}/{$encodedPath}";
    }

    public function isBucketUrl(string $url): bool {
        if ($this->baseUrl === '' || $this->bucket === '') {
            return false;
        }
        $prefix = "{$this->baseUrl}/storage/v1/object/public/{$this->bucket}/";
        return str_starts_with($url, $prefix);
    }

    /**
     * Ensure the target public bucket exists in Supabase Storage.
     */
    public function ensureBucketExists(): array {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error'   => 'Supabase Storage is not configured. Set SUPABASE_URL and SUPABASE_SERVICE_ROLE_KEY in .env.',
            ];
        }

        $endpoint = "{$this->baseUrl}/storage/v1/bucket";
        $payload = json_encode([
            'id'                 => $this->bucket,
            'name'               => $this->bucket,
            'public'             => true,
            'file_size_limit'    => self::MAX_FILE_SIZE,
            'allowed_mime_types' => array_keys(self::ALLOWED_MIME_MAP),
        ]);

        $response = $this->request('POST', $endpoint, $payload, [
            'Content-Type: application/json',
        ]);

        if ($response['http_code'] >= 200 && $response['http_code'] < 300) {
            return ['success' => true, 'created' => true];
        }

        // 409 Conflict or duplicate message means bucket already exists
        if ($response['http_code'] === 409 || str_contains(strtolower($response['body']), 'already exists') || str_contains(strtolower($response['body']), 'duplicate')) {
            return ['success' => true, 'created' => false];
        }

        return [
            'success' => false,
            'error'   => $this->extractErrorMessage($response, 'Failed to create Supabase Storage bucket.'),
        ];
    }

    /**
     * Validate and upload an image from $_FILES into Supabase Storage.
     */
    public function uploadUploadedFile(array $file, string $folder = 'products', ?string $nameHint = null): array {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error'   => 'Supabase Storage is not configured. Add SUPABASE_SERVICE_ROLE_KEY to .env.',
            ];
        }

        $uploadErr = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($uploadErr !== UPLOAD_ERR_OK) {
            return [
                'success' => false,
                'error'   => $this->describeUploadError((int)$uploadErr),
            ];
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return [
                'success' => false,
                'error'   => 'Invalid uploaded image file.',
            ];
        }

        $size = (int)($file['size'] ?? filesize($tmpPath));
        if ($size <= 0) {
            return ['success' => false, 'error' => 'Uploaded image file is empty.'];
        }
        if ($size > self::MAX_FILE_SIZE) {
            return ['success' => false, 'error' => 'Image file must be 5 MB or smaller.'];
        }

        $mime = $this->detectMimeType($tmpPath);
        if (!isset(self::ALLOWED_MIME_MAP[$mime])) {
            return ['success' => false, 'error' => 'Only JPG, PNG, WEBP, and GIF images are allowed.'];
        }

        $bytes = file_get_contents($tmpPath);
        if ($bytes === false) {
            return ['success' => false, 'error' => 'Failed to read uploaded image file.'];
        }

        $ext = self::ALLOWED_MIME_MAP[$mime];
        $slug = $this->slugify($nameHint ?: pathinfo((string)($file['name'] ?? 'product'), PATHINFO_FILENAME));
        $unique = date('YmdHis') . '-' . bin2hex(random_bytes(4));
        $folder = trim($folder, '/');
        $objectPath = ($folder !== '' ? "{$folder}/" : '') . "{$slug}-{$unique}.{$ext}";

        return $this->uploadBytes($bytes, $objectPath, $mime);
    }

    /**
     * Upload raw bytes to a specific object path in the Supabase Storage bucket.
     */
    public function uploadBytes(string $bytes, string $objectPath, string $contentType): array {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error'   => 'Supabase Storage is not configured. Add SUPABASE_SERVICE_ROLE_KEY to .env.',
            ];
        }

        if (!isset(self::ALLOWED_MIME_MAP[$contentType])) {
            return ['success' => false, 'error' => "Unsupported image MIME type: {$contentType}"];
        }

        if (strlen($bytes) > self::MAX_FILE_SIZE) {
            return ['success' => false, 'error' => 'Image exceeds the 5 MB size limit.'];
        }

        $objectPath = ltrim($objectPath, '/');
        $encodedPath = $this->encodeObjectPath($objectPath);
        $endpoint = "{$this->baseUrl}/storage/v1/object/{$this->bucket}/{$encodedPath}";

        $response = $this->request('POST', $endpoint, $bytes, [
            "Content-Type: {$contentType}",
            'x-upsert: true',
            'cache-control: 3600',
        ]);

        if ($response['http_code'] >= 200 && $response['http_code'] < 300) {
            return [
                'success' => true,
                'path'    => $objectPath,
                'url'     => $this->getPublicUrl($objectPath),
            ];
        }

        return [
            'success' => false,
            'error'   => $this->extractErrorMessage($response, 'Failed to upload image to Supabase Storage.'),
        ];
    }

    /**
     * Delete an existing object from this bucket given its public URL (best-effort cleanup).
     */
    public function deleteByPublicUrl(string $publicUrl): bool {
        if (!$this->isConfigured() || !$this->isBucketUrl($publicUrl)) {
            return false;
        }

        $prefix = "{$this->baseUrl}/storage/v1/object/public/{$this->bucket}/";
        $encodedRelative = substr($publicUrl, strlen($prefix));
        if ($encodedRelative === '' || str_contains($encodedRelative, '..')) {
            return false;
        }

        $endpoint = "{$this->baseUrl}/storage/v1/object/{$this->bucket}/{$encodedRelative}";
        $response = $this->request('DELETE', $endpoint);

        return $response['http_code'] >= 200 && $response['http_code'] < 300;
    }

    /**
     * Detect MIME type from a file path or raw binary string.
     */
    public function detectMimeType(string $filePath): string {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $filePath) ?: '';
                finfo_close($finfo);
                if ($mime !== '') {
                    return $mime;
                }
            }
        }
        $info = @getimagesize($filePath);
        return is_array($info) && !empty($info['mime']) ? $info['mime'] : '';
    }

    public function detectMimeFromBytes(string $bytes): string {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_buffer($finfo, $bytes) ?: '';
                finfo_close($finfo);
                if ($mime !== '') {
                    return $mime;
                }
            }
        }
        $info = @getimagesizefromstring($bytes);
        return is_array($info) && !empty($info['mime']) ? $info['mime'] : '';
    }

    public static function extensionForMime(string $mime): ?string {
        return self::ALLOWED_MIME_MAP[$mime] ?? null;
    }

    public static function slugifyName(string $text): string {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');
        return $text !== '' ? substr($text, 0, 60) : 'product';
    }

    private function slugify(string $text): string {
        return self::slugifyName($text);
    }

    private function encodeObjectPath(string $objectPath): string {
        $segments = array_filter(explode('/', ltrim($objectPath, '/')), fn($s) => $s !== '');
        return implode('/', array_map('rawurlencode', $segments));
    }

    private function describeUploadError(int $code): string {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Image file exceeds the server upload size limit.',
            UPLOAD_ERR_PARTIAL                        => 'Image upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE                        => 'No image file was uploaded.',
            default                                   => 'An error occurred while uploading the image.',
        };
    }

    private function extractErrorMessage(array $response, string $fallback): string {
        if (!empty($response['curl_error'])) {
            return 'Storage connection error: ' . $response['curl_error'];
        }
        $decoded = json_decode($response['body'], true);
        if (is_array($decoded)) {
            $msg = $decoded['message'] ?? $decoded['error'] ?? null;
            if (is_string($msg) && $msg !== '') {
                return "Supabase Storage error ({$response['http_code']}): {$msg}";
            }
        }
        return "{$fallback} (HTTP {$response['http_code']})";
    }

    private function request(string $method, string $url, ?string $body = null, array $extraHeaders = []): array {
        $ch = curl_init($url);
        $headers = array_merge([
            "apikey: {$this->apiKey}",
            "Authorization: Bearer {$this->apiKey}",
        ], $extraHeaders);

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $responseBody = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'http_code'  => $httpCode,
            'body'       => is_string($responseBody) ? $responseBody : '',
            'curl_error' => $curlErr,
        ];
    }
}
