<?php

namespace App\Actions\Core;

use App\Models\Core\Customer;
use Illuminate\Support\Collection;

/** Finds other customers with the same phone number (spaces and punctuation ignored) or the same tax ID. */
final class FindDuplicateCustomers
{
    /** @return Collection<int, Customer> at most three, by code */
    public function handle(?string $phone, ?string $taxId, ?int $exceptId = null): Collection
    {
        $digits = $phone === null ? '' : (string) preg_replace('/[\s().\-]+/', '', trim($phone));
        $tax = $taxId === null ? '' : strtoupper(str_replace(' ', '', trim($taxId)));

        if ($digits === '' && $tax === '') {
            return collect();
        }

        return Customer::query()
            ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
            ->where(function ($query) use ($digits, $tax) {
                if ($digits !== '') {
                    $query->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '(', ''), ')', ''), '.', ''), '-', '') = ?", [$digits]);
                }

                if ($tax !== '') {
                    $query->orWhere('tax_id', $tax);
                }
            })
            ->orderBy('code')
            ->limit(3)
            ->get(['id', 'code', 'name']);
    }
}
