<?php
declare(strict_types=1);

/**
 * Lettura della casella dedicata alle risposte FOIA.
 * Client IMAP minimale (senza l'estensione php-imap, non più inclusa in PHP 8.4)
 * e parser MIME per testo e allegati.
 */
final class Inbox
{
    /** Estensioni degli allegati che vengono conservati. */
    private const ALLOWED = ['pdf', 'p7m', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'tif', 'tiff', 'doc', 'docx', 'odt',
        'rtf', 'txt', 'xls', 'xlsx', 'ods', 'csv', 'zip', 'xml', 'eml'];

    /** @var resource|null */
    private $fp = null;
    private int $tag = 0;

    /* ---------- Elaborazione ---------- */

    /** Scarica i messaggi non letti e li collega alle richieste. Restituisce un riepilogo. */
    public static function process(): array
    {
        $cfg = config('foia_mailbox');
        if (!foia_platform_enabled() || empty($cfg['imap_host'])) {
            return ['skipped' => 'casella non configurata'];
        }
        $box = new self();
        $box->open((string)$cfg['imap_host'], (int)($cfg['imap_port'] ?? 993), (bool)($cfg['imap_ssl'] ?? true));
        $box->login((string)$cfg['imap_user'], (string)$cfg['imap_pass']);
        $box->select((string)($cfg['imap_folder'] ?? 'INBOX'));
        $stats = ['read' => 0, 'matched' => 0, 'unmatched' => 0];
        foreach ($box->unseen() as $uid) {
            $raw = $box->fetch($uid);
            $stats['read']++;
            try {
                $ok = self::handle($raw);
            } catch (Throwable $e) {
                log_event('Inbox: errore sul messaggio ' . $uid . ': ' . $e->getMessage());
                $ok = false;
            }
            $stats[$ok ? 'matched' : 'unmatched']++;
            $box->markSeen($uid);
        }
        $box->logout();
        return $stats;
    }

