<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Services\Admin\AdminService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

class AdminUserModuleTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    public function test_admin_with_permission_can_create_new_admin(): void
    {
        $admin = $this->createAdminWithPermissions(['admin.view', 'admin.create']);
        $role = Role::create(['name' => 'staff', 'guard_name' => 'admin']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New Staff',
                'email' => 'staff@example.com',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
                'role_id' => $role->id,
                'is_active' => 'active',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('admins', ['email' => 'staff@example.com']);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = $this->createAdminWithPermissions(['admin.view', 'admin.delete']);

        $this->actingAsAdmin($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('admins', ['id' => $admin->id, 'deleted_at' => null]);
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $admin = $this->createAdminWithPermissions(['admin.view', 'admin.edit']);
        $role = Role::create(['name' => 'self-role', 'guard_name' => 'admin']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role_id' => $role->id,
                'is_active' => 'inactive',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('admins', ['id' => $admin->id, 'is_active' => true]);
    }

    public function test_last_super_admin_cannot_be_deleted(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $otherAdmin = $this->createAdminWithPermissions(['admin.view', 'admin.delete']);

        $this->actingAsAdmin($otherAdmin)
            ->delete(route('admin.users.destroy', $superAdmin))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('admins', ['id' => $superAdmin->id, 'deleted_at' => null]);
    }

    public function test_super_admin_role_permissions_cannot_be_edited(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $role = Role::where('name', 'super-admin')->where('guard_name', 'admin')->first();

        $this->actingAsAdmin($superAdmin)
            ->post(route('admin.users.roles.update', $role), ['permissions' => []])
            ->assertRedirect(route('admin.users.roles.edit', $role));
    }

    public function test_role_assigned_to_admins_cannot_be_deleted(): void
    {
        $admin = $this->createSuperAdmin();
        $role = Role::create(['name' => 'in-use-role', 'guard_name' => 'admin']);
        Admin::factory()->create()->assignRole($role);

        $this->actingAsAdmin($admin)
            ->delete(route('admin.users.roles.destroy', $role))
            ->assertRedirect(route('admin.users.roles.index'));

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_any_authenticated_admin_can_view_own_profile(): void
    {
        $admin = $this->createAdminWithPermissions([]); // no special permissions

        $this->actingAsAdmin($admin)
            ->get(route('admin.users.profile.show'))
            ->assertOk();
    }

    public function test_profile_uses_the_default_avatar_then_replaces_only_uploaded_avatars(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminWithPermissions([]);
        $defaultAvatar = asset('images/users/user.png');

        $this->actingAsAdmin($admin)
            ->get(route('admin.users.profile.show'))
            ->assertOk()
            ->assertSee($defaultAvatar, false);

        $this->actingAsAdmin($admin)
            ->post(route('admin.users.profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'avatar' => UploadedFile::fake()->image('first.png'),
            ])
            ->assertRedirect(route('admin.users.profile.edit'));

        $firstAvatar = $admin->fresh()->avatar;
        $this->assertNotNull($firstAvatar);
        $this->assertNotSame(Admin::DEFAULT_AVATAR, $firstAvatar);
        Storage::disk('public')->assertExists($firstAvatar);
        $this->assertFileExists(public_path(Admin::DEFAULT_AVATAR));

        $this->actingAsAdmin($admin)
            ->get(route('admin.users.profile.show'))
            ->assertOk()
            ->assertSee(asset('storage/'.$firstAvatar), false)
            ->assertDontSee($defaultAvatar, false);

        $this->actingAsAdmin($admin)
            ->post(route('admin.users.profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'avatar' => UploadedFile::fake()->image('second.png'),
            ])
            ->assertRedirect(route('admin.users.profile.edit'));

        $secondAvatar = $admin->fresh()->avatar;
        $this->assertNotNull($secondAvatar);
        $this->assertNotSame($firstAvatar, $secondAvatar);
        Storage::disk('public')->assertMissing($firstAvatar);
        Storage::disk('public')->assertExists($secondAvatar);
        $this->assertFileExists(public_path(Admin::DEFAULT_AVATAR));
    }

    public function test_failed_avatar_upload_keeps_the_current_admin_picture(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminWithPermissions([]);
        $oldAvatar = 'admins/avatars/old.png';
        $admin->update(['avatar' => $oldAvatar]);
        Storage::disk('public')->put($oldAvatar, 'old-avatar');

        $failingUpload = \Mockery::mock(UploadedFile::class);
        $failingUpload->shouldReceive('getClientOriginalExtension')->andReturn('png');
        $failingUpload->shouldReceive('storeAs')->andThrow(new \RuntimeException('Upload failed'));

        try {
            app(AdminService::class)->updateOwnProfile($admin, [
                'name' => $admin->name,
                'email' => $admin->email,
                'avatar' => $failingUpload,
            ]);
            $this->fail('Expected the avatar upload to fail.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Upload failed', $e->getMessage());
        }

        $this->assertSame($oldAvatar, $admin->fresh()->avatar);
        Storage::disk('public')->assertExists($oldAvatar);
    }

    public function test_admin_can_remove_own_avatar_and_return_to_default(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminWithPermissions([]);
        $defaultAvatar = asset('images/users/user.png');

        $this->actingAsAdmin($admin)
            ->post(route('admin.users.profile.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'avatar' => UploadedFile::fake()->image('remove-me.png'),
            ])
            ->assertRedirect(route('admin.users.profile.edit'));

        $avatar = $admin->fresh()->avatar;
        Storage::disk('public')->assertExists($avatar);

        $this->actingAsAdmin($admin)
            ->get(route('admin.users.profile.show'))
            ->assertOk()
            ->assertSee('Remove Avatar');

        $this->actingAsAdmin($admin)
            ->from(route('admin.users.profile.show'))
            ->post(route('admin.users.profile.avatar.remove'))
            ->assertRedirect(route('admin.users.profile.show'))
            ->assertSessionHas('success', 'Avatar removed.');

        $this->assertNull($admin->fresh()->avatar);
        Storage::disk('public')->assertMissing($avatar);
        $this->assertFileExists(public_path(Admin::DEFAULT_AVATAR));

        $this->actingAsAdmin($admin)
            ->get(route('admin.users.profile.show'))
            ->assertOk()
            ->assertSee($defaultAvatar, false)
            ->assertDontSee('Remove Avatar');

        // Removing again with no avatar is a harmless no-op.
        $this->actingAsAdmin($admin)
            ->from(route('admin.users.profile.show'))
            ->post(route('admin.users.profile.avatar.remove'))
            ->assertRedirect(route('admin.users.profile.show'));

        $this->assertFileExists(public_path(Admin::DEFAULT_AVATAR));
    }

    public function test_failed_avatar_removal_keeps_the_current_admin_picture(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminWithPermissions([]);
        $oldAvatar = 'admins/avatars/keep.png';
        $admin->update(['avatar' => $oldAvatar]);
        Storage::disk('public')->put($oldAvatar, 'old-avatar');

        Event::listen('eloquent.updating: '.Admin::class, function () {
            throw new \RuntimeException('DB write failed');
        });

        try {
            app(AdminService::class)->removeAvatar($admin);
            $this->fail('Expected the avatar removal to fail.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('DB write failed', $e->getMessage());
        } finally {
            Event::forget('eloquent.updating: '.Admin::class);
        }

        $this->assertSame($oldAvatar, $admin->fresh()->avatar);
        Storage::disk('public')->assertExists($oldAvatar);
    }

    public function test_admin_can_update_own_profile(): void
    {
        $admin = $this->createAdminWithPermissions([]);

        $response = $this->actingAsAdmin($admin)
            ->post(route('admin.users.profile.update'), [
                'name' => 'Updated Name',
                'email' => $admin->email,
            ]);

        dump($response->status(), $response->headers->get('Location'));

        $response->assertRedirect(route('admin.users.profile.edit'));
    }

    public function test_admin_cannot_change_password_with_wrong_current_password(): void
    {
        $admin = $this->createAdminWithPermissions([]);

        $this->actingAsAdmin($admin)
            ->post(route('admin.users.profile.password'), [
                'current_password' => 'wrong-password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_admin_can_change_password_with_correct_current_password(): void
    {
        $admin = Admin::factory()->create(['password' => bcrypt('OldPassword123')]);
        $role = Role::create(['name' => 'basic', 'guard_name' => 'admin']);
        $admin->assignRole($role);

        $this->actingAsAdmin($admin)
            ->post(route('admin.users.profile.password'), [
                'current_password' => 'OldPassword123',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('admin.users.profile.edit'));

        $this->assertTrue(Hash::check('NewPassword123!', $admin->fresh()->password));
    }
}
