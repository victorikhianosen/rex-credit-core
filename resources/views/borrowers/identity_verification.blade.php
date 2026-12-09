@extends('layouts.admin')

@section('page-title')
    {{ __('Identity Verification') }}
@endsection

@push('page-script')
    <style>
        .verification-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        }

        .verification-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .verification-item {
            padding: 10px 12px;
            background: #f9fafb;
            border-radius: 10px;
        }

        .verification-item__label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            margin-bottom: 4px;
        }

        .verification-item__value {
            font-size: 14px;
            color: #111827;
            word-break: break-word;
        }

        .verification-raw {
            background: #0f172a;
            color: #e2e8f0;
            padding: 16px;
            border-radius: 10px;
            font-size: 12px;
            overflow-x: auto;
        }
    </style>
@endpush

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')

        <section class="content-header">
            <h1 style="display:flex; justify-content:space-between; align-items:center;">
                <span>Identity Verification Details</span>
                @if (!empty($applicationId))
                    <a class="btn btn-default" href="/borrowers/loan_application?application_id={{ $applicationId }}">
                        Back to Loan Application
                    </a>
                @endif
            </h1>
        </section>

        <section class="content">
            @include('partials.flash')

            <div class="verification-card">
                <div class="verification-grid">
                    <div class="verification-item">
                        <div class="verification-item__label">Type</div>
                        <div class="verification-item__value">{{ strtoupper($verification->type) }}</div>
                    </div>
                    <div class="verification-item">
                        <div class="verification-item__label">ID Number</div>
                        <div class="verification-item__value">{{ $verification->id_number }}</div>
                    </div>
                    <div class="verification-item">
                        <div class="verification-item__label">Status</div>
                        <div class="verification-item__value">{{ $verification->status ?? 'N/A' }}</div>
                    </div>
                    <div class="verification-item">
                        <div class="verification-item__label">Verified</div>
                        <div class="verification-item__value">{{ $verification->verified ? 'Yes' : 'No' }}</div>
                    </div>
                    <div class="verification-item">
                        <div class="verification-item__label">Message</div>
                        <div class="verification-item__value">{{ $verification->message ?? '-' }}</div>
                    </div>
                    <div class="verification-item">
                        <div class="verification-item__label">Verified At</div>
                        <div class="verification-item__value">
                            {{ optional($verification->verified_at)->format('Y-m-d H:i') ?? '-' }}
                        </div>
                    </div>
                    <div class="verification-item">
                        <div class="verification-item__label">Created At</div>
                        <div class="verification-item__value">
                            {{ optional($verification->created_at)->format('Y-m-d H:i') ?? '-' }}
                        </div>
                    </div>
                </div>

                @php
                    $responsePayload = $verification->response_payload ?? [];
                    $identityData = [];

                    if ($verification->type === 'bvn') {
                        $identityData =
                            $responsePayload['bvn'] ??
                            ($responsePayload['data']['bvn'] ?? ($responsePayload['bvn_data'] ?? []));
                    } elseif ($verification->type === 'nin') {
                        $identityData =
                            $responsePayload['nin'] ??
                            ($responsePayload['data']['nin'] ?? ($responsePayload['nin_data'] ?? []));
                    }
                @endphp

                @if (!empty($identityData))
                    <h4 style="margin-top: 20px; margin-bottom: 12px;">{{ strtoupper($verification->type) }} Details</h4>
                    <div class="verification-grid">
                        @if ($verification->type === 'bvn')
                            @if (!empty($identityData['title']))
                                <div class="verification-item">
                                    <div class="verification-item__label">Title</div>
                                    <div class="verification-item__value">{{ $identityData['title'] }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['firstname'] ?? $identityData['firstName'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">First Name</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['firstname'] ?? $identityData['firstName'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['middlename'] ?? $identityData['middleName'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Middle Name</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['middlename'] ?? $identityData['middleName'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['lastname'] ?? $identityData['lastName'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Last Name</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['lastname'] ?? $identityData['lastName'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['name_on_card'] ?? $identityData['nameOnCard'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Name on Card</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['name_on_card'] ?? $identityData['nameOnCard'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['birthdate'] ?? $identityData['dob'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Date of Birth</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['birthdate'] ?? $identityData['dob'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['gender']))
                                <div class="verification-item">
                                    <div class="verification-item__label">Gender</div>
                                    <div class="verification-item__value">{{ $identityData['gender'] }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['phone'] ?? $identityData['phone_number'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Phone</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['phone'] ?? $identityData['phone_number'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['email']))
                                <div class="verification-item">
                                    <div class="verification-item__label">Email</div>
                                    <div class="verification-item__value">{{ $identityData['email'] }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['residential_address'] ?? $identityData['address'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Residential Address</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['residential_address'] ?? $identityData['address'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['lga_of_origin'] ?? $identityData['lga'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">LGA of Origin</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['lga_of_origin'] ?? $identityData['lga'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['state_of_origin'] ?? $identityData['stateOfOrigin'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">State of Origin</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['state_of_origin'] ?? $identityData['stateOfOrigin'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['state_of_residence'] ?? $identityData['stateOfResidence'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">State of Residence</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['state_of_residence'] ?? $identityData['stateOfResidence'] ?? null }}
                                    </div>
                                </div>
                            @endif
                            @if (!empty($identityData['nationality']))
                                <div class="verification-item">
                                    <div class="verification-item__label">Nationality</div>
                                    <div class="verification-item__value">{{ $identityData['nationality'] }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['marital_status'] ?? $identityData['maritalStatus'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Marital Status</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['marital_status'] ?? $identityData['maritalStatus'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['enrollment_bank'] ?? $identityData['enrollmentBank'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Enrollment Bank</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['enrollment_bank'] ?? $identityData['enrollmentBank'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['enrollment_branch'] ?? $identityData['enrollmentBranch'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Enrollment Branch</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['enrollment_branch'] ?? $identityData['enrollmentBranch'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['level_of_account'] ?? $identityData['levelOfAccount'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Account Level</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['level_of_account'] ?? $identityData['levelOfAccount'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['registration_date'] ?? $identityData['registrationDate'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Registration Date</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['registration_date'] ?? $identityData['registrationDate'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['watch_listed'] ?? $identityData['watchListed'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Watch Listed</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['watch_listed'] ?? $identityData['watchListed'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['photo']))
                                <div class="verification-item">
                                    <div class="verification-item__label">Photo</div>
                                    <div class="verification-item__value">
                                        <img src="data:image/jpeg;base64,{{ $identityData['photo'] }}" alt="BVN Photo"
                                            style="max-width: 200px; border-radius: 8px;" />
                                    </div>
                                </div>
                            @endif
                        @elseif ($verification->type === 'nin')
                            @if (!empty($identityData['firstname'] ?? $identityData['firstName'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">First Name</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['firstname'] ?? $identityData['firstName'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['middlename'] ?? $identityData['middleName'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Middle Name</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['middlename'] ?? $identityData['middleName'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['lastname'] ?? $identityData['lastName'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Last Name</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['lastname'] ?? $identityData['lastName'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['birthdate'] ?? $identityData['dob'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Date of Birth</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['birthdate'] ?? $identityData['dob'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['gender']))
                                <div class="verification-item">
                                    <div class="verification-item__label">Gender</div>
                                    <div class="verification-item__value">{{ $identityData['gender'] }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['phone'] ?? $identityData['phone_number'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Phone</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['phone'] ?? $identityData['phone_number'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['email']))
                                <div class="verification-item">
                                    <div class="verification-item__label">Email</div>
                                    <div class="verification-item__value">{{ $identityData['email'] }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['address'] ?? $identityData['residential_address'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">Address</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['address'] ?? $identityData['residential_address'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['state'] ?? $identityData['state_of_residence'] ?? null))
                                <div class="verification-item">
                                    <div class="verification-item__label">State</div>
                                    <div class="verification-item__value">
                                        {{ $identityData['state'] ?? $identityData['state_of_residence'] ?? null }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['nationality']))
                                <div class="verification-item">
                                    <div class="verification-item__label">Nationality</div>
                                    <div class="verification-item__value">{{ $identityData['nationality'] }}</div>
                                </div>
                            @endif
                            @if (!empty($identityData['photo']))
                                <div class="verification-item">
                                    <div class="verification-item__label">Photo</div>
                                    <div class="verification-item__value">
                                        <img src="data:image/jpeg;base64,{{ $identityData['photo'] }}" alt="NIN Photo"
                                            style="max-width: 200px; border-radius: 8px;" />
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>
                @endif

                <details style="margin-top: 20px;">
                    <summary style="cursor: pointer; font-weight: 600; margin-bottom: 8px;">Request Payload (Raw JSON)
                    </summary>
                    <pre class="verification-raw">{{ json_encode($verification->request_payload ?? [], JSON_PRETTY_PRINT) }}</pre>
                </details>

                <details style="margin-top: 16px;">
                    <summary style="cursor: pointer; font-weight: 600; margin-bottom: 8px;">Response Payload (Raw JSON)
                    </summary>
                    <pre class="verification-raw">{{ json_encode($verification->response_payload ?? [], JSON_PRETTY_PRINT) }}</pre>
                </details>
            </div>
        </section>
    </div>
@endsection
