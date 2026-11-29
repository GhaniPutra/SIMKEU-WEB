<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseCreateDrawerTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_only_user_opens_the_expense_drawer_without_viewing_the_expense_list(): void
    {
        $user = User::factory()->create(['role' => 'pegawai']);
        $role = Role::create([
            'store_id' => $user->store_id,
            'name' => 'Pencatat pengeluaran',
            'permissions' => ['dashboard.view', 'expenses.create'],
        ]);
        $user->update(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get(route('pengeluaran.create'))
            ->assertOk()
            ->assertSee('data-auto-open="true"', false)
            ->assertSee('Tambah pengeluaran')
            ->assertDontSee('Total Pengeluaran');
    }

    public function test_validation_errors_return_to_the_openable_expense_drawer(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('pengeluaran.create'))
            ->post(route('pengeluaran.store'), [])
            ->assertRedirect(route('pengeluaran.create'))
            ->assertSessionHasErrors(['expense_date', 'amount', 'category'], null, 'expenseCreate');

        $this->get(route('pengeluaran.create'))
            ->assertOk()
            ->assertSee('data-auto-open="true"', false)
            ->assertSee('id="expense-date-error"', false);
    }
}
