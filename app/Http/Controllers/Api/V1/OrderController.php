<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Ordering\PlaceOrderAction;
use App\Application\Ordering\UpdateOrderStatusAction;
use App\Domain\Identity\Models\Address;
use App\Domain\Ordering\Enums\OrderStatus;
use App\Domain\Ordering\Exceptions\EmptyCartException;
use App\Domain\Ordering\Exceptions\InsufficientStockException;
use App\Domain\Ordering\Models\Order;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Checkout: place orders from the cart, one per store, cash on
     * delivery. Pass a saved address_id or an inline address.
     */
    public function checkout(Request $request, PlaceOrderAction $placeOrder): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Verify your email before checking out.'], 403);
        }

        $validated = $request->validate([
            'address_id' => ['nullable', 'string'],
            'address' => ['nullable', 'array'],
            'address.recipient_name' => ['required_without:address_id', 'string', 'max:120'],
            'address.phone' => ['required_without:address_id', 'string', 'max:30'],
            'address.country_code' => ['required_without:address_id', 'string', 'size:2'],
            'address.state' => ['nullable', 'string', 'max:120'],
            'address.city' => ['required_without:address_id', 'string', 'max:120'],
            'address.postal_code' => ['nullable', 'string', 'max:20'],
            'address.address_line_1' => ['required_without:address_id', 'string', 'max:255'],
            'address.address_line_2' => ['nullable', 'string', 'max:255'],
            'address.save' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'loyalty_points' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'gift_card_code' => ['nullable', 'string', 'max:64'],
        ]);

        if (! empty($validated['address_id'])) {
            $address = $user->addresses()
                ->where(fn ($query) => $query
                    ->where('public_id', $validated['address_id'])
                    ->orWhere('id', $validated['address_id']))
                ->first();

            if ($address === null) {
                throw ValidationException::withMessages([
                    'address_id' => ['Choose one of your own delivery addresses.'],
                ]);
            }
        } else {
            $data = $validated['address'];
            $data['country_code'] = strtoupper($data['country_code']);
            $save = (bool) ($data['save'] ?? false);
            unset($data['save']);

            $address = new Address($data);
            $address->user_id = $user->getKey();

            if ($save) {
                $address->label = 'Home';
                $address->is_default_shipping = ! $user->addresses()->exists();
                $address->save();
            }
        }

        try {
            $orders = $placeOrder->execute(
                $user,
                $address,
                notes: $validated['notes'] ?? null,
                couponCode: $validated['coupon_code'] ?? null,
                loyaltyPoints: $validated['loyalty_points'] ?? 0,
                giftCardCode: $validated['gift_card_code'] ?? null,
            );
        } catch (EmptyCartException) {
            throw ValidationException::withMessages(['cart' => ['Your cart is empty.']]);
        } catch (InsufficientStockException $exception) {
            throw ValidationException::withMessages(['cart' => [$exception->getMessage()]]);
        }

        $orders->each->load(['items.product', 'vendor']);

        return OrderResource::collection($orders)
            ->response()
            ->setStatusCode(201);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()->orders()
            ->with(['items.product', 'vendor'])
            ->latest()
            ->paginate(15);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, string $order): OrderResource
    {
        return new OrderResource($this->findOwnOrder($request, $order));
    }

    public function cancel(Request $request, string $order, UpdateOrderStatusAction $updateStatus): OrderResource
    {
        $model = $this->findOwnOrder($request, $order);

        if ($model->status !== OrderStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => ['Only a pending order can be cancelled.'],
            ]);
        }

        return new OrderResource($updateStatus->execute($model, OrderStatus::Cancelled)->load(['items.product', 'vendor']));
    }

    private function findOwnOrder(Request $request, string $id): Order
    {
        return $request->user()->orders()
            ->with(['items.product', 'vendor'])
            ->where(fn ($query) => $query->where('public_id', $id)->orWhere('id', $id))
            ->firstOrFail();
    }
}
