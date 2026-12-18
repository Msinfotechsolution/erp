<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Adds the extra demo roles and quick-login users (ops / lab / accounts).
 * Safe to run on an existing database: it only adds missing rows.
 */
class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $roleDefs = [
            'operations' => [
                'label' => 'Inventory & Settlements',
                'perms' => [
                    'dashboard.view', 'companies.view', 'branches.view',
                    'vendors.view', 'vendors.create', 'vendors.edit', 'vendors.delete',
                    'products.view', 'products.create', 'products.edit', 'products.delete',
                    'invoices.view', 'invoices.create', 'invoices.edit', 'invoices.cancel',
                    'settlements.view', 'settlements.create', 'settlements.edit', 'settlements.approve', 'settlements.cancel', 'settlements.pdf',
                    'debit_notes.view', 'debit_notes.create', 'debit_notes.edit', 'debit_notes.approve', 'debit_notes.cancel', 'debit_notes.pdf',
                    'vendor_ledger.view', 'vendor_ledger.adjust', 'vendor_ledger.export',
                    'inventory.view', 'inventory.stock_in', 'inventory.stock_out', 'inventory.transfer', 'inventory.adjust',
                    'reports.view', 'reports.export',
                ],
            ],
            'lab_technician' => [
                'label' => 'Lab Staff',
                'perms' => [
                    'dashboard.view', 'companies.view', 'branches.view', 'reports.view',
                    'lab.view', 'lab.create', 'lab.edit', 'lab.delete',
                ],
            ],
            'accounts' => [
                'label' => 'Accounts Staff',
                'perms' => [
                    'dashboard.view', 'companies.view', 'branches.view',
                    'vendors.view', 'invoices.view', 'settlements.view', 'settlements.pdf',
                    'debit_notes.view', 'debit_notes.pdf',
                    'vendor_ledger.view', 'vendor_ledger.adjust', 'vendor_ledger.export',
                    'reports.view', 'reports.export',
                    'accounts.view', 'accounts.create', 'accounts.edit', 'accounts.delete',
                ],
            ],
        ];

        $roleIds = [];
        foreach ($roleDefs as $name => $def) {
            $role = Role::firstOrCreate(['name' => $name], ['label' => $def['label']]);
            $permIds = Permission::whereIn('name', $def['perms'])->pluck('id')->all();
            $role->permissions()->sync($permIds);
            $roleIds[$name] = $role->id;
        }

        $allCompanyIds = Company::pluck('id')->all();
        $allBranchIds = Branch::pluck('id')->all();
        $defaultBranchId = Branch::where('branch_code', 'BR-LT01')->value('id')
            ?? Branch::orderBy('id')->value('id');

        $users = [
            ['name' => 'Operations Staff', 'email' => 'ops@chendurfoods.com', 'employee_id' => 'EMP004', 'mobile' => '9666666666', 'role' => 'operations'],
            ['name' => 'Lab Staff', 'email' => 'lab@chendurfoods.com', 'employee_id' => 'EMP005', 'mobile' => '9555555555', 'role' => 'lab_technician'],
            ['name' => 'Accounts Staff', 'email' => 'accounts@chendurfoods.com', 'employee_id' => 'EMP006', 'mobile' => '9444444444', 'role' => 'accounts'],
        ];

        foreach ($users as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'employee_id' => $data['employee_id'],
                    'mobile' => $data['mobile'],
                    'password' => Hash::make('password'),
                    'role_id' => $roleIds[$data['role']],
                    'default_branch_id' => $defaultBranchId,
                    'status' => 'active',
                ],
            );
            if ($allBranchIds) $user->branches()->syncWithoutDetaching($allBranchIds);
            if ($allCompanyIds) $user->companies()->syncWithoutDetaching($allCompanyIds);
        }
    }
}
