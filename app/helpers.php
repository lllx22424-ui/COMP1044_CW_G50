<?php
/**
 * Generic helper functions shared by all pages.
 * No state here other than session-backed flash messages.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $pos    = strpos($script, '/public/');
    if ($pos === false) {
        return '';
    }
    return substr($script, 0, $pos + strlen('/public'));
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Invalid CSRF token.');
    }
    unset($_SESSION['csrf']);
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_pull(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? null;
    return is_string($v) ? trim($v) : $default;
}

function get(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? null;
    return is_string($v) ? trim($v) : $default;
}

function paginate(PDO $pdo, string $countSql, string $dataSql, array $params, int $perPage = 20): array
{
    $page = max(1, (int) get('page'));
    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $dataSql .= " LIMIT {$perPage} OFFSET {$offset}";
    $stmt = $pdo->prepare($dataSql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    return [
        'rows'    => $rows,
        'total'   => $total,
        'page'    => $page,
        'pages'   => max(1, (int) ceil($total / $perPage)),
        'perPage' => $perPage,
    ];
}

function pagination_html(array $pg): string
{
    if ($pg['pages'] <= 1) {
        return '';
    }
    $q = $_GET;
    unset($q['page']);
    $base = http_build_query($q);
    if ($base !== '') {
        $base .= '&amp;';
    }

    $html = '<div class="pagination">';
    if ($pg['page'] > 1) {
        $html .= '<a class="btn btn-secondary" href="?' . $base . 'page=' . ($pg['page'] - 1) . '">&laquo; Prev</a> ';
    }
    $start = max(1, $pg['page'] - 2);
    $end   = min($pg['pages'], $pg['page'] + 2);
    for ($i = $start; $i <= $end; $i++) {
        if ($i === $pg['page']) {
            $html .= '<span class="btn btn-secondary" style="pointer-events:none;font-weight:700">' . $i . '</span> ';
        } else {
            $html .= '<a class="btn btn-secondary" href="?' . $base . 'page=' . $i . '">' . $i . '</a> ';
        }
    }
    if ($pg['page'] < $pg['pages']) {
        $html .= '<a class="btn btn-secondary" href="?' . $base . 'page=' . ($pg['page'] + 1) . '">Next &raquo;</a>';
    }
    $html .= '</div>';
    return $html;
}
