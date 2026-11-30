<?php

use App\Events\UserStatisticsUpdated;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();

    Event::fake([UserStatisticsUpdated::class]);

    $this->registrationData = [
        'account_type' => 'business',
        'company_name' => 'PT Lestari Bersama',
        'name' => 'Dewi Lestari',
        'email' => 'dewi@example.com',
        'phone' => '081234567890',
        'address' => 'Jalan Merdeka 10, Jakarta',
        'password' => 'secure-password',
        'password_confirmation' => 'secure-password',
    ];
});

test('the login page offers personal and business registration', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Satu pintu masuk untuk akun pribadi dan bisnis.')
        ->assertSee(route('register', ['account_type' => 'business']), false)
        ->assertSee(route('login.store'), false);
});

test('personal registration does not ask for company information', function (): void {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Buat akun pribadi')
        ->assertSee('name="account_type" value="personal"', false)
        ->assertDontSee('name="company_name"', false);
});

test('business registration asks for the company and contact person', function (): void {
    $this->get(route('register', ['account_type' => 'business']))
        ->assertOk()
        ->assertSee('Nama perusahaan / usaha')
        ->assertSee('Nama penanggung jawab (PIC)')
        ->assertSee('name="account_type" value="business"', false);
});

test('unknown account types show the personal registration page', function (): void {
    $this->get(route('register', ['account_type' => 'admin']))
        ->assertOk()
        ->assertSee('name="account_type" value="personal"', false);
});

test('businesses can register without gaining administrative access', function (): void {
    $this->post(route('register.store'), [
        ...$this->registrationData,
        'role' => 'super_admin',
        'status' => 'approved',
    ])->assertSessionHasNoErrors()->assertRedirect('/');

    $user = User::query()->where('email', $this->registrationData['email'])->firstOrFail();

    expect($user->account_type)->toBe('business')
        ->and($user->company_name)->toBe('PT Lestari Bersama')
        ->and($user->name)->toBe('Dewi Lestari')
        ->and($user->role)->toBe('user')
        ->and($user->status)->toBe('pending')
        ->and(Hash::check('secure-password', $user->password))->toBeTrue();

    $this->assertAuthenticatedAs($user);

    Event::assertDispatched(UserStatisticsUpdated::class);
});

test('personal accounts do not store company information', function (): void {
    $this->post(route('register.store'), [
        ...$this->registrationData,
        'account_type' => 'personal',
    ])->assertSessionHasNoErrors()->assertRedirect('/');

    $this->assertDatabaseHas('users', [
        'email' => 'dewi@example.com',
        'account_type' => 'personal',
        'company_name' => null,
        'role' => 'user',
        'status' => 'pending',
    ]);
});

test('registration remains compatible with forms without an account type', function (): void {
    $this->post(
        route('register.store'),
        Arr::except($this->registrationData, ['account_type', 'company_name']),
    )->assertSessionHasNoErrors()->assertRedirect('/');

    $this->assertDatabaseHas('users', [
        'email' => 'dewi@example.com',
        'account_type' => 'personal',
        'company_name' => null,
    ]);
});

test('businesses must provide a valid company name', function (mixed $companyName): void {
    $this->from(route('register', ['account_type' => 'business']))
        ->post(route('register.store'), [
            ...$this->registrationData,
            'company_name' => $companyName,
        ])
        ->assertRedirect(route('register', ['account_type' => 'business']))
        ->assertSessionHasErrors('company_name');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    Event::assertNotDispatched(UserStatisticsUpdated::class);
})->with([
    'missing' => [null],
    'blank' => [''],
    'whitespace only' => ['   '],
    'too long' => [str_repeat('a', 256)],
    'not a string' => [['PT Lestari']],
]);

test('business registration remains selected after validation fails', function (): void {
    $url = route('register', ['account_type' => 'business']);

    $this->from($url)->followingRedirects()
        ->post(route('register.store'), [
            ...$this->registrationData,
            'company_name' => '',
        ])
        ->assertOk()
        ->assertSee('name="account_type" value="business"', false)
        ->assertSee('value="Dewi Lestari"', false)
        ->assertSee('Nama perusahaan wajib diisi untuk akun bisnis.');
});

test('registration rejects invalid account types', function (mixed $accountType): void {
    $this->post(route('register.store'), [
        ...$this->registrationData,
        'account_type' => $accountType,
    ])->assertSessionHasErrors('account_type');

    $this->assertDatabaseCount('users', 0);
})->with([
    'admin' => ['admin'],
    'empty' => [''],
    'null' => [null],
    'array' => [['business']],
]);

test('business and personal accounts cannot share an email', function (): void {
    User::factory()->create(['email' => $this->registrationData['email']]);

    $this->post(route('register.store'), $this->registrationData)
        ->assertSessionHasErrors('email');

    $this->assertDatabaseCount('users', 1);
});

test('business registration requires matching passwords', function (): void {
    $this->post(route('register.store'), [
        ...$this->registrationData,
        'password_confirmation' => 'different-password',
    ])->assertSessionHasErrors('password');

    $this->assertDatabaseCount('users', 0);
});

test('personal and business accounts use the same login', function (string $accountType): void {
    $factory = User::factory();
    $user = ($accountType === 'business' ? $factory->business() : $factory)->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasNoErrors()->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
})->with(['personal', 'business']);

test('incorrect passwords cannot sign in either account type', function (string $accountType): void {
    $factory = User::factory();
    $user = ($accountType === 'business' ? $factory->business() : $factory)->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
})->with(['personal', 'business']);

test('accounts created without the new fields default to personal and can sign in', function (): void {
    $user = User::query()->create(
        Arr::except(User::factory()->raw(), ['account_type', 'company_name']),
    )->refresh();

    expect($user->account_type)->toBe('personal')
        ->and($user->company_name)->toBeNull();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
});

test('administrators can identify business accounts in user management', function (): void {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $business = User::factory()->business()->create(['company_name' => 'PT Lestari Bersama']);

    $this->actingAs($admin)->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee($business->company_name)
        ->assertSee('Jenis akun: Bisnis')
        ->assertSee('Perusahaan: PT Lestari Bersama');
});

test('business accounts cannot access administrative pages', function (): void {
    $business = User::factory()->business()->create(['status' => 'approved']);

    $this->actingAs($business)->get(route('admin.users.index'))
        ->assertForbidden();
});
