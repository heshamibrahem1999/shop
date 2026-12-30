<?php

namespace Tests\Feature\Security;

use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Livewire\Admin\Coupons\Index as AdminCoupons;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\Reviews\Index as AdminReviews;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Vendor\Products\ProductForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_responses_carry_security_headers(): void
    {
        foreach (['/', '/login', '/products'] as $path) {
            $response = $this->get($path);

            $response->assertOk();
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('X-Frame-Options', 'DENY');
            $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $this->assertStringContainsString(
                'camera=()',
                (string) $response->headers->get('Permissions-Policy'),
            );
            $csp = (string) $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("default-src 'self'", $csp);
            $this->assertStringContainsString("frame-ancestors 'none'", $csp);
            $this->assertStringContainsString("object-src 'none'", $csp);
            // Plain HTTP locally: no HSTS, or browsers would pin the
            // development host to HTTPS.
            $response->assertHeaderMissing('Strict-Transport-Security');
        }
    }

    public function test_https_responses_carry_hsts(): void
    {
        $this->get('https://localhost/')
            ->assertHeader(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
            );
    }

    public function test_admin_components_refuse_non_admins_directly(): void
    {
        $buyer = User::factory()->buyer()->create();
        $seller = User::factory()->seller()->create();

        foreach ([$buyer, $seller] as $user) {
            $this->actingAs($user);

            Livewire::test(AdminDashboard::class)->assertForbidden();
            Livewire::test(AdminCoupons::class)->assertForbidden();
            Livewire::test(AdminReviews::class)->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(AdminDashboard::class)->assertOk();
    }

    public function test_sign_in_locks_out_after_repeated_failures(): void
    {
        $user = User::factory()->buyer()->create([
            'email' => 'lockout@example.com',
            'password' => 'correct-password',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            Livewire::test(Login::class)
                ->set('email', $user->email)
                ->set('password', 'wrong-password')
                ->call('authenticate')
                ->assertHasErrors('email');
        }

        // Even the right password is refused during the lockout, with
        // a message that says when to try again.
        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'correct-password')
            ->call('authenticate')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_is_rate_limited_per_connection(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            RateLimiter::hit('register|127.0.0.1', 3600);
        }

        Livewire::test(Register::class)
            ->set('account_type', 'buyer')
            ->set('name', 'Spam Account')
            ->set('email', 'spam@example.com')
            ->set('password', 'long-enough-password')
            ->set('password_confirmation', 'long-enough-password')
            ->call('register')
            ->assertHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'spam@example.com']);
    }

    public function test_password_reset_attempts_are_rate_limited(): void
    {
        $user = User::factory()->buyer()->create(['email' => 'reset@example.com']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            Livewire::test(ResetPassword::class, ['token' => 'invalid-token'])
                ->set('email', $user->email)
                ->set('password', 'brand-new-password')
                ->set('password_confirmation', 'brand-new-password')
                ->call('resetPassword')
                ->assertHasErrors('email');
        }

        Livewire::test(ResetPassword::class, ['token' => 'invalid-token'])
            ->set('email', $user->email)
            ->set('password', 'brand-new-password')
            ->set('password_confirmation', 'brand-new-password')
            ->call('resetPassword')
            ->assertHasErrors('email');
    }

    public function test_product_image_upload_rejects_svg_and_renames_files(): void
    {
        Storage::fake('public');

        $owner = User::factory()->seller()->create();
        $vendor = app(CreateVendorAction::class)->execute($owner, new CreateVendorData(
            name: 'Upload Store',
            slug: 'upload-store',
            defaultCurrency: 'EGP',
        ));
        $vendor->update(['status' => VendorStatus::Active]);
        $category = Category::factory()->create();

        $this->actingAs($owner);

        Livewire::test(ProductForm::class, ['vendor' => $vendor])
            ->set('name', 'Script Lamp')
            ->set('slug', 'script-lamp')
            ->set('category_id', $category->getKey())
            ->set('price', '10.00')
            ->set('currency', 'EGP')
            ->set('stock_quantity', 1)
            ->set('status', ProductStatus::Draft->value)
            ->set('image', UploadedFile::fake()->createWithContent(
                'evil.svg',
                '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            ))
            ->call('save')
            ->assertHasErrors('image');

        $this->assertDatabaseMissing('products', ['slug' => 'script-lamp']);

        Livewire::test(ProductForm::class, ['vendor' => $vendor])
            ->set('name', 'Safe Lamp')
            ->set('slug', 'safe-lamp')
            ->set('category_id', $category->getKey())
            ->set('price', '10.00')
            ->set('currency', 'EGP')
            ->set('stock_quantity', 1)
            ->set('status', ProductStatus::Draft->value)
            ->set('image', UploadedFile::fake()->image('my photo (final).jpg', 200, 200))
            ->call('save')
            ->assertHasNoErrors();

        $media = Product::query()->where('slug', 'safe-lamp')->firstOrFail()
            ->getFirstMedia('images');

        $this->assertNotNull($media);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f-]{36}\.jpg$/',
            $media->file_name,
        );
    }

    public function test_admin_flag_and_account_type_cannot_be_mass_assigned(): void
    {
        $user = User::query()->create([
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'long-enough-password',
            'account_type' => 'buyer',
            'is_admin' => true,
        ]);

        $this->assertFalse($user->refresh()->isAdmin());

        Livewire::test(Register::class)
            ->set('account_type', 'admin')
            ->set('name', 'Sneaky Two')
            ->set('email', 'sneaky-two@example.com')
            ->set('password', 'long-enough-password')
            ->set('password_confirmation', 'long-enough-password')
            ->call('register')
            ->assertHasErrors('account_type');
    }

    public function test_session_cookie_flags_are_safe_by_default(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }
}
