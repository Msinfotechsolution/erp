<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Attendance;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LabParameter;
use App\Models\LabReport;
use App\Models\LabReportResult;
use App\Models\LabReportType;
use App\Models\LabCustomer;
use App\Models\LabEnquiry;
use App\Models\LabInvoice;
use App\Models\LabStaff;
use App\Models\LabSetting;
use App\Models\Permission;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\Role;
use App\Models\Timesheet;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ErpDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPermissions();
        $this->seedAccounts();
        $this->seedAttendance();
        $this->seedLab();
        $this->seedLabExtras();
        $this->seedProjects();
    }

    private function seedPermissions(): void
    {
        $modules = [
            'accounts' => ['view', 'create', 'edit', 'delete'],
            'attendance' => ['view', 'create', 'edit', 'delete'],
            'lab' => ['view', 'create', 'edit', 'delete'],
            'projects' => ['view', 'create', 'edit', 'delete'],
        ];

        $newIds = [];
        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                $perm = Permission::firstOrCreate(
                    ['name' => "{$module}.{$action}"],
                    ['label' => ucwords(str_replace('_', ' ', "{$action} {$module}")), 'module' => $module]
                );
                $newIds[] = $perm->id;
            }
        }

        $allIds = Permission::pluck('id')->all();
        foreach (['super_admin', 'admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->permissions()->sync($allIds);
            }
        }

        $manager = Role::where('name', 'branch_manager')->first();
        if ($manager) {
            $ids = Permission::whereIn('module', ['accounts', 'attendance', 'lab', 'projects'])->pluck('id')->all();
            $manager->permissions()->syncWithoutDetaching($ids);
        }

        $staff = Role::where('name', 'staff')->first();
        if ($staff) {
            $ids = Permission::whereIn('name', ['attendance.view', 'attendance.create', 'lab.view', 'lab.create', 'projects.view', 'projects.create'])->pluck('id')->all();
            $staff->permissions()->syncWithoutDetaching($ids);
        }
    }

    private function seedAccounts(): void
    {
        $company = Company::where('code', 'laxmi')->first() ?? Company::first();
        if (! $company) {
            return;
        }

        if (Account::where('company_id', $company->id)->exists()) {
            return;
        }

        $defs = [
            ['ACC-CASH', 'Cash in Hand', 'cash', 50000],
            ['ACC-HDFC', 'HDFC Current Account', 'bank', 250000],
            ['ACC-SBI', 'SBI Savings Account', 'bank', 100000],
            ['INC-SALES', 'Sales Income', 'income', 0],
            ['INC-LAB', 'Lab Service Income', 'income', 0],
            ['EXP-PUR', 'Purchase Expense', 'expense', 0],
            ['EXP-SAL', 'Salary Expense', 'expense', 0],
            ['EXP-RENT', 'Rent Expense', 'expense', 0],
            ['EXP-TRN', 'Transport & Fuel', 'expense', 0],
            ['PTY-DEB', 'Sundry Debtors', 'party', 0],
            ['PTY-CRE', 'Sundry Creditors', 'party', 0],
        ];

        $accounts = [];
        foreach ($defs as [$code, $name, $type, $opening]) {
            $accounts[$code] = Account::create([
                'company_id' => $company->id,
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'opening_balance' => $opening,
                'status' => 'active',
            ]);
        }

        $incomeCategories = [
            ['Sales', ['INC-SALES', 'ACC-CASH'], 'cash', ['Ram Traders', 'Senthur Agro', 'Kumar Feeds', 'Chendur Stores'], [8500, 12500, 16000, 22000, 9800, 14500]],
            ['Lab Charges', ['INC-LAB', 'ACC-HDFC'], 'upi', ['Walk-in Patient', 'City Clinic', 'Janani Hospital'], [600, 1200, 1800, 2500]],
            ['Commission', ['INC-SALES', 'ACC-HDFC'], 'bank', ['Brokerage - Bran', 'Agency Commission'], [3200, 4800]],
        ];
        $expenseCategories = [
            ['Purchase', ['EXP-PUR', 'ACC-HDFC'], 'bank', ['Rice Bran Purchase', 'Paddy Purchase', 'Packing Material'], [18000, 25000, 12000]],
            ['Salary', ['EXP-SAL', 'ACC-CASH'], 'cash', ['Monthly Salary - Staff'], [15000]],
            ['Rent', ['EXP-RENT', 'ACC-HDFC'], 'cheque', ['Shop Rent'], [8000]],
            ['Transport', ['EXP-TRN', 'ACC-CASH'], 'cash', ['Lorry Hire', 'Diesel', 'Loading Charges'], [1500, 2400, 3200]],
            ['Electricity', ['EXP-TRN', 'ACC-CASH'], 'cash', ['EB Bill'], [1800]],
        ];

        $rows = [];
        for ($month = 5; $month >= 0; $month--) {
            $base = Carbon::now()->subMonths($month);
            foreach ($incomeCategories as $cIndex => [$category, [$accCode, $modeAcc], $mode, $descs, $amounts]) {
                $count = $month === 0 ? 2 : 3;
                for ($i = 0; $i < $count; $i++) {
                    $day = min(1 + (($cIndex * 7 + $i * 9 + $month * 3) % 26), $month === 0 ? (int) Carbon::now()->day : 28);
                    $rows[] = [
                        'account_id' => $accounts[$accCode]->id,
                        'txn_date' => Carbon::create($base->year, $base->month, max(1, $day))->toDateString(),
                        'txn_type' => 'credit',
                        'category' => $category,
                        'reference_no' => 'RCPT-' . $base->format('Ym') . '-' . ($i + 1),
                        'payment_mode' => $mode,
                        'description' => $descs[($i + $cIndex) % count($descs)],
                        'amount' => $amounts[($i + $cIndex + $month) % count($amounts)],
                    ];
                }
            }
            foreach ($expenseCategories as $cIndex => [$category, [$accCode, $modeAcc], $mode, $descs, $amounts]) {
                $count = $month === 0 ? 1 : 2;
                for ($i = 0; $i < $count; $i++) {
                    $day = min(2 + (($cIndex * 5 + $i * 11 + $month * 2) % 25), $month === 0 ? (int) Carbon::now()->day : 27);
                    $rows[] = [
                        'account_id' => $accounts[$accCode]->id,
                        'txn_date' => Carbon::create($base->year, $base->month, max(1, $day))->toDateString(),
                        'txn_type' => 'debit',
                        'category' => $category,
                        'reference_no' => 'PAY-' . $base->format('Ym') . '-' . ($i + 1),
                        'payment_mode' => $mode,
                        'description' => $descs[($i + $cIndex) % count($descs)],
                        'amount' => $amounts[($i + $month) % count($amounts)],
                    ];
                }
            }
        }

        foreach ($rows as $row) {
            AccountTransaction::create($row + [
                'company_id' => $company->id,
                'branch_id' => null,
            ]);
        }
    }

    private function seedAttendance(): void
    {
        $company = Company::where('code', 'laxmi')->first() ?? Company::first();
        if (! $company || Employee::where('company_id', $company->id)->exists()) {
            return;
        }

        $emps = [
            ['EMP-001', 'Ramesh Kumar', 'Branch Manager', 'Management', '9876500001', 28000],
            ['EMP-002', 'Priya Devi', 'Accountant', 'Accounts', '9876500002', 22000],
            ['EMP-003', 'Suresh Babu', 'Lab Technician', 'Lab', '9876500003', 18000],
            ['EMP-004', 'Anitha R', 'Lab Assistant', 'Lab', '9876500004', 14000],
            ['EMP-005', 'Vijay Anand', 'Godown Supervisor', 'Inventory', '9876500005', 17000],
            ['EMP-006', 'Karthik S', 'Sales Executive', 'Sales', '9876500006', 16000],
            ['EMP-007', 'Meena K', 'Receptionist', 'Front Office', '9876500007', 13000],
            ['EMP-008', 'Bala Murugan', 'Driver', 'Logistics', '9876500008', 15000],
        ];

        $employees = [];
        foreach ($emps as [$code, $name, $designation, $dept, $phone, $salary]) {
            $employees[] = Employee::create([
                'company_id' => $company->id,
                'employee_code' => $code,
                'name' => $name,
                'designation' => $designation,
                'department' => $dept,
                'phone' => $phone,
                'join_date' => Carbon::now()->subMonths(8)->toDateString(),
                'salary' => $salary,
                'status' => 'active',
            ]);
        }

        for ($dayOffset = 34; $dayOffset >= 0; $dayOffset--) {
            $date = Carbon::today()->subDays($dayOffset);
            if ($date->isSunday()) {
                continue;
            }
            foreach ($employees as $idx => $emp) {
                $seed = ($dayOffset * 7 + $idx * 13) % 23;
                if ($seed === 0) {
                    $status = 'absent';
                    $in = null;
                    $out = null;
                } elseif ($seed === 5) {
                    $status = 'leave';
                    $in = null;
                    $out = null;
                } elseif ($seed === 11) {
                    $status = 'half_day';
                    $in = '09:15:00';
                    $out = '13:30:00';
                } else {
                    $status = 'present';
                    $in = '09:00:00';
                    $out = '18:00:00';
                }

                Attendance::create([
                    'company_id' => $company->id,
                    'employee_id' => $emp->id,
                    'attendance_date' => $date->toDateString(),
                    'status' => $status,
                    'check_in' => $in,
                    'check_out' => $out,
                    'notes' => $status === 'leave' ? 'Approved leave' : null,
                ]);
            }
        }
    }

    private function seedLab(): void
    {
        $company = Company::where('code', 'laxmi')->first() ?? Company::first();
        if (! $company || LabReportType::where('company_id', $company->id)->exists()) {
            return;
        }

        $types = [
            [
                'code' => 'CBC', 'name' => 'Complete Blood Count (CBC)', 'sample_type' => 'Blood', 'price' => 450,
                'description' => 'General blood health check',
                'parameters' => [
                    ['Hemoglobin', 'g/dL', '13.0 - 17.0'],
                    ['WBC Count', 'cells/µL', '4000 - 11000'],
                    ['RBC Count', 'million/µL', '4.5 - 5.9'],
                    ['Platelet Count', '/µL', '150000 - 450000'],
                    ['Hematocrit', '%', '40 - 52'],
                ],
            ],
            [
                'code' => 'LIPID', 'name' => 'Lipid Profile', 'sample_type' => 'Blood', 'price' => 750,
                'description' => 'Cholesterol and triglycerides',
                'parameters' => [
                    ['Total Cholesterol', 'mg/dL', '< 200'],
                    ['HDL Cholesterol', 'mg/dL', '> 40'],
                    ['LDL Cholesterol', 'mg/dL', '< 130'],
                    ['Triglycerides', 'mg/dL', '< 150'],
                ],
            ],
            [
                'code' => 'SUGAR', 'name' => 'Blood Sugar Profile', 'sample_type' => 'Blood', 'price' => 300,
                'description' => 'Fasting and post-prandial sugar',
                'parameters' => [
                    ['Fasting Sugar', 'mg/dL', '70 - 100'],
                    ['Post Prandial Sugar', 'mg/dL', '< 140'],
                ],
            ],
            [
                'code' => 'LFT', 'name' => 'Liver Function Test', 'sample_type' => 'Blood', 'price' => 850,
                'description' => 'Liver enzymes and bilirubin',
                'parameters' => [
                    ['SGPT (ALT)', 'U/L', '7 - 56'],
                    ['SGOT (AST)', 'U/L', '10 - 40'],
                    ['Total Bilirubin', 'mg/dL', '0.3 - 1.2'],
                    ['Albumin', 'g/dL', '3.5 - 5.0'],
                ],
            ],
        ];

        $typeModels = [];
        foreach ($types as $t) {
            $type = LabReportType::create([
                'company_id' => $company->id,
                'code' => $t['code'],
                'name' => $t['name'],
                'sample_type' => $t['sample_type'],
                'price' => $t['price'],
                'description' => $t['description'],
                'status' => 'active',
            ]);
            foreach ($t['parameters'] as $i => $p) {
                LabParameter::create([
                    'report_type_id' => $type->id,
                    'name' => $p[0],
                    'unit' => $p[1],
                    'normal_range' => $p[2],
                    'sort_order' => $i,
                ]);
            }
            $typeModels[$t['code']] = $type->load('parameters');
        }

        $samples = [
            ['CBC', 'Ravi Chandran', '9876541001', '34', 'Male', 'Dr. Senthil Kumar', 'completed', 2, [
                'Hemoglobin' => '14.2', 'WBC Count' => '7600', 'RBC Count' => '5.1', 'Platelet Count' => '220000', 'Hematocrit' => '43',
            ]],
            ['LIPID', 'Lakshmi Narayanan', '9876541002', '52', 'Female', 'Dr. Janani', 'completed', 3, [
                'Total Cholesterol' => '212', 'HDL Cholesterol' => '48', 'LDL Cholesterol' => '138', 'Triglycerides' => '165',
            ]],
            ['SUGAR', 'Murugan P', '9876541003', '45', 'Male', 'Dr. Senthil Kumar', 'delivered', 4, [
                'Fasting Sugar' => '118', 'Post Prandial Sugar' => '162',
            ]],
            ['LFT', 'Anand Kumar', '9876541004', '38', 'Male', 'Dr. Ramesh', 'completed', 1, [
                'SGPT (ALT)' => '48', 'SGOT (AST)' => '35', 'Total Bilirubin' => '0.9', 'Albumin' => '4.1',
            ]],
            ['CBC', 'Saranya Devi', '9876541005', '29', 'Female', 'Dr. Janani', 'pending', 0, [
                'Hemoglobin' => null, 'WBC Count' => null, 'RBC Count' => null, 'Platelet Count' => null, 'Hematocrit' => null,
            ]],
            ['SUGAR', 'Kannan M', '9876541006', '61', 'Male', 'Dr. Ramesh', 'delivered', 6, [
                'Fasting Sugar' => '96', 'Post Prandial Sugar' => '128',
            ]],
            ['LIPID', 'Vasanthi S', '9876541007', '47', 'Female', 'Dr. Senthil Kumar', 'pending', 0, [
                'Total Cholesterol' => null, 'HDL Cholesterol' => null, 'LDL Cholesterol' => null, 'Triglycerides' => null,
            ]],
            ['CBC', 'Praveen Raj', '9876541008', '22', 'Male', 'Walk-in', 'completed', 5, [
                'Hemoglobin' => '12.8', 'WBC Count' => '6800', 'RBC Count' => '4.6', 'Platelet Count' => '190000', 'Hematocrit' => '39',
            ]],
        ];

        $count = 0;
        foreach ($samples as [$code, $patient, $phone, $age, $gender, $doctor, $status, $daysAgo, $values]) {
            $count++;
            $type = $typeModels[$code];
            $date = Carbon::today()->subDays($daysAgo);
            $report = LabReport::create([
                'company_id' => $company->id,
                'report_no' => 'LAB/' . $date->format('Y') . '/' . str_pad((string) $count, 4, '0', STR_PAD_LEFT),
                'patient_name' => $patient,
                'patient_phone' => $phone,
                'patient_age' => $age,
                'patient_gender' => $gender,
                'doctor_name' => $doctor,
                'report_type_id' => $type->id,
                'sample_type' => $type->sample_type,
                'collected_at' => $date->toDateString(),
                'reported_at' => $status === 'pending' ? null : $date->toDateString(),
                'status' => $status,
                'total_amount' => $type->price,
                'notes' => null,
            ]);

            foreach ($type->parameters as $i => $param) {
                LabReportResult::create([
                    'lab_report_id' => $report->id,
                    'parameter_name' => $param->name,
                    'value' => $values[$param->name] ?? null,
                    'unit' => $param->unit,
                    'normal_range' => $param->normal_range,
                    'sort_order' => $i,
                ]);
            }
        }
    }

    private function seedProjects(): void
    {
        $company = Company::where('code', 'laxmi')->first() ?? Company::first();
        if (! $company || Project::where('company_id', $company->id)->exists()) {
            return;
        }

        $employees = Employee::where('company_id', $company->id)->pluck('id', 'name');
        $today = Carbon::today();

        $projects = [
            [
                'name' => 'Godown Stock Digitisation',
                'description' => 'Tag lots, verify opening stock and clean item master.',
                'start_date' => $today->copy()->subDays(20)->toDateString(),
                'end_date' => $today->copy()->addDays(15)->toDateString(),
                'allocated_hours' => 80,
                'status' => 'active',
                'priority' => 'high',
                'manager_name' => 'Operations Manager',
                'tasks' => [
                    ['title' => 'Physical stock count', 'assigned_to' => 'Store Keeper', 'priority' => 'high', 'status' => 'done', 'allocated_hours' => 24, 'deadline' => $today->copy()->subDays(5)->toDateString()],
                    ['title' => 'Lot labels and tags', 'assigned_to' => 'Store Keeper', 'priority' => 'medium', 'status' => 'in_progress', 'allocated_hours' => 16, 'deadline' => $today->copy()->addDays(3)->toDateString()],
                    ['title' => 'Item master cleanup', 'assigned_to' => 'Inventory Staff', 'priority' => 'medium', 'status' => 'todo', 'allocated_hours' => 20, 'deadline' => $today->copy()->addDays(10)->toDateString()],
                ],
            ],
            [
                'name' => 'Krish Lab NABL Readiness',
                'description' => 'Update lab report formats, calibration log and sample register.',
                'start_date' => $today->copy()->subDays(10)->toDateString(),
                'end_date' => $today->copy()->addDays(30)->toDateString(),
                'allocated_hours' => 60,
                'status' => 'active',
                'priority' => 'medium',
                'manager_name' => 'Lab Incharge',
                'tasks' => [
                    ['title' => 'Report template check', 'assigned_to' => 'Lab Technician', 'priority' => 'medium', 'status' => 'review', 'allocated_hours' => 12, 'deadline' => $today->copy()->addDays(2)->toDateString()],
                    ['title' => 'Equipment calibration log', 'assigned_to' => 'Lab Technician', 'priority' => 'high', 'status' => 'todo', 'allocated_hours' => 10, 'deadline' => $today->copy()->addDays(7)->toDateString()],
                ],
            ],
            [
                'name' => 'Vendor Ledger Reconciliation',
                'description' => 'Match settlement bills with vendor ledger and clear debit notes.',
                'start_date' => $today->copy()->subDays(45)->toDateString(),
                'end_date' => $today->copy()->subDays(5)->toDateString(),
                'allocated_hours' => 40,
                'status' => 'completed',
                'priority' => 'medium',
                'manager_name' => 'Accounts Manager',
                'tasks' => [
                    ['title' => 'Open debit note review', 'assigned_to' => 'Accountant', 'priority' => 'medium', 'status' => 'done', 'allocated_hours' => 16, 'deadline' => $today->copy()->subDays(15)->toDateString()],
                ],
            ],
        ];

        foreach ($projects as $def) {
            $tasks = $def['tasks'];
            unset($def['tasks']);
            $project = Project::create(array_merge($def, ['company_id' => $company->id]));

            foreach ($tasks as $t) {
                ProjectTask::create(array_merge($t, [
                    'company_id' => $company->id,
                    'project_id' => $project->id,
                    'spent_hours' => 0,
                ]));
            }

            $taskRows = ProjectTask::where('project_id', $project->id)->get();
            foreach ($taskRows as $task) {
                $hours = $task->status === 'done' ? $task->allocated_hours : ($task->status === 'in_progress' ? $task->allocated_hours * 0.4 : 0);
                if ($hours <= 0) {
                    continue;
                }
                Timesheet::create([
                    'company_id' => $company->id,
                    'project_id' => $project->id,
                    'task_id' => $task->id,
                    'employee_id' => $employees->first() ?: null,
                    'work_date' => $today->copy()->subDays(2)->toDateString(),
                    'hours' => round($hours, 2),
                    'description' => 'Work on: ' . $task->title,
                ]);
                $task->update(['spent_hours' => round($hours, 2)]);
            }
        }
    }

    private function seedLabExtras(): void
    {
        $company = Company::where('code', 'laxmi')->first() ?? Company::first();
        if (! $company) {
            return;
        }
        $cid = $company->id;

        if (! LabCustomer::where('company_id', $cid)->exists()) {
            foreach ([
                ['Ravi Chandran', '9876541001', 'ravi@example.com', 'Male', '34', 'Chennai', 'Regular patient'],
                ['Lakshmi Narayanan', '9876541002', 'lakshmi@example.com', 'Female', '52', 'Chennai', ''],
                ['Murugan P', '9876541003', 'murugan@example.com', 'Male', '45', 'Coimbatore', ''],
                ['Saranya Devi', '9876541005', 'saranya@example.com', 'Female', '29', 'Chennai', ''],
            ] as $c) {
                LabCustomer::create(['company_id' => $cid, 'name' => $c[0], 'phone' => $c[1], 'email' => $c[2], 'gender' => $c[3], 'age' => $c[4], 'address' => $c[5], 'notes' => $c[6]]);
            }
        }

        if (! LabEnquiry::where('company_id', $cid)->exists()) {
            foreach ([
                ['Suresh Kumar', '9876501111', 'suresh@example.com', 'Full body checkup price', 'Need details about full body health package.', 'website', 'new'],
                ['Divya R', '9876502222', 'divya@example.com', 'Home sample collection', 'Can you collect blood sample at home?', 'website', 'follow_up'],
                ['Karthik S', '9876503333', null, 'Diabetes test', 'Booked sugar profile test.', 'walk_in', 'converted'],
                ['Meena K', '9876504444', null, 'Thyroid test', 'Asked about thyroid test cost.', 'phone', 'new'],
            ] as $e) {
                LabEnquiry::create(['company_id' => $cid, 'name' => $e[0], 'phone' => $e[1], 'email' => $e[2], 'subject' => $e[3], 'message' => $e[4], 'source' => $e[5], 'status' => $e[6]]);
            }
        }

        if (! LabStaff::where('company_id', $cid)->exists()) {
            foreach ([
                ['Dr. Senthil Kumar', 'senthil@chendurfoods.com', '9876511111', 'Lab Admin', 'active'],
                ['Anitha M', 'anitha@chendurfoods.com', '9876522222', 'Lab Technician', 'active'],
                ['Vignesh R', 'vignesh@chendurfoods.com', '9876533333', 'Receptionist', 'active'],
            ] as $st) {
                LabStaff::create(['company_id' => $cid, 'name' => $st[0], 'email' => $st[1], 'phone' => $st[2], 'role' => $st[3], 'status' => $st[4]]);
            }
        }

        if (! LabInvoice::where('company_id', $cid)->exists()) {
            $reports = LabReport::where('company_id', $cid)->whereIn('status', ['completed', 'delivered'])->limit(4)->get();
            $n = 1;
            foreach ($reports as $r) {
                $sub = (float) $r->total_amount;
                LabInvoice::create([
                    'company_id' => $cid,
                    'invoice_no' => 'LAB-INV-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT),
                    'lab_report_id' => $r->id,
                    'customer_name' => $r->patient_name,
                    'customer_phone' => $r->patient_phone,
                    'invoice_date' => $r->reported_at ?: now()->toDateString(),
                    'subtotal' => $sub,
                    'discount' => 0,
                    'gst_rate' => 0,
                    'gst_amount' => 0,
                    'total' => $sub,
                    'payment_status' => $n % 2 === 0 ? 'paid' : 'unpaid',
                    'is_custom' => false,
                    'items' => json_encode([['name' => 'Lab service - ' . ($r->report_no ?: 'Report'), 'qty' => 1, 'rate' => $sub, 'amount' => $sub]]),
                ]);
                $n++;
            }
        }

        LabSetting::firstOrCreate(
            ['company_id' => $cid],
            [
                'lab_name' => 'Chendur Foods',
                'tagline' => 'Accurate diagnostics with care',
                'phone' => '+91 98765 43210',
                'email' => 'lab@chendurfoods.com',
                'address' => '12, Main Road, Chennai, Tamil Nadu',
                'gstin' => '',
                'report_prefix' => 'LAB',
                'report_footer' => 'This report is for clinical reference only. Please consult your doctor.',
                'hero_title' => 'Chendur Foods - Trusted Diagnostics',
                'hero_subtitle' => 'Blood tests, health packages and fast digital reports',
                'about_text' => 'We provide accurate lab testing with modern equipment and experienced technicians.',
                'cms_phone' => '+91 98765 43210',
                'cms_email' => 'care@chendurfoods.com',
            ]
        );
    }
}
