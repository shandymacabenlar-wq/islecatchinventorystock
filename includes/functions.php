<?php
/**
 * Shared helper functions for the Squid System.
 */

if (!function_exists('e')) {
    /** Escape output for HTML. */
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('peso')) {
    /** Format a number as Philippine pesos. */
    function peso($value): string
    {
        return '₱' . number_format((float) $value, 2);
    }
}

if (!function_exists('qty')) {
    /** Format a quantity, trimming trailing zeros. */
    function qty($value): string
    {
        $n = (float) $value;
        return rtrim(rtrim(number_format($n, 2, '.', ','), '0'), '.');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('is_post')) {
    function is_post(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }
}

if (!function_exists('flash')) {
    /** Queue a one-time flash message (success|error|info). */
    function flash(string $type, string $message): void
    {
        $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('pull_flashes')) {
    /** Return and clear queued flash messages. */
    function pull_flashes(): array
    {
        $messages = $_SESSION['flash_messages'] ?? [];
        unset($_SESSION['flash_messages']);
        return $messages;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf')) {
    /** Abort the request if the POSTed CSRF token is missing or invalid. */
    function verify_csrf(): void
    {
        $posted = $_POST['csrf_token'] ?? '';
        $stored = $_SESSION['csrf_token'] ?? '';
        if ($stored === '' || !hash_equals($stored, $posted)) {
            http_response_code(419);
            exit('Your session expired. Please go back, refresh the page, and try again.');
        }
    }
}

if (!function_exists('current_user')) {
    /** Return the signed-in user or null. */
    function current_user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        return [
            'id'        => (int) $_SESSION['user_id'],
            'name'      => $_SESSION['full_name'] ?? 'User',
            'username'  => $_SESSION['username'] ?? 'user',
            'role'      => $_SESSION['role'] ?? 'Staff',
        ];
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $first = $parts[0] ?? '';
        $last  = count($parts) > 1 ? end($parts) : '';
        $result = strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
        return $result !== '' ? $result : '?';
    }
}

if (!function_exists('activity_log')) {
    /** Write an audit trail entry for the current user. */
    function activity_log(mysqli $conn, string $type, string $description): void
    {
        $username = $_SESSION['username'] ?? 'system';
        $stmt = $conn->prepare("INSERT INTO activity_logs (username, action_type, description) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('sss', $username, $type, $description);
            $stmt->execute();
            $stmt->close();
        }
    }
}

if (!function_exists('valid_month')) {
    /** Validate a YYYY-MM string, falling back to the current month. */
    function valid_month(?string $month): string
    {
        if ($month && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return $month;
        }
        return date('Y-m');
    }
}

if (!function_exists('month_label')) {
    function month_label(string $month): string
    {
        $ts = strtotime($month . '-01');
        return $ts ? date('F Y', $ts) : $month;
    }
}

if (!function_exists('movement_badge')) {
    function movement_badge(string $type): string
    {
        return $type === 'STOCK_IN'
            ? '<span class="badge badge-cyan"><i class="fa-solid fa-arrow-down"></i> Stock-In</span>'
            : '<span class="badge badge-emerald"><i class="fa-solid fa-arrow-up"></i> Stock-Out</span>';
    }
}
