<?php

namespace App\Livewire\Vendor\Shipping;

use App\Domain\Sellers\Models\Vendor;
use App\Domain\Shipping\Models\ShippingZone;
use Brick\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Shipping settings')]
final class Index extends Component
{
    public Vendor $vendor;

    public ?string $editingZoneId = null;

    public string $name = '';

    public ?string $state = null;

    public ?string $city = null;

    public string $currency = 'EGP';

    public string $fee = '';

    public ?string $free_over = null;

    public bool $is_active = true;

    public ?int $low_stock_threshold = null;

    public function mount(Vendor $vendor): void
    {
        Gate::authorize('update', $vendor);

        $this->vendor = $vendor;
        $this->currency = $vendor->default_currency ?: 'EGP';
        $this->low_stock_threshold = $vendor->low_stock_threshold;
    }

    public function edit(string $zonePublicId): void
    {
        Gate::authorize('update', $this->vendor);

        $zone = $this->findZone($zonePublicId);

        $this->editingZoneId = $zone->public_id;
        $this->name = $zone->name;
        $this->state = $zone->state;
        $this->city = $zone->city;
        $this->currency = $zone->currency;
        $this->fee = $this->minorToDecimal($zone->fee_minor);
        $this->free_over = $zone->free_over_minor === null
            ? null
            : $this->minorToDecimal($zone->free_over_minor);
        $this->is_active = $zone->is_active;
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingZoneId', 'name', 'state', 'city', 'fee', 'free_over']);
        $this->currency = $this->vendor->default_currency ?: 'EGP';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        Gate::authorize('update', $this->vendor);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'currency' => ['required', 'string', Rule::in(['EGP', 'USD', 'SAR'])],
            'fee' => ['required', 'numeric', 'min:0'],
            'free_over' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $attributes = [
            'name' => trim($validated['name']),
            'state' => $this->blankToNull($validated['state'] ?? null),
            'city' => $this->blankToNull($validated['city'] ?? null),
            'currency' => $validated['currency'],
            'fee_minor' => $this->decimalToMinor($validated['fee'], $validated['currency']),
            'free_over_minor' => empty($validated['free_over'])
                ? null
                : $this->decimalToMinor($validated['free_over'], $validated['currency']),
            'is_active' => $validated['is_active'],
        ];

        if ($this->editingZoneId !== null) {
            $this->findZone($this->editingZoneId)->update($attributes);
            $message = 'Shipping zone updated.';
        } else {
            $this->vendor->shippingZones()->create($attributes);
            $message = 'Shipping zone added.';
        }

        $this->cancelEdit();
        session()->flash('status', $message);
    }

    public function delete(string $zonePublicId): void
    {
        Gate::authorize('update', $this->vendor);

        $zone = $this->findZone($zonePublicId);
        $zone->delete();

        if ($this->editingZoneId === $zonePublicId) {
            $this->cancelEdit();
        }

        session()->flash('status', __('Shipping zone :name deleted. Orders already placed keep their shipping snapshot.', ['name' => $zone->name]));
    }

    public function saveLowStockThreshold(): void
    {
        Gate::authorize('update', $this->vendor);

        $validated = $this->validate([
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        $this->vendor->forceFill([
            'low_stock_threshold' => $validated['low_stock_threshold'] ?? null,
        ])->save();

        session()->flash('status', __('Default low-stock alert level saved.'));
    }

    public function render(): View
    {
        Gate::authorize('update', $this->vendor);

        return view('livewire.vendor.shipping.index', [
            'vendor' => $this->vendor->fresh(),
            'zones' => $this->vendor->shippingZones()
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    private function findZone(string $zonePublicId): ShippingZone
    {
        return $this->vendor->shippingZones()
            ->where('public_id', $zonePublicId)
            ->firstOrFail();
    }

    private function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function decimalToMinor(string $amount, string $currency): int
    {
        return Money::of($amount, $currency)->getMinorAmount()->toInt();
    }

    private function minorToDecimal(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}
