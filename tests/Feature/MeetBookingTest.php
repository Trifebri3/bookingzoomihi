<?php

namespace Tests\Feature;

use App\Jobs\SendBookingInviteBatchJob;
use App\Models\Booking;
use App\Models\User;
use App\Models\ZoomAccount;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MeetBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_book_zoom_and_conflict_is_detected(): void
    {
        $staff = User::where('email', 'tri@instituthijauindonesia.or.id')->firstOrFail();
        $date = now()->addDays(2)->toDateString();

        // 1. Booking pertama tersedia -> langsung Confirmed & punya Meeting ID
        $this->actingAs($staff)
            ->post('/bookings', [
                'agenda' => 'Rapat Koordinasi Program',
                'booking_date' => $date,
                'start_time' => '09:00',
                'duration_minutes' => 60,
            ])
            ->assertRedirect('/');

        $booking = Booking::firstOrFail();
        $this->assertSame('confirmed', $booking->status);
        $this->assertNotEmpty($booking->zoom_meeting_id);

        // 2. Cek real-time availability pada jam bentrok (09:30 - 10:30)
        $this->actingAs($staff)
            ->getJson("/api/availability?date={$date}&start_time=09:30&duration=60")
            ->assertStatus(200)
            ->assertJsonPath('available', false);

        // 3. Submit booking bentrok tanpa breakout -> ditolak validasi
        $this->actingAs($staff)
            ->post('/bookings', [
                'agenda' => 'Rapat Bentrok',
                'booking_date' => $date,
                'start_time' => '09:30',
                'duration_minutes' => 60,
            ])
            ->assertSessionHasErrors('start_time');

        // 4. Submit booking bentrok DENGAN koordinasi breakout room -> masuk Pending
        $this->actingAs($staff)
            ->post('/bookings', [
                'agenda' => 'Rapat Breakout Paralel',
                'booking_date' => $date,
                'start_time' => '09:30',
                'duration_minutes' => 60,
                'is_breakout_request' => 1,
            ])
            ->assertRedirect('/');

        $this->assertDatabaseHas('bookings', [
            'agenda' => 'Rapat Breakout Paralel',
            'status' => 'pending',
        ]);

        // Otomatis mengirim notifikasi koordinasi Breakout Room
        $this->assertDatabaseHas('booking_notifications', [
            'type' => 'breakout_coordination',
            'recipient_email' => $staff->email,
        ]);
    }

    public function test_admin_can_approve_and_view_report_and_user_can_cancel(): void
    {
        $admin = User::where('email', 'admin@instituthijauindonesia.or.id')->firstOrFail();
        $staff = User::where('email', 'tri@instituthijauindonesia.or.id')->firstOrFail();
        $date = now()->addDays(3)->toDateString();

        $booking = Booking::create([
            'user_id' => $staff->id,
            'agenda' => 'Workshop Lingkungan',
            'booking_date' => $date,
            'start_time' => '13:00:00',
            'end_time' => '14:00:00',
            'duration_minutes' => 60,
            'status' => 'pending',
        ]);

        $this->actingAs($staff)->get('/admin')->assertStatus(403);

        $this->actingAs($admin)->get('/admin')->assertStatus(200)->assertSee('Pengecekan Notifikasi Email');
        $this->actingAs($admin)->post('/admin/test-email', ['test_email' => 'dti@instituthijauindonesia.or.id'])->assertRedirect();
        $this->actingAs($admin)->post("/admin/bookings/{$booking->id}/approve")->assertRedirect();

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertNotEmpty($booking->zoom_join_url);

        $this->actingAs($staff)->get('/api/calendar-events')->assertStatus(200)->assertJsonFragment(['title' => 'Workshop Lingkungan']);
        $this->actingAs($staff)->get('/reports')->assertStatus(200)->assertSee('Workshop Lingkungan');

        // Edit jadwal
        $this->actingAs($staff)->put("/bookings/{$booking->id}", [
            'agenda' => 'Workshop Lingkungan Updated',
            'booking_date' => $booking->booking_date->format('Y-m-d'),
            'start_time' => '14:00',
            'duration_minutes' => 90,
            'notes' => 'Dipindah ke siang',
        ])->assertRedirect('/');
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'agenda' => 'Workshop Lingkungan Updated', 'duration_minutes' => 90]);

        // Batalkan -> langsung terhapus dari database & kalender (tidak abu-abu)
        $this->actingAs($staff)->post("/bookings/{$booking->id}/cancel")->assertRedirect();
        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
    }

    public function test_super_admin_default_zoom_link_and_two_by_two_batch_invitations(): void
    {
        Queue::fake();

        $admin = User::where('email', 'dti@instituthijauindonesia.or.id')->firstOrFail();
        $staff = User::where('email', 'tri@instituthijauindonesia.or.id')->firstOrFail();
        $account = ZoomAccount::firstOrFail();

        $this->actingAs($admin)->put("/admin/accounts/{$account->id}", [
            'name' => $account->name,
            'default_meeting_id' => '9988776655',
            'default_join_url' => 'https://zoom.us/j/9988776655',
            'default_passcode' => 'IHI2026',
            'is_active' => 1,
        ])->assertRedirect();

        $date = now()->addDays(4)->toDateString();

        $this->actingAs($staff)->post('/bookings', [
            'agenda' => 'Webinar Terbuka Publik',
            'booking_date' => $date,
            'start_time' => '10:00',
            'duration_minutes' => 60,
            'invited_emails_raw' => "tamu1@gmail.com, tamu2@yahoo.com\ntamu3@gmail.com; tamu4@outlook.com, tamu5@gmail.com",
        ])->assertRedirect('/');

        $booking = Booking::where('agenda', 'Webinar Terbuka Publik')->firstOrFail();
        $this->assertSame('9988776655', $booking->zoom_meeting_id);
        $this->assertSame('https://zoom.us/j/9988776655', $booking->zoom_join_url);
        $this->assertSame('IHI2026', $booking->zoom_passcode);
        $this->assertCount(5, $booking->invited_emails);

        // 5 invited emails -> 3 batches (2, 2, 1)
        Queue::assertPushed(SendBookingInviteBatchJob::class, 3);
        Queue::assertPushed(SendBookingInviteBatchJob::class, function (SendBookingInviteBatchJob $job) {
            return $job->batchNumber === 1 && count($job->emails) === 2 && $job->delaySeconds === 0;
        });
        Queue::assertPushed(SendBookingInviteBatchJob::class, function (SendBookingInviteBatchJob $job) {
            return $job->batchNumber === 2 && count($job->emails) === 2 && $job->delaySeconds >= 5 && $job->delaySeconds <= 10;
        });
        Queue::assertPushed(SendBookingInviteBatchJob::class, function (SendBookingInviteBatchJob $job) {
            return $job->batchNumber === 3 && count($job->emails) === 1 && $job->delaySeconds >= 5 && $job->delaySeconds <= 10;
        });

        // Super admin manual override per booking
        $this->actingAs($admin)->post("/admin/bookings/{$booking->id}/zoom-details", [
            'zoom_meeting_id' => '1122334455',
            'zoom_join_url' => 'https://zoom.us/j/1122334455',
            'zoom_passcode' => 'MANUAL99',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertSame('1122334455', $booking->zoom_meeting_id);
        $this->assertSame('MANUAL99', $booking->zoom_passcode);

        // Undang peserta tambahan setelah jadwal sudah ada (3 email -> 2 batch: 2 & 1)
        Queue::fake();
        $this->actingAs($staff)->post("/bookings/{$booking->id}/invite", [
            'invited_emails_raw' => 'baru1@gmail.com, baru2@yahoo.com, baru3@gmail.com',
        ])->assertRedirect();

        $this->assertCount(8, $booking->fresh()->invited_emails);
        Queue::assertPushed(SendBookingInviteBatchJob::class, 2);
    }
}