    /** Collega un messaggio grezzo alla richiesta FOIA corrispondente. */
    public static function handle(string $raw): bool
    {
        $msg = self::parse($raw);
        $h = $msg['headers'];
        $haystack = implode(' ', [$h['to'] ?? '', $h['cc'] ?? '', $h['delivered-to'] ?? '', $h['x-original-to'] ?? '',
            $h['envelope-to'] ?? '', $h['subject'] ?? '', $h['x-mm-ref'] ?? '', $msg['text']]);
        if (!preg_match('/foia-(\d+)-([a-f0-9]{8})/i', $haystack, $m)) {
            notify_staff('Email non collegata a nessuna richiesta FOIA',
                "Nella casella delle risposte è arrivato un messaggio senza riferimento a una richiesta.\nDa: "
                . ($h['from'] ?? '?') . "\nOggetto: " . ($h['subject'] ?? '') . "\n\nControlla la casella e collegalo a mano se serve.");
            return false;
        }
        $f = Database::one('SELECT * FROM foia WHERE id = ?', [(int)$m[1]]);
        if (!$f || strncasecmp((string)$f['mail_token'], $m[2], 8) !== 0) {
            log_event('Inbox: riferimento non valido ' . $m[0]);
            return false;
        }
        $mid = trim($h['message-id'] ?? '');
        if ($mid !== '' && Database::value('SELECT 1 FROM foia_messages WHERE message_id = ?', [$mid])) {
            return true; // già importato
        }
        $saved = [];
        foreach ($msg['attachments'] as $a) {
            $ext = strtolower(pathinfo($a['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED, true) || $a['data'] === '') {
                continue;
            }
            $sub = 'documenti/' . date('Y/m');
            upload_dir($sub);
            $file = $sub . '/' . bin2hex(random_bytes(12)) . '.' . $ext;
            file_put_contents(MM_ROOT . '/public/uploads/' . $file, $a['data']);
            $saved[] = ['name' => mb_substr($a['name'], 0, 150), 'file' => $file, 'size' => strlen($a['data'])];
        }
        Database::insert('foia_messages', [
            'foia_id' => $f['id'], 'direction' => 'in', 'from_addr' => mb_substr(self::addr($h['from'] ?? ''), 0, 250),
            'subject' => mb_substr($h['subject'] ?? '', 0, 250), 'body' => self::stripQuoted($msg['text']),
            'attachments' => json_encode($saved, JSON_UNESCAPED_UNICODE), 'message_id' => $mid ?: null,
            'hidden' => 1, 'created_at' => now(),
        ]);
        Database::insert('foia_updates', ['foia_id' => $f['id'], 'status' => null,
            'note' => "Ricevuta un'email dall'ente" . ($saved ? ' con ' . (count($saved) === 1 ? '1 allegato' : count($saved) . ' allegati') : '') . '.', 'created_at' => now()]);
        Database::update('foia', ['updated_at' => now()], 'id = ?', [$f['id']]);
        notify_user((int)$f['user_id'], "L'ente ha risposto alla tua richiesta",
            "è arrivata un'email dall'ente in merito alla richiesta \"{$f['subject']}\"."
            . ($saved ? ' Contiene ' . (count($saved) === 1 ? '1 allegato.' : count($saved) . ' allegati.') : '')
            . "\n\nLeggila, registra l'esito e, se vuoi, pubblicala nel registro:\n" . abs_url('foia/' . $f['id'] . '#messaggi'));
        return true;
    }

    /** Estrae l'indirizzo email da un'intestazione From. */
    private static function addr(string $from): string
    {
        return preg_match('/<([^>]+)>/', $from, $m) ? $m[1] : trim($from);
    }

    /** Toglie il testo citato del messaggio originale (la nostra richiesta). */
    public static function stripQuoted(string $text): string
    {
        $lines = preg_split("/\r\n|\n/", $text);
        $out = [];
        foreach ($lines as $l) {
            if (preg_match('/^\s*(Il giorno|On) .{5,200}(ha scritto|wrote)\s*:?\s*$/u', $l)
                || preg_match('/^-{2,}\s*(Messaggio originale|Original Message)/i', $l)
                || preg_match('/^\s*Da:\s.+/u', $l) && $out && preg_match('/^\s*_{5,}|^\s*$/', end($out))) {
                break;
            }
            if (preg_match('/^\s*>/', $l)) {
                continue;
            }
            $out[] = $l;
        }
        return trim(implode("\n", $out));
    }

    /* ---------- MIME ---------- */

    /** @return array{headers: array, text: string, attachments: array} */
    public static function parse(string $raw): array
    {
        $text = '';
        $html = '';
        $attachments = [];
        [$headers, $body] = self::splitPart($raw);
        self::walk($headers, $body, $text, $html, $attachments);
        if (trim($text) === '' && $html !== '') {
            $text = self::htmlToText($html);
        }
        return ['headers' => $headers, 'text' => trim($text), 'attachments' => $attachments];
    }

    private static function walk(array $h, string $body, string &$text, string &$html, array &$att): void
    {
        $ct = self::param($h['content-type'] ?? 'text/plain');
        $type = strtolower($ct['value']);
        if (strpos($type, 'multipart/') === 0 && !empty($ct['params']['boundary'])) {
            $b = $ct['params']['boundary'];
            $parts = preg_split('/\r?\n--' . preg_quote($b, '/') . '(?:--)?[ \t]*\r?\n?/', "\n" . $body);
            array_shift($parts);
            foreach ($parts as $p) {
                if (trim($p) === '' || trim($p) === '--') {
                    continue;
                }
                [$ph, $pb] = self::splitPart($p);
                self::walk($ph, $pb, $text, $html, $att);
            }
            return;
        }
        $data = self::decodeBody($body, strtolower(trim($h['content-transfer-encoding'] ?? '')));
        $cd = self::param($h['content-disposition'] ?? '');
        $name = $cd['params']['filename'] ?? ($ct['params']['name'] ?? '');
        if ($name !== '' || strtolower($cd['value']) === 'attachment' || !preg_match('#^text/(plain|html)$#', $type)) {
            if ($type === 'message/rfc822' && $name === '') {
                $name = 'messaggio-allegato.eml';
            }
            if ($name === '') {
                $name = 'allegato';
            }
            $att[] = ['name' => self::decodeHeader($name), 'type' => $type, 'data' => $data];
            return;
        }
        $charset = $ct['params']['charset'] ?? 'UTF-8';
        $data = self::toUtf8($data, $charset);
        if ($type === 'text/html') {
            $html .= $data;
        } else {
            $text .= ($text === '' ? '' : "\n") . $data;
        }
    }

    private static function splitPart(string $raw): array
    {
        $raw = ltrim($raw, "\r\n");
        $pos = strpos($raw, "\r\n\r\n");
        $sep = 4;
        $pos2 = strpos($raw, "\n\n");
        if ($pos === false || ($pos2 !== false && $pos2 < $pos)) {
            $pos = $pos2;
            $sep = 2;
        }
        if ($pos === false) {
            return [[], $raw];
        }
        $head = substr($raw, 0, $pos);
        $body = substr($raw, $pos + $sep);
        $head = preg_replace("/\r?\n[ \t]+/", ' ', $head);
        $headers = [];
        foreach (preg_split("/\r?\n/", $head) as $line) {
            if (strpos($line, ':') === false) {
                continue;
            }
            [$k, $v] = explode(':', $line, 2);
            $k = strtolower(trim($k));
            $v = trim($v);
            if (in_array($k, ['subject', 'from', 'to', 'cc'], true)) {
                $v = self::decodeHeader($v);
            }
            $headers[$k] = isset($headers[$k]) && in_array($k, ['delivered-to', 'to', 'cc'], true) ? $headers[$k] . ', ' . $v : $v;
        }
        return [$headers, $body];
    }

    private static function param(string $value): array
    {
        $parts = preg_split('/;(?=(?:[^"]*"[^"]*")*[^"]*$)/', $value);
        $main = trim((string)array_shift($parts));
        $params = [];
        $cont = [];
        foreach ($parts as $p) {
            if (strpos($p, '=') === false) {
                continue;
            }
            [$k, $v] = explode('=', $p, 2);
            $k = strtolower(trim($k));
            $v = trim(trim($v), '"');
            // RFC 2231: filename*=utf-8''nome%20file.pdf, filename*0=..., filename*1=...
            if (preg_match('/^(\w+)\*(\d+)?\*?$/', $k, $m)) {
                if (preg_match("/^([\w-]+)'[\w-]*'(.*)$/", $v, $mm)) {
                    $v = self::toUtf8(rawurldecode($mm[2]), $mm[1]);
                } elseif (substr($k, -1) === '*') {
                    $v = rawurldecode($v);
                }
                $cont[$m[1]][(int)($m[2] ?? 0)] = $v;
                continue;
            }
            $params[$k] = $v;
        }
        foreach ($cont as $k => $pieces) {
            ksort($pieces);
            $params[$k] = implode('', $pieces);
        }
        return ['value' => $main, 'params' => $params];
    }

    private static function decodeBody(string $body, string $enc): string
    {
        if ($enc === 'base64') {
            return (string)base64_decode(preg_replace('/\s+/', '', $body));
        }
        if ($enc === 'quoted-printable') {
            return quoted_printable_decode($body);
        }
        return $body;
    }

    public static function decodeHeader(string $v): string
    {
        if (strpos($v, '=?') === false) {
            return $v;
        }
        $out = @iconv_mime_decode($v, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
        return $out !== false ? $out : mb_decode_mimeheader($v);
    }

    private static function toUtf8(string $s, string $charset): string
    {
        $charset = strtoupper(trim($charset, '"\' '));
        if ($charset === '' || $charset === 'UTF-8' || $charset === 'US-ASCII') {
            return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
        }
        $r = @mb_convert_encoding($s, 'UTF-8', $charset);
        return is_string($r) ? $r : mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
    }

    private static function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style)[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<br\s*/?>|</p>|</div>|</li>|</tr>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace("/\n{3,}/", "\n\n", preg_replace('/[ \t]+/', ' ', $text)));
    }

    /* ---------- IMAP ---------- */

    private function open(string $host, int $port, bool $ssl): void
    {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $fp = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $err, 20,
            STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new RuntimeException("IMAP: connessione a $host non riuscita ($err)");
        }
        stream_set_timeout($fp, 30);
        $this->fp = $fp;
        fgets($fp);
    }

