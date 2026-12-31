<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AnnouncementService
{
    /**
     * Membuat pengumuman baru dan opsional menyebarkan notifikasi ke pengguna aktif secara batch.
     *
     * @param array<string, mixed> $data
     */
    public function create(User $creator, array $data, bool $sendNotification = false): Announcement
    {
        return DB::transaction(function () use ($creator, $data, $sendNotification): Announcement {
            $announcement = Announcement::create([
                'category_id' => isset($data['category_id']) ? (int) $data['category_id'] : null,
                'judul'       => trim((string) $data['judul']),
                'isi'         => trim((string) $data['isi']),
                'is_active'   => true,
                'created_by'  => $creator->id,
            ]);

            if ($sendNotification) {
                $now = Carbon::now();
                $notifTitle = Str::limit($announcement->judul, 100, '');
                $notifBody = Str::limit($announcement->isi, 255, '');

                User::where('is_active', true)
                    ->where('id', '!=', $creator->id)
                    ->select('id')
                    ->chunkById(200, static function ($users) use ($notifTitle, $notifBody, $now): void {
                        $rows = [];
                        foreach ($users as $recipient) {
                            $rows[] = [
                                'user_id'    => $recipient->id,
                                'request_id' => null,
                                'tipe'       => 'pengumuman',
                                'judul'      => $notifTitle,
                                'pesan'      => $notifBody,
                                'is_read'    => false,
                                'read_at'    => null,
                                'created_at' => $now,
                            ];
                        }

                        if ($rows !== []) {
                            Notification::insert($rows);
                        }
                    });
            }

            return $announcement->fresh(['category:id,kode,nama', 'creator:id,nama']);
        });
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(Announcement $announcement, array $data): Announcement
    {
        $announcement->update([
            'category_id' => isset($data['category_id']) ? (int) $data['category_id'] : null,
            'judul'       => trim((string) $data['judul']),
            'isi'         => trim((string) $data['isi']),
        ]);

        return $announcement->fresh(['category:id,kode,nama', 'creator:id,nama']);
    }

    public function toggleActive(Announcement $announcement, bool $isActive): Announcement
    {
        if ($isActive) {
            $announcement->aktifkan();
        } else {
            $announcement->nonaktifkan();
        }

        return $announcement->fresh(['category:id,kode,nama', 'creator:id,nama']);
    }

    public function delete(Announcement $announcement): void
    {
        $announcement->delete();
    }
}
