<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Flash;
use App\Core\SiteCache;
use App\Models\Feedback;

/** Раздел «Обращения». Доступ задаёт Feedback::ROLE (сейчас владелец). */
final class FeedbackController extends BaseController
{
    public function index(array $params = []): string
    {
        $status = is_string($_GET['status'] ?? null) && in_array($_GET['status'], ['new', 'done'], true) ? (string)$_GET['status'] : '';
        return $this->page('feedback/index', t('feedback.title'), [
            $this->home(),
            ['label' => t('feedback.title'), 'url' => null],
        ], [
            'rows' => Feedback::all($status),
            'status' => $status,
            'countNew' => Feedback::countNew(),
            'base' => admin_url('/feedback'),
        ]);
    }

    /** POST: поле done = 1 — отметить обработанным, 0 — вернуть в новые. */
    public function status(array $params = []): string
    {
        $done = self::post('done') === '1';
        $row = Feedback::setDone((int)($params['id'] ?? 0), $done, (int)$this->currentUser()['id']);
        if ($row === null) {
            abort(404);
        }
        Audit::log((int)$this->currentUser()['id'], $done ? 'feedback.done' : 'feedback.new', 'feedback', (int)$row['id']);
        SiteCache::flush();
        Flash::set('success', $done ? 'feedback.flash.done' : 'feedback.flash.new');
        redirect($this->back());
    }

    public function delete(array $params = []): string
    {
        $row = Feedback::delete((int)($params['id'] ?? 0));
        if ($row === null) {
            abort(404);
        }
        Audit::log((int)$this->currentUser()['id'], 'feedback.delete', 'feedback', (int)$row['id']);
        SiteCache::flush();
        Flash::set('success', 'feedback.flash.deleted');
        redirect($this->back());
    }

    /** Вернуться в список с тем же фильтром. */
    private function back(): string
    {
        $s = self::post('status');
        return admin_url('/feedback') . (in_array($s, ['new', 'done'], true) ? '?status=' . $s : '');
    }
}
