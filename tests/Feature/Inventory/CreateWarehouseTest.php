<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\CreateWarehouse;
use App\Domain\Inventory\Exceptions\InvalidWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Domain\Shared\Permission;
use App\Models\AuditLog;
use App\Models\Inventory\Warehouse;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CreateWarehouseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['rabt.admin.email' => 'admin@rabt.test']);
        $this->admin = User::factory()->create(['email' => 'admin@rabt.test']);
    }

    private function create(string $code = 'depo1', string $name = ' Dépôt matières ', WarehouseKind $kind = WarehouseKind::Company, ?User $actor = null): Warehouse
    {
        return app(CreateWarehouse::class)->handle($actor ?? $this->admin, $code, $name, $kind);
    }

    public function test_it_creates_a_warehouse_with_a_clean_code_and_name(): void
    {
        $warehouse = $this->create();

        $this->assertSame('DEPO1', $warehouse->code);
        $this->assertSame('Dépôt matières', $warehouse->name);
        $this->assertSame(WarehouseKind::Company, $warehouse->kind);
        $this->assertTrue($warehouse->is_active);
    }

    public function test_every_kind_can_be_created(): void
    {
        foreach (WarehouseKind::cases() as $i => $kind) {
            $this->assertSame($kind, $this->create("WH{$i}", 'Name', $kind)->kind);
        }
    }

    public function test_anyone_but_the_administrator_is_refused(): void
    {
        try {
            $this->create(actor: User::factory()->create());
            $this->fail('Expected a refusal.');
        } catch (AuthorizationException) {
            $this->assertSame(0, Warehouse::count());
        }
    }

    public function test_the_permission_to_manage_warehouses_is_held_by_the_administrator_only(): void
    {
        $this->assertTrue(Gate::forUser($this->admin)->allows(Permission::WAREHOUSES_MANAGE));
        $this->assertFalse(Gate::forUser(User::factory()->create())->allows(Permission::WAREHOUSES_MANAGE));
    }

    public function test_a_bad_code_or_name_is_refused(): void
    {
        foreach ([['A', 'Name'], ['TOOLONGCODE1', 'Name'], ['AB CD', 'Name'], ['OK1', ''], ['OK1', '   '], ['OK1', str_repeat('x', 151)]] as [$code, $name]) {
            try {
                $this->create($code, $name);
                $this->fail("Expected a refusal for '{$code}' / '{$name}'.");
            } catch (InvalidWarehouse) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Warehouse::count());
    }

    public function test_a_code_cannot_be_used_twice_whatever_its_case(): void
    {
        $this->create('depo1');

        try {
            $this->create(' DEPO1 ');
            $this->fail('Expected a refusal.');
        } catch (InvalidWarehouse $e) {
            $this->assertSame('duplicate_code', $e->context()['reason']);
            $this->assertSame(1, Warehouse::count());
        }
    }

    public function test_the_creation_is_audited_with_who_did_it(): void
    {
        $this->actingAs($this->admin);

        $warehouse = $this->create();

        $log = AuditLog::forSubject($warehouse)->where('event', 'created')->sole();

        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('DEPO1', $log->new_values['code']);
        $this->assertSame('company', $log->new_values['kind']);
    }
}
