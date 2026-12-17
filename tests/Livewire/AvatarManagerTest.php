<?php

namespace Tests\Livewire;

use App\Factory\UserFactory;
use App\Livewire\AvatarManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Tests\TestCase;

class AvatarManagerTest extends TestCase
{
    use DatabaseTransactions;

    public function testConverterRejectsImageAbovePixelsLimit(): void
    {
        \Storage::fake('avatars');
        \Storage::fake(FileUploadConfiguration::disk());

        config(['cfg.gm_pixels_limit' => 100]);

        $user = UserFactory::new()->create();

        \Livewire::actingAs($user)
            ->test(AvatarManager::class)
            ->set('image', UploadedFile::fake()->image('avatar.png', 20, 20))
            ->assertHasErrors('image');

        $this->assertEmpty($user->refresh()->avatar);
    }

    public function testGuestCannotMount(): void
    {
        \Livewire::test(AvatarManager::class)
            ->assertForbidden();
    }

    public function testLoggedOutUserCannotDeleteAvatar(): void
    {
        $user = UserFactory::new()->create();
        $user->avatar = 'existing.jpg';
        $user->save();

        $livewire = \Livewire::actingAs($user)->test(AvatarManager::class);

        auth()->logout();

        $livewire
            ->call('deleteAvatar')
            ->assertForbidden();

        $this->assertSame('existing.jpg', $user->refresh()->avatar);
    }

    public function testLoggedOutUserCannotUploadAvatar(): void
    {
        \Storage::fake('avatars');
        \Storage::fake(FileUploadConfiguration::disk());

        $user = UserFactory::new()->create();
        $file = UploadedFile::fake()->image('avatar.jpg');

        Event::fake(\App\Events\Stats\UserAvatarUploaded::class);

        $livewire = \Livewire::actingAs($user)->test(AvatarManager::class);

        auth()->logout();

        $livewire
            ->set('image', $file)
            ->assertForbidden();

        Event::assertNotDispatched(\App\Events\Stats\UserAvatarUploaded::class);
        $this->assertEmpty($user->refresh()->avatar);
        $this->assertSame([], \Storage::disk('avatars')->allFiles());
    }

    public function testUserUploadsFirstAvatarAndThenReplacesIt(): void
    {
        \Storage::fake('avatars');
        \Storage::fake(FileUploadConfiguration::disk());

        $file = UploadedFile::fake()->image('avatar.jpg');
        $user = UserFactory::new()->create();

        Event::fake(\App\Events\Stats\UserAvatarUploaded::class);

        $livewire = \Livewire::actingAs($user)
            ->test(AvatarManager::class)
            ->set('image', $file);

        $user->refresh();

        $this->assertNotEmpty($user->avatar);

        \Storage::disk('avatars')->assertExists($user->avatar);

        $lastAvatar = $user->avatar;

        $file = UploadedFile::fake()->image('new-avatar.jpg');

        $livewire->set('image', $file);

        $user->refresh();

        $this->assertNotEmpty($user->avatar);
        $this->assertNotEquals($lastAvatar, $user->avatar);

        Event::assertDispatched(\App\Events\Stats\UserAvatarUploaded::class);
        \Storage::disk('avatars')->assertMissing($lastAvatar);
        \Storage::disk('avatars')->assertExists($user->avatar);
    }

    public function testUserDeletesHisAvatar(): void
    {
        \Storage::fake('avatars');
        \Storage::fake(FileUploadConfiguration::disk());

        $file = UploadedFile::fake()->image('avatar.jpg');
        $user = UserFactory::new()->create();

        Event::fake(\App\Events\Stats\UserAvatarUploaded::class);

        $livewire = \Livewire::actingAs($user)
            ->test(AvatarManager::class)
            ->set('image', $file);

        $user->refresh();

        $avatar = $user->avatar;

        $this->assertNotEmpty($avatar);

        \Storage::disk('avatars')->assertExists($avatar);

        $livewire->call('deleteAvatar');

        $user->refresh();

        $this->assertEmpty($user->avatar);

        Event::assertDispatched(\App\Events\Stats\UserAvatarUploaded::class);
        \Storage::disk('avatars')->assertMissing($avatar);
    }
}
