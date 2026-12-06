<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Section;
use App\Models\Subcategory;
use App\Services\ReportService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.livewire')]
#[Title('Reports')]
class Reports extends Component
{
    public string $tab = 'daily';

    public string $date = '';

    public string $month = '';

    public string $from = '';

    public string $to = '';

    public string $sectionFilter = '';

    public string $categoryFilter = '';

    public string $subcategoryFilter = '';

    public function mount(): void
    {
        $this->date = now()->toDateString();
        $this->month = now()->format('Y-m');
        $this->from = now()->subDays(29)->toDateString();
        $this->to = now()->toDateString();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['daily', 'monthly', 'popular', 'tables', 'offers'], true)) {
            $this->tab = $tab;
        }
    }

    public function updatedSectionFilter(): void
    {
        $this->categoryFilter = '';
        $this->subcategoryFilter = '';
    }

    public function updatedCategoryFilter(): void
    {
        $this->subcategoryFilter = '';
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(): array
    {
        $from = $this->from !== '' ? Carbon::parse($this->from) : now()->subDays(29);
        $to = $this->to !== '' ? Carbon::parse($this->to) : now();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
    }

    public function render(ReportService $reports)
    {
        $data = ['tab' => $this->tab, 'exportFrom' => $this->from ?: now()->subDays(29)->toDateString(), 'exportTo' => $this->to ?: now()->toDateString()];

        if ($this->tab === 'daily') {
            $day = $this->date !== '' ? Carbon::parse($this->date) : now();
            $from = $day->copy()->startOfDay();
            $to = $day->copy()->endOfDay();

            $data['exportFrom'] = $from->toDateString();
            $data['exportTo'] = $to->toDateString();

            $data += [
                'summary' => $reports->summary($from, $to),
                'payments' => $reports->paymentBreakdown($from, $to),
                'hourly' => $reports->hourlySales($from, $to),
                'topItems' => $reports->topItems($from, $to, 5),
                'topWaiters' => $reports->topWaiters($from, $to, 3),
            ];
        }

        if ($this->tab === 'monthly') {
            $month = $this->month !== '' ? Carbon::parse($this->month.'-01') : now();
            $from = $month->copy()->startOfMonth();
            $to = $month->copy()->endOfMonth();
            $previousFrom = $from->copy()->subMonthNoOverflow()->startOfMonth();
            $previousTo = $previousFrom->copy()->endOfMonth();

            $data['exportFrom'] = $from->toDateString();
            $data['exportTo'] = $to->toDateString();

            $current = $reports->summary($from, $to);
            $previous = $reports->summary($previousFrom, $previousTo);

            $data += [
                'summary' => $current,
                'previous' => $previous,
                'change' => $previous['revenue'] > 0
                    ? round(($current['revenue'] - $previous['revenue']) / $previous['revenue'] * 100, 1)
                    : null,
                'trend' => $reports->dailyTrend($from, $to),
                'categories' => $reports->categorySales($from, $to),
                'topItems' => $reports->topItems($from, $to, 10),
            ];
        }

        if ($this->tab === 'popular') {
            [$from, $to] = $this->range();

            $data += [
                'from' => $from,
                'to' => $to,
                'rows' => $reports->popularItems(
                    $from,
                    $to,
                    $this->sectionFilter !== '' ? (int) $this->sectionFilter : null,
                    $this->categoryFilter !== '' ? (int) $this->categoryFilter : null,
                    $this->subcategoryFilter !== '' ? (int) $this->subcategoryFilter : null,
                ),
                'sections' => Section::orderBy('display_order')->get(),
                'categories' => Category::query()
                    ->when($this->sectionFilter !== '', fn ($q) => $q->where('section_id', (int) $this->sectionFilter))
                    ->orderBy('display_order')->get(),
                'subcategories' => Subcategory::query()
                    ->when($this->categoryFilter !== '', fn ($q) => $q->where('category_id', (int) $this->categoryFilter))
                    ->orderBy('display_order')->get(),
            ];
        }

        if ($this->tab === 'tables') {
            [$from, $to] = $this->range();
            $data += ['from' => $from, 'to' => $to, 'rows' => $reports->tableUtilization($from, $to)];
        }

        if ($this->tab === 'offers') {
            [$from, $to] = $this->range();
            $data += ['from' => $from, 'to' => $to, 'rows' => $reports->offerPerformance($from, $to)];
        }

        return view('livewire.admin.reports', $data);
    }
}
