<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LogReader;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ApplicationLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('permission:logs.application')];
    }

    public function index(Request $request, LogReader $reader): View
    {
        $filters = $request->validate([
            'file' => ['nullable', 'string', 'max:120'],
            'level' => ['nullable', 'in:'.implode(',', LogReader::LEVELS)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $file = $reader->resolve($filters['file'] ?? null);
        $entries = collect();
        $truncated = false;

        if ($file) {
            ['entries' => $entries, 'truncated' => $truncated] = $reader->entries($file['name']);
        }

        $counts = $entries->countBy('level');

        $filtered = $entries
            ->when($filters['level'] ?? null, fn ($c, $level) => $c->where('level', $level))
            ->when($filters['q'] ?? null, fn ($c, $q) => $c->filter(fn ($e) => Str::contains($e['message'].' '.$e['details'], $q, ignoreCase: true)))
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 30;
        $paginator = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(), $filtered->count(), $perPage, $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('admin.logs.application', [
            'files' => $reader->files(),
            'file' => $file,
            'entries' => $paginator,
            'counts' => $counts,
            'total' => $entries->count(),
            'truncated' => $truncated,
            'filters' => $filters,
            'levels' => LogReader::LEVELS,
        ]);
    }
}
