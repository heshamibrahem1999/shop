<?php

namespace App\Http\Controllers\Orders;

use App\Domain\Ordering\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class InvoiceController extends Controller
{
    /**
     * Printable invoice for one order. The buyer who placed it, the
     * store team members who handle its orders, and administrators may
     * open it; everyone else gets a 404 so order ids stay private.
     */
    public function show(Request $request, Order $order): View
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $order->load(['vendor', 'user', 'items']);

        $allowed = $user->isAdmin()
            || $order->user_id === $user->getKey()
            || Gate::forUser($user)->allows('manageOrders', $order->vendor);

        abort_unless($allowed, 404);

        return view('orders.invoice', [
            'order' => $order,
        ]);
    }
}
