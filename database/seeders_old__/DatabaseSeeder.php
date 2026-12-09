<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // \App\Models\User::factory(10)->create();

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
        foreach (
            [
                "Admin",
                "Branch Manager",
                "Loan Officer",
                "Teller",
                "Collector",
            ] as $role
        ) {
            if (!Role::where("role_name", $role)->first()) {
                Role::create([
                    "role_name" => $role,
                    "permissions" => $role === "Admin" ? "all" : "",
                    // Only Admin gets 'all' permissions, others rely on pivot table
                ]);
            }
        }

        // seeding permissions
        $permissions = [
            // Loans
            [
                "name" => "loans",
                "description" => [
                    "Processing Loans",
                    "Open Loans",
                    "Current Loans",
                    "Due Today Loans",
                    "Missed Repayment Loans",
                    "Arrears Loans",
                    "Past Maturity Loans",
                    "Restructured Loans",
                    "Fully Paid Loans",
                    "Defaulted Loans",
                    "Credit Counseling Loans",
                    "Collection Agency Loans",
                    "Sequestrate Loans",
                    "Debt Review Loans",
                    "Fraud Loans",
                    "Investigation Loans",
                    "Legal Loans",
                    "Write-Off Loans",
                    "Denied Loans",
                    "Not Taken Up Loans",
                ],
            ],
            // Repayments
            [
                "name" => "repayments",
                "description" => [
                    "Processing Loans",
                    "Open Loans",
                    "Current Loans",
                    "Due Today Loans",
                    "Missed Repayment Loans",
                    "Arrears Loans",
                    "Past Maturity Loans",
                    "Restructured Loans",
                    "Fully Paid Loans",
                    "Defaulted Loans",
                    "Credit Counseling Loans",
                    "Collection Agency Loans",
                    "Sequestrate Loans",
                    "Debt Review Loans",
                    "Fraud Loans",
                    "Investigation Loans",
                    "Legal Loans",
                    "Write-Off Loans",
                    "Denied Loans",
                    "Not Taken Up Loans"
                ],
            ],
            // Savings Accounts
            [
                "name" => "savings accounts",
                "description" => [
                    "Active",
                    "Zero Balance",
                    "Overdrawn",
                    "Closed"
                ],
            ],
            // Savings Transactions
            [
                "name" => "savings transactions",
                "description" => [
                    "Active",
                    "Zero Balance",
                    "Overdrawn",
                    "Closed"
                ],
            ],
            // Borrowers
            [
                "name" => "borrowers",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Approve",
                    "Reject",
                    "Export",
                    "Import",
                    "Upload Documents"
                ],
            ],
            // Borrower Groups
            [
                "name" => "borrower groups",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete",
                    "Add Members",
                    "Remove Members"
                ],
            ],
            // Staff
            [
                "name" => "staff",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Assign Role",
                    "Reset Password",
                    "View Audit Logs"
                ],
            ],
            // Staff Roles & Permissions
            [
                "name" => "staff roles",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete",
                    "Assign Permissions",
                    "View Permissions"
                ],
            ],
            // Accounting - Chart of Accounts
            [
                "name" => "chart of accounts",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete",
                    "View Details",
                    "Reconcile"
                ],
            ],
            // Accounting - Journals
            [
                "name" => "journals",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Post",
                    "Unpost",
                    "Print"
                ],
            ],
            // Accounting - GL Mappings
            [
                "name" => "gl mappings",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete",
                    "Configure"
                ],
            ],
            // Accounting - Trial Balance
            [
                "name" => "trial balance",
                "description" => [
                    "View All",
                    "Generate Report",
                    "Export",
                    "Print"
                ],
            ],
            // Expenses
            [
                "name" => "expenses",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Approve",
                    "Reject"
                ],
            ],
            // Expense Types
            [
                "name" => "expense types",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete"
                ],
            ],
            // Assets
            [
                "name" => "assets",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Depreciate",
                    "Retire",
                    "Transfer"
                ],
            ],
            // Asset Types
            [
                "name" => "asset types",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete"
                ],
            ],
            // Investors
            [
                "name" => "investors",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "View Transactions"
                ],
            ],
            // Investor Accounts
            [
                "name" => "investor accounts",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "View Balance"
                ],
            ],
            // Fixed Deposits
            [
                "name" => "fixed deposits",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Mature",
                    "Renew",
                    "Approve"
                ],
            ],
            // Treasury Bills
            [
                "name" => "treasury bills",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Mature",
                    "Approve"
                ],
            ],
            // Collateral
            [
                "name" => "collateral",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Release",
                    "Register",
                    "Inspect"
                ],
            ],
            // Collateral Types
            [
                "name" => "collateral types",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete"
                ],
            ],
            // Billing
            [
                "name" => "billing",
                "description" => [
                    "View All",
                    "Create Invoice",
                    "View",
                    "Edit",
                    "Delete",
                    "Send",
                    "Mark Paid",
                    "Generate Report"
                ],
            ],
            // Payroll
            [
                "name" => "payroll",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Process",
                    "Approve",
                    "Generate Report"
                ],
            ],
            // Collections
            [
                "name" => "collections",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Assign Collector",
                    "View Progress",
                    "Mark Collected"
                ],
            ],
            // Inter-bank Transfers
            [
                "name" => "inter bank transfers",
                "description" => [
                    "View All",
                    "Create",
                    "View",
                    "Edit",
                    "Delete",
                    "Approve",
                    "Initiate",
                    "View Status"
                ],
            ],
            // Custom Fields
            [
                "name" => "custom fields",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete",
                    "Configure"
                ],
            ],
            // Calendar / Events
            [
                "name" => "calendar",
                "description" => [
                    "View All",
                    "Create Event",
                    "Edit Event",
                    "Delete Event",
                    "View My Events"
                ],
            ],
            // API Settings
            [
                "name" => "api settings",
                "description" => [
                    "View All",
                    "Create Key",
                    "Edit",
                    "Delete Key",
                    "View Logs",
                    "Configure Webhooks"
                ],
            ],
            // Email Templates
            [
                "name" => "email",
                "description" => [
                    "View All",
                    "Create Template",
                    "Edit Template",
                    "Delete Template",
                    "Send Test",
                    "View Logs"
                ],
            ],
            // SMS
            [
                "name" => "sms",
                "description" => [
                    "View All",
                    "Send Message",
                    "View Logs",
                    "Configure Settings"
                ],
            ],
            // Account Settings
            [
                "name" => "account settings",
                "description" => [
                    "View All",
                    "Edit Company Info",
                    "Edit Branches",
                    "Edit Integrations",
                    "View Logs"
                ],
            ],
            // Branches
            [
                "name" => "branches",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete",
                    "View Details"
                ],
            ],
            // Loan Products
            [
                "name" => "loan products",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete",
                    "Configure"
                ],
            ],
            // Savings Products
            [
                "name" => "savings products",
                "description" => [
                    "View All",
                    "Create",
                    "Edit",
                    "Delete",
                    "Configure"
                ],
            ],
            // Reports
            [
                "name" => "reports",
                "description" => [
                    "View All",
                    "Generate Loan Report",
                    "Generate Savings Report",
                    "Generate Financial Report",
                    "Export Data",
                    "Print Report"
                ],
            ],
            // Files & Documents
            [
                "name" => "files",
                "description" => [
                    "View All",
                    "Upload",
                    "Delete",
                    "Download",
                    "Share",
                    "Manage Folders"
                ],
            ],
        ];

        foreach ($permissions as $permission) {
            $name = $permission["name"];
            $descriptions = $permission["description"];
            foreach ($descriptions as $desc) {
                $d = str_replace(["-", " ", "`"], "_", $desc);
                $n = str_replace(["-", " ", "`"], "_", $name);
                $d = strtolower($n . "_" . $d);
                if (!Permission::where("value", $d)->first()) {
                    Permission::create([
                        "name" => strtolower($name),
                        "description" => $desc,
                        "value" => $d
                    ]);
                }
            }
        }

        $this->call(SecurityQuestionSeeder::class);
    }
}
