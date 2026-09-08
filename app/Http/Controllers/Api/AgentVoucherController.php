<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Package;
use App\Services\Vouchers\VoucherService;
use Illuminate\Http\Request;

class AgentVoucherController extends Controller
{
    public function issue(Request $request, VoucherService $vouchers): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var Agent $agent */
        $agent = $request->attributes->get('agent');
        $package = Package::query()->findOrFail((int) $request->input('package_id'));

        $voucher = $vouchers->generateSingle($package, $request->input('notes'));

        return response()->json([
            'agent' => $agent->name,
            'pin' => $voucher->pin,
            'package' => $package->name,
            'amount' => (float) $voucher->amount,
            'status' => $voucher->status,
        ], 201);
    }
}