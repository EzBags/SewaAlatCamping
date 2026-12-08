<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Autentikasi, hashing password, dan proteksi rute per peran. */
class AuthAndAccessTest extends TestCase
{
    public function test_demo_accounts_can_log_in_and_land_on_the_right_page(): void
    {
        $this->post(route('login.attempt'), ['email' => 'admin@demo.test', 'password' => 'Admin#2026'])->assertRedirect(route('dashboard'));
        $this->post(route('logout'));
        $this->post(route('login.attempt'), ['email' => 'staff@demo.test', 'password' => 'Staff#2026'])->assertRedirect(route('dashboard'));
        $this->post(route('logout'));
        $this->post(route('login.attempt'), ['email' => 'user@demo.test', 'password' => 'User#2026'])->assertRedirect(route('account.index'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post(route('login.attempt'), ['email' => 'user@demo.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_hashes_password_and_links_guest_bookings(): void
    {
        $tent = Item::first();
        $this->post(route('reservation.store'), $this->bookingPayload(['contact_email' => 'baru@contoh.id', 'items' => [$tent->id => 1]]));

        $this->post(route('register.store'), [
            'name' => 'Pendaki Baru', 'email' => 'Baru@Contoh.id', 'phone' => '081311112222',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('account.index'));

        $user = User::where('email', 'baru@contoh.id')->first();
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertSame('user', $user->role);
        $this->assertSame(1, $user->bookings()->count());
    }

    public function test_guest_is_redirected_from_protected_pages(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('account.index'))->assertRedirect(route('login'));
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_customer_cannot_open_dashboard(): void
    {
        $this->actingAs($this->customer)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($this->customer)->get(route('dashboard.items.index'))->assertForbidden();
    }

    public function test_staff_can_open_operations_but_not_admin_pages(): void
    {
        $this->actingAs($this->staff);
        foreach (['dashboard', 'dashboard.bookings.index', 'dashboard.cancellations.index', 'dashboard.damages.index', 'dashboard.reports.index', 'dashboard.items.index', 'dashboard.categories.index', 'dashboard.packages.index', 'dashboard.articles.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.logs.index'))->assertForbidden();
    }

    public function test_admin_can_manage_accounts_and_actions_are_logged(): void
    {
        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk();

        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Staff Baru', 'email' => 'staff2@demo.test', 'role' => 'staff', 'is_active' => '1',
            'password' => 'Staff#2027x', 'password_confirmation' => 'Staff#2027x',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['email' => 'staff2@demo.test', 'role' => 'staff']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->admin->id, 'action' => 'user.created']);
        $this->actingAs($this->admin)->get(route('admin.logs.index'))->assertOk()->assertSee('staff2@demo.test');
    }

    public function test_admin_cannot_demote_self(): void
    {
        $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'name' => 'Admin', 'email' => 'admin@demo.test', 'role' => 'user', 'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->assertSame('admin', $this->admin->refresh()->role);
    }

    public function test_deactivated_user_is_logged_out(): void
    {
        $this->staff->update(['is_active' => false]);
        $this->actingAs($this->staff)->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_staff_can_open_booking_from_code_or_qr_payload(): void
    {
        $booking = Booking::create([
            'code' => 'BW-ABC234', 'access_token' => 'token', 'contact_name' => 'Uji', 'contact_email' => 'uji@contoh.id',
            'contact_phone' => '081200000000', 'start_date' => today()->toDateString(), 'end_date' => today()->toDateString(),
            'days' => 1, 'status' => 'confirmed', 'payment_status' => 'paid', 'subtotal' => 0, 'deposit' => 0, 'total' => 0,
        ]);
        $show = route('dashboard.bookings.show', $booking->code);

        $this->actingAs($this->staff)->get(route('dashboard.bookings.find', ['kode' => 'bw-abc234']))->assertRedirect($show);
        $this->actingAs($this->staff)->get(route('dashboard.bookings.find', ['kode' => 'ABC234']))->assertRedirect($show);
        $this->actingAs($this->staff)->get(route('dashboard.bookings.find', ['kode' => 'BEWILD|BW-ABC234|a1b2c3']))->assertRedirect($show);
        $this->actingAs($this->staff)->get(route('dashboard.bookings.find', ['kode' => 'BW-ZZZ999']))->assertSessionHasErrors('status');
        $this->actingAs($this->customer)->get(route('dashboard.bookings.find', ['kode' => 'BW-ABC234']))->assertForbidden();
    }
}
