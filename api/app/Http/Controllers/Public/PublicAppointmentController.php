<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicAppointmentController extends Controller
{
    /**
     * Create a new appointment.
     */
    public function store(Request $request): JsonResponse
    {
        $tenant = TenantContext::get();

        // Validate request
        $validated = $request->validate([
            'service_id' => 'required|uuid',
            'staff_id' => 'required|uuid',
            'start_at' => 'required|date',
            'customer' => 'required|array',
            'customer.name' => 'required|string|max:255',
            'customer.phone' => 'nullable|string|max:255',
            'customer.email' => 'nullable|email|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Validate customer has at least phone or email
        if (empty($validated['customer']['phone']) && empty($validated['customer']['email'])) {
            throw ValidationException::withMessages([
                'customer' => ['Either phone or email is required'],
            ]);
        }

        return DB::transaction(function () use ($validated, $tenant) {
            // Verify service exists and belongs to tenant
            $service = Service::where('tenant_id', $tenant->id)
                ->where('id', $validated['service_id'])
                ->where('active', true)
                ->lockForUpdate()
                ->first();

            if (!$service) {
                return response()->json([
                    'error' => 'Service not found',
                ], 404);
            }

            // Verify staff exists and belongs to tenant
            $staff = Staff::where('tenant_id', $tenant->id)
                ->where('id', $validated['staff_id'])
                ->where('active', true)
                ->lockForUpdate()
                ->first();

            if (!$staff) {
                return response()->json([
                    'error' => 'Staff not found',
                ], 404);
            }

            // Verify staff is eligible for this service
            $isEligible = DB::table('service_staff')
                ->where('tenant_id', $tenant->id)
                ->where('service_id', $service->id)
                ->where('staff_id', $staff->id)
                ->exists();

            if (!$isEligible) {
                return response()->json([
                    'error' => 'Staff member is not eligible for this service',
                ], 400);
            }

            // Parse start_at (accept UTC or with offset)
            try {
                $startAt = Carbon::parse($validated['start_at'])->utc();
            } catch (\Exception $e) {
                return response()->json([
                    'error' => 'Invalid start_at format',
                ], 400);
            }

            // Calculate end_at
            $endAt = $startAt->copy()->addMinutes($service->duration_minutes);

            // Check for conflicts with existing appointments (with lock)
            $conflicting = Appointment::where('tenant_id', $tenant->id)
                ->where('staff_id', $staff->id)
                ->where('status', 'booked')
                ->where(function ($query) use ($startAt, $endAt) {
                    $query->where(function ($q) use ($startAt, $endAt) {
                        // Overlap condition: existing.start_at < slot_end AND existing.end_at > slot_start
                        $q->where('start_at', '<', $endAt)
                            ->where('end_at', '>', $startAt);
                    });
                })
                ->lockForUpdate()
                ->first();

            if ($conflicting) {
                return response()->json([
                    'error' => 'Time slot is already booked',
                    'conflict' => [
                        'id' => $conflicting->id,
                        'start_at' => $conflicting->start_at->toIso8601String(),
                        'end_at' => $conflicting->end_at->toIso8601String(),
                    ],
                ], 409);
            }

            // Find or create customer
            $customer = Customer::where('tenant_id', $tenant->id)
                ->where(function ($query) use ($validated) {
                    if (!empty($validated['customer']['phone'])) {
                        $query->where('phone', $validated['customer']['phone']);
                    }
                    if (!empty($validated['customer']['email'])) {
                        $query->orWhere('email', $validated['customer']['email']);
                    }
                })
                ->first();

            if (!$customer) {
                $customer = Customer::create([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenant->id,
                    'name' => $validated['customer']['name'],
                    'phone' => $validated['customer']['phone'] ?? null,
                    'email' => $validated['customer']['email'] ?? null,
                ]);
            } else {
                // Update customer info if provided
                $customer->update([
                    'name' => $validated['customer']['name'],
                    'phone' => $validated['customer']['phone'] ?? $customer->phone,
                    'email' => $validated['customer']['email'] ?? $customer->email,
                ]);
            }

            // Create appointment
            $appointment = Appointment::create([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenant->id,
                'staff_id' => $staff->id,
                'service_id' => $service->id,
                'customer_id' => $customer->id,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'status' => 'booked',
                'source' => 'web',
                'notes' => $validated['notes'] ?? null,
            ]);

            return response()->json([
                'id' => $appointment->id,
                'service_id' => $appointment->service_id,
                'staff_id' => $appointment->staff_id,
                'customer_id' => $appointment->customer_id,
                'start_at' => $appointment->start_at->toIso8601String(),
                'end_at' => $appointment->end_at->toIso8601String(),
                'status' => $appointment->status,
                'notes' => $appointment->notes,
            ], 201);
        });
    }
}
