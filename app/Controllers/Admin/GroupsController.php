<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Group;
use App\Models\Media;
use App\Models\Staff;

final class GroupsController extends SectionController
{
    protected const KEY = 'groups';
    protected const MODEL = Group::class;

    protected function listRows(): array
    {
        return Group::allWithTeachers();
    }

    protected function extras(?array $row, bool $form = true): array
    {
        if (!$form) {
            return [];
        }
        $sel = $_POST ? (Media::parseIds($_POST['photo_media_id'] ?? null)[0] ?? null)
            : ($row !== null && $row['photo_media_id'] !== null ? (int)$row['photo_media_id'] : null);
        return [
            'staffOptions' => Staff::options(), 'albumOptions' => Group::albumOptions(),
            'mf' => $this->photoField('photo_media_id', t('groups.field.photo'), $sel),
        ];
    }

    protected function blank(): array
    {
        return ['is_published' => 1, 'age_category' => '', 'lang' => '', 'assistant_id' => '', 'description' => '', 'description_kk' => '',
            'teacher_ids' => [], 'album_ids' => [], 'sched_time' => [], 'sched_text' => [], 'sched_text_kk' => []];
    }

    protected function valuesOf(array $row): array
    {
        $id = (int)$row['id'];
        $sched = Group::schedule($id);
        return $row + [
            'teacher_ids' => Group::teacherIds($id), 'album_ids' => Group::albumIds($id),
            'sched_time' => array_column($sched, 'time_range'), 'sched_text' => array_column($sched, 'text'),
            'sched_text_kk' => array_column($sched, 'text_kk'),
        ];
    }

    protected function afterSave(int $id, array $prep): void
    {
        Group::saveTeachers($id, $prep['teachers'] ?? []);
        Group::saveSchedule($id, $prep['schedule'] ?? []);
        Group::saveAlbums($id, $prep['albums'] ?? []);
    }
}
