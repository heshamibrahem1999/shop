<?php

namespace App\Livewire\Vendor\Reports;

use App\Application\Reports\SalesReportService;
use App\Domain\Sellers\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Sales reports')]
final class Index extends Component
{
    public Vendor $vendor;

    #[Url]
    public string $period = 'day';

    public function mount(Vendor $vendor): void
    {
        Gate::authorize('manageOrders', $vendor);

        $this->vendor = $vendor;
    }

    public function render(): View
    {
        Gate::authorize('manageOrders', $this->vendor);

        $report = app(SalesReportService::class)->report($this->vendor, $this->period);
        $maxRevenue = max(1, (int) collect($report['buckets'])->max('revenue_minor'));

        return view('livewire.vendor.reports.index', [
            'vendor' => $this->vendor,
            'report' => $report,
            'maxRevenue' => $maxRevenue,
        ]);
    }
}
