<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\LoginThrottle;
use App\Core\Mailer;
use App\Core\UserValidator;
use App\Core\View;
use App\Models\PasswordReset;
use App\Models\User;

/** Восстановление пароля по email: форма адреса → письмо со ссылкой → форма нового пароля. */
final class PasswordResetController extends BaseController
{
    public const SCOPE = 'reset';

    public function showForgot(array $params = []): string
    {
        if (Auth::user() !== null) {
            redirect(admin_url());
        }
        return $this->forgotForm(200, '', null, false);
    }

    public function sendLink(array $params = []): string
    {
        if (!csrf_verify(self::post('_csrf'))) {
            return $this->forgotForm(400, '', t('auth.error.csrf'), false);
        }
        $email = UserValidator::cleanEmail($_POST['email'] ?? '');
        if (!Mailer::validEmail($email)) {
            return $this->forgotForm(422, $email, null, false, 'validation.email.invalid');
        }
        // попытка считается всегда (и для чужих адресов), поэтому лимит ничего не говорит о существовании учётки
        [$left, $slot] = LoginThrottle::reserve(Auth::ip(), $email, self::SCOPE);
        if ($left > 0 || $slot === null) {
            return $this->forgotForm(429, $email, t('auth.reset.locked', ['minutes' => (int)ceil($left / 60)]), false);
        }
        $user = User::findByEmail($email);
        if ($user !== null && (int)$user['is_active'] === 1) {
            $token = PasswordReset::issue((int)$user['id']);
            $link = $this->absoluteUrl(admin_url('/reset/' . $token));
            $body = t('auth.reset.mail.body', ['name' => $user['name'], 'link' => $link, 'site' => $this->siteName()]);
            Mailer::send((string)$user['email'], t('auth.reset.mail.subject', ['site' => $this->siteName()]), $body, $this->siteName());
            Audit::log((int)$user['id'], 'password_reset_request', 'user', (int)$user['id']);
        }
        // одинаковый ответ в любом случае
        return $this->forgotForm(200, '', null, true);
    }

    public function showReset(array $params): string
    {
        $row = PasswordReset::findValid((string)($params['token'] ?? ''));
        if ($row === null) {
            return $this->resetForm(410, (string)($params['token'] ?? ''), [], false);
        }
        return $this->resetForm(200, (string)$params['token'], [], true);
    }

    public function reset(array $params): string
    {
        $token = (string)($params['token'] ?? '');
        if (!csrf_verify(self::post('_csrf'))) {
            return $this->resetForm(400, $token, [], PasswordReset::findValid($token) !== null, t('auth.error.csrf'));
        }
        $row = PasswordReset::findValid($token);
        if ($row === null) {
            return $this->resetForm(410, $token, [], false);
        }
        $new = self::post('new_password');
        $confirm = self::post('new_password_confirm');
        $errors = [];
        if ($err = UserValidator::passwordError($new)) {
            $errors['new_password'] = $err;
        } elseif ($new !== $confirm) {
            $errors['new_password_confirm'] = 'validation.password.confirm';
        }
        if ($errors) {
            return $this->resetForm(422, $token, $errors, true);
        }
        $ok = Database::immediate(function () use ($row, $new): bool {
            if (!PasswordReset::consume((int)$row['id'])) {
                return false; // токен уже использован параллельным запросом
            }
            $uid = (int)$row['user_id'];
            User::setPassword($uid, $new);
            Database::query('DELETE FROM password_resets WHERE user_id = ?', [$uid]);
            Auth::bumpVersion($uid); // сбрасывает сессии и все remember-токены
            Audit::log($uid, 'password_reset_done', 'user', $uid);
            return true;
        });
        if (!$ok) {
            return $this->resetForm(410, $token, [], false);
        }
        Flash::set('success', 'auth.reset.done');
        redirect(admin_url('/login'));
    }

    private function forgotForm(int $status, string $email, ?string $error, bool $sent, ?string $fieldError = null): string
    {
        http_response_code($status);
        return View::render('auth/forgot', [
            'title' => t('auth.reset.title') . ' — ' . $this->siteName(),
            'siteName' => $this->siteName(), 'email' => $email, 'generalError' => $error, 'sent' => $sent, 'fieldError' => $fieldError,
        ], 'layouts/auth');
    }

    /** @param array<string,string> $errors */
    private function resetForm(int $status, string $token, array $errors, bool $valid, ?string $error = null): string
    {
        http_response_code($status);
        return View::render('auth/reset', [
            'title' => t('auth.reset.new_title') . ' — ' . $this->siteName(),
            'siteName' => $this->siteName(), 'token' => $token, 'errors' => $errors, 'valid' => $valid, 'generalError' => $error,
        ], 'layouts/auth');
    }

    private function absoluteUrl(string $path): string
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '' || !preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/', $host)) {
            $host = 'localhost';
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return ($https ? 'https' : 'http') . '://' . $host . $path;
    }
}
