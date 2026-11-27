<?php
declare(strict_types=1);

/**
 * Send HTTP security headers on every response.
 */
function send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

/**
 * Resolve the client IP address safely.
 */
function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return substr(trim((string) $ip), 0, 45);
}

/**
 * Check if a rate-limit key is currently locked out.
 * Returns null if allowed, or remaining seconds if locked.
 */
function check_rate_limit(PDO $pdo, string $rateKey, int $maxAttempts = 5, int $windowSeconds = 900): ?int
{
    try {
        $stmt = $pdo->prepare('SELECT attempts, first_attempt_at, locked_until FROM rate_limits WHERE rate_key = :k LIMIT 1');
        $stmt->execute([':k' => $rateKey]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $now = time();
        if (!empty($row['locked_until'])) {
            $lockedTs = strtotime((string) $row['locked_until']);
            if ($lockedTs !== false && $lockedTs > $now) {
                return $lockedTs - $now;
            }
        }

        $firstTs = strtotime((string) $row['first_attempt_at']);
        if ($firstTs !== false && ($now - $firstTs) > $windowSeconds) {
            // Window expired; reset record
            $pdo->prepare('DELETE FROM rate_limits WHERE rate_key = :k')->execute([':k' => $rateKey]);
            return null;
        }

        if ((int) $row['attempts'] >= $maxAttempts) {
            return max(1, $windowSeconds - ($now - (int) $firstTs));
        }

        return null;
    } catch (Throwable) {
        return null;
    }
}

/**
 * Record an attempt against a rate-limit key and lock if threshold reached.
 */
function record_rate_limit_hit(PDO $pdo, string $rateKey, int $maxAttempts = 5, int $windowSeconds = 900, int $lockSeconds = 900): void
{
    try {
        $nowStr = date('Y-m-d H:i:s');
        $ip = client_ip();

        $stmt = $pdo->prepare('SELECT id, attempts, first_attempt_at FROM rate_limits WHERE rate_key = :k LIMIT 1');
        $stmt->execute([':k' => $rateKey]);
        $row = $stmt->fetch();

        if (!$row) {
            $lockedUntil = $maxAttempts <= 1 ? date('Y-m-d H:i:s', time() + $lockSeconds) : null;
            $pdo->prepare(
                'INSERT INTO rate_limits (rate_key, ip_address, attempts, first_attempt_at, locked_until) VALUES (:k, :ip, 1, :now, :lock)'
            )->execute([
                ':k' => $rateKey,
                ':ip' => $ip,
                ':now' => $nowStr,
                ':lock' => $lockedUntil,
            ]);
            return;
        }

        $firstTs = strtotime((string) $row['first_attempt_at']) ?: time();
        if ((time() - $firstTs) > $windowSeconds) {
            $pdo->prepare(
                'UPDATE rate_limits SET attempts = 1, first_attempt_at = :now, locked_until = NULL, ip_address = :ip WHERE id = :id'
            )->execute([
                ':now' => $nowStr,
                ':ip' => $ip,
                ':id' => $row['id'],
            ]);
            return;
        }

        $newAttempts = (int) $row['attempts'] + 1;
        $lockedUntil = $newAttempts >= $maxAttempts ? date('Y-m-d H:i:s', time() + $lockSeconds) : null;

        $pdo->prepare(
            'UPDATE rate_limits SET attempts = :att, locked_until = :lock, ip_address = :ip WHERE id = :id'
        )->execute([
            ':att' => $newAttempts,
            ':lock' => $lockedUntil,
            ':ip' => $ip,
            ':id' => $row['id'],
        ]);
    } catch (Throwable) {
        // Ignore if rate_limits table not migrated yet
    }
}

/**
 * Clear rate-limit counter on successful authentication.
 */
function clear_rate_limit(PDO $pdo, string $rateKey): void
{
    try {
        $pdo->prepare('DELETE FROM rate_limits WHERE rate_key = :k')->execute([':k' => $rateKey]);
    } catch (Throwable) {
    }
}

/**
 * Verify hidden honeypot & minimum submission time for public anti-spam.
 */
function verify_form_antispam(int $minSeconds = 2): bool
{
    $honeypot = trim((string) ($_POST['company_website_url'] ?? ''));
    if ($honeypot !== '') {
        return false;
    }

    $renderedAt = (int) ($_POST['form_rendered_at'] ?? 0);
    if ($renderedAt > 0 && (time() - $renderedAt) < $minSeconds) {
        return false;
    }

    return true;
}

/**
 * Render anti-spam hidden inputs for public forms.
 */
function render_antispam_fields(): string
{
    $ts = time();
    return '<div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">'
        . '<label for="company_website_url">Leave blank</label>'
        . '<input type="text" id="company_website_url" name="company_website_url" tabindex="-1" autocomplete="off" value="">'
        . '</div>'
        . '<input type="hidden" name="form_rendered_at" value="' . $ts . '">';
}

/**
 * Sanitize rich text HTML: allow paragraphs, bold, italic, bullet/numbered lists, line breaks, and validated links only.
 * Strips all scripts, event handlers, styles, and unsafe tags (Requirement A10).
 */
function sanitize_rich_html(string $input): string
{
    $input = trim($input);
    if ($input === '') {
        return '';
    }

    // Plain-text fallback: wrap plain lines in <p> if user pasted plain text with no tags
    if (!preg_match('/<[a-z][\s\S]*>/i', $input)) {
        $paragraphs = preg_split('/\R{2,}/', $input) ?: [$input];
        $out = '';
        foreach ($paragraphs as $p) {
            $p = trim($p);
            if ($p !== '') {
                $out .= '<p>' . nl2br(htmlspecialchars($p, ENT_QUOTES, 'UTF-8')) . '</p>';
            }
        }
        return $out;
    }

    $allowedTags = ['p', 'strong', 'b', 'em', 'i', 'ul', 'ol', 'li', 'br', 'a'];

    libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="clean-root">' . $input . '</div></body></html>';
    $dom->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $root = $dom->getElementById('clean-root');
    if (!$root) {
        return '<p>' . htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8') . '</p>';
    }

    $cleanNode = function (DOMNode $node) use (&$cleanNode, $dom, $allowedTags): void {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                $tag = strtolower($child->nodeName);
                // Convert h1-h6 or div to p
                if (in_array($tag, ['div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
                    $p = $dom->createElement('p');
                    while ($child->firstChild) {
                        $p->appendChild($child->firstChild);
                    }
                    $node->replaceChild($p, $child);
                    $cleanNode($p);
                    continue;
                }

                if (!in_array($tag, $allowedTags, true)) {
                    // Remove script/style content completely; unwrap other tags
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg'], true)) {
                        $node->removeChild($child);
                    } else {
                        $cleanNode($child);
                        while ($child->firstChild) {
                            $node->insertBefore($child->firstChild, $child);
                        }
                        $node->removeChild($child);
                    }
                    continue;
                }

                // Clean attributes
                $attrsToRemove = [];
                if ($child->hasAttributes()) {
                    foreach ($child->attributes as $attr) {
                        $attrsToRemove[] = $attr->nodeName;
                    }
                }
                $hrefVal = '';
                if ($tag === 'a' && $child instanceof DOMElement && $child->hasAttribute('href')) {
                    $rawHref = trim($child->getAttribute('href'));
                    if (preg_match('/^(https?:\/\/|\/|mailto:)/i', $rawHref) && !preg_match('/^(javascript|data|vbscript):/i', $rawHref)) {
                        $hrefVal = $rawHref;
                    }
                }
                foreach ($attrsToRemove as $attrName) {
                    if ($child instanceof DOMElement) {
                        $child->removeAttribute($attrName);
                    }
                }
                if ($tag === 'a' && $child instanceof DOMElement) {
                    if ($hrefVal !== '') {
                        $child->setAttribute('href', $hrefVal);
                        if (str_starts_with(strtolower($hrefVal), 'http')) {
                            $child->setAttribute('target', '_blank');
                            $child->setAttribute('rel', 'noopener noreferrer');
                        }
                    } else {
                        // Invalid link -> unwrap text
                        while ($child->firstChild) {
                            $node->insertBefore($child->firstChild, $child);
                        }
                        $node->removeChild($child);
                        continue;
                    }
                }

                $cleanNode($child);
            } elseif ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
            }
        }
    };

    $cleanNode($root);

    $html = '';
    foreach ($root->childNodes as $child) {
        $html .= $dom->saveHTML($child);
    }

    return trim($html);
}

