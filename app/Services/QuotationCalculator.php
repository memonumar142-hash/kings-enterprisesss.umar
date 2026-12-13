<?php

namespace App\Services;

class QuotationCalculator
{
    /**
     * Calculate document totals from administrator-entered amounts.
     *
     * @param  array<int, array{quantity: int|string, unit_price: float|string}>  $items
     * @return array{subtotal: float, discount: float, tax_rate: float, tax_amount: float, additional_charges: float, total: float}
     */
    public function calculate(array $items, float $discount = 0, float $taxRate = 0, float $additionalCharges = 0): array
    {
        $subtotal = 0.0;

        foreach ($items as $item) {
            $quantity = max(0, (int) ($item['quantity'] ?? 0));
            $unitPrice = max(0, (float) ($item['unit_price'] ?? 0));
            $subtotal += round($quantity * $unitPrice, 2);
        }

        $subtotal = round($subtotal, 2);
        $discount = round(max(0, min($discount, $subtotal)), 2);
        $additionalCharges = round(max(0, $additionalCharges), 2);
        $taxRate = round(max(0, $taxRate), 2);

        $taxable = round($subtotal - $discount + $additionalCharges, 2);
        $taxAmount = round($taxable * $taxRate / 100, 2);
        $total = round($taxable + $taxAmount, 2);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'additional_charges' => $additionalCharges,
            'total' => $total,
        ];
    }
}
