<?php

declare(strict_types=1);

namespace App\Domain\Shared\Numbering;

use App\Domain\Shared\Exceptions\InvalidDocumentNumber;

final readonly class DocumentNumber
{
    private function __construct(
        public DocumentType $type,
        public int $year,
        public int $sequence,
    ) {}

    public static function from(DocumentType $type, int $year, int $sequence): self
    {
        if ($year < 1000 || $year > 9999 || $sequence < 1) {
            throw InvalidDocumentNumber::forParts($year, $sequence);
        }

        return new self($type, $year, $sequence);
    }

    public static function parse(string $value): self
    {
        if (preg_match('/^([A-Z]+)-(\d{4})-(\d+)$/', $value, $m) !== 1) {
            throw InvalidDocumentNumber::forValue($value);
        }

        $type = DocumentType::tryFrom($m[1]);

        if ($type === null) {
            throw InvalidDocumentNumber::forValue($value);
        }

        $number = self::from($type, (int) $m[2], (int) $m[3]);

        if ($number->format() !== $value) {
            throw InvalidDocumentNumber::forValue($value);
        }

        return $number;
    }

    public function format(): string
    {
        return sprintf(
            '%s-%d-%s',
            $this->type->value,
            $this->year,
            str_pad((string) $this->sequence, $this->type->sequenceWidth(), '0', STR_PAD_LEFT),
        );
    }

    public function equals(self $other): bool
    {
        return $this->format() === $other->format();
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
