<?php

namespace App\Domain\Ordering\Models;

use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Enums\PaymentMethod;
use App\Domain\Returns\Models\OrderReturn;
use App\Domain\Sellers\Models\Vendor;
use App\Models\User;
use App\Support\Models\HasPublicId;
use App\Support\Money\MoneyFormatter;
use Brick\Money\Money;
use Carbon\CarbonInterface;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property OrderStatus $status
 * @property PaymentMethod $payment_method
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $shipped_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $cancelled_at
 */
#[Fillable([
    'user_id',
    'vendor_id',
    'address_id',
    'status',
    'payment_method',
    'payment_status',
    'currency',
    'subtotal_minor',
    'shipping_minor',
    'shipping_zone_name',
    'discount_minor',
    'coupon_code',
    'loyalty_discount_minor',
    'loyalty_points',
    'gift_card_discount_minor',
    'gift_card_code',
    'total_minor',
    'recipient_name',
    'phone',
    'country_code',
    'state',
    'city',
    'postal_code',
    'address_line_1',
    'address_line_2',
    'notes',
    'confirmed_at',
    'shipped_at',
    'delivered_at',
    'cancelled_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasPublicId;

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'subtotal_minor' => 'integer',
            'shipping_minor' => 'integer',
            'discount_minor' => 'integer',
            'loyalty_discount_minor' => 'integer',
            'loyalty_points' => 'integer',
            'gift_card_discount_minor' => 'integer',
            'total_minor' => 'integer',
            'confirmed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<Address, $this> */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    public function reference(): string
    {
        return '#'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    public function subtotal(): Money
    {
        return Money::ofMinor($this->subtotal_minor, $this->currency);
    }

    public function shipping(): Money
    {
        return Money::ofMinor($this->shipping_minor, $this->currency);
    }

    public function total(): Money
    {
        return Money::ofMinor($this->total_minor, $this->currency);
    }

    public function discount(): Money
    {
        return Money::ofMinor((int) $this->discount_minor, $this->currency);
    }

    public function formattedDiscount(): string
    {
        return MoneyFormatter::format($this->discount());
    }

    public function formattedLoyaltyDiscount(): string
    {
        return MoneyFormatter::format(
            Money::ofMinor((int) $this->loyalty_discount_minor, $this->currency),
        );
    }

    public function formattedGiftCardDiscount(): string
    {
        return MoneyFormatter::format(
            Money::ofMinor((int) $this->gift_card_discount_minor, $this->currency),
        );
    }

    public function formattedSubtotal(): string
    {
        return MoneyFormatter::format($this->subtotal());
    }

    public function formattedShipping(): string
    {
        return MoneyFormatter::format($this->shipping());
    }

    public function formattedTotal(): string
    {
        return MoneyFormatter::format($this->total());
    }

    public function itemCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /**
     * The buyer-facing tracking timeline: one entry per step the order
     * passes through, with the moment it happened when it has. A
     * cancelled order ends at the cancellation instead of delivery.
     *
     * @return array<int, array{key: string, label: string, description: string, at: ?CarbonInterface, state: string}>
     */
    public function trackingSteps(): array
    {
        $cancelled = $this->status === OrderStatus::Cancelled;

        $steps = [
            [
                'key' => 'placed',
                'label' => (string) __('Order placed'),
                'description' => (string) __('We have your order and the store has been notified.'),
                'at' => $this->created_at,
            ],
            [
                'key' => 'confirmed',
                'label' => (string) __('Confirmed by the store'),
                'description' => (string) __('The store accepted your order and is preparing it.'),
                'at' => $this->confirmed_at,
            ],
        ];

        if ($cancelled) {
            $steps[] = [
                'key' => 'cancelled',
                'label' => (string) __('Cancelled'),
                'description' => (string) __('This order was cancelled and its items returned to stock.'),
                'at' => $this->cancelled_at,
            ];
        } else {
            $steps[] = [
                'key' => 'shipped',
                'label' => (string) __('On its way'),
                'description' => (string) __('Your order has left the store. Keep your phone nearby.'),
                'at' => $this->shipped_at,
            ];
            $steps[] = [
                'key' => 'delivered',
                'label' => (string) __('Delivered'),
                'description' => (string) __('Enjoy your order. You can review the products or request a return from this page.'),
                'at' => $this->delivered_at,
            ];
        }

        if ($cancelled) {
            foreach ($steps as $index => $step) {
                $steps[$index]['state'] = match (true) {
                    $step['key'] === 'cancelled' => 'cancelled',
                    $step['at'] !== null => 'done',
                    default => 'upcoming',
                };
            }

            return $steps;
        }

        // Older orders may miss a timestamp for a step the status has
        // already passed; treat every step up to the current status as
        // reached so the timeline never shows a gap.
        $reached = match ($this->status) {
            OrderStatus::Pending => 0,
            OrderStatus::Confirmed => 1,
            OrderStatus::Shipped => 2,
            default => 3,
        };

        foreach ($steps as $index => $step) {
            if ($index < $reached || $this->status->isFinal()) {
                $steps[$index]['state'] = 'done';
            } elseif ($index === $reached) {
                $steps[$index]['state'] = 'current';
            } else {
                $steps[$index]['state'] = 'upcoming';
            }
        }

        return $steps;
    }
}