/**
 * Write an entry to the admin audit trail (Requirement A11 & 7.3).
 */
function log_audit(PDO $pdo, string $action, string $entityType, ?int $entityId, string $summary, mixed $oldValue = null, mixed $newValue = null): void
{
    try {
        $user = current_user($pdo);
        $userId = $user ? (int) $user['id'] : null;
        $userName = $user ? (string) ($user['full_name'] . ' (' . $user['email'] . ')') : 'System';

        $oldStr = is_array($oldValue) || is_object($oldValue) ? json_encode($oldValue, JSON_UNESCAPED_UNICODE) : ($oldValue !== null ? (string) $oldValue : null);
        $newStr = is_array($newValue) || is_object($newValue) ? json_encode($newValue, JSON_UNESCAPED_UNICODE) : ($newValue !== null ? (string) $newValue : null);

        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (user_id, user_name, action, entity_type, entity_id, summary, old_value, new_value, ip_address, created_at)
             VALUES (:uid, :uname, :act, :etype, :eid, :sum, :oldv, :newv, :ip, NOW())'
        );
        $stmt->execute([
            ':uid' => $userId,
            ':uname' => $userName,
            ':act' => $action,
            ':etype' => $entityType,
            ':eid' => $entityId,
            ':sum' => $summary,
            ':oldv' => $oldStr,
            ':newv' => $newStr,
            ':ip' => client_ip(),
        ]);
    } catch (Throwable) {
        // Gracefully skip if table does not exist yet
    }
}

