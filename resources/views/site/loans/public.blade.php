<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <link rel="icon" href="{{ asset('site/favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('site/favicon.svg') }}" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Rex Africa - RexCredit Public Sector Loan Application</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter-tight:400,500,600,700,800" rel="stylesheet" />

    <!-- Alpine.js -->
    <script defer src="{{ asset('site/js/alpine.min.js') }}"></script>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter Tight', 'sans-serif'],
                    },
                    colors: {
                        rexDark: '#0b0f19',
                        rexNavy: '#031540',
                        rexBlue: '#0066ff',
                        rexSky: '#38bdf8',
                    }
                }
            }
        }
    </script>

    <style>
        [x-cloak] {
            display: none !important;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
    @include('site.new.layout.appsflyer')
</head>

<body
    class="text-slate-200 antialiased font-sans min-h-screen w-full bg-gradient-to-b from-white via-[#e8f1ff] to-[#cbe0ff]"
    x-data="loanApplication()">

    <div class="bg-gradient-to-b from-[#eaf2ff] via-[#dbe8ff] to-[#c8dcff]">

        @include('site.new.layout.navbar')

        <section class="max-w-3xl mx-auto px-4 sm:px-6 pt-4 sm:pt-6 pb-16 sm:pb-24 text-center">

            <h1 class="text-3xl sm:text-4xl font-semibold text-[#031c4f] tracking-tight">
                RexCredit Public Sector Loan Application
            </h1>
            <p class="mt-2 text-sm sm:text-base text-[#36393F]">
                For federal and state government employees, MDAs, security agencies, and institutions.
            </p>

            <!-- Card -->
            <div class="mt-10 bg-white rounded-[16px] shadow-xl p-6 sm:p-10 text-left">

                <div x-show="!success">
                    <h2 class="text-lg sm:text-xl font-semibold text-[#031c4f]" x-text="stepTitles[step - 1]"></h2>
                    <p class="mt-1 text-xs sm:text-sm text-slate-500">Step <span x-text="step"></span> of <span
                            x-text="totalSteps"></span></p>

                    <div class="mt-3 h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-[#031c4f] rounded-full transition-all duration-300"
                            :style="{ width: (step / totalSteps * 100) + '%' }"></div>
                    </div>

                    <form @submit.prevent="submit" class="mt-8" enctype="multipart/form-data">

                        <!-- STEP 1: Personal Details -->
                        <div x-show="step === 1" x-cloak class="space-y-5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-1.5">Title</label>
                                <select x-model="form.title"
                                    class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]">
                                    <option value="">Select</option>
                                    <option>Mr</option>
                                    <option>Mrs</option>
                                    <option>Miss</option>
                                    <option>Dr</option>
                                    <option>Engr</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">First Name</label>
                                    <input type="text" x-model="form.first_name" placeholder="First name"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.first_name"
                                        x-text="errors.first_name"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Middle Name</label>
                                    <input type="text" x-model="form.middle_name" placeholder="Middle name"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Last Name</label>
                                    <input type="text" x-model="form.last_name" placeholder="Last name"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.last_name"
                                        x-text="errors.last_name"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Bank Verification
                                        Number (BVN)</label>
                                    <input type="text" inputmode="numeric" maxlength="11" x-model="form.bvn"
                                        placeholder="11 - digit BVN"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.bvn" x-text="errors.bvn"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">National Identity
                                        Number (NIN)</label>
                                    <input type="text" inputmode="numeric" maxlength="11" x-model="form.nin"
                                        placeholder="11 - digit NIN"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.nin" x-text="errors.nin"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Date of
                                        Birth</label>
                                    <input type="date" x-model="form.date_of_birth"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.date_of_birth"
                                        x-text="errors.date_of_birth"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Mobile
                                        Number</label>
                                    <input type="text" x-model="form.mobile_number" placeholder="e.g. 08012345768"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.mobile_number"
                                        x-text="errors.mobile_number"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Email
                                        Address</label>
                                    <input type="email" x-model="form.email" placeholder="you@example.com"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.email" x-text="errors.email">
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Home
                                        Address</label>
                                    <input type="text" x-model="form.home_address" placeholder="Street Address"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.home_address"
                                        x-text="errors.home_address"></p>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 2: Next of Kin -->
                        <div x-show="step === 2" x-cloak class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">First Name</label>
                                    <input type="text" x-model="form.kin_first_name" placeholder="First name"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.kin_first_name"
                                        x-text="errors.kin_first_name"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Last Name</label>
                                    <input type="text" x-model="form.kin_last_name" placeholder="Last name"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.kin_last_name"
                                        x-text="errors.kin_last_name"></p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Mobile
                                        Number</label>
                                    <input type="text" x-model="form.kin_mobile_number"
                                        placeholder="e.g. 08012345768"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.kin_mobile_number"
                                        x-text="errors.kin_mobile_number"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Email
                                        Address</label>
                                    <input type="email" x-model="form.kin_email" placeholder="you@example.com"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.kin_email"
                                        x-text="errors.kin_email"></p>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-1.5">Home Address</label>
                                <input type="text" x-model="form.kin_home_address" placeholder="Street Address"
                                    class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                <p class="mt-1 text-xs text-red-500" x-show="errors.kin_home_address"
                                    x-text="errors.kin_home_address"></p>
                            </div>
                        </div>

                        <!-- STEP 3: Employment Details -->
                        <div x-show="step === 3" x-cloak class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Date of
                                        Employment</label>
                                    <input type="date" x-model="form.date_of_employment"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.date_of_employment"
                                        x-text="errors.date_of_employment"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Employee
                                        Type</label>
                                    <select x-model="form.employee_type"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]">
                                        <option value="">Select</option>
                                        <option>Federal Government Employee</option>
                                        <option>State Government Employee</option>
                                        <option>Security Agency Personnel</option>
                                        <option>MDA Staff</option>
                                    </select>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.employee_type"
                                        x-text="errors.employee_type"></p>
                                </div>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-800 mb-1.5">Employer/Ministry/Agency</label>
                                <input type="text" x-model="form.employer" placeholder="Select Employer"
                                    class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                <p class="mt-1 text-xs text-red-500" x-show="errors.employer"
                                    x-text="errors.employer"></p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label
                                        class="block text-xs font-semibold text-slate-800 mb-1.5">Command/Unit</label>
                                    <input type="text" x-model="form.command_unit"
                                        placeholder="e.g. Zone 7 Command"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">IPPIS
                                        Number</label>
                                    <input type="text" x-model="form.ippis_number" placeholder="IPPIS number"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.ippis_number"
                                        x-text="errors.ippis_number"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Grade
                                        Level</label>
                                    <input type="text" x-model="form.grade_level" placeholder="e.g. GL 08"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.grade_level"
                                        x-text="errors.grade_level"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Last Month Net Pay
                                        (₦)</label>
                                    <input type="number" x-model="form.last_month_net_pay"
                                        placeholder="e.g. 1500000"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.last_month_net_pay"
                                        x-text="errors.last_month_net_pay"></p>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 4: Loan Application Details & Fund Transfer -->
                        <div x-show="step === 4" x-cloak class="space-y-6">
                            <div>
                                <h3 class="text-sm font-semibold text-[#0066ff] mb-3">Loan application details</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Loan Amount
                                            Requested (₦) <span class="text-red-500">*</span></label>
                                        <input type="number" x-model="form.loan_amount_requested"
                                            placeholder="e.g. 3000000"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.loan_amount_requested"
                                            x-text="errors.loan_amount_requested"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Loan Tenure
                                            (months) <span class="text-red-500">*</span></label>
                                        <input type="number" x-model="form.loan_tenure_months" placeholder="e.g. 12"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.loan_tenure_months"
                                            x-text="errors.loan_tenure_months"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Purpose of
                                            Loan</label>
                                        <select x-model="form.purpose_of_loan"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]">
                                            <option value="">Select</option>
                                            <option>Personal Expenses</option>
                                            <option>Education</option>
                                            <option>Medical</option>
                                            <option>Home Improvement</option>
                                            <option>Other</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100" />

                            <div>
                                <h3 class="text-sm font-semibold text-[#0066ff] mb-3">Fund transfer - Salary account
                                </h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Salary Account
                                            Number</label>
                                        <input type="text" inputmode="numeric" maxlength="10"
                                            x-model="form.salary_account_number"
                                            placeholder="10 - digit account number"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.salary_account_number"
                                            x-text="errors.salary_account_number"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Bank</label>
                                        <input type="text" x-model="form.salary_bank"
                                            placeholder="e.g. First Bank"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.salary_bank"
                                            x-text="errors.salary_bank"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 5: Documents -->
                        <div x-show="step === 5" x-cloak class="space-y-6">
                            <h3 class="text-sm font-semibold text-[#0066ff]">Documents</h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Passport
                                        Photograph</label>
                                    <label
                                        class="flex flex-col items-center justify-center text-center gap-1.5 rounded-xl bg-[#eef1ff] border border-dashed border-[#c7d2fe] p-6 cursor-pointer hover:bg-[#e6eaff] transition">
                                        <svg class="w-6 h-6 text-[#6366f1]" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M12 16.5V9m0 0l-3 3m3-3l3 3M6 20.25h12A2.25 2.25 0 0020.25 18V9a2.25 2.25 0 00-2.25-2.25h-1.379a1.5 1.5 0 01-1.06-.44l-1.122-1.12a1.5 1.5 0 00-1.06-.44H8.371a1.5 1.5 0 00-1.06.44l-1.122 1.12a1.5 1.5 0 01-1.06.44H3.75A2.25 2.25 0 001.5 9v9a2.25 2.25 0 002.25 2.25z" />
                                        </svg>
                                        <span class="text-xs text-slate-500"
                                            x-text="fileNames.passport_photograph || 'Passport Photo — JPG, PNG or PDF, max 5mb'"></span>
                                        <input type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf"
                                            @change="onFile('passport_photograph', $event)" />
                                    </label>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.passport_photograph"
                                        x-text="errors.passport_photograph"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Official Work ID
                                        Card</label>
                                    <label
                                        class="flex flex-col items-center justify-center text-center gap-1.5 rounded-xl bg-[#eef1ff] border border-dashed border-[#c7d2fe] p-6 cursor-pointer hover:bg-[#e6eaff] transition">
                                        <svg class="w-6 h-6 text-[#6366f1]" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M12 16.5V9m0 0l-3 3m3-3l3 3M6 20.25h12A2.25 2.25 0 0020.25 18V9a2.25 2.25 0 00-2.25-2.25h-1.379a1.5 1.5 0 01-1.06-.44l-1.122-1.12a1.5 1.5 0 00-1.06-.44H8.371a1.5 1.5 0 00-1.06.44l-1.122 1.12a1.5 1.5 0 01-1.06.44H3.75A2.25 2.25 0 001.5 9v9a2.25 2.25 0 002.25 2.25z" />
                                        </svg>
                                        <span class="text-xs text-slate-500"
                                            x-text="fileNames.work_id_card || 'Faculty or employment letter — JPG, PNG or PDF, max 5mb'"></span>
                                        <input type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf"
                                            @change="onFile('work_id_card', $event)" />
                                    </label>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.work_id_card"
                                        x-text="errors.work_id_card"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Bank Statement /
                                        Other Documents</label>
                                    <label
                                        class="flex flex-col items-center justify-center text-center gap-1.5 rounded-xl bg-[#eef1ff] border border-dashed border-[#c7d2fe] p-6 cursor-pointer hover:bg-[#e6eaff] transition">
                                        <svg class="w-6 h-6 text-[#6366f1]" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M12 16.5V9m0 0l-3 3m3-3l3 3M6 20.25h12A2.25 2.25 0 0020.25 18V9a2.25 2.25 0 00-2.25-2.25h-1.379a1.5 1.5 0 01-1.06-.44l-1.122-1.12a1.5 1.5 0 00-1.06-.44H8.371a1.5 1.5 0 00-1.06.44l-1.122 1.12a1.5 1.5 0 01-1.06.44H3.75A2.25 2.25 0 001.5 9v9a2.25 2.25 0 002.25 2.25z" />
                                        </svg>
                                        <span class="text-xs text-slate-500"
                                            x-text="fileNames.bank_statement || 'Drop file or browse'"></span>
                                        <input type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf"
                                            @change="onFile('bank_statement', $event)" />
                                    </label>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.bank_statement"
                                        x-text="errors.bank_statement"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Last Month
                                        Payslip</label>
                                    <label
                                        class="flex flex-col items-center justify-center text-center gap-1.5 rounded-xl bg-[#eef1ff] border border-dashed border-[#c7d2fe] p-6 cursor-pointer hover:bg-[#e6eaff] transition">
                                        <svg class="w-6 h-6 text-[#6366f1]" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M12 16.5V9m0 0l-3 3m3-3l3 3M6 20.25h12A2.25 2.25 0 0020.25 18V9a2.25 2.25 0 00-2.25-2.25h-1.379a1.5 1.5 0 01-1.06-.44l-1.122-1.12a1.5 1.5 0 00-1.06-.44H8.371a1.5 1.5 0 00-1.06.44l-1.122 1.12a1.5 1.5 0 01-1.06.44H3.75A2.25 2.25 0 001.5 9v9a2.25 2.25 0 002.25 2.25z" />
                                        </svg>
                                        <span class="text-xs text-slate-500"
                                            x-text="fileNames.last_payslip || 'Drop file or browse'"></span>
                                        <input type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf"
                                            @change="onFile('last_payslip', $event)" />
                                    </label>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.last_payslip"
                                        x-text="errors.last_payslip"></p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-1.5">Signature</label>
                                <label
                                    class="flex flex-col items-center justify-center text-center gap-1.5 rounded-xl bg-[#eef1ff] border border-dashed border-[#c7d2fe] p-6 cursor-pointer hover:bg-[#e6eaff] transition">
                                    <svg class="w-6 h-6 text-[#6366f1]" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M12 16.5V9m0 0l-3 3m3-3l3 3M6 20.25h12A2.25 2.25 0 0020.25 18V9a2.25 2.25 0 00-2.25-2.25h-1.379a1.5 1.5 0 01-1.06-.44l-1.122-1.12a1.5 1.5 0 00-1.06-.44H8.371a1.5 1.5 0 00-1.06.44l-1.122 1.12a1.5 1.5 0 01-1.06.44H3.75A2.25 2.25 0 001.5 9v9a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                    <span class="text-xs text-slate-500"
                                        x-text="fileNames.signature || 'Upload your signed signature or form — Drop file or browse'"></span>
                                    <input type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf"
                                        @change="onFile('signature', $event)" />
                                </label>
                                <p class="mt-1 text-xs text-red-500" x-show="errors.signature"
                                    x-text="errors.signature"></p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-1.5">Additional
                                    Documents</label>
                                <label
                                    class="flex flex-col items-center justify-center text-center gap-1.5 rounded-xl bg-[#eef1ff] border border-dashed border-[#c7d2fe] p-6 cursor-pointer hover:bg-[#e6eaff] transition">
                                    <svg class="w-6 h-6 text-[#6366f1]" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            d="M12 16.5V9m0 0l-3 3m3-3l3 3M6 20.25h12A2.25 2.25 0 0020.25 18V9a2.25 2.25 0 00-2.25-2.25h-1.379a1.5 1.5 0 01-1.06-.44l-1.122-1.12a1.5 1.5 0 00-1.06-.44H8.371a1.5 1.5 0 00-1.06.44l-1.122 1.12a1.5 1.5 0 01-1.06.44H3.75A2.25 2.25 0 001.5 9v9a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                    <span class="text-xs text-slate-500"
                                        x-text="fileNames.additional_documents || 'Select multiple files — Drop files or browse. Utility bills, bank statements, ID card etc.'"></span>
                                    <input type="file" multiple class="hidden" accept=".jpg,.jpeg,.png,.pdf"
                                        @change="onFile('additional_documents', $event, true)" />
                                </label>
                            </div>

                            <div class="border-t border-slate-100 pt-5">
                                <h3 class="text-sm font-semibold text-[#0066ff] mb-2">Other Information</h3>
                                <div
                                    class="bg-slate-50 border border-slate-100 rounded-lg p-4 text-xs text-slate-500 leading-relaxed">
                                    RexCredit Limited agrees to make available the loan amount shown on the terms set
                                    out in this agreement. Interest rate: 3.99% per month, fixed for the period of the
                                    loan. Repayment will be deducted directly from your salary. A default fee of 7% of
                                    outstanding principal applies on any missed repayment. Pre-liquidation penalty: 5%
                                    flat on amount to be liquidated before agreed tenor end. By submitting this
                                    application you confirm that all information provided is true, complete and
                                    accurate, and you authorize Rex to make any enquiry necessary to evaluate your
                                    application. Disbursement is subject to availability of funds and CBN Regulations.
                                </div>
                            </div>

                            <label class="flex items-start gap-2.5 text-xs text-slate-600">
                                <input type="checkbox" x-model="form.terms_accepted"
                                    class="mt-0.5 rounded border-slate-300 text-[#0066ff] focus:ring-[#0066ff]/30" />
                                I confirm that all information provided is true, complete and accurate. I authorize Rex
                                to make any enquiry necessary to evaluate my application.
                            </label>
                            <p class="text-xs text-red-500" x-show="errors.terms_accepted"
                                x-text="errors.terms_accepted"></p>
                        </div>

                        <div class="mt-4 rounded-lg bg-red-50 border border-red-200 p-3.5 text-sm text-red-700 leading-relaxed whitespace-pre-line"
                            x-show="generalError" x-cloak x-text="generalError"></div>

                        <!-- Navigation -->
                        <div class="mt-8 flex items-center justify-end gap-3">
                            <button type="button" x-show="step > 1" @click="back()"
                                class="bg-[#dbe8ff] text-[#031c4f] text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-[#c8dcff] transition">
                                Back
                            </button>

                            <button type="button" x-show="step < totalSteps" @click="next()"
                                class="bg-[#031c4f] text-white text-sm font-semibold px-6 py-2.5 rounded-xl hover:bg-[#052161] transition">
                                Proceed
                            </button>

                            <button type="submit" x-show="step === totalSteps" :disabled="submitting"
                                class="bg-[#031c4f] text-white text-sm font-semibold px-6 py-2.5 rounded-xl hover:bg-[#052161] transition disabled:opacity-60">
                                <span x-show="!submitting">Submit Application</span>
                                <span x-show="submitting" x-cloak>Submitting...</span>
                            </button>
                        </div>

                    </form>
                </div>

                <!-- Success Modal -->
                <div x-show="success" x-cloak x-transition.opacity
                    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm px-4">
                    <div x-show="success" x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        class="bg-white rounded-[16px] shadow-2xl max-w-md w-full p-6 sm:p-8 text-center space-y-5">
                        <div class="mx-auto w-16 h-16 rounded-full bg-emerald-500 flex items-center justify-center">
                            <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                        </div>

                        <div class="space-y-1.5">
                            <h3 class="text-lg sm:text-xl font-semibold text-[#031c4f]">Thank You, Application
                                Received!</h3>
                            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                                Your RexCredit Public Sector Loan application has been logged successfully. We've sent a
                                verification email with full terms and conditions to your registered email address.
                            </p>
                        </div>

                        <div class="bg-[#eef4ff] rounded-[12px] p-4 sm:p-5 text-left space-y-2.5">
                            <p class="text-xs sm:text-sm font-semibold text-[#031c4f] mb-1">Application Summary</p>
                            <div class="flex items-center justify-between text-xs sm:text-sm">
                                <span class="text-slate-500">Application Reference</span>
                                <span class="font-semibold text-[#031c4f]" x-text="success?.reference"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs sm:text-sm">
                                <span class="text-slate-500">Loan Type</span>
                                <span class="font-semibold text-[#031c4f]" x-text="success?.loan_type"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs sm:text-sm">
                                <span class="text-slate-500">Submission Date</span>
                                <span class="font-semibold text-[#031c4f]" x-text="success?.submission_date"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs sm:text-sm">
                                <span class="text-slate-500">Status</span>
                                <span class="font-semibold text-[#0066ff]" x-text="success?.status"></span>
                            </div>
                        </div>

                        <a href="{{ url('/') }}"
                            class="block w-full py-3 rounded-xl text-sm font-semibold bg-[#031c4f] text-white hover:bg-[#052161] transition text-center">
                            Ok
                        </a>
                    </div>
                </div>

            </div>
        </section>

    </div>

    @include('site.new.layout.footer')

    <script>
        function loanApplication() {
            return {
                step: 1,
                totalSteps: 5,
                stepTitles: [
                    'Personal Details',
                    'Next of Kin',
                    'Employment details',
                    'Loan application details & Fund transfer - Salary account',
                    'Documents',
                ],
                form: {
                    title: '',
                    first_name: '',
                    middle_name: '',
                    last_name: '',
                    bvn: '',
                    nin: '',
                    date_of_birth: '',
                    mobile_number: '',
                    email: '',
                    home_address: '',
                    kin_first_name: '',
                    kin_last_name: '',
                    kin_mobile_number: '',
                    kin_email: '',
                    kin_home_address: '',
                    date_of_employment: '',
                    employee_type: '',
                    employer: '',
                    command_unit: '',
                    ippis_number: '',
                    grade_level: '',
                    last_month_net_pay: '',
                    loan_amount_requested: '',
                    loan_tenure_months: '',
                    purpose_of_loan: '',
                    salary_account_number: '',
                    salary_bank: '',
                    terms_accepted: false,
                },
                files: {},
                fileNames: {},
                errors: {},
                generalError: '',
                submitting: false,
                success: null,

                onFile(key, event, multiple = false) {
                    if (multiple) {
                        const list = Array.from(event.target.files);
                        this.files[key] = list;
                        this.fileNames[key] = list.length ? list.length + ' file(s) selected' : '';
                    } else {
                        const f = event.target.files[0];
                        this.files[key] = f || null;
                        this.fileNames[key] = f ? f.name : '';
                    }
                },

                next() {
                    this.step = Math.min(this.step + 1, this.totalSteps);
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                },
                back() {
                    this.step = Math.max(this.step - 1, 1);
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                },

                async submit() {
                    this.errors = {};
                    this.generalError = '';

                    const oversized = [];
                    Object.values(this.files).forEach((val) => {
                        const list = Array.isArray(val) ? val : (val ? [val] : []);
                        list.forEach((f) => {
                            if (f && f.size > 20 * 1024 * 1024) oversized.push(f.name);
                        });
                    });
                    if (oversized.length) {
                        this.generalError = 'These files are larger than the 20MB limit: ' + oversized.join(', ');
                        return;
                    }

                    this.submitting = true;

                    const data = new FormData();
                    Object.entries(this.form).forEach(([key, value]) => {
                        if (key === 'terms_accepted') {
                            data.append(key, value ? '1' : '0');
                        } else {
                            data.append(key, value ?? '');
                        }
                    });

                    ['passport_photograph', 'work_id_card', 'bank_statement', 'last_payslip', 'signature'].forEach((
                        key) => {
                            if (this.files[key]) {
                                data.append(key, this.files[key]);
                            }
                        });

                    if (this.files.additional_documents) {
                        this.files.additional_documents.forEach((file) => {
                            data.append('additional_documents[]', file);
                        });
                    }

                    try {
                        const response = await fetch('{{ route('public-loan.store') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: data,
                        });

                        const rawBody = await response.text();
                        let result = {};
                        try {
                            result = rawBody ? JSON.parse(rawBody) : {};
                        } catch (parseError) {
                            if (response.status === 413) {
                                this.generalError =
                                    'Your uploaded files are too large. Please upload smaller files and try again.';
                            } else if (response.status === 419) {
                                this.generalError = 'Your session expired. Please refresh the page and submit again.';
                            } else {
                                this.generalError = 'Server error (HTTP ' + response.status + '): ' +
                                    (rawBody ? rawBody.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0,
                                        300) : 'empty response.');
                            }
                            return;
                        }

                        if (response.status === 422) {
                            this.errors = Object.fromEntries(
                                Object.entries(result.errors || {}).map(([key, messages]) => [key, messages[0]])
                            );
                            this.generalError = [
                                result.message || 'Please correct the highlighted fields.',
                                ...Object.values(this.errors),
                            ].filter(Boolean).join('\n');

                            const stepFields = [
                                ['first_name', 'last_name', 'bvn', 'nin', 'date_of_birth', 'mobile_number', 'email',
                                    'home_address'
                                ],
                                ['kin_first_name', 'kin_last_name', 'kin_mobile_number', 'kin_email',
                                    'kin_home_address'
                                ],
                                ['date_of_employment', 'employee_type', 'employer', 'ippis_number', 'grade_level',
                                    'last_month_net_pay'
                                ],
                                ['loan_amount_requested', 'loan_tenure_months', 'salary_account_number',
                                    'salary_bank'
                                ],
                                ['passport_photograph', 'work_id_card', 'bank_statement', 'last_payslip',
                                    'signature', 'terms_accepted'
                                ],
                            ];
                            const firstErrorField = Object.keys(this.errors)[0];
                            const failingStep = stepFields.findIndex((fields) => fields.includes(firstErrorField));
                            if (failingStep !== -1) this.step = failingStep + 1;

                            return;
                        }

                        if (!response.ok || !result.success) {
                            const apiErrors = (result.errors && typeof result.errors === 'object') ?
                                Object.values(result.errors).flat() :
                                [];
                            this.generalError = [
                                result.message ||
                                'We could not submit your application right now. Please try again.',
                                ...apiErrors,
                            ].filter(Boolean).join('\n');
                            return;
                        }

                        this.success = result.application;
                    } catch (e) {
                        this.generalError =
                            'We could not submit your application right now. Please check your connection and try again.';
                    } finally {
                        this.submitting = false;
                    }
                },
            };
        }
    </script>
    <script src="{{ asset('site/js/quick-form-check.js') }}"></script>
</body>

</html>
