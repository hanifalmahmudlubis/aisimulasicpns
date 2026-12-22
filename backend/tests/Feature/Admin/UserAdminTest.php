<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;

class UserAdminTest extends AdminTestCase
{
    public function test_list_filters_and_search_treats_wildcards_literally(): void
    {
        $this->actingRole('admin');
        $this->userAs('editor', ['name' => 'Rani 100%']);
        $this->userAs('peserta', ['name' => 'Rani Biasa', 'status' => 'suspended']);

        $this->getJson('/api/v1/admin/users')->assertOk()->assertJsonPath('meta.total', 3)
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'status', 'roles', 'permissions', 'created_at']], 'meta' => ['current_page', 'last_page', 'per_page', 'total']]);
        $this->getJson('/api/v1/admin/users?search=rani')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/admin/users?search='.urlencode('100%'))->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.roles', ['editor']);
        $this->getJson('/api/v1/admin/users?search='.urlencode('%'))->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/users?role=peserta&status=suspended')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/users?per_page=101')->assertUnprocessable();
    }

    public function test_role_change_is_applied_and_audited(): void
    {
        $admin = $this->actingRole('admin');
        $user = $this->userAs();

        $this->patchJson("/api/v1/admin/users/$user->id", ['role' => 'editor'])->assertOk()->assertJsonPath('data.roles', ['editor']);

        $this->assertTrue($user->fresh()->can('questions.manage'));
        $log = AuditLog::where('action', 'user.role')->sole();
        $this->assertSame([$admin->id, (string) $user->id], [$log->user_id, $log->subject_id]);
        $this->assertEquals(['role' => ['from' => 'peserta', 'to' => 'editor']], $log->changes);

        $this->patchJson("/api/v1/admin/users/$user->id", ['role' => 'editor'])->assertOk();
        $this->assertSame(1, AuditLog::where('action', 'user.role')->count(), 'Peran yang sama tidak dicatat ulang.');
    }

    public function test_suspension_is_audited_and_unknown_values_are_rejected(): void
    {
        $this->actingRole('admin');
        $user = $this->userAs();

        $this->patchJson("/api/v1/admin/users/$user->id", ['status' => 'suspended'])->assertOk()->assertJsonPath('data.status', 'suspended');
        $this->assertEquals(['status' => ['from' => 'active', 'to' => 'suspended']], AuditLog::where('action', 'user.updated')->sole()->changes);

        $this->patchJson("/api/v1/admin/users/$user->id", ['role' => 'dewa'])->assertUnprocessable();
        $this->patchJson("/api/v1/admin/users/$user->id", ['status' => 'dihapus'])->assertUnprocessable();
    }

    public function test_admin_cannot_change_own_account(): void
    {
        $admin = $this->actingRole('admin');
        $this->userAs('admin');

        $this->patchJson("/api/v1/admin/users/$admin->id", ['role' => 'peserta'])->assertConflict()->assertJsonPath('code', 'invalid_transition');
        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_last_active_admin_cannot_be_demoted_or_suspended(): void
    {
        // Pengelola dengan izin langsung, bukan peran admin, supaya admin terakhir bukan pelakunya sendiri.
        $manager = $this->actingRole('editor');
        $manager->givePermissionTo('users.manage');
        $last = $this->userAs('admin');
        $this->userAs('admin', ['status' => 'suspended']);

        foreach ([['role' => 'peserta'], ['status' => 'suspended'], ['role' => 'admin', 'status' => 'suspended']] as $change) {
            $this->patchJson("/api/v1/admin/users/$last->id", $change)->assertConflict();
        }
        $this->assertTrue(User::find($last->id)->hasRole('admin'));
        $this->assertSame('active', $last->fresh()->status);

        $this->userAs('admin');
        $this->patchJson("/api/v1/admin/users/$last->id", ['role' => 'peserta'])->assertOk();
    }
}