/**
 * Check if current user is Owner (role === 'admin').
 */
function is_owner(PDO $pdo): bool
{
    if (!is_logged_in()) {
        return false;
    }
    $user = current_user($pdo);
    return ($user['role'] ?? 'user') === 'admin';
}

/**
 * Require full Owner ('admin') permission; blocks 'staff' with clear error (Requirement A12).
 */
function require_owner(PDO $pdo): void
{
    require_login();
    if (!is_owner($pdo)) {
        set_flash('error', 'Access denied: Only the store Owner (Administrator) can perform this action.');
        redirect(is_admin($pdo) ? 'dashboard.php' : url('index.php'));
    }
}

/**
 * Generate a complete SQL dump of the active database for backups (Requirement DEV-T8).
 */
function export_database_sql(PDO $pdo): string
{
    $sql = "-- Resources Enterprises Database Backup\n";
    $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
        if (!$createRow || empty($createRow[1])) {
            continue;
        }
        $sql .= "-- Table structure for `{$table}`\n";
        $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
        $sql .= $createRow[1] . ";\n\n";

        $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        if ($rows !== []) {
            $cols = array_keys($rows[0]);
            $colList = '`' . implode('`, `', $cols) . '`';
            foreach ($rows as $row) {
                $vals = [];
                foreach ($row as $val) {
                    $vals[] = $val === null ? 'NULL' : $pdo->quote((string) $val);
                }
                $sql .= "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $vals) . ");\n";
            }
            $sql .= "\n";
        }
    }

    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $sql;
}
