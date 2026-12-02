<?php

use App\Events\SiteContentUpdated;
use App\Models\Announcement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Event::fake([SiteContentUpdated::class]);
});

test('the four public pages share accessible navigation without placeholder links', function (string $path): void {
    $response = $this->get($path)->assertOk()
        ->assertSee('class="site-shell', false)->assertSee('id="main-content"', false)
        ->assertSee('Lewati ke konten utama')->assertSee('aria-current="page"', false)
        ->assertSee('id="menuToggle"', false)->assertSee('aria-controls="navbarMenu"', false)
        ->assertDontSee('href="#"', false)
        ->assertDontSee('fonts.googleapis.com', false);
    $html = $response->getContent();
    expect(substr_count($html, '<h1 '))->toBe(1);
})->with(['/', '/about', '/service', '/product']);

test('announcements appear only on home directly below the principles', function (): void {
    $this->get('/')->assertOk()
        ->assertSeeInOrder(['Pilah dari sumbernya', 'Kelola lebih teratur', 'id="site-announcements"', 'Mulai dari tempat'], false);

    foreach (['/about', '/service', '/product'] as $path) {
        $this->get($path)->assertOk()->assertDontSee('id="site-announcements"', false);
    }
});

test('home showcases the first three active catalog products in admin controlled order', function (): void {
    Product::factory()->create(['name' => 'Ordinary Fourth']);
    Product::factory()->create(['name' => 'Priority Third', 'featured_position' => 3]);
    Product::factory()->create(['name' => 'Priority First', 'featured_position' => 1]);
    Product::factory()->create(['name' => 'Priority Second', 'featured_position' => 2]);
    Product::factory()->create(['name' => 'Private Unpublished Item', 'is_active' => false]);
    $this->get('/')->assertOk()->assertSeeInOrder(['Priority First', 'Priority Second', 'Priority Third'])
        ->assertDontSee('Ordinary Fourth')->assertDontSee('Private Unpublished Item')
        ->assertSee('id="site-home-products"', false)->assertSee('data-resource="products"', false)
        ->assertSee('id="site-sliders"', false)->assertSee('id="site-sponsors"', false);
});

test('home stays useful when the product collection is empty', function (): void {
    $this->get('/')->assertOk()->assertSee('Koleksi sedang disiapkan.')->assertSee(route('products.index'), false);
});

test('home offers the selected educational video after the process and before the product collection', function (): void {
    $this->get('/')->assertOk()
        ->assertSeeInOrder(['Nilainya dilanjutkan.', 'id="recycling-video"', 'id="site-home-products"'], false)
        ->assertSee('data-youtube-video="PAjSFFkFxyQ"', false)
        ->assertSee('https://www.youtube.com/watch?v=PAjSFFkFxyQ', false)
        ->assertSee('https://i.ytimg.com/vi/PAjSFFkFxyQ/hqdefault.jpg', false)
        ->assertSee('MDP TV (Kampus Inovasi)')
        ->assertSee('Tekan Play untuk memulai.')
        ->assertDontSee('<iframe', false);
});

test('the service page preserves configured prices quotation periods and readable facility comparisons', function (): void {
    config(['payments.plans.basic.amount' => 42000]);
    $this->get('/service')->assertOk()->assertSee('Rp42.000')
        ->assertSee(route('subscriptions.checkout', 'basic'), false)
        ->assertSee(route('subscriptions.checkout', 'standard'), false)
        ->assertSee(route('subscriptions.checkout', 'premium'), false)
        ->assertSee(route('company-requests.create', ['period' => 'monthly']), false)
        ->assertSee(route('company-requests.create', ['period' => 'annual']), false)
        ->assertSee('Perbandingan paket rumah tangga')->assertSee('Perbandingan paket perusahaan')
        ->assertSee('scope="row"', false)->assertSee('Poin Bank Sampah dan penukaran kupon masih dalam pengembangan.');
});

test('the new public shell keeps private customer actions and logout working', function (): void {
    $company = User::factory()->business()->create(['status' => 'approved']);
    $this->actingAs($company)->get('/')->assertOk()->assertSee($company->name)->assertSee($company->email)
        ->assertSee(route('company-requests.index'), false)->assertSee(route('payments.index'), false)
        ->assertSee(route('subscriptions.index'), false)->assertSee(route('logout'), false)
        ->assertSee('id="account-notifications"', false)->assertSee('id="profileMenu"', false)
        ->assertDontSee('Mulai bersama');
});

test('public announcements escape administrator entered content', function (): void {
    Announcement::factory()->create(['title' => 'Home <script>alert(1)</script>', 'page' => 'home', 'content' => 'Info rumah']);
    $this->get('/')->assertOk()->assertSee('Home &lt;script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('home announcements show uploaded media and paginate by ten', function (): void {
    Announcement::factory()->create(['title' => 'With Image', 'image' => 'announcements/images/a.jpg', 'published_at' => now()->subMinute()]);
    Announcement::factory()->create(['title' => 'With Video', 'video' => 'announcements/videos/a.mp4', 'published_at' => now()->subMinutes(2)]);
    Announcement::factory()->count(9)->sequence(fn ($sequence) => [
        'title' => 'Bulk '.$sequence->index,
        'published_at' => now()->subHours($sequence->index + 1),
    ])->create();

    $this->get('/')->assertOk()
        ->assertSee('storage/announcements/images/a.jpg', false)
        ->assertSee('storage/announcements/videos/a.mp4', false)
        ->assertSee('announcement_page=2', false)
        ->assertDontSee('Bulk 8');

    $this->get('/?announcement_page=2')->assertOk()->assertSee('Bulk 8')->assertDontSee('With Image');
});
