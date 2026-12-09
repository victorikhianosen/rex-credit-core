<?php

namespace App\Http\Controllers;

use App\Models\LoanApplication;
use App\Models\CreditScore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CreditRuleController extends Controller
{
    public function edit()
    {
        $rules = json_decode(Storage::get('credit_rule.json'), true);
        // dd($rules);
        if (!$rules) {
            return redirect()->back()->withErrors(['error' => 'Credit rules configuration not found.']);
        }
        return view('admin.credit_rule.edit', compact('rules'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'rules' => 'required|array',
            'rules.*.key' => 'required|string',
            'rules.*.condition' => 'required|string',
            'rules.*.score' => 'required|numeric',
            'score_thresholds.low' => 'required|numeric',
            'score_thresholds.medium' => 'required|numeric',
            'score_thresholds.high' => 'required|numeric',
        ]);

        // Overwrite file
        Storage::put('credit_rule.json', json_encode($validated, JSON_PRETTY_PRINT));

        return redirect()->back()->with('success', 'Credit rules updated successfully!');
    }


    public function calculateScore(array $applicantData): array
    {
        $rules = json_decode(Storage::get('credit_rule.json'), true);
        $score = 0;
        $breakdown = [];

        foreach ($rules['rules'] as $rule) {
            $value = data_get($applicantData, $rule['key']);
            // dd($value, $rule['condition'], $rule['key']);
            $passed = $this->evaluateCondition($value, $rule['condition']);

            if ($passed) {
                $score += $rule['score'];
                $breakdown[] = ['rule' => $rule['key'], 'score' => $rule['score']];
            }
        }

        $riskLevel = match (true) {
            $score >= $rules['score_thresholds']['low'] => 'low',
            $score >= $rules['score_thresholds']['medium'] => 'medium',
            default => 'high',
        };

        return compact('score', 'riskLevel', 'breakdown');
    }


    public function assessLoan(Request $request, $loanApplicationId)
    {

        // dd($loanApplicationId);
        $data = LoanApplication::findOrFail(base64_decode($loanApplicationId))->toArray();
        //calcuate age based on date of birth
        $data['age'] = (int) now()->diffInYears($data['dob'], true);
        //check if age is less than 18
        if ($data['age'] < 18) {
            // return redirect()->back()->with('error', 'Applicant must be at least 18 years old.');
        }

        $data['monthly_income'] = $data['net_pay'] ?? 0; 
        //make sure he is employed and working for more than 1 year in that organizatino 
        $data['employment_type'] = $data['employment_type'] !='' ? 'employed' : 'unemployed'; // Default to unemployed if not set
        $data['employment_date'] = $data['employment_date'] ?? now()->subYear(); // Default to 1 year ago if not set
        $data['employment_status'] = ($data['employment_type'] === 'employed' && (int) now()->diffInYears($data['employment_date'], true) >= 1) ? 'employed' : 'unemployed';

        //let's get credit_history_length
        $data['credit_history_length'] = 1; //get it from Credit Buruea api // Assuming credit history length is based on age
        
        $data['debt_to_income_ratio'] = 0.3; //get it from Mono bank statement api // Assuming a default value for debt to income ratio
        $data['number_of_existing_loans'] = 1; //get it from Credit Buruea api 
        $data['repayment_history_score'] = 700; //get it from Credit Buruea api 
        $data['collateral_value'] = 500000; //get it from the loan application
        $data['bank_inflow_last_3_months'] = 500000; //get it from the loan application
        $data['credit_bureau_score'] = 500; //get it from the loan application
        $data['is_bvn_blacklisted'] = false; //get it from the loan application
        $data['number_of_loans'] = 0; //get it from the loan application


        //check bvn and nin verification
        $errors = [];

        if (!$data['bvn_verified'] || !$data['nin_verified']) {
            $errors[] = '❌ BVN or NIN not verified.';
        }

        if ($data['loan_amount'] > ($data['monthly_income'] * 0.5)) {
            $errors[] = '❌ Loan amount exceeds 50% of monthly income.';
        }

        if ($data['debt_to_income_ratio'] > 0.4) {
            $errors[] = '❌ Debt-to-income ratio exceeds 40%.';
        }

        if ($data['number_of_existing_loans'] > 3) {
            $errors[] = '❌ Number of existing loans exceeds the allowed limit (3).';
        }

        if ($data['repayment_history_score'] < 600) {
            $errors[] = '❌ Repayment history score is below the minimum threshold (600).';
        }

        if ($data['collateral_value'] < ($data['loan_amount'] * 0.5)) {
            $errors[] = '❌ Collateral value is less than 50% of the requested loan amount.';
        }

        // If there are any errors, return them as a formatted list
        if (!empty($errors)) {
            return redirect()->back()->with('error', "Loan eligibility check failed:\n\n" . implode("\n", $errors));
        }



        // Load the credit rules from the JSON file
        $rules = json_decode(Storage::get('credit_rule.json'), true);
        if (!$rules) {
             return redirect()->back()->with('error', 'Credit rules configuration not found.');
        }
     

        $result = $this->calculateScore($data);
    
        $decision = 'approved'; // Default decision
        if ($result['riskLevel'] === 'high') {
            $decision = 'rejected';
        } elseif ($result['riskLevel'] === 'medium') {
            $decision = 'review'; // Requires further review
        }
        // Save the credit score and decision to the database
        $applicationId = LoanApplication::findOrFail(base64_decode($loanApplicationId));
        CreditScore::updateOrCreate(
            ['loan_application_id' => $applicationId->id], // Search criteria
            [
                'credit_score' => $result['score'],
                'risk_level' =>  $result['riskLevel'],
                'rule_breakdown' => json_encode($result['breakdown']),
                'recommendation' => $decision,
                'metadata' => json_encode($rules)
            ]
        );

       

        // dd($breakdown, $decision, $result['score'], $result['riskLevel']);
        // Prepare the response message
        if ($decision === 'rejected') {
            return redirect()->back()->with('error',
                "Loan application rejected due to high risk level.\n\n" .
                
                "• Decision: " . strtoupper(ucwords($decision)) . "\n" .
                "• Credit Score: {$result['score']}\n" .
                "• Risk Level: {$result['riskLevel']}\n\n"
            );
        }
        if ($decision === 'review') {
            return redirect()->back()->with(
                'error',
                "Loan application requires further review.\n\n" .
                   
                    "• Decision: " . strtoupper(ucwords($decision)) . "\n" .
                    "• Credit Score: {$result['score']}\n" .
                    "• Risk Level: {$result['riskLevel']}\n\n"
            );
        }
        // If the decision is approved, return a success message
     
        return redirect()->back()->with(
            'success',
            "Loan application assessed successfully.\n\n" .
                
                "• Decision: " . strtoupper(ucwords($decision)) . "\n" .
                "• Credit Score: {$result['score']}\n" .
                "• Risk Level: {$result['riskLevel']}\n\n" 
        );
        // Return the result as a JSON response

        // return response()->json([
        //     'credit_score' =>,
        //     'decision' => $result['decision']
        // ]);

    }



    private function evaluateCondition($value, $condition): bool
    {
        // This is a simple evaluator. You can expand it to handle more complex conditions.
        if (is_null($value)) {
            return false; // If value is null, condition fails
        }
        // Handle simple numeric conditions
        if (preg_match('/^([<>]=?|=|!=)\s*(\d+(\.\d+)?)$/', $condition, $matches)) {
            $operator = $matches[1];
            $threshold = (float)$matches[2];

            switch ($operator) {
                case '>':
                    return $value > $threshold;
                case '>=':
                    return $value >= $threshold;
                case '<':
                    return $value < $threshold;
                case '<=':
                    return $value <= $threshold;
                case '=':
                    return $value == $threshold;
                case '!=':
                    return $value != $threshold;
            }
        }
        // Handle simple arithmetic conditions
        $condition = trim($condition);
        if (strpos($condition, ' ') === false) {
            // If condition is a single number, compare directly
            return $value == $condition;
        }
        // If condition is an arithmetic expression, evaluate it
        $condition = str_replace(' ', '', $condition); // Remove spaces for eval
        // Ensure the condition is safe to evaluate
        if (preg_match('/^[\d+\-*\/().]+$/', $condition) === 0) {
            return false; // Invalid condition format
        }
        // Evaluate the condition
        // Note: Using eval can be dangerous if the input is not controlled.
        // Ensure that the value is numeric before evaluating
        if (!is_numeric($value)) {
            return false; // If value is not numeric, condition fails
        }
        // If the value is numeric, we can safely evaluate the condition
        $condition = str_replace('x', $value, $condition); // Replace 'x' with the value
        $condition = str_replace('X', $value, $condition); // Replace 'X' with the value
        $condition = str_replace('value', $value, $condition); // Replace 'value' with the value
        $condition = str_replace('VALUE', $value, $condition); // Replace 'VALUE' with the value
       
        if (is_numeric($value)) {
            return eval("return $value $condition;");
        }

        return false; // Default to false for non-numeric values
    }
    
    public function getCreditScore(Request $request)
    {
        $applicantData = $request->validate([
            'bvn' => 'required|string',
            'nin' => 'required|string',
            'bank_statement_summary' => 'required|array',
            'credit_history' => 'required|array',
            // Add other fields as necessary
        ]);

        $scoreData = $this->calculateScore($applicantData);

        return response()->json($scoreData);
    }
    public function getCreditHistory(Request $request)
    {
        $bvn = $request->validate([
            'bvn' => 'required|string',
        ]);

        // Simulate fetching credit history from an external service
        // In a real application, you would call an API or database here
        $creditHistory = [
            'bvn' => $bvn,
            'history' => [
                ['date' => '2023-01-01', 'amount' => 50000, 'status' => 'paid'],
                ['date' => '2023-02-01', 'amount' => 30000, 'status' => 'unpaid'],
            ],
        ];

        return response()->json($creditHistory);
    }
    public function getBankStatementSummary(Request $request)
    {
        $bvn = $request->validate([
            'bvn' => 'required|string',
        ]);

        // Simulate fetching bank statement summary from an external service
        // In a real application, you would call an API or database here
        $bankStatementSummary = [
            'bvn' => $bvn,
            'summary' => [
                ['date' => '2023-01-01', 'amount' => 100000, 'type' => 'deposit'],
                ['date' => '2023-01-15', 'amount' => 50000, 'type' => 'withdrawal'],
            ],
        ];

        return response()->json($bankStatementSummary);
    }
    public function getBvnVerification(Request $request)
    {
        $bvn = $request->validate([
            'bvn' => 'required|string',
        ]);

        // Simulate BVN verification
        // In a real application, you would call an API or database here
        $verificationResult = [
            'bvn' => $bvn,
            'verified' => true,
            'details' => [
                'name' => 'John Doe',
                'date_of_birth' => '1990-01-01',
            ],
        ];

        return response()->json($verificationResult);
    }
    public function getNinVerification(Request $request)
    {
        $nin = $request->validate([
            'nin' => 'required|string',
        ]);

        // Simulate NIN verification
        // In a real application, you would call an API or database here
        $verificationResult = [
            'nin' => $nin,
            'verified' => true,
            'details' => [
                'name' => 'John Doe',
                'date_of_birth' => '1990-01-01',
            ],
        ];

        return response()->json($verificationResult);
    }
    public function getCreditScoreDetails(Request $request)
    {
        $loanApplicationId = $request->validate([
            'loan_application_id' => 'required|integer',
        ]);

        // Simulate fetching credit score details from the database
        // In a real application, you would query the database here
        $creditScoreDetails = [
            'loan_application_id' => $loanApplicationId,
            'credit_score' => 750,
            'risk_level' => 'low',
            'rule_breakdown' => [
                ['rule' => 'bvn_verified', 'score' => 50],
                ['rule' => 'nin_verified', 'score' => 30],
            ],
            'recommendation' => 'Approved for loan',
            'metadata' => [],
        ];

        return response()->json($creditScoreDetails);
    }
    public function getCreditScoreHistory(Request $request)
    {
        $loanApplicationId = $request->validate([
            'loan_application_id' => 'required|integer',
        ]);

        // Simulate fetching credit score history from the database
        // In a real application, you would query the database here
        $creditScoreHistory = [
            ['date' => '2023-01-01', 'score' => 700, 'risk_level' => 'medium'],
            ['date' => '2023-02-01', 'score' => 750, 'risk_level' => 'low'],
        ];

        return response()->json($creditScoreHistory);
    }
    public function getCreditScoreSummary(Request $request)
    {
        $loanApplicationId = $request->validate([
            'loan_application_id' => 'required|integer',
        ]);

        // Simulate fetching credit score summary from the database
        // In a real application, you would query the database here
        $creditScoreSummary = [
            'loan_application_id' => $loanApplicationId,
            'average_score' => 725,
            'highest_score' => 750,
            'lowest_score' => 700,
            'risk_level_distribution' => [
                'low' => 5,
                'medium' => 10,
                'high' => 2,
            ],
        ];

        return response()->json($creditScoreSummary);
    }
    public function getCreditScoreRecommendations(Request $request)
    {
        $loanApplicationId = $request->validate([
            'loan_application_id' => 'required|integer',
        ]);

        // Simulate fetching credit score recommendations from the database
        // In a real application, you would query the database here
        $recommendations = [
            'loan_application_id' => $loanApplicationId,
            'recommendation' => 'Improve your credit history by paying off outstanding debts.',
            'next_steps' => [
                'Check your bank statement summary for discrepancies.',
                'Ensure your BVN and NIN are verified.',
            ],
        ];

        return response()->json($recommendations);
    }
    public function getCreditScoreMetadata(Request $request)
    {
        $loanApplicationId = $request->validate([
            'loan_application_id' => 'required|integer',
        ]);

        // Simulate fetching credit score metadata from the database
        // In a real application, you would query the database here
        $metadata = [
            'loan_application_id' => $loanApplicationId,
            'data_source' => 'NIBSS',
            'last_updated' => now(),
            'additional_info' => [
                'api_version' => '1.0',
                'data_quality' => 'high',
            ],
        ];

        return response()->json($metadata);
    }
    public function getCreditScoreRiskLevels(Request $request)
    {
        $loanApplicationId = $request->validate([
            'loan_application_id' => 'required|integer',
        ]);

        // Simulate fetching credit score risk levels from the database
        // In a real application, you would query the database here
        $riskLevels = [
            'loan_application_id' => $loanApplicationId,
            'risk_levels' => [
                'low' => 5,
                'medium' => 10,
                'high' => 2,
            ],
        ];

        return response()->json($riskLevels);
    }
    public function getCreditScoreRules(Request $request)
    {
        // Load the credit rules from the JSON file
        $rules = json_decode(Storage::get('credit_rule.json'), true);

        return response()->json($rules);
    }
    public function getCreditScoreRuleDetails(Request $request, $ruleKey)
    {
        // Load the credit rules from the JSON file
        $rules = json_decode(Storage::get('credit_rule.json'), true);

        // Find the specific rule by key
        $rule = collect($rules['rules'])->firstWhere('key', $ruleKey);

        if (!$rule) {
            return response()->json(['error' => 'Rule not found'], 404);
        }

        return response()->json($rule);
    }
    public function getCreditScoreRuleConditions(Request $request, $ruleKey)
    {
        // Load the credit rules from the JSON file
        $rules = json_decode(Storage::get('credit_rule.json'), true);

        // Find the specific rule by key
        $rule = collect($rules['rules'])->firstWhere('key', $ruleKey);

        if (!$rule) {
            return response()->json(['error' => 'Rule not found'], 404);
        }

        return response()->json(['condition' => $rule['condition']]);
    }
}