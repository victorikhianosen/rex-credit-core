# Credit Assessment Memo Feature

## Overview

The Credit Assessment Memo feature automatically generates comprehensive credit analysis documents for loan applications using AI-powered document analysis and data extraction.

## Features

- **Automated Memo Generation**: Generates structured credit assessment memos from loan application data
- **Document Analysis**: Extracts information from uploaded documents (PDFs, images)
- **AI-Powered**: Uses OpenAI's GPT models to analyze and structure credit information
- **Comprehensive Analysis**: Includes transaction summary, business overview, cashflow analysis, risk assessment, and recommendations

## Configuration

### Required Environment Variables

Add the following to your `.env` file:

```env
# OpenAI Configuration for Credit Assessment Memo
OPENAI_API_KEY=your_openai_api_key_here
OPENAI_MODEL=gpt-4o-mini  # Optional, defaults to gpt-4o-mini
```

### Optional Dependencies

For enhanced document text extraction:

- **pdftotext**: For extracting text from PDF documents
- **tesseract**: For OCR (Optical Character Recognition) from images

Install on macOS:

```bash
brew install poppler tesseract
```

Install on Ubuntu/Debian:

```bash
sudo apt-get install poppler-utils tesseract-ocr
```

## How It Works

### 1. Loan Application Submission

When a loan application is submitted via the `/apply-rexcredit` endpoint:

- Borrower information is collected
- Documents are uploaded (ID, passport, bank statements, etc.)
- Application data is stored

### 2. Automatic Memo Generation

After the loan application is created:

- Document text is extracted using OCR/PDF parsing
- Application data is structured and formatted
- OpenAI API is called with:
    - Applicant information
    - Business details
    - Loan details
    - Document summaries
    - Document images (for visual analysis)

### 3. Memo Structure

The generated memo includes:

- **Transaction Summary**: Obligor name, facility type, loan amount, tenor, pricing, purpose
- **Obligor & Business Overview**: Business description, key directors, experience
- **Transaction & Cashflow Analysis**: Contract value, execution plan, projected cashflows
- **Security & Credit Enhancements**: Collateral, guarantees, equity contribution
- **Key Risks & Mitigations**: Identified risks with mitigation strategies
- **Credit Scorecard Outcome**: Total score, risk grade, policy compliance
- **Recommendation**: Recommended amount, conditions, monitoring requirements
- **Approval & Sign-Off**: Prepared by, reviewed by, approval status

### 4. Viewing the Memo

Credit department staff can:

- View the memo from the loan applications list (Memo button)
- Access the memo at `/credit-assessment-memo/{loanApplicationId}`
- Print or export the memo

## Access Control

The Credit Assessment Memo button is only visible to:

- Credit Department staff
- Credit Manager role

## Technical Implementation

### Routes

```php
Route::get('/credit-assessment-memo/{loanApplicationId}', [UserController::class, 'viewCreditAssessmentMemo']);
```

### Key Methods

#### `generateCreditAssessmentMemo(array $applicationData)`

Generates the credit assessment memo using OpenAI API.

- **Input**: Structured application data including documents
- **Output**: Array containing structured memo data or raw text
- **Model**: Configurable via `OPENAI_MODEL` env variable

#### `viewCreditAssessmentMemo($loanApplicationId)`

Retrieves and displays the saved credit assessment memo.

- **Input**: Loan application ID
- **Output**: Rendered view with memo data

#### `prepareDocumentInputs(array $filePaths, array $otherDocuments)`

Prepares document summaries and images for AI analysis.

- Extracts text from PDFs and images
- Creates document summaries
- Encodes images as base64 data URLs

## Database Storage

Credit assessment memos are stored in the `loan_applications` table:

- **Field**: `data` (JSON)
- **Key**: `credit_assessment_memo`
- **Type**: Array with structured memo data

## View Template

Location: `resources/views/credit_assessment_memo.blade.php`

- Responsive design
- Print-friendly layout
- Professional styling
- Displays all memo sections

## Error Handling

- Gracefully handles missing OpenAI API key
- Continues application processing even if memo generation fails
- Logs generation errors for debugging
- Shows "No credit assessment memo available" if memo is not generated

## Security Considerations

- API keys should never be committed to version control
- Route should be protected with appropriate middleware
- Only authorized staff can view memos
- Sensitive borrower information is handled securely

## Future Enhancements

- Manual editing of generated memos
- Version history tracking
- Customizable memo templates
- Batch generation for multiple applications
- Integration with credit scoring systems
- Export to PDF functionality
- Email distribution to credit committee

## Troubleshooting

### Memo Not Generated

1. Check if `OPENAI_API_KEY` is set in `.env`
2. Verify OpenAI API key has sufficient credits
3. Check application logs for errors
4. Ensure documents are properly uploaded

### Text Not Extracted from Documents

1. Install `pdftotext` for PDF support
2. Install `tesseract` for image OCR
3. Check file permissions in storage directory
4. Verify supported file formats (PDF, JPG, PNG)

### Permission Issues

1. Clear application cache: `php artisan cache:clear`
2. Verify user role assignments
3. Check middleware configuration
