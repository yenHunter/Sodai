<?php

namespace Tests\Feature;

use App\Mail\Admin\CustomerSetPasswordMail;
use App\Models\Order;
use App\Models\User;
use App\Services\Admin\CustomerService;
use App\Services\Visitor\AccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Traits\AdminTestHelpers;

class CustomerModuleTest extends TestCase
{
    use AdminTestHelpers, RefreshDatabase;

    public function test_admin_can_create_customer_with_temporary_password_and_email_sent(): void
    {
        Mail::fake();
        $admin = $this->createAdminWithPermissions(['customer.view', 'customer.create']);

        $this->actingAsAdmin($admin)
            ->post(route('admin.ecommerce.customer.store'), [
                'name' => 'Jane Customer',
                'email' => 'jane@customer.com',
                'status' => 'active',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'jane@customer.com']);
        Mail::assertSent(CustomerSetPasswordMail::class);

        $customer = User::where('email', 'jane@customer.com')->first();
        $this->assertNotEmpty($customer->password);
    }

    public function test_customer_profile_uses_the_default_avatar_then_replaces_only_uploaded_avatars(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create();
        $defaultAvatar = asset('images/users/user.png');

        $this->actingAs($customer, 'customer')
            ->get(route('visitor.account.show'))
            ->assertOk()
            ->assertSee($defaultAvatar, false);

        $this->actingAs($customer, 'customer')
            ->post(route('visitor.account.update'), [
                'name' => $customer->name,
                'email' => $customer->email,
                'avatar' => UploadedFile::fake()->image('first.png'),
            ])
            ->assertRedirect();

        $firstAvatar = $customer->fresh()->avatar;
        $this->assertNotNull($firstAvatar);
        $this->assertNotSame(User::DEFAULT_AVATAR, $firstAvatar);
        Storage::disk('public')->assertExists($firstAvatar);
        $this->assertFileExists(public_path(User::DEFAULT_AVATAR));

        $this->actingAs($customer, 'customer')
            ->get(route('visitor.account.show'))
            ->assertOk()
            ->assertSee(asset('storage/'.$firstAvatar), false)
            ->assertDontSee($defaultAvatar, false);

        $this->actingAs($customer, 'customer')
            ->post(route('visitor.account.update'), [
                'name' => $customer->name,
                'email' => $customer->email,
                'avatar' => UploadedFile::fake()->image('second.png'),
            ])
            ->assertRedirect();

        $secondAvatar = $customer->fresh()->avatar;
        $this->assertNotNull($secondAvatar);
        $this->assertNotSame($firstAvatar, $secondAvatar);
        Storage::disk('public')->assertMissing($firstAvatar);
        Storage::disk('public')->assertExists($secondAvatar);
        $this->assertFileExists(public_path(User::DEFAULT_AVATAR));
    }

    public function test_failed_avatar_upload_keeps_the_current_customer_picture(): void
    {
        Storage::fake('public');
        $failingUpload = \Mockery::mock(UploadedFile::class);
        $failingUpload->shouldReceive('getClientOriginalExtension')->andReturn('png');
        $failingUpload->shouldReceive('storeAs')->andThrow(new \RuntimeException('Upload failed'));

        $selfCustomer = User::factory()->create(['avatar' => 'customers/avatars/self-old.png']);
        Storage::disk('public')->put('customers/avatars/self-old.png', 'old-avatar');

        try {
            app(AccountService::class)->updateProfile($selfCustomer, [
                'name' => $selfCustomer->name,
                'email' => $selfCustomer->email,
                'avatar' => $failingUpload,
            ]);
            $this->fail('Expected the own-profile avatar upload to fail.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Upload failed', $e->getMessage());
        }

        $this->assertSame('customers/avatars/self-old.png', $selfCustomer->fresh()->avatar);
        Storage::disk('public')->assertExists('customers/avatars/self-old.png');

        $adminEditedCustomer = User::factory()->create(['avatar' => 'customers/avatars/admin-old.png']);
        Storage::disk('public')->put('customers/avatars/admin-old.png', 'old-avatar');

        try {
            app(CustomerService::class)->update($adminEditedCustomer, [
                'name' => $adminEditedCustomer->name,
                'email' => $adminEditedCustomer->email,
                'phone' => $adminEditedCustomer->phone,
                'status' => $adminEditedCustomer->status,
                'avatar' => $failingUpload,
            ]);
            $this->fail('Expected the admin-edit avatar upload to fail.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Upload failed', $e->getMessage());
        }

        $this->assertSame('customers/avatars/admin-old.png', $adminEditedCustomer->fresh()->avatar);
        Storage::disk('public')->assertExists('customers/avatars/admin-old.png');
    }

