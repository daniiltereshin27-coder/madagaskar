<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Письма-уведомления о заявках. Транспорт из config.php → mail.transport:
 *   'mail' — функция mail() хостинга, 'smtp' — SMTP-сервер (SSL/STARTTLS, AUTH LOGIN), 'log' — только в журнал.
 * На локальной разработке (env = dev) письма не отправляются, а пишутся в storage/logs/mail.log.
 */
final class Mailer
{
    /** @param string[] $to */
    public static function send(array $to, string $subject, string $text): bool
    {
        $to = array_values(array_unique(array_filter(array_map('trim', $to), static fn ($a) => filter_var($a, FILTER_VALIDATE_EMAIL))));
        if (!$to) {
            return false;
        }
        $transport = Config::isDev() ? 'log' : (string) Config::get('mail.transport', 'mail');
        $from = (string) Config::get('mail.from', 'noreply@madagatc.ru');
        $fromName = (string) Config::get('mail.from_name', 'ТРЦ «Мадагаскар»');
        $headers = [
            'From' => self::encode($fromName) . ' <' . $from . '>',
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => 'base64',
        ];
        $body = chunk_split(base64_encode($text));
        try {
            return match ($transport) {
                'smtp' => self::smtp($to, self::encode($subject), $headers, $body, $from),
                'log' => self::log($to, $subject, $text),
                default => mail(implode(', ', $to), self::encode($subject), $body, $headers, '-f' . $from),
            };
        } catch (\Throwable $e) {
            error_log('Mailer: ' . $e->getMessage());
            self::log($to, $subject, $text);
            return false;
        }
    }

    private static function encode(string $s): string
    {
        return '=?UTF-8?B?' . base64_encode($s) . '?=';
    }

    private static function log(array $to, string $subject, string $text): bool
    {
        $dir = ROOT . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $entry = '[' . date('Y-m-d H:i:s') . '] To: ' . implode(', ', $to) . "\nSubject: $subject\n\n$text\n" . str_repeat('-', 60) . "\n";
        return file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
    }

    private static function smtp(array $to, string $subject, array $headers, string $body, string $from): bool
    {
        $c = (array) Config::get('mail.smtp', []);
        $host = (string) ($c['host'] ?? '');
        $secure = (string) ($c['secure'] ?? 'ssl');
        $port = (int) ($c['port'] ?? ($secure === 'ssl' ? 465 : 587));
        $fp = stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 15);
        if (!$fp) {
            throw new \RuntimeException("SMTP: нет соединения с $host:$port ($errstr)");
        }
        stream_set_timeout($fp, 15);
        $read = static function () use ($fp): string {
            $out = '';
            while (($line = fgets($fp, 515)) !== false) {
                $out .= $line;
                if (strlen($line) < 4 || $line[3] === ' ') {
                    break;
                }
            }
            return $out;
        };
        $cmd = static function (string $line, array $ok) use ($fp, $read): string {
            if ($line !== '') {
                fwrite($fp, $line . "\r\n");
            }
            $resp = $read();
            if (!in_array((int) substr($resp, 0, 3), $ok, true)) {
                throw new \RuntimeException('SMTP: ' . trim($resp));
            }
            return $resp;
        };
        $me = parse_url(base_url('/'), PHP_URL_HOST) ?: 'localhost';
        $cmd('', [220]);
        $cmd('EHLO ' . $me, [250]);
        if ($secure === 'tls') {
            $cmd('STARTTLS', [220]);
            stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $cmd('EHLO ' . $me, [250]);
        }
        if (($c['user'] ?? '') !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode((string) $c['user']), [334]);
            $cmd(base64_encode((string) ($c['pass'] ?? '')), [235]);
        }
        $cmd('MAIL FROM:<' . $from . '>', [250]);
        foreach ($to as $addr) {
            $cmd('RCPT TO:<' . $addr . '>', [250, 251]);
        }
        $cmd('DATA', [354]);
        $head = 'Date: ' . date('r') . "\r\nTo: " . implode(', ', $to) . "\r\nSubject: " . $subject . "\r\n";
        foreach ($headers as $k => $v) {
            $head .= "$k: $v\r\n";
        }
        $data = str_replace("\n.", "\n..", $head . "\r\n" . str_replace("\n", "\r\n", str_replace("\r\n", "\n", rtrim($body))));
        $cmd($data . "\r\n.", [250]);
        $cmd('QUIT', [221, 250]);
        fclose($fp);
        return true;
    }
}
