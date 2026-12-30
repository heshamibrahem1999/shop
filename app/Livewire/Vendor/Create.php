<?php

namespace App\Livewire\Vendor;

use App\Application\Sellers\Actions\CreateVendorAction;
use App\Application\Sellers\DTOs\CreateVendorData;
use App\Domain\Identity\Enums\AccountType;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Create a store')]
final class Create extends Component
{
    public string $name = '';

    public string $slug = '';

    public ?string $legal_name = null;

    public ?string $email = null;

    public ?string $phone = null;

    public string $default_currency = 'EGP';

    #[Locked]
    public bool $slugManuallyEdited = false;

    public function updatedName(): void
    {
        if (! $this->slugManuallyEdited) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugManuallyEdited = true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => [
                'required',
                'string',
                'max:160',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('vendors', 'slug'),
            ],
            'legal_name' => ['nullable', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:254'],
            'phone' => ['nullable', 'string', 'max:32'],
            'default_currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
        ];
    }

    public function create(): RedirectResponse
    {
        $validated = $this->validate();
        $owner = Auth::user();

        abort_unless($owner instanceof User, 403);

        if (! $owner->isSeller()) {
            $owner->forceFill(['account_type' => AccountType::Seller])->save();
        }

        $vendor = app(CreateVendorAction::class)->execute(
            $owner,
            CreateVendorData::fromValidated($validated),
        );

        session()->flash('status', __('Your store application has been created and is pending review.'));

        return redirect()->route('vendor.dashboard', ['vendor' => $vendor->public_id]);
    }

    public function render(): View
    {
        return view('livewire.vendor.create');
    }
}
