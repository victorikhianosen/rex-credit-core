# Laravel Migrations from banker4 Database

This folder contains 125 Laravel migration files converted from your SQL dump.

## Contents

- **124 table creation migrations** - One for each table in your database
- **1 foreign key migration** - Adds all foreign key constraints after tables are created

## File Naming Convention

All migrations are prefixed with `2024_01_01_` followed by a sequential number to ensure proper execution order:

- `2024_01_01_000001` through `2024_01_01_000124` - Table creation migrations
- `2024_01_01_999999` - Foreign key constraints (runs last)

## How to Use

### Option 1: Copy to Laravel Project

1. Copy all files from this `migrations` folder to your Laravel project's `database/migrations/` directory
2. Run the migrations:
   ```bash
   php artisan migrate
   ```

### Option 2: Import to Laravel Cloud

If you're using Laravel Cloud with the MySQL public endpoint enabled:

1. Place these migration files in your project's `database/migrations/` directory
2. Push your code to Laravel Cloud
3. Run migrations via the Laravel Cloud dashboard or SSH:
   ```bash
   php artisan migrate
   ```

## What Was Converted

✅ **All column types** - varchar, text, int, bigint, decimal, enum, date, datetime, timestamp, etc.
✅ **Nullability** - Nullable and non-nullable columns
✅ **Default values** - Including string, numeric, and CURRENT_TIMESTAMP defaults
✅ **Unsigned integers** - Properly converted to unsignedBigInteger() and unsignedInteger()
✅ **Timestamps** - created_at, updated_at automatically handled with timestamps()
✅ **Soft deletes** - deleted_at columns handled with softDeletes()
✅ **Foreign keys** - All foreign key relationships with onDelete/onUpdate actions
✅ **Primary keys** - Auto-increment IDs handled with id()

## Important Notes

1. **Foreign keys are separate**: The foreign key constraints are in the last migration file (`2024_01_01_999999_add_foreign_keys.php`) to ensure all tables exist before creating relationships.

2. **Original engines ignored**: The original SQL used both InnoDB and MyISAM engines. Laravel migrations default to InnoDB, which is recommended for most cases.

3. **JSON columns**: Columns marked as `longtext` with JSON check constraints have been converted to `longText()` type. You may want to change these to `json()` type if they store JSON data.

4. **Indexes not included**: The SQL dump's KEY and INDEX definitions were not automatically converted. You may need to add indexes manually for performance optimization using:
   ```php
   $table->index('column_name');
   $table->unique('column_name');
   ```

5. **Review before running**: Always review generated migrations before running them in production. Some edge cases may need manual adjustment.

## Tables Included

This migration includes all 124 tables from your banker4 database including:
- User and authentication tables (users, staffs, permissions, roles)
- Borrower management (borrowers, borrowers_group, guarantors)
- Loan management (loans, loan_applications, loan_products, loan_schedule)
- Savings and deposits (savings, savings_products, fixed_deposits)
- Financial operations (chart_of_accounts, journals, transactions)
- And many more...

## Troubleshooting

**Migration fails**: Check the error message. You may need to:
- Ensure the database user has proper permissions
- Check for naming conflicts with existing tables
- Verify column data types are supported by your MySQL version

**Foreign key errors**: Ensure all referenced tables exist and have the correct primary key columns.

**Performance**: For large databases, consider running migrations in batches or adding indexes after initial table creation.

## Support

These migrations were automatically generated from your SQL dump. While most conversions are accurate, complex SQL features may require manual adjustment. Always test in a development environment first!
