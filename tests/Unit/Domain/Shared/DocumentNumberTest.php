<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Exceptions\InvalidDocumentNumber;
use App\Domain\Shared\Numbering\DocumentNumber;
use App\Domain\Shared\Numbering\DocumentType;
use PHPUnit\Framework\TestCase;

final class DocumentNumberTest extends TestCase
{
    public function test_formats_with_prefix_year_and_padded_sequence(): void
    {
        $this->assertSame('DV-2027-00001', DocumentNumber::from(DocumentType::Quote, 2027, 1)->format());
        $this->assertSame('OF-2027-00042', (string) DocumentNumber::from(DocumentType::ManufacturingOrder, 2027, 42));
        $this->assertSame('PAY-2027-00007', DocumentNumber::from(DocumentType::Payment, 2027, 7)->format());
    }

    public function test_non_conformity_uses_four_digits(): void
    {
        $this->assertSame('NC-2027-0003', DocumentNumber::from(DocumentType::NonConformity, 2027, 3)->format());
    }

    public function test_sequence_may_exceed_the_padding_width(): void
    {
        $this->assertSame('DV-2027-123456', DocumentNumber::from(DocumentType::Quote, 2027, 123456)->format());
    }

    public function test_parse_round_trips(): void
    {
        $n = DocumentNumber::parse('BC-2028-00120');

        $this->assertSame(DocumentType::SalesOrder, $n->type);
        $this->assertSame(2028, $n->year);
        $this->assertSame(120, $n->sequence);
        $this->assertSame('BC-2028-00120', $n->format());
        $this->assertTrue($n->equals(DocumentNumber::from(DocumentType::SalesOrder, 2028, 120)));
    }

    public function test_parse_rejects_non_canonical_or_unknown_values(): void
    {
        foreach (['DV-2027-1', 'XX-2027-00001', 'dv-2027-00001', 'DV-27-00001', 'DV-2027-00000', '', 'NC-2027-00003'] as $bad) {
            try {
                DocumentNumber::parse($bad);
                $this->fail("Expected '{$bad}' to be rejected.");
            } catch (InvalidDocumentNumber $e) {
                $this->assertSame('INVALID_DOCUMENT_NUMBER', $e->errorCode());
            }
        }
    }

    public function test_rejects_invalid_parts(): void
    {
        $this->expectException(InvalidDocumentNumber::class);

        DocumentNumber::from(DocumentType::Quote, 2027, 0);
    }
}
