<?php

namespace App\Http\Controllers;

use App\Models\ItemCategory;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Beranda / katalog laporan (PR-03, UI_UX 5.1).
 * Dapat diakses pengunjung tanpa login (DEC-020).
 */
class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $viewer = $request->user();

        $recent = Report::query()
            ->listed()
            ->with(['user', 'category'])
            ->withCount('claims')
            ->latest()
            ->limit(10)
            ->get();

        // "Featured" adalah bagian dari "recent" (5 teratas). Sebelumnya ini
        // query terpisah yang mengulang 3 query eager-load yang sama.
        $featured = $recent->take(5);

        // Tiga hitungan digabung jadi satu query agregat (portabel Postgres & SQLite).
        $row = Report::query()
            ->selectRaw(
                "sum(case when type = 'lost' and status in ('open', 'in_handover') then 1 else 0 end) as total_lost,
                 sum(case when type = 'found' and status in ('open', 'in_handover') then 1 else 0 end) as total_found,
                 sum(case when status = 'resolved' then 1 else 0 end) as total_resolved"
            )
            ->first();

        $counts = [
            'lost' => (int) ($row->total_lost ?? 0),
            'found' => (int) ($row->total_found ?? 0),
        ];

        $resolved = (int) ($row->total_resolved ?? 0);

        return view('welcome', [
            'viewer' => $viewer,
            'recentReports' => $recent,
            'featuredReports' => $featured,
            'categories' => ItemCategory::cachedActive(),
            'savedIds' => $viewer
                ? $viewer->savedReports()->listed()->pluck('reports.id')->map(fn ($id) => (string) $id)->all()
                : [],
            'stats' => [
                'lost' => (int) ($counts['lost'] ?? 0),
                'found' => (int) ($counts['found'] ?? 0),
                'resolved' => $resolved,
            ],
        ]);
    }
}