    /** Invia un comando e restituisce le righe di risposta (con i letterali già letti). */
    private function cmd(string $command): array
    {
        $tag = 'A' . (++$this->tag);
        fwrite($this->fp, "$tag $command\r\n");
        $lines = [];
        while (($line = fgets($this->fp)) !== false) {
            // letterale {n}: legge esattamente n byte
            while (preg_match('/\{(\d+)\}\r\n$/', $line, $m)) {
                $n = (int)$m[1];
                $lit = '';
                while (strlen($lit) < $n && !feof($this->fp)) {
                    $chunk = fread($this->fp, $n - strlen($lit));
                    if ($chunk === false) {
                        break;
                    }
                    $lit .= $chunk;
                }
                $lines[] = ['line' => $line, 'literal' => $lit];
                $line = (string)fgets($this->fp);
            }
            if (strpos($line, "$tag ") === 0) {
                if (!preg_match("/^$tag OK/i", $line)) {
                    throw new RuntimeException('IMAP: ' . trim(substr($line, strlen($tag) + 1)));
                }
                return $lines;
            }
            $lines[] = ['line' => $line, 'literal' => null];
        }
        throw new RuntimeException('IMAP: connessione interrotta');
    }

    private function quote(string $s): string
    {
        return '"' . addcslashes($s, '"\\') . '"';
    }

    private function login(string $user, string $pass): void
    {
        $this->cmd('LOGIN ' . $this->quote($user) . ' ' . $this->quote($pass));
    }

    private function select(string $folder): void
    {
        $this->cmd('SELECT ' . $this->quote($folder));
    }

    /** @return int[] */
    private function unseen(): array
    {
        foreach ($this->cmd('UID SEARCH UNSEEN') as $l) {
            if (preg_match('/^\* SEARCH(.*)$/', trim($l['line']), $m)) {
                return array_map('intval', array_filter(explode(' ', trim($m[1])), 'strlen'));
            }
        }
        return [];
    }

    private function fetch(int $uid): string
    {
        foreach ($this->cmd("UID FETCH $uid (BODY.PEEK[])") as $l) {
            if ($l['literal'] !== null) {
                return $l['literal'];
            }
        }
        return '';
    }

    private function markSeen(int $uid): void
    {
        $this->cmd("UID STORE $uid +FLAGS (\\Seen)");
    }

    private function logout(): void
    {
        try {
            $this->cmd('LOGOUT');
        } catch (Throwable $e) {
        }
        if ($this->fp) {
            fclose($this->fp);
        }
    }
}
