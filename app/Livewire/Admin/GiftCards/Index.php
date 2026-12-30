<?php

namespace App\Livewire\Admin\GiftCards;

use App\Application\Admin\AdminAuditLogger;
use App\Application\GiftCards\GiftCardService;
use App\Domain\GiftCards\Models\GiftCard;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Brick\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Gift cards sold or given by the marketplace. Buyers spend them
 * at checkout; partial spends keep the remaining balance.
 */
#[Layout('layouts.app')]
#[Title('Admin gift cards')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    public string $code = '';

    public string $currency = 'EGP';

    public string $amount = '';

    public ?string $expires_at = null;

    public function create(): void
    {
        $validated = $this->validate([
            'code' => ['nullable', 'string', 'max:64'],
            'currency' => ['required', 'string', Rule::in(['EGP', 'USD', 'SAR', 'AED'])],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        $code = trim($validated['code'] ?? '') !== ''
            ? app(GiftCardService::class)->normalizeCode($validated['code'])
            : 'GIFT-'.Str::upper(Str::random(10));

        if (GiftCard::query()->where('code', $code)->exists()) {
            $this->addError('code', __('That gift card code already exists.'));

            return;
        }

        $amountMinor = Money::of($validated['amount'], $validated['currency'])
            ->getMinorAmount()->toInt();

        $card = GiftCard::query()->create([
            'code' => $code,
            'currency' => $validated['currency'],
            'initial_balance_minor' => $amountMinor,
            'balance_minor' => $amountMinor,
            'is_active' => true,
            'expires_at' => $validated['expires_at'] ?? null,
            'created_by_user_id' => auth()->id(),
        ]);

        app(AdminAuditLogger::class)->log('gift_card.created', null, [
            'code' => $card->code,
            'amount_minor' => $amountMinor,
            'currency' => $card->currency,
        ]);

        $this->reset(['code', 'amount', 'expires_at']);
        session()->flash('status', __('Gift card :code created.', ['code' => $card->code]));
    }

    public function toggleActive(string $publicId): void
    {
        $card = GiftCard::query()->where('public_id', $publicId)->firstOrFail();
        $card->forceFill(['is_active' => ! $card->is_active])->save();

        app(AdminAuditLogger::class)->log(
            $card->is_active ? 'gift_card.activated' : 'gift_card.deactivated',
            null,
            ['code' => $card->code],
        );

        session()->flash('status', $card->is_active
            ? __('Gift card :code is active again.', ['code' => $card->code])
            : __('Gift card :code has been deactivated.', ['code' => $card->code]));
    }

    public function render(): View
    {
        return view('livewire.admin.gift-cards.index', [
            'cards' => GiftCard::query()
                ->withCount('transactions')
                ->latest()
                ->paginate(20),
        ]);
    }
}
