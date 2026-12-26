<?php

namespace App\Http\Controllers\Core;

use App\Actions\Core\RateSupplier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\RatingRequest;
use App\Models\Core\Supplier;
use Illuminate\Http\RedirectResponse;

/** The ratings of a supplier (customers are not rated). */
class SupplierRatingController extends Controller
{
    public function store(RatingRequest $request, string $party, RateSupplier $rateSupplier): RedirectResponse
    {
        $supplier = Supplier::query()->findOrFail($party);

        $rateSupplier->handle($request->user(), $supplier, (int) $request->validated('stars'), $request->validated('note'));

        return back()->with('success', __('Rating saved.'));
    }
}
