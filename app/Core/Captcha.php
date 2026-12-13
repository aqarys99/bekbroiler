<?php
declare(strict_types=1);

namespace App\Core;

/** Простая капча без внешних сервисов и JS: арифметический вопрос, ответ в сессии. */
final class Captcha
{
    private const KEY = '_captcha';

    /** @return array{a:int,b:int} текущий вопрос (создаётся, если нет) */
    public static function question(): array
    {
        Session::start();
        $c = $_SESSION[self::KEY] ?? null;
        if (!is_array($c) || !isset($c['a'], $c['b'])) {
            $c = ['a' => random_int(2, 9), 'b' => random_int(2, 9)];
            $_SESSION[self::KEY] = $c;
        }
        return ['a' => (int)$c['a'], 'b' => (int)$c['b']];
    }

    /** Проверка ответа; вопрос в любом случае сбрасывается (одна попытка на вопрос). */
    public static function check(mixed $answer): bool
    {
        Session::start();
        $c = $_SESSION[self::KEY] ?? null;
        unset($_SESSION[self::KEY]);
        if (!is_array($c) || !isset($c['a'], $c['b']) || !is_string($answer) || !preg_match('/^\s*\d{1,3}\s*$/', $answer)) {
            return false;
        }
        return (int)trim($answer) === (int)$c['a'] + (int)$c['b'];
    }
}
