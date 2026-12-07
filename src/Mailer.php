<?php
declare(strict_types=1);

/**
 * Invio email senza dipendenze esterne: log su file, mail() di PHP o SMTP
 * (STARTTLS / SSL con autenticazione LOGIN).
 */
final class Mailer
{
    /**
     * @param array $opts 'from_name' (nome mittente), 'headers' (intestazioni aggiuntive)
     */
    public static function send(string $to, string $subject, string $body, ?string $replyTo = null, array $opts = []): bool
    {
        $transport = (string)config('mail.transport', 'log');
        $from = (string)config('mail.from', 'noreply@example.org');
        $fromName = (string)($opts['from_name'] ?? config('mail.from_name', config('site.name', 'MioMunicipio')));
        $to = trim($to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            log_event("Email non inviata: destinatario non valido ($to)");
            return false;
        }
        $headers = [
            'Date' => date('r'),
            'From' => self::encodeName($fromName) . " <$from>",
            'To' => $to,
            'Subject' => self::encodeHeader($subject),
            'Message-ID' => '<' . bin2hex(random_bytes(8)) . '@' . (explode('@', $from)[1] ?? 'localhost') . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => 'base64',
            'Auto-Submitted' => 'auto-generated',
        ];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers['Reply-To'] = $replyTo;
        }
        foreach ($opts['headers'] ?? [] as $k => $v) {
            $headers[preg_replace('/[^A-Za-z0-9-]/', '', (string)$k)] = str_replace(["\r", "\n"], ' ', (string)$v);
        }
        $encoded = rtrim(chunk_split(base64_encode($body), 76, "\r\n"));

        try {
            switch ($transport) {
                case 'smtp':
                    return self::smtp($from, $to, $headers, $encoded);
                case 'mail':
                    $h = $headers;
                    unset($h['To'], $h['Subject']);
                    $hs = implode("\r\n", array_map(fn($k, $v) => "$k: $v", array_keys($h), $h));
                    return mail($to, $headers['Subject'], $encoded, $hs, '-f' . $from);
                default:
                    $line = str_repeat('=', 70) . "\nA: $to\nDa: $fromName\n" . ($replyTo ? "Rispondi a: $replyTo\n" : '')
                        . "Oggetto: $subject\nData: " . now() . "\n\n$body\n";
                    file_put_contents(MM_ROOT . '/data/mail.log', $line, FILE_APPEND);
                    return true;
            }
        } catch (Throwable $e) {
            log_event('Errore invio email a ' . $to . ': ' . $e->getMessage());
            return false;
        }
    }

    private static function encodeHeader(string $s): string
    {
        return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
    }

    private static function encodeName(string $s): string
    {
        return preg_match('/[^\x20-\x7E]/', $s) ? self::encodeHeader($s) : '"' . addcslashes($s, '"\\') . '"';
    }

    private static function smtp(string $from, string $to, array $headers, string $body): bool
    {
        $host = (string)config('mail.smtp_host');
        $port = (int)config('mail.smtp_port', 587);
        $secure = (string)config('mail.smtp_secure', 'tls');
        $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $fp = stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new RuntimeException("Connessione SMTP fallita: $errstr");
        }
        stream_set_timeout($fp, 20);
        $read = function () use ($fp): string {
            $data = '';
            while (($line = fgets($fp, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $cmd = function (string $c, array $ok) use ($fp, $read): string {
            fwrite($fp, $c . "\r\n");
            $r = $read();
            if (!in_array((int)substr($r, 0, 3), $ok, true)) {
                throw new RuntimeException('SMTP: risposta inattesa a "' . explode(' ', $c)[0] . '": ' . trim($r));
            }
            return $r;
        };
        $read();
        $ehloHost = parse_url(base_url(), PHP_URL_HOST) ?: 'localhost';
        $cmd("EHLO $ehloHost", [250]);
        if ($secure === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS non riuscito');
            }
            $cmd("EHLO $ehloHost", [250]);
        }
        $user = (string)config('mail.smtp_user');
        if ($user !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($user), [334]);
            $cmd(base64_encode((string)config('mail.smtp_pass')), [235]);
        }
        $cmd("MAIL FROM:<$from>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $msg = implode("\r\n", array_map(fn($k, $v) => "$k: $v", array_keys($headers), $headers))
            . "\r\n\r\n" . $body;
        $msg = preg_replace('/^\./m', '..', $msg);
        $cmd($msg . "\r\n.", [250]);
        $cmd('QUIT', [221]);
        fclose($fp);
        return true;
    }
}
