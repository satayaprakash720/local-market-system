<?php
// core/helpers.php - Shared helpers (base URL calculation, etc.)

// Optional uncommitted local overrides, e.g. config/db.local.php returning
// ['host' => '127.0.0.1', 'port' => '3308', 'name' => 'local_farmer_db', 'debug' => true].
// Environment variables always take precedence over this file.
$appLocalConfigFile = __DIR__ . '/../config/db.local.php';
$GLOBALS['app_local_config'] = [];
if (is_file($appLocalConfigFile)) {
    // Buffer the include so stray whitespace/BOM in the untracked local config
    // can never be emitted into HTML, JSON or file downloads.
    ob_start();
    $loadedLocalConfig = require $appLocalConfigFile;
    ob_end_clean();
    if (is_array($loadedLocalConfig)) {
        $GLOBALS['app_local_config'] = $loadedLocalConfig;
    }
}
unset($appLocalConfigFile, $loadedLocalConfig);

// Hide PHP errors from visitors unless debugging is explicitly enabled.
$appDebugEnv = getenv('APP_DEBUG');
if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', $appDebugEnv !== false ? $appDebugEnv === '1' : !empty($GLOBALS['app_local_config']['debug']));
}
if (!APP_DEBUG) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}
error_reporting(E_ALL);

if (!defined('BASE_URL')) {
    // Works both at the web root (e.g. https://example.com/) and in a
    // sub-folder (e.g. http://localhost/local_market_system/public).
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $basePath   = str_replace('\\', '/', dirname($scriptName));

    if ($basePath === '/' || $basePath === '.') {
        $basePath = '';
    }

    define('BASE_URL', rtrim($basePath, '/'));
}

if (!function_exists('base_url')) {
    /**
     * Build an absolute-path URL for the application.
     * Example: base_url('auth/login') => /local_market_system/public/auth/login
     */
    function base_url(string $path = ''): string
    {
        return BASE_URL . '/' . ltrim($path, '/');
    }
}

if (!function_exists('redirect')) {
    /**
     * Redirect to an application path and stop execution.
     */
    function redirect(string $path): void
    {
        header('Location: ' . base_url($path));
        exit;
    }
}

if (!function_exists('store_uploaded_image')) {
    /**
     * Validate an uploaded image by its real content and store it under a
     * random, safe file name. Never trusts the client supplied name/type.
     *
     * @param array{name?: string, type?: string, tmp_name?: string, error?: int, size?: int} $file
     * @param string[] $allowedExt
     * @return array{ok: bool, filename: ?string, error: ?string}
     */
    function store_uploaded_image(
        array $file,
        string $uploadDir,
        string $prefix = 'img_',
        array $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        int $maxBytes = 5242880
    ): array {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'filename' => null, 'error' => 'Image is too large.'];
        }
        if ($error !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['ok' => false, 'filename' => null, 'error' => 'Image upload failed.'];
        }
        $size = @filesize($file['tmp_name']);
        if ($size === false || $size > $maxBytes) {
            return ['ok' => false, 'filename' => null, 'error' => 'Image is too large (max ' . round($maxBytes / 1048576) . ' MB).'];
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || empty($info[2])) {
            return ['ok' => false, 'filename' => null, 'error' => 'The uploaded file is not a valid image.'];
        }
        $typeMap = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_GIF  => 'gif',
            IMAGETYPE_WEBP => 'webp',
        ];
        $ext = $typeMap[$info[2]] ?? null;
        if ($ext === null || !in_array($ext, $allowedExt, true)) {
            return ['ok' => false, 'filename' => null, 'error' => 'Only JPG, PNG, GIF or WEBP images are allowed.'];
        }
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['ok' => false, 'filename' => null, 'error' => 'Could not create the upload directory.'];
        }
        $uploadDir = rtrim($uploadDir, '/\\');
        $filename = $prefix . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . DIRECTORY_SEPARATOR . $filename)) {
            return ['ok' => false, 'filename' => null, 'error' => 'Image upload failed.'];
        }
        @chmod($uploadDir . DIRECTORY_SEPARATOR . $filename, 0644);
        return ['ok' => true, 'filename' => $filename, 'error' => null];
    }
}

if (!function_exists('harden_session_cookie')) {
    /**
     * Harden the session cookie before the session starts.
     */
    function harden_session_cookie(): void
    {
        if (session_status() !== PHP_SESSION_NONE || headers_sent()) {
            return;
        }
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
    }
}

if (!function_exists('get_setting')) {
    /**
     * Read a value from the app settings table, falling back to a default when
     * the table or key does not exist yet.
     */
    function get_setting(string $key, string $default = ''): string
    {
        if (!class_exists('Database')) {
            return $default;
        }
        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
            $stmt->execute([$key]);
            $value = $stmt->fetchColumn();
            return ($value === false || $value === null || $value === '') ? $default : (string)$value;
        } catch (Throwable $e) {
            return $default;
        }
    }
}

if (!function_exists('subscription_monthly_price')) {
    /**
     * Current farmer subscription price per month (MMK).
     */
    function subscription_monthly_price(): int
    {
        $price = (int)get_setting('farmer_monthly_price', '15000');
        return $price > 0 ? $price : 15000;
    }
}
