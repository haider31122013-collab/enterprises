<?php
declare(strict_types=1);

/**
 * Strip newline/carriage-return characters to prevent SMTP/mail header injection.
 */
function sanitize_mail_header(string $val): string
{
    return trim((string) preg_replace('/[\r\n]+/', ' ', $val));
}

/**
 * Send a transactional HTML email using configured SMTP settings (Admin Panel -> Site Content -> Email/SMTP),
 * falling back to native PHP mail() when SMTP is not configured.
 */
function send_site_email(PDO $pdo, string $to, string $subject, string $htmlBody, ?string $replyTo = null, ?string &$errorOut = null): bool
{
    $to = sanitize_mail_header($to);
    $subject = sanitize_mail_header($subject);
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $errorOut = 'Invalid recipient email address.';
        return false;
    }

    $fromName = sanitize_mail_header(site_setting('smtp_from_name', site_setting('site_name', 'Resources Enterprises')));
    $fallbackFrom = sanitize_mail_header(site_setting('notification_email', site_setting('footer_email', 'no-reply@resourcesenterprises.com')));
    $smtpHost = trim(site_setting('smtp_host', ''));
    $smtpPort = (int) site_setting('smtp_port', '587');
    $smtpUser = sanitize_mail_header(site_setting('smtp_user', ''));
    $smtpPass = site_setting('smtp_pass', '');
    $smtpEnc = strtolower(trim(site_setting('smtp_encryption', 'tls')));

    $fromEmail = filter_var($smtpUser, FILTER_VALIDATE_EMAIL) ? $smtpUser : $fallbackFrom;
    $safeReplyTo = ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) ? sanitize_mail_header($replyTo) : $fromEmail;

    if ($smtpHost !== '' && $smtpUser !== '' && $smtpPass !== '') {
        return smtp_send_raw(
            $smtpHost,
            $smtpPort > 0 ? $smtpPort : 587,
            $smtpEnc,
            $smtpUser,
            $smtpPass,
            $fromEmail,
            $fromName,
            $to,
            $safeReplyTo,
            $subject,
            $htmlBody,
            $errorOut
        );
    }

    // PHP native mail() fallback (works on Hostinger shared/cloud hosting out of the box)
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        "From: {$fromName} <{$fromEmail}>",
        "Reply-To: {$safeReplyTo}",
        'X-Mailer: PHP/' . PHP_VERSION,
    ];

    $ok = @mail($to, $subject, $htmlBody, implode("\r\n", $headers));
    if (!$ok) {
        $errorOut = 'PHP mail() returned false. Configure SMTP credentials in Admin Panel -> Site Content -> SEO & Email.';
    }
    return $ok;
}

/**
 * Minimal dependency-free SMTP client supporting SSL (port 465) and STARTTLS (port 587).
 */
function smtp_send_raw(
    string $host,
    int $port,
    string $encryption,
    string $username,
    string $password,
    string $fromEmail,
    string $fromName,
    string $to,
    string $replyTo,
    string $subject,
    string $htmlBody,
    ?string &$errorOut = null
): bool {
    $transportHost = ($encryption === 'ssl') ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";
    $ctx = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ],
    ]);

    $socket = @stream_socket_client($transportHost, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx);
    if (!$socket) {
        $errorOut = "SMTP connect failed: {$errstr} ({$errno})";
        return false;
    }

    stream_set_timeout($socket, 12);

    $readResp = function () use ($socket): array {
        $data = '';
        while (($line = fgets($socket, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($data, 0, 3);
        return [$code, trim($data)];
    };

    $sendCmd = function (string $cmd, array $expectedCodes) use ($socket, $readResp, &$errorOut): bool {
        fwrite($socket, $cmd . "\r\n");
        [$code, $resp] = $readResp();
        if (!in_array($code, $expectedCodes, true)) {
            $errorOut = "SMTP error after command: {$resp}";
            return false;
        }
        return true;
    };

    [$greetCode, $greetResp] = $readResp();
    if ($greetCode !== 220) {
        $errorOut = "SMTP greeting error: {$greetResp}";
        fclose($socket);
        return false;
    }

    $ehloHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!$sendCmd("EHLO {$ehloHost}", [250])) {
        fclose($socket);
        return false;
    }

    if ($encryption === 'tls') {
        if (!$sendCmd('STARTTLS', [220])) {
            fclose($socket);
            return false;
        }
        $cryptoOk = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if (!$cryptoOk) {
            $errorOut = 'SMTP STARTTLS handshake failed.';
            fclose($socket);
            return false;
        }
        if (!$sendCmd("EHLO {$ehloHost}", [250])) {
            fclose($socket);
            return false;
        }
    }

    if (!$sendCmd('AUTH LOGIN', [334])) {
        fclose($socket);
        return false;
    }
    if (!$sendCmd(base64_encode($username), [334])) {
        fclose($socket);
        return false;
    }
    if (!$sendCmd(base64_encode($password), [235])) {
        fclose($socket);
        return false;
    }

    if (!$sendCmd("MAIL FROM:<{$fromEmail}>", [250])) {
        fclose($socket);
        return false;
    }
    if (!$sendCmd("RCPT TO:<{$to}>", [250, 251])) {
        fclose($socket);
        return false;
    }
    if (!$sendCmd('DATA', [354])) {
        fclose($socket);
        return false;
    }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $msg = "Date: " . date('r') . "\r\n"
        . "From: {$fromName} <{$fromEmail}>\r\n"
        . "To: <{$to}>\r\n"
        . "Reply-To: <{$replyTo}>\r\n"
        . "Subject: {$encodedSubject}\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($htmlBody))
        . "\r\n.";

    if (!$sendCmd($msg, [250])) {
        fclose($socket);
        return false;
    }

    @fwrite($socket, "QUIT\r\n");
    fclose($socket);
    return true;
}
