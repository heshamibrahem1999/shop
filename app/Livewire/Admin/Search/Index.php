<?php

namespace App\Livewire\Admin\Search;

use App\Domain\Catalog\Models\Product;
use App\Domain\Ordering\Models\Order;
use App\Domain\Sellers\Models\Vendor;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Admin search')]
final class Index extends Component
{
    use AuthorizesAdmin;

    #[Url]
    public string $q = '';

    public function render(): View
    {
        $search = trim($this->q);
        $empty = collect();

        if (mb_strlen($search) < 2) {
            return view('livewire.admin.search.index', [
                'search' => $search,
                'users' => $empty,
                'vendors' => $empty,
                'products' => $empty,
                'orders' => $empty,
            ]);
        }

        $like = '%'.$search.'%';

        return view('livewire.admin.search.index', [
            'search' => $search,
            'users' => User::query()
                ->where(fn ($query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->latest()
                ->limit(10)
                ->get(),
            'vendors' => Vendor::query()
                ->where(fn ($query) => $query
                    ->where('name', 'like', $like)
                    ->orWhere('slug', 'like', $like)
                    ->orWhere('email', 'like', $like))
                ->withCount(['products', 'orders'])
                ->latest()
                ->limit(10)
                ->get(),
            'products' => Product::query()
                ->with('vendor')
                ->where(fn ($query) => $query
                    ->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('slug', 'like', $like))
                ->latest()
                ->limit(10)
                ->get(),
            'orders' => Order::query()
                ->with(['user', 'vendor'])
                ->where(fn ($query) => $query
                    ->where('public_id', 'like', $like)
                    ->orWhere('recipient_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->when(is_numeric($search), fn ($inner) => $inner->orWhere('id', (int) $search))
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)))
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }
}
