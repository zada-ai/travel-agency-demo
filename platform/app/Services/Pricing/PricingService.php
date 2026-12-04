<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\MarkupRule;

/**
 * Applies markup to a net/base amount using the most specific active markup_rule.
 * Rules are matched by product_type (+ optional provider) and ranked by priority.
 * Returns a breakdown the BookingService writes onto the bookings header.
 */
class PricingService
{
    /**
     * @return array{base: float, markup: float, total: float, rule_id: ?int}
     */
    public function price(float $base, string $productType, ?string $provider = null, int $agencyId = 1): array
    {
        $rule = MarkupRule::query()
            ->where('agency_id', $agencyId)
            ->where('active', true)
            ->whereIn('product_type', [$productType, '*'])
            ->when($provider, fn ($q) => $q->where(fn ($q2) => $q2->whereNull('provider')->orWhere('provider', $provider)))
            ->orderByDesc('priority')
            ->first();

        $markup = 0.0;
        if ($rule) {
            $markup = $rule->type === 'percentage'
                ? round($base * ((float) $rule->value / 100), 2)
                : (float) $rule->value;
        }

        return [
            'base' => round($base, 2),
            'markup' => round($markup, 2),
            'total' => round($base + $markup, 2),
            'rule_id' => $rule?->id,
        ];
    }
}
