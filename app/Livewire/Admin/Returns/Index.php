<?php

namespace App\Livewire\Admin\Returns;

use App\Domain\Returns\Enums\ReturnStatus;
use App\Domain\Returns\Models\OrderReturn;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Admin returns')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $status = ReturnStatus::tryFrom($this->status);
        $search = trim($this->search);

        return view('livewire.admin.returns.index', [
            'returns' => OrderReturn::query()
                ->with(['order', 'user', 'vendor', 'items'])
                ->when($status !== null, fn ($query) => $query->where('status', $status->value))
                ->when($search !== '', fn ($query) => $query->where(function ($inner) use ($search): void {
                    $inner->whereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%'))
                        ->orWhereHas('vendor', fn ($vendorQuery) => $vendorQuery
                            ->where('name', 'like', '%'.$search.'%'))
                        ->orWhere('reason', 'like', '%'.$search.'%');
                }))
                ->latest()
                ->paginate(15),
            'statuses' => ReturnStatus::cases(),
            'counts' => OrderReturn::query()
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ]);
    }
}
