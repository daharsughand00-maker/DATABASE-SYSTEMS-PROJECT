<?php
/**
 * Database connection using PDO
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'freelancehub_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Please ensure MySQL is running and the database is imported.');
}

/**
 * Get base URL path for links (works when app is in /freelancehub/)
 */
function base_url(string $path = ''): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $base = preg_replace('#/(client|freelancer|includes|admin)$#', '', $scriptDir);
    $base = rtrim($base, '/');
    if ($path !== '') {
        return $base . '/' . ltrim($path, '/');
    }
    return $base ?: '';
}

/**
 * Escape output for HTML
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency
 */
function format_money(float $amount): string
{
    return '$' . number_format($amount, 2);
}

/**
 * Format date for display
 */
function format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    return date('M j, Y', strtotime($date));
}

/**
 * Truncate text
 */
function truncate(string $text, int $length = 100): string
{
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '…';
}

/**
 * Create a notification for a user
 */
function create_notification(PDO $pdo, int $userId, string $message, string $type, ?int $relatedId = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, message, type, related_id) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $message, $type, $relatedId]);
}

/**
 * Render star rating display (1-5)
 */
function render_stars(float $rating): string
{
    $rounded = (int) round($rating);
    return str_repeat('★', $rounded) . str_repeat('☆', 5 - $rounded);
}

/**
 * Get month labels for chart data (last N months)
 */
function get_last_month_labels(int $months = 6): array
{
    $labels = [];
    for ($i = $months - 1; $i >= 0; $i--) {
        $labels[] = date('M Y', strtotime("-{$i} months"));
    }
    return $labels;
}
