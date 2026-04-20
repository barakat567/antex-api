<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PricingRule;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    public function index()
    {
        return response()->json(PricingRule::orderBy('from_city')->orderBy('to_city')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'from_city'     => 'required|string',
            'to_city'       => 'required|string',
            'scope'         => 'required|in:local,international',
            'weight_min'    => 'required|numeric|min:0',
            'weight_max'    => 'required|numeric|gt:weight_min',
            'economy_rate'  => 'required|numeric|min:0',
            'express_rate'  => 'required|numeric|min:0',
            'same_day_rate' => 'nullable|numeric|min:0',
            'active'        => 'boolean',
        ]);
        return response()->json(PricingRule::create($data), 201);
    }

    public function update(Request $request, PricingRule $pricingRule)
    {
        $data = $request->validate([
            'from_city'     => 'sometimes|string',
            'to_city'       => 'sometimes|string',
            'scope'         => 'sometimes|in:local,international',
            'weight_min'    => 'sometimes|numeric|min:0',
            'weight_max'    => 'sometimes|numeric',
            'economy_rate'  => 'sometimes|numeric|min:0',
            'express_rate'  => 'sometimes|numeric|min:0',
            'same_day_rate' => 'nullable|numeric|min:0',
            'active'        => 'boolean',
        ]);
        $pricingRule->update($data);
        return response()->json($pricingRule->fresh());
    }

    public function destroy(PricingRule $pricingRule)
    {
        $pricingRule->delete();
        return response()->json(null, 204);
    }

    public function calculate(Request $request)
    {
        $request->validate([
            'from_city' => 'required|string',
            'to_city'   => 'required|string',
            'weight'    => 'required|numeric|min:0.1',
            'scope'     => 'required|in:local,international',
        ]);

        $rule = PricingRule::where('from_city', $request->from_city)
            ->where('to_city', $request->to_city)
            ->where('scope', $request->scope)
            ->where('weight_min', '<=', $request->weight)
            ->where('weight_max', '>=', $request->weight)
            ->where('active', true)
            ->first();

        if (!$rule) {
            $base = $request->scope === 'local' ? 20 : 80;
            return response()->json([
                'economy'  => round($base + ($request->weight * 2), 2),
                'express'  => round($base + ($request->weight * 4), 2),
                'same_day' => $request->scope === 'local' ? round($base + ($request->weight * 7), 2) : null,
            ]);
        }

        return response()->json([
            'economy'  => $rule->economy_rate,
            'express'  => $rule->express_rate,
            'same_day' => $rule->same_day_rate,
        ]);
    }
}
