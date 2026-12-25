<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Core;

use App\Domain\Core\Audit\AuditDiff;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AuditDiffTest extends TestCase
{
    public function test_only_the_changed_keys_are_kept(): void
    {
        $diff = AuditDiff::between(
            ['name' => 'Old', 'email' => 'a@x.test', 'phone' => '1'],
            ['name' => 'New', 'email' => 'a@x.test', 'phone' => '1'],
        );

        $this->assertSame(['name' => 'Old'], $diff['old']);
        $this->assertSame(['name' => 'New'], $diff['new']);
    }

    public function test_a_creation_has_no_old_values(): void
    {
        $diff = AuditDiff::between([], ['name' => 'Amel', 'email' => 'a@x.test']);

        $this->assertSame([], $diff['old']);
        $this->assertSame(['name' => 'Amel', 'email' => 'a@x.test'], $diff['new']);
    }

    public function test_a_deletion_has_no_new_values(): void
    {
        $diff = AuditDiff::between(['name' => 'Amel'], []);

        $this->assertSame(['name' => 'Amel'], $diff['old']);
        $this->assertSame([], $diff['new']);
    }

    public function test_nothing_changed_gives_an_empty_diff(): void
    {
        $diff = AuditDiff::between(['name' => 'Amel', 'age' => 3], ['name' => 'Amel', 'age' => '3']);

        $this->assertSame(['old' => [], 'new' => []], $diff);
    }

    public function test_equal_values_of_different_types_are_not_a_change(): void
    {
        $this->assertSame(['old' => [], 'new' => []], AuditDiff::between(['flag' => 1], ['flag' => true]));
        $this->assertSame(['old' => [], 'new' => []], AuditDiff::between(['flag' => 0], ['flag' => false]));
        $this->assertSame(['old' => [], 'new' => []], AuditDiff::between(['qty' => '10'], ['qty' => 10]));
        $this->assertSame(['old' => [], 'new' => []], AuditDiff::between(['x' => null], ['x' => null]));
    }

    public function test_going_to_or_from_null_is_a_change(): void
    {
        $diff = AuditDiff::between(['note' => 'x'], ['note' => null]);

        $this->assertSame(['note' => 'x'], $diff['old']);
        $this->assertSame(['note' => null], $diff['new']);
    }

    public function test_hidden_keys_are_recorded_as_changed_without_their_value(): void
    {
        $diff = AuditDiff::between(
            ['password' => '$2y$old-hash', 'name' => 'A'],
            ['password' => '$2y$new-hash', 'name' => 'B'],
            ['password'],
        );

        $this->assertSame(['password' => '[hidden]', 'name' => 'A'], $diff['old']);
        $this->assertSame(['password' => '[hidden]', 'name' => 'B'], $diff['new']);
        $this->assertStringNotContainsString('$2y$', json_encode($diff));
    }

    public function test_a_hidden_key_that_did_not_change_is_not_recorded(): void
    {
        $diff = AuditDiff::between(['password' => 'h', 'name' => 'A'], ['password' => 'h', 'name' => 'B'], ['password']);

        $this->assertSame(['name' => 'A'], $diff['old']);
    }

    public function test_a_hidden_key_on_creation_appears_only_on_the_new_side(): void
    {
        $diff = AuditDiff::between([], ['password' => 'secret'], ['password']);

        $this->assertSame([], $diff['old']);
        $this->assertSame(['password' => '[hidden]'], $diff['new']);
    }

    public function test_ignored_keys_are_dropped(): void
    {
        $diff = AuditDiff::between(
            ['updated_at' => '2027-01-01', 'remember_token' => 'a'],
            ['updated_at' => '2027-01-02', 'remember_token' => 'b'],
            [],
            ['updated_at', 'remember_token'],
        );

        $this->assertSame(['old' => [], 'new' => []], $diff);
    }

    public function test_arrays_and_dates_are_compared_by_content(): void
    {
        $date = new DateTimeImmutable('2027-01-05 10:00:00');

        $this->assertSame(['old' => [], 'new' => []], AuditDiff::between(['tags' => ['a', 'b']], ['tags' => ['a', 'b']]));
        $this->assertSame(['old' => [], 'new' => []], AuditDiff::between(['at' => $date], ['at' => new DateTimeImmutable('2027-01-05 10:00:00')]));
        $this->assertNotSame(['old' => [], 'new' => []], AuditDiff::between(['tags' => ['a']], ['tags' => ['a', 'b']]));
    }

    public function test_explicit_values_are_masked(): void
    {
        $masked = AuditDiff::mask(
            ['password' => 'x', 'name' => 'Amel', 'updated_at' => 'now'],
            ['password'],
            ['updated_at'],
        );

        $this->assertSame(['password' => '[hidden]', 'name' => 'Amel'], $masked);
    }
}
