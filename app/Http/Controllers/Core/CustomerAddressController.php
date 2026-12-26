<?php

namespace App\Http\Controllers\Core;

use App\Actions\Core\AddCustomerAddress;
use App\Actions\Core\AddressDetails;
use App\Actions\Core\UpdateCustomerAddress;
use App\Domain\Core\Parties\AddressKind;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Core\AddressRequest;
use App\Models\Core\Customer;
use App\Support\Http\DomainErrorMessage;
use Illuminate\Http\RedirectResponse;

/** The billing and delivery addresses of a customer (suppliers have a single address). */
class CustomerAddressController extends Controller
{
    public function store(AddressRequest $request, string $party, AddCustomerAddress $addAddress): RedirectResponse
    {
        $customer = Customer::query()->findOrFail($party);

        try {
            $addAddress->handle($request->user(), $customer, $this->details($request->validated(), true));
        } catch (DomainRuleException $e) {
            return back()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return back()->with('success', __('Address added.'));
    }

    public function update(AddressRequest $request, string $party, string $address, UpdateCustomerAddress $updateAddress): RedirectResponse
    {
        $customer = Customer::query()->findOrFail($party);
        $found = $customer->addresses()->findOrFail($address);

        try {
            $updateAddress->handle(
                $request->user(),
                $found,
                $this->details($request->validated(), filter_var($request->validated('is_active') ?? true, FILTER_VALIDATE_BOOLEAN)),
            );
        } catch (DomainRuleException $e) {
            return back()->withErrors(['form' => DomainErrorMessage::for($e)]);
        }

        return back()->with('success', __('Address saved.'));
    }

    /** @param array<string, mixed> $data */
    private function details(array $data, bool $isActive): AddressDetails
    {
        return new AddressDetails(
            kind: AddressKind::from($data['kind']),
            addressLine: $data['address_line'],
            label: $data['label'] ?? null,
            city: $data['city'] ?? null,
            governorate: $data['governorate'] ?? null,
            country: $data['country'] ?? null,
            isDefault: filter_var($data['is_default'] ?? false, FILTER_VALIDATE_BOOLEAN),
            isActive: $isActive,
        );
    }
}
