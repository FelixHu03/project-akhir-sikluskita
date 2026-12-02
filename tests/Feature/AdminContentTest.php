<?php

use App\Events\SiteContentUpdated;
use App\Models\Announcement;
use App\Models\AutoSlider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('public');
    Event::fake([SiteContentUpdated::class]);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->announcementData = [
        'title' => 'Penjemputan sampah terjadwal',
        'content' => 'Pilah sampah sebelum jadwal penjemputan.',
        'page' => 'home',
        'is_active' => true,
        'published_at' => null,
    ];
    $this->sliderData = [
        'title' => 'Kampanye lingkungan',
        'sort_order' => 2,
        'is_active' => true,
        'link' => 'https://example.com/campaign',
    ];
});

test('approved administrators can manage content pages', function (string $route): void {
    $this->actingAs($this->admin)->get(route($route))->assertOk();
})->with(['admin.announcements.index', 'admin.auto-sliders.index']);

test('guests must sign in before accessing content management', function (string $route): void {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['admin.announcements.index', 'admin.auto-sliders.index']);

test('ordinary users and unapproved administrators cannot manage content', function (string $role, string $status): void {
    $user = User::factory()->create(['role' => $role, 'status' => $status]);

    $this->actingAs($user)->get(route('admin.announcements.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.auto-sliders.index'))->assertForbidden();
    $this->actingAs($user)->postJson(route('admin.announcements.store'), $this->announcementData)->assertForbidden();
    $this->actingAs($user)->postJson(route('admin.auto-sliders.store'), $this->sliderData)->assertForbidden();
})->with([
    'user' => ['user', 'approved'],
    'pending admin' => ['admin', 'pending'],
    'rejected admin' => ['admin', 'rejected'],
]);

test('creating an announcement broadcasts an invalidation and publishes immediately when the date is blank', function (): void {
    $this->actingAs($this->admin)->postJson(route('admin.announcements.store'), $this->announcementData)
        ->assertOk()->assertJsonStructure(['message']);

    $announcement = Announcement::query()->sole();
    expect($announcement->published_at)->not->toBeNull()
        ->and($announcement->is_active)->toBeTrue();
    Event::assertDispatched(SiteContentUpdated::class, fn (SiteContentUpdated $event): bool => $event->resource === 'announcements');
});

test('editing an announcement broadcasts the change', function (): void {
    $announcement = Announcement::factory()->create();
    Event::fake([SiteContentUpdated::class]);

    $this->actingAs($this->admin)->putJson(route('admin.announcements.update', $announcement), [
        ...$this->announcementData,
        'title' => 'Jadwal diperbarui',
        'is_active' => false,
    ])->assertOk();

    expect($announcement->refresh()->title)->toBe('Jadwal diperbarui')
        ->and($announcement->is_active)->toBeFalse();
    Event::assertDispatchedTimes(SiteContentUpdated::class, 1);
});

test('announcement validation rejects missing content and unsupported media without broadcasting', function (): void {
    $this->actingAs($this->admin)->postJson(route('admin.announcements.store'), [
        ...$this->announcementData,
        'content' => '',
        'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        'video' => UploadedFile::fake()->create('clip.avi', 10, 'video/x-msvideo'),
    ])->assertUnprocessable()->assertJsonValidationErrors(['content', 'image', 'video']);

    $this->assertDatabaseCount('announcements', 0);
    Event::assertNotDispatched(SiteContentUpdated::class);
});

test('announcements store uploaded images and videos and always target home', function (): void {
    $this->actingAs($this->admin)->post(route('admin.announcements.store'), [
        ...$this->announcementData,
        'page' => 'service',
        'image' => UploadedFile::fake()->image('poster.jpg'),
        'video' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'),
    ], ['Accept' => 'application/json'])->assertOk();

    $announcement = Announcement::query()->sole();
    expect($announcement->page)->toBe('home');
    Storage::disk('public')->assertExists([$announcement->image, $announcement->video]);
});

test('youtube links are reduced to a safe video id', function (?string $url, ?string $expected): void {
    expect(Announcement::youtubeIdFrom($url))->toBe($expected);
})->with([
    'watch' => ['https://www.youtube.com/watch?v=PAjSFFkFxyQ&t=30s', 'PAjSFFkFxyQ'],
    'short link' => ['https://youtu.be/PAjSFFkFxyQ?si=abc', 'PAjSFFkFxyQ'],
    'shorts' => ['https://youtube.com/shorts/PAjSFFkFxyQ', 'PAjSFFkFxyQ'],
    'mobile live' => ['m.youtube.com/live/PAjSFFkFxyQ', 'PAjSFFkFxyQ'],
    'embed' => ['https://www.youtube-nocookie.com/embed/PAjSFFkFxyQ', 'PAjSFFkFxyQ'],
    'other host' => ['https://evil.example/watch?v=PAjSFFkFxyQ', null],
    'lookalike host' => ['https://youtube.com.evil.example/watch?v=PAjSFFkFxyQ', null],
    'bad id' => ['https://youtu.be/<script>', null],
    'channel' => ['https://www.youtube.com/@sikluskita', null],
    'empty' => ['', null],
]);

test('administrators can attach, replace, and remove a youtube video', function (): void {
    $this->actingAs($this->admin)->postJson(route('admin.announcements.store'), [
        ...$this->announcementData,
        'youtube_url' => 'https://youtu.be/PAjSFFkFxyQ',
    ])->assertOk();

    $announcement = Announcement::query()->sole();
    expect($announcement->youtube_video_id)->toBe('PAjSFFkFxyQ')
        ->and($announcement->youtube_url)->toBe('https://www.youtube.com/watch?v=PAjSFFkFxyQ');

    $this->get('/')->assertOk()
        ->assertSee('data-youtube-video="PAjSFFkFxyQ"', false)
        ->assertSee('https://i.ytimg.com/vi/PAjSFFkFxyQ/hqdefault.jpg', false);

    $this->actingAs($this->admin)->putJson(route('admin.announcements.update', $announcement), [
        ...$this->announcementData,
        'youtube_url' => '',
    ])->assertOk();

    expect($announcement->refresh()->youtube_video_id)->toBeNull();
});

test('invalid youtube links are rejected', function (): void {
    $this->actingAs($this->admin)->postJson(route('admin.announcements.store'), [
        ...$this->announcementData,
        'youtube_url' => 'https://vimeo.com/123456',
    ])->assertUnprocessable()->assertJsonValidationErrors(['youtube_url']);

    $this->assertDatabaseCount('announcements', 0);
});

test('deleting an announcement removes its media files', function (): void {
    Storage::disk('public')->put('announcements/images/old.jpg', 'x');
    Storage::disk('public')->put('announcements/videos/old.mp4', 'x');
    $announcement = Announcement::factory()->create([
        'image' => 'announcements/images/old.jpg',
        'video' => 'announcements/videos/old.mp4',
    ]);
    $superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'approved']);

    $this->actingAs($superAdmin)->deleteJson(route('admin.announcements.destroy', $announcement))->assertOk();

    Storage::disk('public')->assertMissing(['announcements/images/old.jpg', 'announcements/videos/old.mp4']);
});

