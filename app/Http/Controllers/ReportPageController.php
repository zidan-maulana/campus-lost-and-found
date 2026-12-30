<?php

namespace App\Http\Controllers;

use App\Models\ItemCategory;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman formulir laporan dan detail laporan (UI_UX 5.2 & 5.3).
 */
class ReportPageController extends Controller
{
    public function createLost(Request $request): View
    {
        return $this->form($request, 'lost');
    }

    public function createFound(Request $request): View
    {
        // "Saya Menemukan Barang Ini" pada laporan HILANG mengarah ke sini dengan
        // ?ref={id} → formulir temuan diisi otomatis dari laporan hilang tersebut,
        // dan pemilik laporan hilang dinotifikasi setelah laporan temuan dibuat.
        $reference = null;

        if (($ref = $request->query('ref')) && ctype_digit((string) $ref)) {
            $reference = Report::query()
                ->whereKey((int) $ref)
                ->where('type', \App\Enums\ReportType::Lost)
                ->where('status', \App\Enums\ReportStatus::Open)
                ->first();
        }

        return view('report-found', [
            'viewer' => $request->user(),
            'reportType' => 'found',
            'categories' => ItemCategory::cachedActive(),
            'referenceReport' => $reference,
        ]);
    }

    private function form(Request $request, string $type): View
    {
        return view($type === 'lost' ? 'report-lost' : 'report-found', [
            'viewer' => $request->user(),
            'reportType' => $type,
            'categories' => ItemCategory::cachedActive(),
        ]);
    }

    public function show(Request $request, Report $report): View
    {
        $viewer = $request->user();

        // Laporan tersembunyi/dibatalkan hanya boleh dilihat pemilik dan admin.
        if (! $report->status->isPubliclyVisible()) {
            $allowed = $viewer && ($report->isOwnedBy($viewer) || $viewer->isAdmin());

            abort_unless($allowed, 404);
        }

        $report->load(['user', 'category', 'claims.claimant', 'claims.confirmations']);

        $myClaim = $viewer
            ? $report->claims->firstWhere('claimant_id', $viewer->id)
            : null;
        $blockedByBr11 = $report->isClaimBlockedFor($viewer);

        $activeMyClaim = $myClaim && $myClaim->isActive() ? $myClaim : null;

        return view('report-detail', [
            'viewer' => $viewer,
            'id' => (string) $report->id,
            'reportData' => $report->toUiArray($viewer),
            'report' => $report,
            'categories' => ItemCategory::cachedActive(),
            'savedIds' => $viewer
                ? $viewer->savedReports()->listed()->pluck('reports.id')->map(fn ($id) => (string) $id)->all()
                : [],
            'isOwner' => $report->isOwnedBy($viewer),
            'canClaim' => $report->canBeClaimedBy($viewer),
            'canContactOwner' => $report->canContactOwner($viewer),
            'myClaim' => $activeMyClaim ?? ($blockedByBr11 ? $myClaim : null),
            'myClaimIsActive' => $activeMyClaim !== null,
            'myClaimBlocked' => $blockedByBr11 && $activeMyClaim === null,
        ]);
    }
}
