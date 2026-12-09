# Laravel Database Seeders

This folder contains Laravel seeder files to populate your database with initial data from your SQL dumps.

## Contents

- **10 seeder classes** - One for each table with data
- **DatabaseSeeder.php** - Main seeder file that calls all other seeders
- **Total records**: 1,401 records across all tables

## Seeder Files

| Seeder | Table | Records |
|--------|-------|---------|
| AccountTierChecklistsSeeder | account_tier_checklists | 4 |
| AccountTypesSeeder | account_types | 79 |
| AccountTypeMainsSeeder | account_type_mains | 5 |
| CashFlowTypesSeeder | cash_flow_types | 6 |
| ExpenseTypesSeeder | expense_types | 1 |
| SavingsTransactionTypesSeeder | savings_transaction_types | 8 |
| AccountGlMappingsSeeder | account_gl_mappings | 54 |
| ChartOfAccountsSeeder | chart_of_accounts | 1,193 |
| LoanProductsSeeder | loan_products | 25 |
| SavingsProductsSeeder | savings_products | 26 |

## How to Use

### Option 1: Run All Seeders at Once

1. Copy all files from this `seeders` folder to your Laravel project's `database/seeders/` directory

2. Run all seeders:
   ```bash
   php artisan db:seed
   ```

### Option 2: Run Individual Seeders

Run specific seeders one at a time:

```bash
php artisan db:seed --class=AccountTypesSeeder
php artisan db:seed --class=ChartOfAccountsSeeder
php artisan db:seed --class=LoanProductsSeeder
# etc...
```

### Option 3: Run Seeders with Migrations

```bash
php artisan migrate --seed
```

**🚫 Never run `migrate:fresh` on this project.** It is not merely "use with caution"
here — it is unrecoverable. `migrate:fresh` drops every table, and this repo's
migrations cannot put them back: the 67 files in `database/migrations` hold only 24
`Schema::create` calls against a ~145-table schema, with no `create_users_table` and
no `database/schema/*.sql` baseline. The schema originates from a database dump and
the migrations only apply increments on top of it. Running `migrate:fresh` therefore
drops the database and then dies on the first migration that touches `users`, leaving
you with two tables and a restore from dump as the only way back.

Use `php artisan migrate --seed`, which applies pending migrations without dropping
anything.

## Important Notes

### 1. Order Matters

The seeders are ordered in `DatabaseSeeder.php` to respect dependencies. If you run individual seeders, make sure to run them in this order:
1. AccountTypeMainsSeeder
2. AccountTypesSeeder
3. AccountTierChecklistsSeeder
4. CashFlowTypesSeeder
5. ExpenseTypesSeeder
6. ChartOfAccountsSeeder
7. AccountGlMappingsSeeder
8. LoanProductsSeeder
9. SavingsProductsSeeder
10. SavingsTransactionTypesSeeder

### 2. Tables Must Exist First

Make sure you've run your migrations before seeding:
```bash
php artisan migrate
php artisan db:seed
```

### 3. Duplicate Records

If you run the seeders multiple times, you may get duplicate record errors. To avoid this:

**Option A**: Clear just the tables these seeders own, then re-seed. (Do **not** reach
for `migrate:fresh` — see Option 3 above for why it cannot be undone on this project.)
```bash
php artisan db:seed --class=SavingsProductsSeeder
```

**Option B**: Truncate tables before seeding:
```bash
php artisan db:wipe
php artisan migrate
php artisan db:seed
```

**Option C**: Add truncation to individual seeders (modify the seeder files):
```php
DB::table('table_name')->truncate();
DB::table('table_name')->insert([...]);
```

### 4. Large Datasets

The `ChartOfAccountsSeeder` contains 1,193 records. This is fine for most environments, but if you encounter memory issues:

- Increase PHP memory limit: `php -d memory_limit=512M artisan db:seed`
- Or split the seeder into smaller chunks

### 5. JSON Data

Some tables (like `account_tier_checklists`) contain JSON data in text/longtext columns. The seeders properly escape this data with backslashes for PHP strings.

## What Was Converted

✅ **All data types** - Strings, numbers, NULL values, dates, JSON
✅ **Special characters** - Properly escaped for PHP
✅ **NULL values** - Correctly represented as `null` in PHP
✅ **JSON fields** - Escaped and preserved with proper formatting
✅ **Timestamps** - Created_at, updated_at fields included

## Customization

### Adding More Data

If you need to add more seed data:

1. Create a new seeder: `php artisan make:seeder YourTableSeeder`
2. Add your data in the same format
3. Register it in `DatabaseSeeder.php`

### Modifying Existing Seeders

You can edit any seeder file to:
- Add more records
- Modify existing data
- Add conditional logic
- Use factories or Faker for dynamic data

Example:
```php
public function run(): void
{
    // Add conditional seeding
    if (app()->environment('local')) {
        DB::table('your_table')->insert([...]);
    }
}
```

## Testing

After seeding, verify your data:

```bash
# Check record counts
php artisan tinker
>>> DB::table('account_types')->count();
>>> DB::table('chart_of_accounts')->count();
```

## Troubleshooting

**Error: Class not found**
- Make sure all seeder files are in `database/seeders/`
- Check that the namespace is `Database\Seeders`

**Error: Table doesn't exist**
- Run migrations first: `php artisan migrate`

**Error: Duplicate entry**
- Tables already have data. Truncate the affected tables and re-run the seeder — do
  not use `migrate:fresh`, which destroys the schema irrecoverably on this project

**Error: Memory limit exceeded**
- Increase PHP memory: `php -d memory_limit=512M artisan db:seed`
- Or split large seeders into smaller chunks

## Production Use

For production environments:

1. **Review data first** - Make sure all seeded data is appropriate for production
2. **Backup database** - Always backup before seeding production
3. **Use transactions** - Consider wrapping seeders in transactions for safety
4. **Test in staging** - Run seeders in staging environment first

## Support

These seeders were automatically generated from your SQL dumps. The data has been parsed and converted to Laravel's seeder format. All special characters, JSON data, and NULL values have been properly handled.

If you encounter any issues with specific records, you can manually edit the seeder files to correct them.
