<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;

class PublicServiceController extends Controller
{
    /**
     * List active services for the current tenant.
     */
    public function index(): JsonResponse
    {
        $tenant = TenantContext::get();

        $services = Service::where('tenant_id', $tenant->id)
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'duration_minutes', 'price_cents']);

        return response()->json($services);
    }
}
