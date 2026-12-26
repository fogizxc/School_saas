<?php

namespace App\Http\Controllers\Erp;

use App\Helpers\Qs;
use App\Models\StudentRecord;
use App\Models\VisitorLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class VisitorController extends BaseErpController
{
    protected function canAccessGate(): bool
    {
        return Qs::userIsSchoolOwner() || Qs::userIsPrincipal() || Qs::userIsAccountManager();
    }

    public function index(Request $request)
    {
        $this->authorizeErp($this->canAccessGate());
        $schoolId = $this->schoolId();

        $status = $request->input('status', 'all');
        $search = trim((string) $request->input('search', ''));
        $verifyToken = trim((string) $request->input('verify_token', ''));

        $query = VisitorLog::where('school_id', $schoolId)
            ->orderByRaw('checked_out_at IS NULL DESC')
            ->latest('checked_in_at');

        if ($status === 'active') {
            $query->whereNull('checked_out_at');
        } elseif ($status === 'checked_out') {
            $query->whereNotNull('checked_out_at');
        }

        if ($search !== '') {
            $like = Qs::likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('visitor_name', $like, "%{$search}%")
                  ->orWhere('phone', $like, "%{$search}%")
                  ->orWhere('pass_code', $like, "%{$search}%")
                  ->orWhere('visiting_person', $like, "%{$search}%");
            });
        }

        $visitors = $query->limit(150)->get();

        $counts = VisitorLog::where('school_id', $schoolId)
            ->selectRaw(
                'COUNT(*) as total_count, '
                . 'SUM(CASE WHEN checked_out_at IS NULL THEN 1 ELSE 0 END) as active_count, '
                . 'SUM(CASE WHEN checked_in_at >= ? AND checked_in_at <= ? THEN 1 ELSE 0 END) as today_count',
                [now()->startOfDay()->toDateTimeString(), now()->endOfDay()->toDateTimeString()]
            )
            ->toBase()
            ->first();
        $activeCount = (int) ($counts->active_count ?? 0);
        $todayCount = (int) ($counts->today_count ?? 0);
        $totalCount = (int) ($counts->total_count ?? 0);

        $verification = $verifyToken !== '' ? $this->resolveGateScan($schoolId, $verifyToken) : null;

        return view('pages.erp.visitors.index', compact(
            'visitors',
            'activeCount',
            'todayCount',
            'totalCount',
            'status',
            'search',
            'verifyToken',
            'verification'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeErp($this->canAccessGate());
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'visitor_name'    => 'required|string|max:150',
            'phone'           => 'required|string|max:40',
            'purpose'         => 'required|string|max:190',
            'visiting_person' => 'nullable|string|max:150',
            'id_proof'        => 'nullable|string|max:80',
        ]);

        $passCode = 'VIS-' . date('Ymd') . '-' . strtoupper(Str::random(5));

        VisitorLog::create([
            'school_id'       => $schoolId,
            'visitor_name'    => $validated['visitor_name'],
            'phone'           => $validated['phone'],
            'purpose'         => $validated['purpose'],
            'visiting_person' => $validated['visiting_person'] ?? null,
            'id_proof'        => $validated['id_proof'] ?? null,
            'pass_code'       => $passCode,
            'checked_in_at'   => now(),
            'logged_by'       => Auth::id(),
        ]);

        return redirect()->route('erp.visitors.index')
            ->with('flash_success', "Visitor checked in with gate pass {$passCode}.");
    }

    protected function findOwnedVisitor(int $schoolId, int $id): VisitorLog
    {
        $visitor = VisitorLog::where('school_id', $schoolId)->find($id);
        $this->assertTenant($visitor, $schoolId);

        return $visitor;
    }

    public function checkout(int $id)
    {
        $this->authorizeErp($this->canAccessGate());
        $visitor = $this->findOwnedVisitor($this->schoolId(), $id);

        if (!$visitor->checked_out_at) {
            $visitor->update(['checked_out_at' => now()]);
        }

        return redirect()->route('erp.visitors.index')
            ->with('flash_success', "{$visitor->visitor_name} marked checked out.");
    }

    public function pass(int $id)
    {
        $this->authorizeErp($this->canAccessGate());
        $visitor = $this->findOwnedVisitor($this->schoolId(), $id);

        return view('pages.erp.visitors.pass', compact('visitor'));
    }

    protected function resolveGateScan(int $schoolId, string $token): array
    {
        $normalized = strtoupper(trim($token));

        if (str_starts_with($normalized, 'VIS-')) {
            $visitor = VisitorLog::where('school_id', $schoolId)
                ->where('pass_code', $normalized)
                ->first();

            if ($visitor) {
                return [
                    'valid'   => true,
                    'type'    => 'Visitor Pass',
                    'title'   => $visitor->visitor_name,
                    'details' => trim("Purpose: {$visitor->purpose} | Phone: {$visitor->phone} | " . ($visitor->checked_out_at ? 'Checked Out' : 'Currently Inside')),
                ];
            }

            return [
                'valid'   => false,
                'type'    => 'Visitor Pass',
                'title'   => 'Unknown Visitor Code',
                'details' => "No visitor gate pass found matching {$normalized} in this school.",
            ];
        }

        if (str_starts_with($normalized, 'LUM-PASS-')) {
            $today = date('Ymd');
            $students = StudentRecord::where('school_id', $schoolId)
                ->whereNotNull('my_parent_id')
                ->get(['id', 'my_parent_id', 'user_id', 'my_class_id', 'section_id']);

            foreach ($students as $st) {
                $expected = Qs::generateDailyPickupToken((int) $st->id, (int) $st->my_parent_id, $today);
                if (hash_equals($expected, $normalized)) {
                    $st->load(['user', 'my_parent', 'my_class', 'section']);
                    return [
                        'valid'   => true,
                        'type'    => 'Student Pickup Pass',
                        'title'   => $st->user?->name ?? 'Student',
                        'details' => 'Class: ' . ($st->my_class?->name ?? '-') . ' ' . ($st->section?->name ?? '') . ' | Guardian: ' . ($st->my_parent?->name ?? 'Verified Parent') . ' (' . ($st->my_parent?->phone ?: 'No phone') . ')',
                    ];
                }
            }

            return [
                'valid'   => false,
                'type'    => 'Student Pickup Pass',
                'title'   => 'Invalid or Expired Pickup Pass',
                'details' => "Token {$normalized} does not match any active student pickup pass for today (" . date('d M Y') . ').',
            ];
        }

        $student = StudentRecord::where('school_id', $schoolId)
            ->where('adm_no', $token)
            ->with(['user', 'my_class', 'section'])
            ->first();

        if ($student) {
            return [
                'valid'   => true,
                'type'    => 'Student ID Card',
                'title'   => $student->user?->name ?? 'Student',
                'details' => 'Adm No: ' . $student->adm_no . ' | Class: ' . ($student->my_class?->name ?? '-') . ' ' . ($student->section?->name ?? ''),
            ];
        }

        return [
            'valid'   => false,
            'type'    => 'Gate Scan',
            'title'   => 'No Match Found',
            'details' => "No active pickup token, visitor pass, or student ID matched \"{$token}\".",
        ];
    }
}
