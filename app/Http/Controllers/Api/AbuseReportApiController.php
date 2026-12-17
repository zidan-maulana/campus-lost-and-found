<?php

namespace App\Http\Controllers\Api;

use App\Enums\AbuseReportStatus;
use App\Http\Controllers\Controller;
use App\Models\AbuseReport;
use App\Models\ChatMessage;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pelaporan penyalahgunaan oleh pengguna (PR-08, FR-11).
 */
class AbuseReportApiController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', Rule::in(config('findumb.abuse.target_types', ['report', 'chat_message']))],
            'target_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:150'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();

        if ($validated['target_type'] === 'report') {
            $exists = Report::whereKey($validated['target_id'])->exists();
            if (! $exists) {
                throw ValidationException::withMessages(['target_id' => 'Laporan yang dilaporkan tidak ditemukan.']);
            }
        } elseif ($validated['target_type'] === 'chat_message') {
            $msg = ChatMessage::with('claim.report')->find($validated['target_id']);
            if (! $msg || ! $msg->claim || ! $msg->claim->isParticipant($user)) {
                throw ValidationException::withMessages(['target_id' => 'Pesan chat tidak ditemukan atau Anda tidak terlibat dalam percakapan tersebut.']);
            }
            // DEC-019 / BR-09: tandai bukti agar tidak terhapus oleh pembersihan 30 hari.
            $msg->update(['is_retained' => true]);
        }

        $abuse = AbuseReport::create([
            'reporter_id' => $user->id,
            'target_type' => $validated['target_type'],
            'target_id' => $validated['target_id'],
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'status' => AbuseReportStatus::Pending,
        ]);

        return response()->json([
            'message' => 'Laporan penyalahgunaan terkirim. Tim moderasi akan meninjau.',
            'data' => ['id' => (string) $abuse->id],
        ], 201);
    }
}
