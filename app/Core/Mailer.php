<?php
declare(strict_types=1);

namespace App\Core;

/** Отправка писем через mail(). В тестах транспорт подменяется через setTransport(). */
final class Mailer
{
    /** @var (callable(string,string,string,string):bool)|null функция (to, subject, body, headers) */
    private static $transport = null;

    public static function setTransport(?callable $t): void
    {
        self::$transport = $t;
    }

    /** Адрес отправителя: настройка mail_from или noreply@<хост сайта>. */
    public static function fromAddress(): string
    {
        $from = (string)setting('mail_from', '');
        if ($from !== '' && self::validEmail($from)) {
            return $from;
        }
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $host = preg_replace('/:\d+$/', '', $host) ?? '';
        if ($host === '' || !preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $host) || !str_contains($host, '.')) {
            $host = 'localhost.localdomain';
        }
        return 'noreply@' . $host;
    }

    public static function validEmail(string $s): bool
    {
        return $s !== '' && strlen($s) <= 150 && !preg_match('/[\r\n,;<>\s]/', $s) && filter_var($s, FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Заголовки письма (без Reply-To, если адрес не прошёл проверку). */
    public static function headers(string $fromName, ?string $replyTo): string
    {
        $name = trim(preg_replace('/[\x00-\x1f\x7f"<>]+/u', ' ', $fromName) ?? '');
        $h = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            'From: ' . ($name !== '' ? self::encodeHeader($name) . ' <' . self::fromAddress() . '>' : self::fromAddress()),
            'X-Mailer: sadik-cms',
        ];
        if ($replyTo !== null && self::validEmail($replyTo)) {
            $h[] = 'Reply-To: ' . $replyTo;
        }
        return implode("\r\n", $h);
    }

    public static function encodeHeader(string $s): string
    {
        $s = str_replace(["\r", "\n"], ' ', $s);
        return preg_match('/^[\x20-\x7e]*$/', $s) ? $s : '=?UTF-8?B?' . base64_encode($s) . '?=';
    }

    /** Отправить письмо. Никогда не бросает исключение: ошибка пишется в лог, возвращается false. */
    public static function send(string $to, string $subject, string $body, string $fromName = '', ?string $replyTo = null): bool
    {
        try {
            if (!self::validEmail($to)) {
                Logger::warning('Письмо не отправлено: неверный адрес получателя');
                return false;
            }
            $headers = self::headers($fromName, $replyTo);
            $subj = self::encodeHeader($subject);
            $payload = rtrim(chunk_split(base64_encode($body)));
            $ok = self::$transport !== null
                ? (bool)(self::$transport)($to, $subj, $payload, $headers)
                : @mail($to, $subj, $payload, $headers);
            if (!$ok) {
                Logger::warning('Письмо не отправлено: mail() вернул false');
            }
            return $ok;
        } catch (\Throwable $e) {
            Logger::warning('Письмо не отправлено', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