test('only super administrators may delete announcements', function (): void {
    $announcement = Announcement::factory()->create();
    $this->actingAs($this->admin)->deleteJson(route('admin.announcements.destroy', $announcement))->assertForbidden();

    Event::fake([SiteContentUpdated::class]);
    $superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'approved']);
    $this->actingAs($superAdmin)->deleteJson(route('admin.announcements.destroy', $announcement))->assertOk();

    $this->assertModelMissing($announcement);
    Event::assertDispatched(SiteContentUpdated::class);
});

test('public announcement fragments expose only published content', function (): void {
    Announcement::factory()->create(['title' => 'Visible Home', 'page' => 'home']);
    Announcement::factory()->create(['title' => 'Visible Legacy', 'page' => 'service']);
    Announcement::factory()->create(['title' => 'Hidden Inactive', 'is_active' => false]);
    Announcement::factory()->create(['title' => 'Hidden Future', 'published_at' => now()->addDay()]);
    Announcement::factory()->create(['title' => 'Hidden Draft', 'published_at' => null]);

    $this->get(route('content.show', ['section' => 'announcements']))
        ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('Visible Home')->assertSee('Visible Legacy')
        ->assertDontSee('Hidden Inactive')
        ->assertDontSee('Hidden Future')->assertDontSee('Hidden Draft');
});

test('scheduled announcements become available without requiring another save', function (): void {
    Announcement::factory()->create(['title' => 'Scheduled Campaign', 'published_at' => now()->addMinute()]);
    $url = route('content.show', ['section' => 'announcements', 'page' => 'home']);

    $this->get($url)->assertDontSee('Scheduled Campaign');
    $this->travel(2)->minutes();
    $this->get($url)->assertSee('Scheduled Campaign');
});

test('empty public fragments remain available for live insertion of the first content', function (): void {
    $this->get(route('content.show', ['section' => 'announcements']))
        ->assertOk()->assertSee('id="site-announcements"', false);
    $this->get(route('content.show', ['section' => 'sliders']))
        ->assertOk()->assertSee('id="site-sliders"', false)->assertDontSee('id="homeCarousel"', false);
});

