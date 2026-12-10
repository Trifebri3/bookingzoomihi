<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $this->actingAs($admin)->get('/admin')->assertStatus(200);
        $this->actingAs($admin)->post("/admin/bookings/{$booking->id}/approve")->assertRedirect();

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertNotEmpty($booking->zoom_join_url);

        $this->actingAs($staff)->get('/api/calendar-events')->assertStatus(200)->assertJsonFragment(['title' => 'Workshop Lingkungan']);
        $this->actingAs($staff)->get('/reports')->assertStatus(200)->assertSee('Workshop Lingkungan');

        $this->actingAs($staff)->post("/bookings/{$booking->id}/cancel")->assertRedirect();
        $this->assertSame('cancelled', $booking->fresh()->status);
    }
}
