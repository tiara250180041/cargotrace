<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\NewsFeedService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Throwable;

/** Real, current news with publishers' photos: categories, free-text search, date range, country edition. */
class LiveNewsController extends Controller
{
    public function index(Request $request, NewsFeedService $feeds): View
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $cats = config('news.categories');
        $category = array_key_exists((string) $request->query('category'), $cats) ? (string) $request->query('category') : 'top';
        $region = array_key_exists((string) $request->query('region'), config('news.regions')) ? (string) $request->query('region') : 'id';
        $range = array_key_exists((string) $request->query('range'), config('news.ranges')) ? (string) $request->query('range') : 'any';
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));
        $fresh = $request->boolean('refresh');

        $found = $q !== ''
            ? $feeds->search($q, $region, $range, $fresh, $from, $to)
            : $feeds->headlines($category, $region, $fresh, $range);
        $failed = $feeds->failed;
        $items = $feeds->withPhotos($found);   // only articles with a real photo

        $per = (int) config('news.per_page');
        $page = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator($items->forPage($page, $per)->values(), $items->count(), $per, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return view('news.live', [
            'items' => $paginator, 'q' => $q, 'category' => $category, 'region' => $region, 'range' => $range,
            'from' => $from?->toDateString(), 'to' => $to?->toDateString(),
            'cats' => $cats, 'offline' => $items->isEmpty() && $failed > 0, 'total' => $items->count(), 'fetchedAt' => now(),
        ]);
    }

    private function date(mixed $v): ?Carbon
    {
        try {
            return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? Carbon::parse($v)->startOfDay() : null;
        } catch (Throwable) {
            return null;
        }
    }
}
