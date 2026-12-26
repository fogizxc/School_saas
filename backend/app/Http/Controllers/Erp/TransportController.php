<?php

namespace App\Http\Controllers\Erp;

use App\Helpers\Qs;
use App\Models\StudentRecord;
use App\Models\TransportAllocation;
use App\Models\TransportRoute;
use App\Services\Fees\AncillaryFeeSyncService;
use Illuminate\Http\Request;

class TransportController extends BaseErpController
{
    protected function canManageTransport(): bool
    {
        return Qs::userIsSchoolOwner() || Qs::userIsPrincipal() || Qs::userIsAccountManager() || Qs::userIsAccountant();
    }

    public function index()
    {
        $this->authorizeErp($this->canManageTransport());
        $schoolId = $this->schoolId();

        $routes = TransportRoute::where('school_id', $schoolId)
            ->withCount('activeAllocations')
            ->orderBy('route_name')
            ->get();

        $allocations = TransportAllocation::where('school_id', $schoolId)
            ->where('status', 'active')
            ->with(['route', 'studentRecord.user', 'studentRecord.my_class', 'studentRecord.section'])
            ->latest()
            ->get();

        $students = StudentRecord::where('school_id', $schoolId)
            ->whereNotIn('student_status', ['transferred', 'withdrawn'])
            ->with(['user', 'my_class', 'section', 'transportAllocation'])
            ->orderBy('id', 'desc')
            ->get();

        $totalRoutes = $routes->count();
        $totalSeats = (int) $routes->sum('capacity');
        $assignedCount = $allocations->count();

        return view('pages.erp.transport.index', compact(
            'routes',
            'allocations',
            'students',
            'totalRoutes',
            'totalSeats',
            'assignedCount'
        ));
    }

    protected function findOwnedRoute(int $schoolId, int $routeId): TransportRoute
    {
        $route = TransportRoute::where('school_id', $schoolId)->find($routeId);
        $this->assertTenant($route, $schoolId);

        return $route;
    }

    protected function validateRoute(Request $request, bool $includeActive = false): array
    {
        $rules = [
            'route_name'   => 'required|string|max:120',
            'vehicle_no'   => 'required|string|max:50',
            'driver_name'  => 'required|string|max:120',
            'driver_phone' => 'required|string|max:40',
            'helper_name'  => 'nullable|string|max:120',
            'stops'        => 'nullable|string|max:1000',
            'monthly_fee'  => 'nullable|numeric|min:0|max:999999',
            'capacity'     => 'nullable|integer|min:1|max:200',
        ];

        if ($includeActive) {
            $rules['is_active'] = 'nullable|boolean';
        }

        return $request->validate($rules);
    }

    public function storeRoute(Request $request)
    {
        $this->authorizeErp($this->canManageTransport());
        $schoolId = $this->schoolId();
        $validated = $this->validateRoute($request);

        TransportRoute::create([
            'school_id'    => $schoolId,
            'route_name'   => $validated['route_name'],
            'vehicle_no'   => strtoupper($validated['vehicle_no']),
            'driver_name'  => $validated['driver_name'],
            'driver_phone' => $validated['driver_phone'],
            'helper_name'  => $validated['helper_name'] ?? null,
            'stops'        => $validated['stops'] ?? null,
            'monthly_fee'  => (float) ($validated['monthly_fee'] ?? 0),
            'capacity'     => (int) ($validated['capacity'] ?? 40),
            'is_active'    => true,
        ]);

        return redirect()->route('erp.transport.index')
            ->with('flash_success', "Transport route {$validated['route_name']} added.");
    }

