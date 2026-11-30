<?php

use App\Events\SiteContentUpdated;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('public');
    Event::fake([SiteContentUpdated::class]);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->sponsorData = ['name' => 'Mitra Hijau', 'website' => 'https://example.com', 'sort_order' => 3, 'is_active' => true];
});

test('administrators can access sponsor management', function (): void {
    $this->actingAs($this->admin)->get(route('admin.sponsors.index'))->assertOk()->assertSee('Tambah sponsor');
});

test('sponsor logos are encoded as real webp files', function (string $extension): void {
    $this->actingAs($this->admin)->post(route('admin.sponsors.store'), [
        ...$this->sponsorData, 'image' => UploadedFile::fake()->image('logo.'.$extension, 1000, 500),
    ], ['Accept' => 'application/json'])->assertOk();
    $sponsor = Sponsor::query()->sole();
    $size = getimagesizefromstring(Storage::disk('public')->get($sponsor->logo));
    expect($sponsor->logo)->toEndWith('.webp')->and($size['mime'])->toBe('image/webp')
        ->and($size[0])->toBe(800)->and($size[1])->toBe(400);
    Event::assertDispatched(SiteContentUpdated::class, fn (SiteContentUpdated $event): bool => $event->resource === 'sponsors');
})->with(['png', 'jpg', 'jpeg']);

test('sponsors can be edited without replacing the logo', function (): void {
    $sponsor = Sponsor::factory()->create();
    Event::fake([SiteContentUpdated::class]);
    $this->actingAs($this->admin)->putJson(route('admin.sponsors.update', $sponsor), [
        ...$this->sponsorData, 'is_active' => false,
    ])->assertOk();
    expect($sponsor->refresh()->name)->toBe('Mitra Hijau')->and($sponsor->is_active)->toBeFalse()
        ->and($sponsor->logo)->toBe('sponsors/example.webp');
    Event::assertDispatchedTimes(SiteContentUpdated::class, 1);
});

test('replacing a sponsor logo cleans up the previous file after success', function (): void {
    Storage::disk('public')->put('sponsors/old.webp', 'old');
    $sponsor = Sponsor::factory()->create(['logo' => 'sponsors/old.webp']);
    $this->actingAs($this->admin)->post(route('admin.sponsors.update', $sponsor), [
        ...$this->sponsorData, '_method' => 'PUT', 'image' => UploadedFile::fake()->image('new.png'),
    ], ['Accept' => 'application/json'])->assertOk();
    Storage::disk('public')->assertMissing('sponsors/old.webp');
    Storage::disk('public')->assertExists($sponsor->refresh()->logo);
});

test('only approved super administrators may delete sponsors even with a direct request', function (string $role, string $status, int $code): void {
    $user = User::factory()->create(['role' => $role, 'status' => $status]);
    $sponsor = Sponsor::factory()->create();
    Storage::disk('public')->put($sponsor->logo, 'logo');
    Event::fake([SiteContentUpdated::class]);
    $this->actingAs($user)->deleteJson(route('admin.sponsors.destroy', $sponsor))->assertStatus($code);
    if ($code === 200) {
        $this->assertModelMissing($sponsor);
        Storage::disk('public')->assertMissing($sponsor->logo);
        Event::assertDispatched(SiteContentUpdated::class);
    } else {
        $this->assertModelExists($sponsor);
        Storage::disk('public')->assertExists($sponsor->logo);
        Event::assertNotDispatched(SiteContentUpdated::class);
    }
})->with([
    'user' => ['user', 'approved', 403],
    'admin' => ['admin', 'approved', 403],
    'unapproved super admin' => ['super_admin', 'pending', 403],
    'super admin' => ['super_admin', 'approved', 200],
]);

test('ordinary users cannot create or edit sponsors', function (): void {
    $sponsor = Sponsor::factory()->create();
    $user = User::factory()->create(['status' => 'approved']);
    $this->actingAs($user)->postJson(route('admin.sponsors.store'), $this->sponsorData)->assertForbidden();
    $this->actingAs($user)->putJson(route('admin.sponsors.update', $sponsor), $this->sponsorData)->assertForbidden();
});

test('invalid sponsor images and unsafe websites are rejected', function (): void {
    $this->actingAs($this->admin)->post(route('admin.sponsors.store'), [
        ...$this->sponsorData, 'image' => UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml'), 'website' => 'javascript:alert(1)',
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['image', 'website']);
    $this->assertDatabaseCount('sponsors', 0);
});

test('public sponsors are live ready filtered ordered and sanitize legacy links', function (): void {
    Sponsor::factory()->create(['name' => 'Second Partner', 'sort_order' => 5]);
    Sponsor::factory()->create(['name' => 'First Partner', 'sort_order' => 1, 'website' => 'javascript:alert(1)']);
    Sponsor::factory()->create(['name' => 'Hidden Partner', 'is_active' => false]);
    $this->get(route('content.show', ['section' => 'sponsors']))->assertOk()
        ->assertSee('id="site-sponsors"', false)->assertSeeInOrder(['First Partner', 'Second Partner'])
        ->assertDontSee('Hidden Partner')->assertDontSee('javascript:', false);
});

test('administrators do not see the sponsor deletion action', function (): void {
    Sponsor::factory()->create();
    $this->actingAs($this->admin)->get(route('admin.sponsors.index'))->assertOk()->assertDontSee('Hapus sponsor');
});
