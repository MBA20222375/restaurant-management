<?php

namespace App\Http\Controllers\Api;

use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends ApiController
{
    public function __construct(private readonly ReportService $reports) {}

    public function daily(Request $request): JsonResponse
    {
        $this->validatedFilters($request);

        $date = $request->filled('date') ? Carbon::parse($request->date('date')) : now();
        $from = $date->copy()->startOfDay();
        $to = $date->copy()->endOfDay();

        return $this->ok([
            'date' => $date->toDateString(),
            'summary' => $this->reports->summary($from, $to),
            'payments' => $this->reports->paymentBreakdown($from, $to),
            'hourly' => $this->reports->hourlySales($from, $to),
            'top_items' => $this->reports->topItems($from, $to, 5),
            'top_waiters' => $this->reports->topWaiters($from, $to, 3),
        ]);
    }

    public function monthly(Request $request): JsonResponse
    {
        $this->validatedFilters($request);

        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);
        $from = Carbon::create($year, $month, 1)->startOfMonth();
        $to = $from->copy()->endOfMonth();

        $previousFrom = $from->copy()->subMonthNoOverflow()->startOfMonth();
        $previousTo = $previousFrom->copy()->endOfMonth();

        $summary = $this->reports->summary($from, $to);
        $previous = $this->reports->summary($previousFrom, $previousTo);

        return $this->ok([
            'month' => $month,
            'year' => $year,
            'summary' => $summary,
            'previous_month' => $previous,
            'change_percent' => $previous['revenue'] > 0
                ? round(($summary['revenue'] - $previous['revenue']) / $previous['revenue'] * 100, 1)
                : null,
            'daily_trend' => $this->reports->dailyTrend($from, $to),
            'category_sales' => $this->reports->categorySales($from, $to),
            'top_items' => $this->reports->topItems($from, $to, 10),
        ]);
    }

    public function custom(Request $request): JsonResponse
    {
        $this->validatedFilters($request);

        $from = $request->filled('start') ? Carbon::parse($request->date('start')) : now()->subDays(6);
        $to = $request->filled('end') ? Carbon::parse($request->date('end')) : now();

        return $this->ok([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'summary' => $this->reports->summary($from, $to),
            'payments' => $this->reports->paymentBreakdown($from, $to),
            'daily_trend' => $this->reports->dailyTrend($from, $to),
            'top_items' => $this->reports->topItems($from, $to, 10),
        ]);
    }

    public function popularItems(Request $request): JsonResponse
    {
        $this->validatedFilters($request);

        $from = $request->filled('start') ? Carbon::parse($request->date('start')) : now()->subDays(29);
        $to = $request->filled('end') ? Carbon::parse($request->date('end')) : now();

        $rows = $this->reports->popularItems(
            $from,
            $to,
            $request->filled('section_id') ? $request->integer('section_id') : null,
            $request->filled('category_id') ? $request->integer('category_id') : null,
            $request->filled('subcategory_id') ? $request->integer('subcategory_id') : null,
        );

        return $this->ok($rows->map(fn ($row) => [
            'item_id' => $row->item->id,
            'name' => $row->item->name,
            'category' => $row->item->subcategory?->category?->name,
            'orders' => $row->orders,
            'quantity' => $row->quantity,
            'revenue' => $row->revenue,
            'share_percent' => $row->share,
        ]));
    }

    public function offersPerformance(Request $request): JsonResponse
    {
        $this->validatedFilters($request);

        $from = $request->filled('start') ? Carbon::parse($request->date('start')) : now()->subDays(29);
        $to = $request->filled('end') ? Carbon::parse($request->date('end')) : now();

        return $this->ok($this->reports->offerPerformance($from, $to)->map(fn ($row) => [
            'offer_id' => $row->offer->id,
            'name' => $row->offer->name,
            'status' => $row->offer->statusKey(),
            'items_count' => $row->items_count,
            'times_used' => $row->uses,
            'discount_given' => $row->discount,
            'revenue' => $row->revenue,
        ]));
    }

    public function tableUtilization(Request $request): JsonResponse
    {
        $this->validatedFilters($request);

        $from = $request->filled('start') ? Carbon::parse($request->date('start')) : now()->subDays(29);
        $to = $request->filled('end') ? Carbon::parse($request->date('end')) : now();

        return $this->ok($this->reports->tableUtilization($from, $to)->map(fn ($row) => [
            'table_id' => $row->table->id,
            'table_number' => $row->table->table_number,
            'type' => $row->table->type,
            'sessions' => $row->sessions,
            'hours_occupied' => $row->hours,
            'average_minutes' => $row->average_minutes,
            'revenue' => $row->revenue,
            'utilization_percent' => $row->utilization,
        ]));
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

    public function export(Request $request): Response
    {
        $this->validatedFilters($request);

        // The type and the format pick the data set and end up in the download
        // filename, so they are matched against a list rather than trusted.
        $choice = $request->validate([
            'type' => ['nullable', 'string', Rule::in(['daily'])],
            'format' => ['nullable', 'string', Rule::in(['csv', 'json'])],
        ]);

        $type = $choice['type'] ?? 'daily';
        $format = $choice['format'] ?? 'csv';

        $from = $request->filled('start') ? Carbon::parse($request->date('start')) : now()->subDays(29);
        $to = $request->filled('end') ? Carbon::parse($request->date('end')) : now();

        $rows = $this->reports->dailyRows($from, $to)->map(fn (array $row) => [
            $row['date'], $row['revenue'], $row['orders'], $row['items'], $row['average'],
        ])->all();

        if ($format === 'json') {
            return response()->json(['success' => true, 'data' => $rows, 'message' => __('app.reports.exported')]);
        }

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['date', 'revenue', 'orders', 'items_sold', 'average_order']);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 'report-'.$type.'.csv', ['Content-Type' => 'text/csv']);
    }
}