    public function test_customer_can_remove_own_avatar_and_return_to_default(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create();
        $defaultAvatar = asset('images/users/user.png');

        $this->actingAs($customer, 'customer')
            ->post(route('visitor.account.update'), [
                'name' => $customer->name,
                'email' => $customer->email,
                'avatar' => UploadedFile::fake()->image('remove-me.png'),
            ])
            ->assertRedirect();

        $avatar = $customer->fresh()->avatar;
        Storage::disk('public')->assertExists($avatar);

        $this->actingAs($customer, 'customer')
            ->get(route('visitor.account.show'))
            ->assertOk()
            ->assertSee('Remove Avatar');

        $this->actingAs($customer, 'customer')
            ->from(route('visitor.account.show'))
            ->post(route('visitor.account.avatar.remove'))
            ->assertRedirect(route('visitor.account.show'))
            ->assertSessionHas('success', 'Avatar removed.');

        $this->assertNull($customer->fresh()->avatar);
        Storage::disk('public')->assertMissing($avatar);
        $this->assertFileExists(public_path(User::DEFAULT_AVATAR));

        $this->actingAs($customer, 'customer')
            ->get(route('visitor.account.show'))
            ->assertOk()
            ->assertSee($defaultAvatar, false)
            ->assertDontSee('Remove Avatar');

        // Removing again with no avatar is a harmless no-op.
        $this->actingAs($customer, 'customer')
            ->from(route('visitor.account.show'))
            ->post(route('visitor.account.avatar.remove'))
            ->assertRedirect(route('visitor.account.show'));

        $this->assertFileExists(public_path(User::DEFAULT_AVATAR));
    }

    public function test_failed_avatar_removal_keeps_the_current_customer_picture(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['avatar' => 'customers/avatars/keep.png']);
        Storage::disk('public')->put('customers/avatars/keep.png', 'old-avatar');

        Event::listen('eloquent.updating: '.User::class, function () {
            throw new \RuntimeException('DB write failed');
        });

        try {
            app(AccountService::class)->removeAvatar($customer);
            $this->fail('Expected the avatar removal to fail.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('DB write failed', $e->getMessage());
        } finally {
            Event::forget('eloquent.updating: '.User::class);
        }

        $this->assertSame('customers/avatars/keep.png', $customer->fresh()->avatar);
        Storage::disk('public')->assertExists('customers/avatars/keep.png');
    }

    public function test_customer_with_orders_cannot_be_deleted(): void
    {
        $admin = $this->createAdminWithPermissions(['customer.view', 'customer.delete']);
        $customer = User::factory()->create();
        Order::factory()->create(['user_id' => $customer->id]);

        $this->actingAsAdmin($admin)
            ->delete(route('admin.ecommerce.customer.destroy', $customer))
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'deleted_at' => null]);
    }

    public function test_admin_can_delete_customer_without_orders(): void
    {
        $admin = $this->createAdminWithPermissions(['customer.view', 'customer.delete']);
        $customer = User::factory()->create();

        $this->actingAsAdmin($admin)
            ->delete(route('admin.ecommerce.customer.destroy', $customer))
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $customer->id]);
    }

    public function test_banned_customer_status_cannot_be_toggled(): void
    {
        $admin = $this->createAdminWithPermissions(['customer.view', 'customer.edit']);
        $customer = User::factory()->create(['status' => 'banned']);

        $this->actingAsAdmin($admin)
            ->patch(route('admin.ecommerce.customer.toggle-status', $customer))
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $customer->id, 'status' => 'banned']);
    }

    public function test_resend_set_password_email(): void
    {
        Mail::fake();
        $admin = $this->createAdminWithPermissions(['customer.view', 'customer.edit']);
        $customer = User::factory()->create();

        $this->actingAsAdmin($admin)
            ->post(route('admin.ecommerce.customer.resend-set-password', $customer))
            ->assertRedirect();

        Mail::assertSent(CustomerSetPasswordMail::class);
    }

    public function test_set_password_page_renders_for_the_mailed_link(): void
    {
        $customer = User::factory()->create(['email' => 'setpage@test.com']);

        $this->get(route('visitor.set-password.view', [
            'token' => 'plain-token-value',
            'email' => $customer->email,
        ]))
            ->assertOk()
            ->assertSee('Set Your Password')
            ->assertSee('plain-token-value')
            ->assertSee($customer->email);
    }

    public function test_customer_can_set_password_via_valid_token(): void
    {
        $customer = User::factory()->create(['email' => 'setpass@test.com']);

        $token = 'plain-token-value';
        DB::table('password_reset_tokens')->insert([
            'email' => $customer->email,
            'token' => bcrypt($token),
            'created_at' => now(),
        ]);

        $this->post(route('visitor.set-password.attempt'), [
            'token' => $token,
            'email' => $customer->email,
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertRedirect(route('visitor.login'));

        $this->assertTrue(Hash::check('NewPass123', $customer->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $customer->email]);
    }

    public function test_expired_set_password_token_is_rejected(): void
    {
        $customer = User::factory()->create(['email' => 'expired@test.com']);
        $token = 'expired-token';

        DB::table('password_reset_tokens')->insert([
            'email' => $customer->email,
            'token' => bcrypt($token),
            'created_at' => now()->subHours(2), // beyond 60-minute expiry
        ]);

        $this->post(route('visitor.set-password.attempt'), [
            'token' => $token,
            'email' => $customer->email,
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertSessionHasErrors('email');
    }
}
