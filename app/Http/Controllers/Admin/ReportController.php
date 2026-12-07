<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Section;
use App\Models\Subcategory;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(): View
    {
        return view('admin.reports.index');
    }

    public function daily(Request $request): View
    {
        $this->validatedFilters($request);

        $date = $request->filled('date') ? Carbon::parse($request->date('date')) : now();
        $from = $date->copy()->startOfDay();
        $to = $date->copy()->endOfDay();

        return view('admin.reports.daily', [
            'date' => $date,
            'summary' => $this->reports->summary($from, $to),
            'payments' => $this->reports->paymentBreakdown($from, $to),
            'hourly' => $this->reports->hourlySales($from, $to),
            'topItems' => $this->reports->topItems($from, $to, 5),
            'topWaiters' => $this->reports->topWaiters($from, $to, 3),
        ]);
    }

    public function monthly(Request $request): View
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $from = Carbon::create($year, $month, 1)->startOfMonth();
        $to = $from->copy()->endOfMonth();

        $previousFrom = $from->copy()->subMonthNoOverflow()->startOfMonth();
        $previousTo = $previousFrom->copy()->endOfMonth();

        $current = $this->reports->summary($from, $to);
        $previous = $this->reports->summary($previousFrom, $previousTo);

        return view('admin.reports.monthly', [
            'month' => $month,
            'year' => $year,
            'from' => $from,
            'to' => $to,
            'summary' => $current,
            'previous' => $previous,
            'change' => $previous['revenue'] > 0
                ? round(($current['revenue'] - $previous['revenue']) / $previous['revenue'] * 100, 1)
                : null,
            'trend' => $this->reports->dailyTrend($from, $to),
            'categories' => $this->reports->categorySales($from, $to),
            'topItems' => $this->reports->topItems($from, $to, 10),
        ]);
    }

    public function custom(Request $request): View
    {
        $this->validatedFilters($request);

        $from = $request->filled('from') ? Carbon::parse($request->date('from')) : now()->subDays(6);
        $to = $request->filled('to') ? Carbon::parse($request->date('to')) : now();

        $compare = null;

        if ($request->filled('compare_from') && $request->filled('compare_to')) {
            $compareFrom = Carbon::parse($request->date('compare_from'));
            $compareTo = Carbon::parse($request->date('compare_to'));

            $compare = [
                'from' => $compareFrom,
                'to' => $compareTo,
                'summary' => $this->reports->summary($compareFrom, $compareTo),
            ];
        }

        return view('admin.reports.custom', [
            'from' => $from,
            'to' => $to,
            'summary' => $this->reports->summary($from, $to),
            'payments' => $this->reports->paymentBreakdown($from, $to),
            'topItems' => $this->reports->topItems($from, $to, 10),
            'trend' => $this->reports->dailyTrend($from, $to),
            'compare' => $compare,
        ]);
    }

    public function popularItems(Request $request): View
    {
        $this->validatedFilters($request);

        $from = $request->filled('from') ? Carbon::parse($request->date('from')) : now()->subDays(29);
        $to = $request->filled('to') ? Carbon::parse($request->date('to')) : now();

        $rows = $this->reports->popularItems(
            $from,
            $to,
            $request->filled('section') ? $request->integer('section') : null,
            $request->filled('category') ? $request->integer('category') : null,
            $request->filled('subcategory') ? $request->integer('subcategory') : null,
        );

        $sort = $request->string('sort', 'revenue')->toString();

        $rows = match ($sort) {
            'orders' => $rows->sortByDesc('orders')->values(),
            'quantity' => $rows->sortByDesc('quantity')->values(),
            default => $rows->sortByDesc('revenue')->values(),
        };

        return view('admin.reports.popular', [
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'sort' => $sort,
            'sections' => Section::orderBy('display_order')->get(),
            'categories' => Category::orderBy('name')->get(),
            'subcategories' => Subcategory::orderBy('name')->get(),
            'bestSellers' => $rows->take(10),
            'slowMovers' => $rows->where('quantity', '>', 0)->sortBy('quantity')->take(10)->values(),
            'neverOrdered' => $rows->where('quantity', 0)->values(),
        ]);
    }

    public function offersPerformance(Request $request): View
    {
        $this->validatedFilters($request);

        $from = $request->filled('from') ? Carbon::parse($request->date('from')) : now()->subDays(29);
        $to = $request->filled('to') ? Carbon::parse($request->date('to')) : now();

        return view('admin.reports.offers', [
            'from' => $from,
            'to' => $to,
            'rows' => $this->reports->offerPerformance($from, $to),
        ]);
    }

    public function tableUtilization(Request $request): View
    {
        $this->validatedFilters($request);

        $from = $request->filled('from') ? Carbon::parse($request->date('from')) : now()->subDays(29);
        $to = $request->filled('to') ? Carbon::parse($request->date('to')) : now();

        $rows = $this->reports->tableUtilization($from, $to, $request->filled('type') ? $request->string('type')->toString() : null);

        return view('admin.reports.tables', [
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'type' => $request->string('type')->toString(),
        ]);
    }

    /**
     * CSV or PDF export of any report.
     */
    public function export(Request $request): Response
    {
        $this->validatedFilters($request);

        // The type and the format end up in the download filename and pick the
        // data set, so they are matched against a list rather than trusted.
        $choice = $request->validate([
            'type' => ['nullable', 'string', Rule::in(['daily', 'popular', 'offers', 'tables'])],
            'format' => ['nullable', 'string', Rule::in(['csv', 'pdf'])],
        ]);

        $type = $choice['type'] ?? 'daily';
        $format = $choice['format'] ?? 'csv';

        $from = $request->filled('from') ? Carbon::parse($request->date('from')) : now()->subDays(29);
        $to = $request->filled('to') ? Carbon::parse($request->date('to')) : now();

        [$title, $columns, $rows] = $this->exportData($type, $from, $to, $request);

        $filename = 'report-'.$type.'-'.$from->format('Ymd').'-'.$to->format('Ymd');

        if ($format === 'pdf') {
            return Pdf::loadView('admin.reports.pdf', [
                'title' => $title,
                'columns' => $columns,
                'rows' => $rows,
                'from' => $from,
                'to' => $to,
            ])->download($filename.'.pdf');
        }

        return response()->streamDownload(function () use ($columns, $rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $columns);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename.'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Reject a malformed date before Carbon is handed a string it cannot
     * parse, so a bad query string is a 422 instead of a server error.
     *
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'date' => ['nullable', 'date'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
            'compare_from' => ['nullable', 'date'],
            'compare_to' => ['nullable', 'date'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
    }

    /**
     * @return array{0: string, 1: array<int, string>, 2: array<int, array<int, mixed>>}
     */
    private function exportData(string $type, Carbon $from, Carbon $to, Request $request): array
    {
        return match ($type) {
            'popular' => [
                __('app.reports.popular'),
                [__('app.reports.item'), __('app.reports.category'), __('app.reports.times_ordered'), __('app.reports.quantity_sold'), __('app.reports.chart_revenue'), __('app.reports.share')],
                $this->reports->popularItems($from, $to)
                    ->map(fn ($row) => [
                        $row->item->name,
                        $row->item->subcategory?->category?->name,
                        $row->orders,
                        $row->quantity,
                        number_format($row->revenue, 2, '.', ''),
                        $row->share.'%',
                    ])->all(),
            ],
            'offers' => [
                __('app.reports.offers'),
                [__('app.reports.offer'), __('app.reports.times_used'), __('app.reports.discount_given'), __('app.reports.revenue_from_offer')],
                $this->reports->offerPerformance($from, $to)
                    ->map(fn ($row) => [$row->offer->name, $row->uses, number_format($row->discount, 2, '.', ''), number_format($row->revenue, 2, '.', '')])
                    ->all(),
            ],
            'tables' => [
                __('app.reports.tables'),
                [__('app.fields.table'), __('app.reports.sessions'), __('app.reports.hours_occupied'), __('app.reports.average_duration'), __('app.reports.chart_revenue'), __('app.reports.utilization')],
                $this->reports->tableUtilization($from, $to)
                    ->map(fn ($row) => [$row->table->table_number, $row->sessions, $row->hours, $row->average_minutes, number_format($row->revenue, 2, '.', ''), $row->utilization.'%'])
                    ->all(),
            ],
            default => [
                __('app.reports.daily'),
                [__('app.fields.date'), __('app.reports.chart_revenue'), __('app.reports.total_orders'), __('app.reports.items_sold'), __('app.reports.average_order')],
                $this->reports->dailyRows($from, $to)
                    ->map(fn (array $row) => [
                        $row['date'],
                        number_format($row['revenue'], 2, '.', ''),
                        $row['orders'],
                        $row['items'],
                        number_format($row['average'], 2, '.', ''),
                    ])
                    ->all(),
            ],
        };
    }
}
