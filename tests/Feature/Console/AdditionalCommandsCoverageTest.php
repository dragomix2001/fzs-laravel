<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\ZapisnikOPolaganjuIspita;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdditionalCommandsCoverageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_archive_zapisnici_runs_successfully_with_no_records(): void
    {
        $this->artisan('zapisnici:archive')->assertExitCode(0);
    }

    public function test_archive_zapisnici_archives_old_records(): void
    {
        $oldDate = now()->subMonths(7)->format('Y-m-d');
        $zapisnik = ZapisnikOPolaganjuIspita::factory()->create([
            'datum' => $oldDate,
        ]);

        $this->artisan('zapisnici:archive', ['--months' => 6])->assertExitCode(0);

        $this->assertDatabaseHas('zapisnik_o_polaganju_ispita', [
            'id' => $zapisnik->id,
            'arhiviran' => true,
        ]);
    }

    public function test_archive_zapisnici_accepts_custom_months_option(): void
    {
        $this->artisan('zapisnici:archive', ['--months' => 3])->assertExitCode(0);
    }

    public function test_cleanup_old_notifications_runs_with_no_records(): void
    {
        $this->artisan('notifications:cleanup')->assertExitCode(0);
    }

    public function test_cleanup_old_notifications_accepts_custom_days_option(): void
    {
        $this->artisan('notifications:cleanup', ['--days' => 30])->assertExitCode(0);
    }

    public function test_cleanup_old_notifications_deletes_old_records(): void
    {
        $oldDate = now()->subDays(100)->format('Y-m-d H:i:s');
        $oldNotificationId = (string) Str::uuid();
        $recentNotificationId = (string) Str::uuid();
        DB::table('notifications')->insert([
            [
                'id' => $oldNotificationId,
                'type' => 'App\\Notifications\\TestNotification',
                'notifiable_type' => 'App\\Models\\User',
                'notifiable_id' => 1,
                'data' => json_encode(['message' => 'old notification']),
                'created_at' => $oldDate,
                'updated_at' => $oldDate,
            ],
            [
                'id' => $recentNotificationId,
                'type' => 'App\\Notifications\\TestNotification',
                'notifiable_type' => 'App\\Models\\User',
                'notifiable_id' => 1,
                'data' => json_encode(['message' => 'recent notification']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->artisan('notifications:cleanup', ['--days' => 90])->assertExitCode(0);

        $this->assertDatabaseMissing('notifications', ['id' => $oldNotificationId]);
        $this->assertDatabaseHas('notifications', ['id' => $recentNotificationId]);
    }
}
