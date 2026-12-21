<?php

namespace Tests\Feature;

use App\Filament\Resources\Employees\Pages\ManageEmployees;
use App\Models\Employee;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    public function test_guests_must_log_in_to_view_employees(): void
    {
        $this->get('/'.config('portal.admin_path').'/employees')->assertRedirect();
    }

    public function test_hr_editor_cannot_view_employees_by_default(): void
    {
        $this->actingAs($this->user('hr_editor'))
            ->get('/'.config('portal.admin_path').'/employees')->assertForbidden();
    }

    public function test_superadmin_can_view_employees(): void
    {
        $this->actingAs($this->user('superadmin'))
            ->get('/'.config('portal.admin_path').'/employees')->assertOk();
    }

    public function test_employee_validation_creation_search_and_audit(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->user('superadmin'));

        Livewire::test(ManageEmployees::class)
            ->callAction(TestAction::make('create'), ['nama' => str_repeat('a', 256), 'email' => 'bad'])
            ->assertHasFormErrors(['nama', 'email']);

        Livewire::test(ManageEmployees::class)
            ->callAction(TestAction::make('create'), ['nama' => 'Ayu', 'email' => 'staff@example.com'])
            ->assertHasNoFormErrors();

        $employee = Employee::sole();
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => Employee::class, 'action' => 'created']);
        $other = Employee::create(['nama' => 'Budi', 'email' => 'other@example.com']);
        Livewire::test(ManageEmployees::class)
            ->searchTable('staff')->assertCanSeeTableRecords([$employee])->assertCanNotSeeTableRecords([$other])
            ->searchTable('Budi')->assertCanSeeTableRecords([$other])->assertCanNotSeeTableRecords([$employee]);
    }
}