test('invalid content fragment requests are rejected', function (): void {
    $this->getJson(route('content.show', ['section' => 'announcements', 'page' => 'admin']))
        ->assertUnprocessable();
    $this->get('/content/private-users')->assertNotFound();
});

test('uploaded raster images are really encoded as webp', function (string $extension): void {
    $this->actingAs($this->admin)->post(route('admin.auto-sliders.store'), [
        ...$this->sliderData,
        'image' => UploadedFile::fake()->image('banner.'.$extension, 300, 150),
    ], ['Accept' => 'application/json'])->assertOk();

    $slider = AutoSlider::query()->sole();
    expect($slider->image)->toStartWith('auto-sliders/')->toEndWith('.webp');
    Storage::disk('public')->assertExists($slider->image);
    $bytes = Storage::disk('public')->get($slider->image);
    expect(getimagesizefromstring($bytes)['mime'])->toBe('image/webp')
        ->and(substr($bytes, 8, 4))->toBe('WEBP')
        ->and(Storage::disk('public')->allFiles('auto-sliders'))->toHaveCount(1);
    Event::assertDispatched(SiteContentUpdated::class, fn (SiteContentUpdated $event): bool => $event->resource === 'sliders');
})->with(['png', 'jpg', 'webp', 'gif', 'bmp']);

test('large images are downscaled without changing their aspect ratio', function (): void {
    $this->actingAs($this->admin)->post(route('admin.auto-sliders.store'), [
        ...$this->sliderData,
        'image' => UploadedFile::fake()->image('banner.png', 2400, 1200),
    ], ['Accept' => 'application/json'])->assertOk();

    $bytes = Storage::disk('public')->get(AutoSlider::query()->sole()->image);
    $size = getimagesizefromstring($bytes);
    expect($size[0])->toBe(1920)->and($size[1])->toBe(960);
});

test('slider metadata can be changed without uploading another image', function (): void {
    Storage::disk('public')->put('auto-sliders/old.webp', 'original');
    $slider = AutoSlider::factory()->create(['image' => 'auto-sliders/old.webp']);
    Event::fake([SiteContentUpdated::class]);

    $this->actingAs($this->admin)->putJson(route('admin.auto-sliders.update', $slider), [
        ...$this->sliderData,
        'is_active' => false,
        'sort_order' => 7,
    ])->assertOk();

    expect($slider->refresh()->image)->toBe('auto-sliders/old.webp')
        ->and($slider->sort_order)->toBe(7)
        ->and($slider->is_active)->toBeFalse();
    Storage::disk('public')->assertExists('auto-sliders/old.webp');
    Event::assertDispatchedTimes(SiteContentUpdated::class, 1);
});

test('replacing a slider image deletes the old file only after saving its replacement', function (): void {
    Storage::disk('public')->put('auto-sliders/old.webp', 'original');
    $slider = AutoSlider::factory()->create(['image' => 'auto-sliders/old.webp']);

    $this->actingAs($this->admin)->post(route('admin.auto-sliders.update', $slider), [
        ...$this->sliderData,
        '_method' => 'PUT',
        'image' => UploadedFile::fake()->image('replacement.jpg'),
    ], ['Accept' => 'application/json'])->assertOk();

    Storage::disk('public')->assertMissing('auto-sliders/old.webp');
    Storage::disk('public')->assertExists($slider->refresh()->image);
});

