# Bank Statement Extraction API

Standalone deterministic statement parser for `csv`, `xlsx`, and text-based `pdf` uploads.

## Endpoint

- Method: `POST`
- URL: `/api/bank-statements/extract`
- Header: `X-Statement-Parser-Key: <STATEMENT_PARSER_API_KEY>`
- Content-Type: `multipart/form-data`

## Form Fields

- `file` required: upload a `csv`, `xlsx`, or `pdf`
- `sheet_name` optional: target worksheet name for `xlsx`
- `header_row` optional: 1-based row number to force the header row
- `has_header` optional: `true` by default

## Sample Postman Request

1. Method: `POST`
2. URL: `http://localhost/api/bank-statements/extract`
3. Headers:
   - `X-Statement-Parser-Key: your-shared-secret`
4. Body:
   - `form-data`
   - `file`: attach a statement file
   - `sheet_name`: optional
   - `header_row`: optional
   - `has_header`: optional

## Success Shape

```json
{
  "status": "success",
  "message": "Statement extracted successfully",
  "data": {
    "file_type": "csv",
    "metadata": {
      "original_filename": "statement.csv",
      "mime_type": "text/csv"
    },
    "transactions": [
      {
        "date": "2026-01-02",
        "narration": "TRANSFER FROM ACME LTD",
        "credit": 150000.00,
        "debit": 0,
        "balance": 225000.00
      }
    ],
    "diagnostics": {
      "detected_header_row_index": 1,
      "matched_columns": {
        "date": { "index": 0, "header": "Date" }
      },
      "total_rows_scanned": 10,
      "total_transactions_returned": 8,
      "skipped_row_count": 2,
      "skipped_row_reasons_sample": []
    }
  }
}
```

## Notes

- PDF support targets digitally generated PDFs with extractable text.
- Scanned image PDFs are out of scope for this endpoint.
- The endpoint is intentionally isolated from `CreditAssessmentService`.
