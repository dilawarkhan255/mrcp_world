<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->user = User::factory()->create();
});

it('turns an uploaded photo into a centred 256 px WebP square and shows it in the account circle', function () {
    $this->actingAs($this->user)->post('/settings/profile/photo', ['photo' => UploadedFile::fake()->image('me.jpg', 900, 600)])
        ->assertRedirect()->assertSessionHasNoErrors();

    $path = $this->user->refresh()->avatar_path;
    expect($path)->toStartWith('avatars/'.$this->user->id.'-')->toEndWith('.webp');
    Storage::disk('public')->assertExists($path);
    [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($path));
    expect([$width, $height, $type])->toBe([256, 256, IMAGETYPE_WEBP]);

    // The app gets the URL as user.avatar; the stored path itself is not sent.
    $this->get('/settings/profile')->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.avatar', Storage::disk('public')->url($path))
        ->missing('auth.user.avatar_path'));
    expect($this->user->getFilamentAvatarUrl())->toBe(Storage::disk('public')->url($path));

    // A new photo replaces the old file; Remove deletes it and the circle goes back to the initials.
    $this->post('/settings/profile/photo', ['photo' => UploadedFile::fake()->image('new.png', 300, 300)]);
    Storage::disk('public')->assertMissing($path);
    $newPath = $this->user->refresh()->avatar_path;
    $this->delete('/settings/profile/photo')->assertRedirect();
    Storage::disk('public')->assertMissing($newPath);
    expect($this->user->refresh()->avatar_path)->toBeNull()->and($this->user->avatar)->toBeNull();
});

it('accepts only real photos of a sensible size', function () {
    $this->actingAs($this->user);
    $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    $this->post('/settings/profile/photo', ['photo' => $svg])->assertSessionHasErrors('photo');
    $this->post('/settings/profile/photo', ['photo' => UploadedFile::fake()->image('tiny.png', 20, 20)])->assertSessionHasErrors('photo');
    $this->post('/settings/profile/photo', ['photo' => UploadedFile::fake()->create('big.jpg', 5000, 'image/jpeg')])->assertSessionHasErrors('photo');
    expect($this->user->refresh()->avatar_path)->toBeNull();
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('deletes the photo with the account', function () {
    $this->actingAs($this->user)->post('/settings/profile/photo', ['photo' => UploadedFile::fake()->image('me.jpg', 400, 400)]);
    $path = $this->user->refresh()->avatar_path;
    $this->user->delete();
    Storage::disk('public')->assertMissing($path);
});

it('centres the initials in the avatar circle', function () {
    expect(file_get_contents(resource_path('js/components/ui/avatar/AvatarFallback.vue')))->toContain('items-center justify-center');
});
