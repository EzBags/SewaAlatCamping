<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Booking;
use App\Models\Item;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Foto alat, denda keterlambatan, dan lupa password. */
class AuditFollowUpTest extends TestCase
{
    private function itemPayload(Item $item, array $extra = []): array
    {
        return [
            'category_id' => $item->category_id, 'name' => $item->name, 'daily_rate' => $item->daily_rate, 'deposit' => $item->deposit,
            'replacement_cost' => $item->replacement_cost, 'total_stock' => $item->total_stock, 'out_of_service' => 0, 'is_active' => '1',
        ] + $extra;
    }

    public function test_staff_can_upload_replace_and_remove_item_photo(): void
    {
        Storage::fake('public');
        $item = Item::first();
        $this->assertStringContainsString('images/kategori/', $item->photoUrl());

        $this->actingAs($this->staff)->put(route('dashboard.items.update', $item), $this->itemPayload($item, [
            'photo' => UploadedFile::fake()->image('tenda.jpg', 400, 400),
        ]))->assertSessionHasNoErrors();
        $first = $item->refresh()->photo_path;
        Storage::disk('public')->assertExists($first);

        $this->actingAs($this->staff)->put(route('dashboard.items.update', $item), $this->itemPayload($item, [
            'photo' => UploadedFile::fake()->image('tenda-baru.png', 300, 300),
        ]))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($first);

        $this->actingAs($this->staff)->put(route('dashboard.items.update', $item), $this->itemPayload($item, ['remove_photo' => '1']))
            ->assertSessionHasNoErrors();
        $this->assertNull($item->refresh()->photo_path);
    }

    public function test_invalid_photo_is_rejected(): void
    {
        Storage::fake('public');
        $item = Item::first();

        $this->actingAs($this->staff)->put(route('dashboard.items.update', $item), $this->itemPayload($item, [
            'photo' => UploadedFile::fake()->create('katalog.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('photo');

        $this->actingAs($this->staff)->put(route('dashboard.items.update', $item), $this->itemPayload($item, [
            'photo' => UploadedFile::fake()->image('kecil.jpg', 50, 50),
        ]))->assertSessionHasErrors('photo');
    }

    public function test_late_return_charges_daily_rate_per_late_day_and_can_be_waived(): void
    {
        $tent = Item::where('slug', 'tenda-dome-2-orang')->first(); // Rp35.000/hari, deposit Rp50.000
        $make = function () use ($tent) {
            $booking = Booking::create([
                'code' => 'BW-L'.random_int(10000, 99999), 'access_token' => 't', 'contact_name' => 'Uji', 'contact_email' => 'telat@contoh.id',
                'contact_phone' => '081200000000', 'start_date' => today()->subDays(5)->toDateString(), 'end_date' => today()->subDays(2)->toDateString(),
                'days' => 4, 'status' => Booking::PICKED_UP, 'payment_status' => 'paid', 'subtotal' => 140000, 'total' => 140000, 'id_card_received_at' => now()->subDays(5),
            ]);
            $booking->lines()->create(['item_id' => $tent->id, 'name' => $tent->name, 'qty' => 1, 'daily_rate' => 35000, 'line_total' => 140000]);

            return $booking;
        };
        $ok = [$tent->id => ['condition' => 'baik']];

        $late = $make();
        $this->assertSame(2, $late->lateDays());
        $this->actingAs($this->staff)->post(route('dashboard.bookings.return', $late->code), ['conditions' => $ok])->assertSessionHasNoErrors();
        $late->refresh();
        $this->assertSame(2, $late->late_days);
        $this->assertSame(70000, $late->late_fee);          // 2 hari x Rp35.000
        $this->assertSame(70000, $late->replacement_due);   // tanpa deposit: denda penuh jadi tagihan
        $this->assertSame('unpaid', $late->replacement_status);
        $this->assertTrue($late->holdsIdCard());

        $waived = $make();
        $this->actingAs($this->staff)->post(route('dashboard.bookings.return', $waived->code), ['conditions' => $ok, 'late_fee' => 0])->assertSessionHasNoErrors();
        $this->assertSame(0, $waived->refresh()->late_fee);
        $this->assertSame(0, $waived->replacement_due);
        $this->assertSame('none', $waived->replacement_status);
        $this->assertFalse($waived->holdsIdCard());
    }

    public function test_password_reset_flow_sends_link_and_changes_password(): void
    {
        config(['app.demo' => false]);
        Notification::fake();
        $user = User::create(['name' => 'Pendaki', 'email' => 'pendaki@contoh.id', 'phone' => '081311112222', 'password' => 'lama12345', 'role' => 'user']);

        $this->post(route('password.email'), ['email' => 'tidakada@contoh.id'])->assertSessionHas('status');
        Notification::assertNothingSent();

        $this->post(route('password.email'), ['email' => 'pendaki@contoh.id'])->assertSessionHas('status')->assertSessionMissing('demo_reset_url');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->post(route('password.update'), ['token' => 'salah', 'email' => 'pendaki@contoh.id', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasErrors('email');

        $this->post(route('password.update'), ['token' => $token, 'email' => 'pendaki@contoh.id', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('baru12345', $user->refresh()->password));
    }

    public function test_demo_mode_shows_reset_link_and_protects_demo_accounts(): void
    {
        config(['app.demo' => true]);
        Notification::fake();
        User::create(['name' => 'Pendaki', 'email' => 'pendaki@contoh.id', 'phone' => '081311112222', 'password' => 'lama12345', 'role' => 'user']);

        $this->post(route('password.email'), ['email' => 'admin@demo.test'])->assertSessionHasErrors('email');
        $this->post(route('password.email'), ['email' => 'pendaki@contoh.id'])->assertSessionHas('demo_reset_url');
        $this->get(route('login'))->assertSee('admin@demo.test');

        config(['app.demo' => false]);
        $this->get(route('login'))->assertDontSee('admin@demo.test');
    }

    public function test_staff_can_upload_article_cover_and_seeded_covers_are_untouched(): void
    {
        Storage::fake('public');
        $article = Article::create([
            'title' => 'Tips memilih tenda', 'slug' => 'tips-memilih-tenda', 'excerpt' => 'Ringkas', 'cover_path' => 'images/foto/tips-tenda.webp',
            'body' => str_repeat('Isi artikel. ', 20), 'is_published' => true, 'published_at' => now()->subDay(),
        ]);
        $this->assertStringEndsWith('images/foto/tips-tenda.webp', $article->coverUrl());

        $this->actingAs($this->staff)->put(route('dashboard.articles.update', $article), [
            'title' => $article->title, 'excerpt' => 'Ringkas', 'body' => $article->body, 'is_published' => '1',
            'cover' => UploadedFile::fake()->image('sampul.jpg', 1200, 700),
        ])->assertSessionHasNoErrors();

        $path = $article->refresh()->cover_path;
        $this->assertStringStartsWith('articles/', $path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($this->staff)->put(route('dashboard.articles.update', $article), [
            'title' => $article->title, 'excerpt' => 'Ringkas', 'body' => $article->body, 'is_published' => '1',
            'cover' => UploadedFile::fake()->image('kecil.jpg', 300, 200),
        ])->assertSessionHasErrors('cover');
    }
}
