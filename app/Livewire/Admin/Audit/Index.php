<?php

namespace App\Livewire\Admin\Audit;

use App\Domain\Admin\Models\AdminAuditLog;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Admin audit log')]
final class Index extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Url]
    public string $action = '';

    #[Url]
    public string $actor = '';

    #[Url]
    public string $search = '';

    public function updatedAction(): void
    {
        $this->resetPage();
    }

    public function updatedActor(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $search = trim($this->search);

        return view('livewire.admin.audit.index', [
            'logs' => AdminAuditLog::query()
                ->with('actor')
                ->when($this->action !== '', fn ($query) => $query->where('action', $this->action))
                ->when($this->actor !== '', fn ($query) => $query
                    ->whereHas('actor', fn ($actorQuery) => $actorQuery
                        ->where('name', 'like', '%'.$this->actor.'%')
                        ->orWhere('email', 'like', '%'.$this->actor.'%')))
                ->when($search !== '', fn ($query) => $query->where(function ($inner) use ($search): void {
                    $inner->where('subject_label', 'like', '%'.$search.'%')
                        ->orWhere('action', 'like', '%'.$search.'%');
                }))
                ->latest()
                ->paginate(20),
            'actions' => AdminAuditLog::query()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action'),
        ]);
    }
}
