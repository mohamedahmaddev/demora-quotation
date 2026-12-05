<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile_avatar_logo_and_password(): void
    {
        $user = User::factory()->create(['password' => bcrypt('oldpassword')]);
        $this->actingAs($user);

        $this->get(route('admin.settings.profile.edit'))->assertOk()->assertSee('Profile');

        $this->put(route('admin.settings.profile.update'), [
            'name' => 'New Name', 'email' => 'new@example.com',
            'avatar' => UploadedFile::fake()->image('me.png', 40, 40),
        ])->assertRedirect();
        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertStringStartsWith('data:image/png;base64,', $user->avatar);

        $this->put(route('admin.settings.branding.update'), ['logo' => UploadedFile::fake()->image('logo.png', 60, 30)])->assertRedirect();
        $this->assertStringStartsWith('data:image/png;base64,', Setting::value('company_logo'));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('data:image/png;base64', false);

        $this->put(route('admin.settings.password.update'), [
            'current_password' => 'oldpassword', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertRedirect();
        $this->assertTrue(\Hash::check('newpassword1', $user->fresh()->password));
    }
}