test('an invalid replacement leaves the current slider and image untouched', function (): void {
    Storage::disk('public')->put('auto-sliders/old.webp', 'original');
    $slider = AutoSlider::factory()->create(['image' => 'auto-sliders/old.webp']);
    Event::fake([SiteContentUpdated::class]);

    $this->actingAs($this->admin)->post(route('admin.auto-sliders.update', $slider), [
        ...$this->sliderData,
        '_method' => 'PUT',
        'image' => UploadedFile::fake()->create('malicious.svg', 5, 'image/svg+xml'),
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image');

    expect($slider->refresh()->image)->toBe('auto-sliders/old.webp');
    Storage::disk('public')->assertExists('auto-sliders/old.webp');
    Event::assertNotDispatched(SiteContentUpdated::class);
});

test('a failed database save removes the new upload without deleting the current image', function (): void {
    Storage::disk('public')->put('auto-sliders/old.webp', 'original');
    $slider = AutoSlider::factory()->create(['image' => 'auto-sliders/old.webp']);
    Event::fake([SiteContentUpdated::class]);
    AutoSlider::updating(function (AutoSlider $record): void {
        throw new RuntimeException('Simulated database failure');
    });
    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($this->admin)->post(route('admin.auto-sliders.update', $slider), [
        ...$this->sliderData,
        '_method' => 'PUT',
        'image' => UploadedFile::fake()->image('replacement.png'),
    ], ['Accept' => 'application/json']))->toThrow(RuntimeException::class, 'Simulated database failure');

    expect($slider->refresh()->image)->toBe('auto-sliders/old.webp')
        ->and(Storage::disk('public')->allFiles('auto-sliders'))->toBe(['auto-sliders/old.webp']);
    Event::assertNotDispatched(SiteContentUpdated::class);
});

test('slider uploads reject invalid files unsafe links and excessive dimensions', function (string $invalidCase): void {
    $payload = [...$this->sliderData, 'image' => UploadedFile::fake()->image('image.png')];
    $error = 'image';

    if ($invalidCase === 'not image') {
        $payload['image'] = UploadedFile::fake()->create('document.txt', 1, 'text/plain');
    } elseif ($invalidCase === 'too large') {
        $payload['image'] = UploadedFile::fake()->image('big.png')->size(5121);
    } elseif ($invalidCase === 'dimensions') {
        $payload['image'] = UploadedFile::fake()->image('wide.png', 4097, 1);
    } elseif ($invalidCase === 'missing') {
        unset($payload['image']);
    } elseif ($invalidCase === 'unsafe link') {
        $payload['link'] = 'javascript:alert(1)';
        $error = 'link';
    }

    $this->actingAs($this->admin)->post(route('admin.auto-sliders.store'), $payload, ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors($error);
    $this->assertDatabaseCount('auto_sliders', 0);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
    Event::assertNotDispatched(SiteContentUpdated::class);
})->with(['not image', 'too large', 'dimensions', 'missing', 'unsafe link']);

test('only super administrators can delete sliders and their images', function (): void {
    Storage::disk('public')->put('auto-sliders/delete.webp', 'original');
    $slider = AutoSlider::factory()->create(['image' => 'auto-sliders/delete.webp']);
    $this->actingAs($this->admin)->deleteJson(route('admin.auto-sliders.destroy', $slider))->assertForbidden();
    Storage::disk('public')->assertExists($slider->image);

    Event::fake([SiteContentUpdated::class]);
    $superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'approved']);
    $this->actingAs($superAdmin)->deleteJson(route('admin.auto-sliders.destroy', $slider))->assertOk();

    $this->assertModelMissing($slider);
    Storage::disk('public')->assertMissing($slider->image);
    Event::assertDispatched(SiteContentUpdated::class);
});

test('public sliders include only active slides in the configured order and contain no inline scripts', function (): void {
    AutoSlider::factory()->create(['title' => 'Second Slide', 'sort_order' => 20]);
    AutoSlider::factory()->create(['title' => 'First Slide', 'sort_order' => 10]);
    AutoSlider::factory()->create(['title' => 'Hidden Slide', 'is_active' => false]);

    $this->get(route('content.show', ['section' => 'sliders']))
        ->assertOk()->assertSeeInOrder(['First Slide', 'Second Slide'])
        ->assertDontSee('Hidden Slide')->assertDontSee('<script', false);
});

test('public content never renders unsafe links or unescaped announcement html', function (): void {
    AutoSlider::factory()->create(['link' => 'javascript:alert(1)']);
    Announcement::factory()->create(['content' => '<script>alert(1)</script>']);

    $this->get(route('content.show', ['section' => 'sliders']))->assertDontSee('javascript:alert(1)', false);
    $this->get(route('content.show', ['section' => 'announcements']))
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>', false);
});

test('content invalidations expose no unpublished data', function (): void {
    $event = new SiteContentUpdated('announcements');

    expect($event->broadcastAs())->toBe('content.updated')
        ->and($event->broadcastOn()[0]->name)->toBe('site.content')
        ->and($event->broadcastWith())->toBe(['resource' => 'announcements']);
});

test('rolled back content changes do not send a broadcast', function (): void {
    DB::beginTransaction();
    Announcement::factory()->create();
    Event::assertNotDispatched(SiteContentUpdated::class);
    DB::rollBack();

    Event::assertNotDispatched(SiteContentUpdated::class);
    $this->assertDatabaseCount('announcements', 0);
});

test('ordinary browser submissions still redirect when javascript is unavailable', function (): void {
    $this->actingAs($this->admin)->post(route('admin.announcements.store'), $this->announcementData)
        ->assertRedirect(route('admin.announcements.index'));
});
