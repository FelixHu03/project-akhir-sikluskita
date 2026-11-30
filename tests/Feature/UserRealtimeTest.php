<?php

use App\Events\AccountStatusUpdated;
use App\Events\UserStatisticsUpdated;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Event::fake([UserStatisticsUpdated::class, AccountStatusUpdated::class]);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
});

test('ajax user listings retain filters and do not cache stale records', function (): void {
    User::factory()->create(['name' => 'Pending Account', 'status' => 'pending']);
    User::factory()->create(['name' => 'Approved Account', 'status' => 'approved']);
    User::factory()->create(['name' => 'Another Admin', 'role' => 'admin']);

    $this->actingAs($this->admin)->get(route('admin.users.index', ['status' => 'pending', 'search' => 'Account']), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('Pending Account')->assertDontSee('Approved Account')->assertDontSee('Another Admin')
        ->assertSee('id="users-realtime-status"', false);
});

test('the persistent confirmation dialog is outside the refreshed user fragment', function (): void {
    $response = $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//*[@id="admin-users-content"]//*[@id="confirm-account-modal"]')->length)->toBe(0)
        ->and($xpath->query('//*[@id="confirm-account-modal"]')->length)->toBe(1);
});

test('approving and rejecting users responds without a navigation and notifies other clients', function (string $action, string $status): void {
    $user = User::factory()->create();
    $payload = $action === 'reject' ? ['rejection_reason' => 'Alamat perlu dilengkapi.'] : [];

    $this->actingAs($this->admin)->patchJson(route('admin.users.'.$action, $user), $payload)
        ->assertOk()->assertJsonStructure(['message']);

    expect($user->refresh()->status)->toBe($status);
    $this->assertDatabaseHas('notifications', ['notifiable_id' => $user->id]);
    Event::assertDispatchedTimes(UserStatisticsUpdated::class, 1);
    Event::assertDispatched(AccountStatusUpdated::class, fn (AccountStatusUpdated $event): bool => $event->userId === $user->id);
})->with(['approve' => ['approve', 'approved'], 'reject' => ['reject', 'rejected']]);

test('editing a user broadcasts fresh information', function (): void {
    $user = User::factory()->create();
    $this->actingAs($this->admin)->putJson(route('admin.users.update', $user), [
        'name' => 'Nama Baru',
        'phone' => '081234567890',
        'address' => 'Jalan Baru 10',
    ])->assertOk();

    expect($user->refresh()->name)->toBe('Nama Baru');
    Event::assertDispatchedTimes(UserStatisticsUpdated::class, 1);
});

test('invalid user updates cannot broadcast or change stored data', function (): void {
    $user = User::factory()->create();
    $originalName = $user->name;

    $this->actingAs($this->admin)->putJson(route('admin.users.update', $user), ['name' => ''])
        ->assertUnprocessable();

    expect($user->refresh()->name)->toBe($originalName);
    Event::assertNotDispatched(UserStatisticsUpdated::class);
});

test('super administrator role changes notify the user listing', function (): void {
    $superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'approved']);
    $user = User::factory()->create(['status' => 'approved']);

    $this->actingAs($superAdmin)->patchJson(route('admin.users.role', $user), ['role' => 'admin'])->assertOk();

    expect($user->refresh()->role)->toBe('admin');
    Event::assertDispatchedTimes(UserStatisticsUpdated::class, 1);
});

test('only approved administrators may subscribe to administrative broadcasts', function (string $role, string $status, int $expectedStatus): void {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'test-key',
        'broadcasting.connections.reverb.secret' => 'test-secret',
        'broadcasting.connections.reverb.app_id' => 'test-app',
    ]);
    require base_path('routes/channels.php');

    $user = User::factory()->create(['role' => $role, 'status' => $status]);

    $this->actingAs($user)->postJson('/broadcasting/auth', [
        'socket_id' => '123.456',
        'channel_name' => 'private-admin.dashboard',
    ])->assertStatus($expectedStatus);
})->with([
    'user' => ['user', 'approved', 403],
    'pending administrator' => ['admin', 'pending', 403],
    'approved administrator' => ['admin', 'approved', 200],
    'approved super administrator' => ['super_admin', 'approved', 200],
]);

test('user events still target the private dashboard channel and existing event name', function (): void {
    $event = new UserStatisticsUpdated;
    expect($event->broadcastAs())->toBe('users.updated')
        ->and($event->broadcastOn()[0]->name)->toBe('private-admin.dashboard');
});
