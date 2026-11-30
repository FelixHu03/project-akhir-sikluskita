<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
});

test('unfinished account features require login', function (string $routeName): void {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['history', 'redeem', 'coupons']);

test('all three unfinished features render one shared construction page', function (string $routeName): void {
    $user = User::factory()->create(['status' => 'approved']);

    $this->actingAs($user)->get(route($routeName))->assertOk()
        ->assertViewIs('pages.under-construction')
        ->assertSee('Sedang dalam')->assertSee('pembangunan.')
        ->assertSee('History, Redeem, dan Coupons')
        ->assertSee('ketiga fitur ini belum dapat digunakan.')
        ->assertSee('Kembali ke beranda')->assertSee('Lihat pembayaran')
        ->assertSee(route('payments.index'), false);
})->with(['history', 'redeem', 'coupons']);

test('the account dropdown labels each unfinished feature without removing its link', function (): void {
    $user = User::factory()->create(['status' => 'approved']);

    $response = $this->actingAs($user)->get('/')->assertOk();

    foreach (['history', 'redeem', 'coupons'] as $routeName) {
        $response->assertSee(route($routeName), false);
    }

    expect(substr_count($response->getContent(), 'Dalam pembangunan'))->toBe(3);
});