    public function updateRoute(Request $request, int $id)
    {
        $this->authorizeErp($this->canManageTransport());
        $schoolId = $this->schoolId();

        $route = $this->findOwnedRoute($schoolId, $id);
        $validated = $this->validateRoute($request, true);

        $route->update([
            'route_name'   => $validated['route_name'],
            'vehicle_no'   => strtoupper($validated['vehicle_no']),
            'driver_name'  => $validated['driver_name'],
            'driver_phone' => $validated['driver_phone'],
            'helper_name'  => $validated['helper_name'] ?? null,
            'stops'        => $validated['stops'] ?? null,
            'monthly_fee'  => (float) ($validated['monthly_fee'] ?? $route->monthly_fee),
            'capacity'     => (int) ($validated['capacity'] ?? $route->capacity),
            'is_active'    => $request->has('is_active') ? (bool) $request->boolean('is_active') : $route->is_active,
        ]);

        if ((float) $route->monthly_fee > 0) {
            AncillaryFeeSyncService::syncMasterFeeAmount(
                $schoolId,
                AncillaryFeeSyncService::SOURCE_TRANSPORT,
                (int) $route->id,
                "Transport Fee ({$route->route_name})",
                (float) $route->monthly_fee
            );
        }

        return redirect()->route('erp.transport.index')
            ->with('flash_success', "Route {$route->route_name} updated.");
    }

    public function destroyRoute(int $id)
    {
        $this->authorizeErp($this->canManageTransport());
        $schoolId = $this->schoolId();

        $route = $this->findOwnedRoute($schoolId, $id);

        if ($route->activeAllocations()->exists()) {
            return redirect()->route('erp.transport.index')
                ->with('flash_danger', 'Cannot delete route while students are still allocated to it. Unassign students first.');
        }

        $route->delete();

        return redirect()->route('erp.transport.index')
            ->with('flash_success', 'Transport route deleted.');
    }

    public function assignStudent(Request $request)
    {
        $this->authorizeErp($this->canManageTransport());
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'student_record_id'  => 'required|integer',
            'transport_route_id' => 'required|integer',
            'pickup_stop'        => 'nullable|string|max:150',
        ]);

        $student = StudentRecord::where('school_id', $schoolId)->find($validated['student_record_id']);
        $this->assertTenant($student, $schoolId);

        $route = $this->findOwnedRoute($schoolId, (int) $validated['transport_route_id']);

        $existing = TransportAllocation::where('school_id', $schoolId)
            ->where('student_record_id', $student->id)
            ->first();

        $isNewSeatOnRoute = !$existing || (int) $existing->transport_route_id !== (int) $route->id || $existing->status !== 'active';
        if ($isNewSeatOnRoute && $route->activeAllocations()->count() >= (int) $route->capacity) {
            return redirect()->route('erp.transport.index')
                ->with('flash_danger', "Route {$route->route_name} has reached its capacity of {$route->capacity} seats.");
        }

        TransportAllocation::updateOrCreate(
            ['school_id' => $schoolId, 'student_record_id' => $student->id],
            [
                'transport_route_id' => $route->id,
                'pickup_stop'        => $validated['pickup_stop'] ?? null,
                'status'             => 'active',
            ]
        );

        $student->update([
            'transport_required' => true,
            'transport_route'    => $route->route_name . ($validated['pickup_stop'] ? " ({$validated['pickup_stop']})" : ''),
        ]);

        AncillaryFeeSyncService::syncStudentTransportFee($student, $route);

        $feeMsg = ((float) $route->monthly_fee > 0)
            ? ' Transport fee (₹' . number_format((float) $route->monthly_fee, 2) . ') synced to student ledger.'
            : '';

        return redirect()->route('erp.transport.index')
            ->with('flash_success', "Student assigned to {$route->route_name} ({$route->vehicle_no}).{$feeMsg}");
    }

    public function unassignStudent(int $allocationId)
    {
        $this->authorizeErp($this->canManageTransport());
        $schoolId = $this->schoolId();

        $allocation = TransportAllocation::where('school_id', $schoolId)->find($allocationId);
        $this->assertTenant($allocation, $schoolId);

        $student = StudentRecord::where('school_id', $schoolId)->find($allocation->student_record_id);
        $allocation->delete();

        if ($student) {
            $student->update([
                'transport_required' => false,
                'transport_route'    => null,
            ]);
            AncillaryFeeSyncService::syncStudentTransportFee($student, null);
        }

        return redirect()->route('erp.transport.index')
            ->with('flash_success', 'Student removed from transport allocation and unpaid transport fee cleared.');
    }
}
