<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookmarkApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $reports = Report::query()
            ->listed()
            ->whereHas('savedBy', fn ($q) => $q->where('users.id', $user->id))
            ->with(['user', 'category'])
            ->latest()
            ->get();

        return response()->json([
            'data' => $reports->map(fn (Report $r) => $r->toUiArray($user)),
        ]);
    }

    public function toggle(Request $request, Report $report): JsonResponse
    {
        $user = $request->user();

        $deleted = DB::table('saved_reports')
            ->where('user_id', $user->id)
            ->where('report_id', $report->id)
            ->delete();

        if ($deleted > 0) {
            return response()->json([
                'message' => 'Laporan dihapus dari daftar tersimpan.',
                'saved' => false,
            ]);
        }

        if (! in_array($report->status, [ReportStatus::Open, ReportStatus::InHandover], true)) {
            abort(404);
        }

        try {
            DB::table('saved_reports')->insert([
                'user_id' => $user->id,
                'report_id' => $report->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Race condition: sudah disimpan oleh request paralel.
        }

        return response()->json([
            'message' => 'Laporan disimpan.',
            'saved' => true,
        ], 201);
    }
}
