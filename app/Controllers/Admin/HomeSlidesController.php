<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Flash;
use App\Models\HomePage;
use App\Models\HomeSlide;
use App\Models\Media;

/** Главная страница -> слайды баннера (до 5). */
final class HomeSlidesController extends SectionController
{
    protected const KEY = 'slides';
    protected const URL = 'home/slides';
    protected const MODEL = HomeSlide::class;

    protected function listRows(): array
    {
        $rows = HomeSlide::all();
        $media = Media::findMany(array_map(static fn(array $r): int => (int)$r['photo_media_id'], $rows));
        foreach ($rows as &$r) {
            $r['photo'] = $media[(int)$r['photo_media_id']] ?? null;
        }
        unset($r);
        return $rows;
    }

    protected function extras(?array $row, bool $form = true): array
    {
        if (!$form) {
            return ['canAdd' => HomeSlide::canAdd(), 'max' => HomeSlide::MAX];
        }
        $sel = $_POST ? (Media::parseIds($_POST['photo_media_id'] ?? null)[0] ?? null)
            : ($row !== null ? (int)$row['photo_media_id'] : null);
        return ['mf' => $this->photoField('photo_media_id', t('slides.field.photo'), $sel)];
    }

    public function create(array $params = []): string
    {
        $this->guardLimit();
        return parent::create($params);
    }

    public function store(array $params = []): string
    {
        $this->guardLimit();
        return parent::store($params);
    }

    private function guardLimit(): void
    {
        if (!HomeSlide::canAdd()) {
            Flash::set('error', 'slides.error.limit', ['max' => HomeSlide::MAX]);
            redirect($this->base());
        }
    }

    protected function title(array $row): string
    {
        return (string)$row['title'];
    }
}
