<?php

/**
 * Debug script to check what's stored in the identity_verifications table
 * Run this from command line: php debug_verification.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\IdentityVerification;

echo "=== Identity Verification Debug ===\n\n";

// Get the verification with ID 1 (from the user's screenshot)
$verification = IdentityVerification::withoutGlobalScopes()->find(1);

if (!$verification) {
    echo "Verification ID 1 not found!\n";
    exit;
}

echo "Verification ID: {$verification->id}\n";
echo "Type: {$verification->type}\n";
echo "ID Number: {$verification->id_number}\n";
echo "Verified: " . ($verification->verified ? 'Yes' : 'No') . "\n";
echo "Status: {$verification->status}\n";
echo "Message: {$verification->message}\n\n";

echo "=== Request Payload ===\n";
echo json_encode($verification->request_payload, JSON_PRETTY_PRINT) . "\n\n";

echo "=== Response Payload ===\n";
if (empty($verification->response_payload)) {
    echo "⚠️  WARNING: response_payload is EMPTY or NULL!\n";
} else {
    echo json_encode($verification->response_payload, JSON_PRETTY_PRINT) . "\n";

    echo "\n=== Checking for BVN data ===\n";
    $response = $verification->response_payload;

    if (isset($response['bvn'])) {
        echo "✓ Found response['bvn']\n";
        echo "BVN data keys: " . implode(', ', array_keys($response['bvn'])) . "\n";
    } elseif (isset($response['data']['bvn'])) {
        echo "✓ Found response['data']['bvn']\n";
        echo "BVN data keys: " . implode(', ', array_keys($response['data']['bvn'])) . "\n";
    } else {
        echo "❌ BVN data not found in expected locations\n";
        echo "Available top-level keys: " . implode(', ', array_keys($response)) . "\n";
    }
}

echo "\n=== Done ===\n";
