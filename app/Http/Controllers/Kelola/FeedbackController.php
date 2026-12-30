<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Support\Panel;
use App\Support\Period;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function __invoke(Request $request, Panel $panel): View
    {
        $filters = $request->validate(['nilai' => ['nullable', 'integer', 'between:1,3'], 'tulisan' => ['nullable', 'boolean']]);
        $period = Period::fromRequest($request, 30);
        $scoped = fn () => Feedback::query()->when($panel->storeId(), fn ($q, $id) => $q->where('store_id', $id))
            ->whereBetween('created_at', [$period->from, $period->to->endOfDay()]);
        $rows = $scoped()->get(['score', 'tags']);

        return view('kelola.pendapat', [
            'feedback' => $scoped()->with('order.store')->when($filters['nilai'] ?? null, fn ($q, $score) => $q->where('score', $score))
                ->when($filters['tulisan'] ?? null, fn ($q) => $q->whereNotNull('message'))->latest()->latest('id')->paginate(30)->withQueryString(),
            'scores' => collect(Feedback::SCORES)->map(fn ($label, $score) => $rows->where('score', $score)->count())->reverse(),
            'tags' => collect(Feedback::TAGS)->map(fn ($label, $tag) => ['name' => $label, 'good' => $this->count($rows, $tag, 3), 'bad' => $this->count($rows, $tag, 1) + $this->count($rows, $tag, 2)])->filter(fn ($t) => $t['good'] + $t['bad'] > 0)->sortByDesc('bad'),
            'total' => $rows->count(), 'period' => $period, 'filters' => $filters,
        ]);
    }

    private function count($rows, string $tag, int $score): int
    {
        return $rows->where('score', $score)->filter(fn (Feedback $f) => in_array($tag, $f->tags ?? [], true))->count();
    }
}
