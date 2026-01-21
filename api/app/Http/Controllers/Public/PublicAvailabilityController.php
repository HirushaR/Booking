<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Staff;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicAvailabilityController extends Controller
{
    /**
     * Get available time slots for a service on a specific date.
     */
    public function index(Request $request): JsonResponse
    {
        $tenant = TenantContext::get();
        $serviceId = $request->query('service_id');
        $dateString = $request->query('date');

        // Validate inputs
        if (!$serviceId || !$dateString) {
            return response()->json([
                'error' => 'service_id and date are required',
            ], 400);
        }

        // Validate service exists and belongs to tenant
        $service = Service::where('tenant_id', $tenant->id)
            ->where('id', $serviceId)
            ->where('active', true)
            ->first();

        if (!$service) {
            return response()->json([
                'error' => 'Service not found',
            ], 404);
        }

        // Parse date in tenant timezone
        try {
            $date = Carbon::parse($dateString)->setTimezone($tenant->timezone)->startOfDay();
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Invalid date format. Use YYYY-MM-DD',
            ], 400);
        }

        // Get staff eligible for this service
        $staffMembers = Staff::where('staff.tenant_id', $tenant->id)
            ->where('staff.active', true)
            ->whereHas('services', function ($query) use ($serviceId, $tenant) {
                $query->where('services.id', $serviceId)
                    ->where('service_staff.tenant_id', $tenant->id);
            })
            ->get(['id', 'name']);

        // Working hours: 09:00-17:00 in tenant timezone
        $workStart = $date->copy()->setTime(9, 0);
        $workEnd = $date->copy()->setTime(17, 0);
        $slotDurationMinutes = 15;

        $result = [
            'date' => $date->format('Y-m-d'),
            'service_id' => $serviceId,
            'timezone' => $tenant->timezone,
            'staff' => [],
        ];

        // For each staff member, calculate available slots
        foreach ($staffMembers as $staff) {
            $slots = $this->calculateAvailableSlots(
                $tenant->id,
                $staff->id,
                $service,
                $workStart,
                $workEnd,
                $slotDurationMinutes
            );

            $result['staff'][] = [
                'staff_id' => $staff->id,
                'name' => $staff->name,
                'slots' => $slots,
            ];
        }

        return response()->json($result);
    }

    /**
     * Calculate available time slots for a staff member.
     *
     * @return array<string> ISO 8601 UTC timestamps
     */
    protected function calculateAvailableSlots(
        string $tenantId,
        string $staffId,
        Service $service,
        Carbon $workStart,
        Carbon $workEnd,
        int $slotDurationMinutes
    ): array {
        $slots = [];
        $current = $workStart->copy();

        // Generate all possible slots
        while ($current->copy()->addMinutes($service->duration_minutes)->lte($workEnd)) {
            $slotStart = $current->copy();
            $slotEnd = $slotStart->copy()->addMinutes($service->duration_minutes);

            // Convert to UTC for query
            $slotStartUtc = $slotStart->utc();
            $slotEndUtc = $slotEnd->utc();

            // Check for conflicts with existing appointments
            $hasConflict = Appointment::where('tenant_id', $tenantId)
                ->where('staff_id', $staffId)
                ->where('status', 'booked')
                ->where(function ($query) use ($slotStartUtc, $slotEndUtc) {
                    $query->where(function ($q) use ($slotStartUtc, $slotEndUtc) {
                        // Overlap condition: existing.start_at < slot_end AND existing.end_at > slot_start
                        $q->where('start_at', '<', $slotEndUtc)
                            ->where('end_at', '>', $slotStartUtc);
                    });
                })
                ->exists();

            if (!$hasConflict) {
                // Return ISO 8601 string in UTC
                $slots[] = $slotStartUtc->toIso8601String();
            }

            $current->addMinutes($slotDurationMinutes);
        }

        return $slots;
    }
}
