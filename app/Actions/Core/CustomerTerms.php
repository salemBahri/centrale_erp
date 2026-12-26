<?php

namespace App\Actions\Core;

use App\Domain\Core\Parties\AdvanceType;

/** The sales channel and the default advance of a customer. An advance value only exists when there is an advance. */
final readonly class CustomerTerms
{
    public function __construct(
        public ?string $salesChannel = null,
        public string $advanceType = 'none',
        public ?string $advanceValue = null,
    ) {}

    public static function fromInput(?string $channel, ?string $type, ?string $value): self
    {
        $channel = $channel === null || trim($channel) === '' ? null : trim($channel);
        $type = $type === null || trim($type) === '' ? AdvanceType::None->value : trim($type);
        $value = $value === null ? null : trim($value);

        if ($type === AdvanceType::None->value || $value === '') {
            $value = null;
        }

        return new self($channel, $type, $value);
    }

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return [
            'sales_channel' => $this->salesChannel,
            'advance_type' => $this->advanceType,
            'advance_value' => $this->advanceValue,
        ];
    }
}
