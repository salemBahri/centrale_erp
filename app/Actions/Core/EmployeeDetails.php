<?php

namespace App\Actions\Core;

/** What a person fills in to add or change an employee. Empty text means "not given". */
final readonly class EmployeeDetails
{
    public function __construct(
        public string $name,
        public int $departmentId,
        public ?int $userId = null,
        public ?string $phone = null,
        public ?string $jobTitle = null,
        public bool $isActive = true,
    ) {}

    public function cleanName(): string
    {
        return trim($this->name);
    }

    public function cleanPhone(): ?string
    {
        return $this->blankToNull($this->phone);
    }

    public function cleanJobTitle(): ?string
    {
        return $this->blankToNull($this->jobTitle);
    }

    private function blankToNull(?string $text): ?string
    {
        $text = $text === null ? null : trim($text);

        return $text === '' ? null : $text;
    }
}
