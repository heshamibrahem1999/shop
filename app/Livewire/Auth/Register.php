<?php

namespace App\Livewire\Auth;

use App\Application\Ordering\CartService;
use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Application\Sellers\VendorTeamService;
use App\Domain\Identity\Enums\AccountType;
use App\Domain\Sellers\Models\VendorTeamInvitation;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Create your Shop account')]
final class Register extends Component
{
    public string $account_type = 'buyer';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $store_name = '';

    public string $store_slug = '';

    public ?string $store_phone = null;

    #[Locked]
    public bool $slugManuallyEdited = false;

    public function mount(Request $request): void
    {
        if ($request->query('type') === AccountType::Seller->value) {
            $this->account_type = AccountType::Seller->value;
        }

        // Team invitation links prefill the invited email address.
        $inviteToken = $request->query('invite');

        if (is_string($inviteToken) && $inviteToken !== '') {
            $invitation = VendorTeamInvitation::query()
                ->where('token_hash', hash('sha256', $inviteToken))
                ->pending()
                ->first();

            if ($invitation !== null) {
                $this->email = $invitation->email;
            }
        }
    }

    public function chooseAccountType(string $type): void
    {
        if (AccountType::tryFrom($type) !== null) {
            $this->account_type = $type;
            $this->resetValidation(['store_name', 'store_slug']);
        }
    }

    public function updatedStoreName(): void
    {
        if (! $this->slugManuallyEdited) {
            $this->store_slug = Str::slug($this->store_name);
        }
    }

    public function updatedStoreSlug(): void
    {
        $this->slugManuallyEdited = true;
    }

    public function isSeller(): bool
    {
        return $this->account_type === AccountType::Seller->value;
    }

    public function register(): RedirectResponse
    {
        $throttleKey = 'register|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Too many accounts created from this connection. Try again in {$seconds} seconds.",
            ]);
        }

        RateLimiter::hit($throttleKey, 3600);

        $this->email = Str::lower(trim($this->email));

        $rules = [
            'account_type' => ['required', Rule::enum(AccountType::class)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(10), 'confirmed'],
        ];

        if ($this->isSeller()) {
            $rules['store_name'] = ['required', 'string', 'max:150'];
            $rules['store_slug'] = [
                'required',
                'string',
                'max:160',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('vendors', 'slug'),
            ];
            $rules['store_phone'] = ['nullable', 'string', 'max:32'];
        }

        $validated = $this->validate($rules);

        $accountType = AccountType::from($validated['account_type']);

        [$user, $vendor] = DB::transaction(function () use ($validated, $accountType): array {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'account_type' => $accountType,
            ]);

            $vendor = null;

            if ($accountType === AccountType::Seller) {
                $vendor = app(CreateVendorAction::class)->execute($user, new CreateVendorData(
                    name: $validated['store_name'],
                    slug: $validated['store_slug'],
                    email: $validated['email'],
                    phone: $validated['store_phone'] ?? null,
                    defaultCurrency: 'EGP',
                ));
            }

            return [$user, $vendor];
        });

        // Join any store teams that invited this email address. The
        // workspace itself opens after email verification.
        app(VendorTeamService::class)->applyPendingInvitations($user);

        event(new Registered($user));

        Auth::guard('web')->login($user);
        session()->regenerate();
        app(CartService::class)->mergeGuestCartInto($user);

        if ($vendor !== null) {
            session()->flash('status', __('Welcome to Shop. Verify your email to open your seller workspace — your store is pending review.'));

            return redirect()->route('vendor.dashboard', ['vendor' => $vendor->public_id]);
        }

        session()->flash('status', __('Welcome to Shop. We sent a verification link to your email address.'));

        return redirect()->route('home');
    }

    public function render(): View
    {
        return view('livewire.auth.register');
    }
}
