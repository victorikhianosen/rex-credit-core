<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <link rel="icon" href="{{ asset('site/favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('site/favicon.svg') }}" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Rex Africa - RexCredit Corporate Loan Application</title>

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
    x-data="corporateLoanApplication()">

    <div class="bg-gradient-to-b from-[#eaf2ff] via-[#dbe8ff] to-[#c8dcff]">

        @include('site.new.layout.navbar')

        <section class="max-w-3xl mx-auto px-4 sm:px-6 pt-4 sm:pt-6 pb-16 sm:pb-24 text-center">

            <h1 class="text-3xl sm:text-4xl font-semibold text-[#031c4f] tracking-tight">
                RexCredit Corporate Loan Application
            </h1>
            <p class="mt-2 text-sm sm:text-base text-[#36393F]">
                For limited companies, business names, and partnerships seeking business financing.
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

                        <!-- STEP 1: Company Details -->
                        <div x-show="step === 1" x-cloak class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Company
                                        Name</label>
                                    <input type="text" x-model="form.company_name"
                                        placeholder="Registered company name"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.company_name"
                                        x-text="errors.company_name"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Company
                                        Type</label>
                                    <select x-model="form.company_type"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]">
                                        <option value="">Select</option>
                                        <option>Limited Liability Company</option>
                                        <option>Business Name</option>
                                        <option>Partnership</option>
                                        <option>Incorporated Trustee</option>
                                    </select>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.company_type"
                                        x-text="errors.company_type"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">RC Number</label>
                                    <input type="text" x-model="form.rc_number" placeholder="CAC registration number"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rc_number"
                                        x-text="errors.rc_number"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Official Phone
                                        Number 1</label>
                                    <input type="text" x-model="form.official_phone_1" placeholder="e.g. 08012345768"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.official_phone_1"
                                        x-text="errors.official_phone_1"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Official Phone
                                        Number 2</label>
                                    <input type="text" x-model="form.official_phone_2" placeholder="e.g. 08012345768"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Official Email
                                        Address</label>
                                    <input type="email" x-model="form.official_email"
                                        placeholder="company@example.com"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.official_email"
                                        x-text="errors.official_email"></p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-1.5">Official
                                    Address</label>
                                <input type="text" x-model="form.official_address"
                                    placeholder="Registered business address"
                                    class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                <p class="mt-1 text-xs text-red-500" x-show="errors.official_address"
                                    x-text="errors.official_address"></p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">State</label>
                                    <input type="text" x-model="form.state" placeholder="State"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.state" x-text="errors.state">
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">City</label>
                                    <input type="text" x-model="form.city" placeholder="City"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.city" x-text="errors.city">
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">LGA</label>
                                    <input type="text" x-model="form.lga" placeholder="Local Govt. Area"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.lga" x-text="errors.lga"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Address
                                        Status</label>
                                    <select x-model="form.address_status"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]">
                                        <option value="">Select</option>
                                        <option>Owned</option>
                                        <option>Rented</option>
                                        <option>Leased</option>
                                    </select>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.address_status"
                                        x-text="errors.address_status"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Years at
                                        location</label>
                                    <input type="number" min="0" x-model="form.years_at_location"
                                        placeholder="e.g. 3"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.years_at_location"
                                        x-text="errors.years_at_location"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Industry</label>
                                    <select x-model="form.industry"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]">
                                        <option value="">Select Industry</option>
                                        <option>Retail & Trade</option>
                                        <option>Manufacturing</option>
                                        <option>Technology</option>
                                        <option>Agriculture</option>
                                        <option>Logistics</option>
                                        <option>Hospitality</option>
                                        <option>Construction</option>
                                        <option>Other</option>
                                    </select>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.industry"
                                        x-text="errors.industry"></p>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 2: Representative Details -->
                        <div x-show="step === 2" x-cloak class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Representative
                                        First Name <span class="text-red-500">*</span></label>
                                    <input type="text" x-model="form.rep_first_name" placeholder="First name"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_first_name"
                                        x-text="errors.rep_first_name"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Representative
                                        Last Name <span class="text-red-500">*</span></label>
                                    <input type="text" x-model="form.rep_last_name" placeholder="Last name"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_last_name"
                                        x-text="errors.rep_last_name"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Are you a
                                        Director?</label>
                                    <select x-model="form.rep_is_director"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]">
                                        <option value="">Select</option>
                                        <option>Yes</option>
                                        <option>No</option>
                                    </select>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_is_director"
                                        x-text="errors.rep_is_director"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Rep. BVN</label>
                                    <input type="text" inputmode="numeric" maxlength="11" x-model="form.rep_bvn"
                                        placeholder="BVN"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_bvn"
                                        x-text="errors.rep_bvn"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Rep. Date of
                                        Birth</label>
                                    <input type="date" x-model="form.rep_date_of_birth"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_date_of_birth"
                                        x-text="errors.rep_date_of_birth"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Rep.
                                        Gender</label>
                                    <select x-model="form.rep_gender"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]">
                                        <option value="">Select</option>
                                        <option>Male</option>
                                        <option>Female</option>
                                    </select>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_gender"
                                        x-text="errors.rep_gender"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Rep. Mobile Number
                                        1</label>
                                    <input type="text" x-model="form.rep_mobile_1" placeholder="e.g. 08012345768"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_mobile_1"
                                        x-text="errors.rep_mobile_1"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Rep. Mobile Number
                                        2</label>
                                    <input type="text" x-model="form.rep_mobile_2" placeholder="e.g. 08012345768"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Rep. State</label>
                                    <input type="text" x-model="form.rep_state" placeholder="Select"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_state"
                                        x-text="errors.rep_state"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Rep. City</label>
                                    <input type="text" x-model="form.rep_city" placeholder="Select"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_city"
                                        x-text="errors.rep_city"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Rep. LGA</label>
                                    <input type="text" x-model="form.rep_lga" placeholder="Select"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_lga"
                                        x-text="errors.rep_lga"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Rep. Home
                                        Address</label>
                                    <input type="text" x-model="form.rep_home_address" placeholder="Enter Address"
                                        class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.rep_home_address"
                                        x-text="errors.rep_home_address"></p>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 3: Directors Details -->
                        <div x-show="step === 3" x-cloak class="space-y-6">
                            <p class="text-xs text-slate-500">Total shares should be at least 70%.</p>

                            <div>
                                <h3 class="text-sm font-semibold text-[#0066ff] mb-3">Director I</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Name</label>
                                        <input type="text" x-model="form.director1_name" placeholder="Full Name"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.director1_name"
                                            x-text="errors.director1_name"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Date of
                                            Birth</label>
                                        <input type="date" x-model="form.director1_date_of_birth"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.director1_date_of_birth"
                                            x-text="errors.director1_date_of_birth"></p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mt-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Phone</label>
                                        <input type="text" x-model="form.director1_phone"
                                            placeholder="Enter Phone Number"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.director1_phone"
                                            x-text="errors.director1_phone"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Email
                                            Address</label>
                                        <input type="email" x-model="form.director1_email"
                                            placeholder="Enter Email Address"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.director1_email"
                                            x-text="errors.director1_email"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">BVN</label>
                                        <input type="text" inputmode="numeric" maxlength="11"
                                            x-model="form.director1_bvn" placeholder="BVN"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.director1_bvn"
                                            x-text="errors.director1_bvn"></p>
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-semibold text-slate-800 mb-1.5">%Shares</label>
                                        <input type="number" min="0" max="100"
                                            x-model="form.director1_shares" placeholder="e.g. 40"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    </div>
                                </div>
                                <p class="mt-1 text-xs text-red-500" x-show="errors.director1_shares"
                                    x-text="errors.director1_shares"></p>
                            </div>

                            <hr class="border-slate-100" />

                            <div>
                                <h3 class="text-sm font-semibold text-[#0066ff] mb-3">Director II</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Name</label>
                                        <input type="text" x-model="form.director2_name" placeholder="Full Name"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Date of
                                            Birth</label>
                                        <input type="date" x-model="form.director2_date_of_birth"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mt-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Phone</label>
                                        <input type="text" x-model="form.director2_phone"
                                            placeholder="Enter Phone Number"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Email
                                            Address</label>
                                        <input type="email" x-model="form.director2_email"
                                            placeholder="Enter Email Address"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">BVN</label>
                                        <input type="text" inputmode="numeric" maxlength="11"
                                            x-model="form.director2_bvn" placeholder="BVN"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-semibold text-slate-800 mb-1.5">%Shares</label>
                                        <input type="number" min="0" max="100"
                                            x-model="form.director2_shares" placeholder="e.g. 40"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-1.5">Board Resolution
                                    Submitted?</label>
                                <select x-model="form.board_resolution_submitted"
                                    class="w-full sm:w-1/2 rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]">
                                    <option value="">Select</option>
                                    <option>Yes</option>
                                    <option>No</option>
                                </select>
                                <p class="mt-1 text-xs text-red-500" x-show="errors.board_resolution_submitted"
                                    x-text="errors.board_resolution_submitted"></p>
                            </div>
                        </div>

                        <!-- STEP 4: Cashflow, Loan & Disbursement -->
                        <div x-show="step === 4" x-cloak class="space-y-6">
                            <div>
                                <h3 class="text-sm font-semibold text-[#0066ff] mb-3">Cashflow Breakdown</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Average
                                            Monthly Turnover (₦)</label>
                                        <input type="number" x-model="form.avg_monthly_turnover"
                                            placeholder="e.g. 3000000"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.avg_monthly_turnover"
                                            x-text="errors.avg_monthly_turnover"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Average
                                            Monthly Expenses (₦)</label>
                                        <input type="number" x-model="form.avg_monthly_expenses"
                                            placeholder="e.g. 1200000"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.avg_monthly_expenses"
                                            x-text="errors.avg_monthly_expenses"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Average
                                            Monthly Income (₦)</label>
                                        <input type="number" x-model="form.avg_monthly_income"
                                            placeholder="e.g. 1200000"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.avg_monthly_income"
                                            x-text="errors.avg_monthly_income"></p>
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100" />

                            <div>
                                <h3 class="text-sm font-semibold text-[#0066ff] mb-3">Loan Details</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Loan Type
                                            <span class="text-red-500">*</span></label>
                                        <input type="text" x-model="form.loan_type" placeholder="Cash loan - New"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.loan_type"
                                            x-text="errors.loan_type"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Required Loan
                                            Amount (₦) <span class="text-red-500">*</span></label>
                                        <input type="number" x-model="form.loan_amount_requested"
                                            placeholder="e.g. 3000000"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.loan_amount_requested"
                                            x-text="errors.loan_amount_requested"></p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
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
                                        <input type="text" x-model="form.purpose_of_loan"
                                            placeholder="Brief Description"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100" />

                            <div>
                                <h3 class="text-sm font-semibold text-[#0066ff] mb-3">Disbursement Details</h3>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Bank
                                            Name</label>
                                        <input type="text" x-model="form.bank_name" placeholder="e.g. GTBank"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.bank_name"
                                            x-text="errors.bank_name"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Account
                                            Name</label>
                                        <input type="text" x-model="form.account_name" placeholder="Account name"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.account_name"
                                            x-text="errors.account_name"></p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-800 mb-1.5">Account
                                            Number</label>
                                        <input type="text" inputmode="numeric" maxlength="10"
                                            x-model="form.account_number" placeholder="10 - digit account number"
                                            class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#0066ff]/30 focus:border-[#0066ff]" />
                                        <p class="mt-1 text-xs text-red-500" x-show="errors.account_number"
                                            x-text="errors.account_number"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 5: Documents -->
                        <div x-show="step === 5" x-cloak class="space-y-6">
                            <h3 class="text-sm font-semibold text-[#0066ff]">Documents</h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">CAC Documents
                                        <span class="text-red-500">*</span></label>
                                    <label
                                        class="flex flex-col items-center justify-center text-center gap-1.5 rounded-xl bg-[#eef1ff] border border-dashed border-[#c7d2fe] p-6 cursor-pointer hover:bg-[#e6eaff] transition">
                                        <svg class="w-6 h-6 text-[#6366f1]" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M12 16.5V9m0 0l-3 3m3-3l3 3M6 20.25h12A2.25 2.25 0 0020.25 18V9a2.25 2.25 0 00-2.25-2.25h-1.379a1.5 1.5 0 01-1.06-.44l-1.122-1.12a1.5 1.5 0 00-1.06-.44H8.371a1.5 1.5 0 00-1.06.44l-1.122 1.12a1.5 1.5 0 01-1.06.44H3.75A2.25 2.25 0 001.5 9v9a2.25 2.25 0 002.25 2.25z" />
                                        </svg>
                                        <span class="text-xs text-slate-500"
                                            x-text="fileNames.cac_documents || 'CAC Certificate / Memart — JPG, PNG or PDF, max 10mb'"></span>
                                        <input type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf"
                                            @change="onFile('cac_documents', $event)" />
                                    </label>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.cac_documents"
                                        x-text="errors.cac_documents"></p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1.5">Representative ID
                                        Card <span class="text-red-500">*</span></label>
                                    <label
                                        class="flex flex-col items-center justify-center text-center gap-1.5 rounded-xl bg-[#eef1ff] border border-dashed border-[#c7d2fe] p-6 cursor-pointer hover:bg-[#e6eaff] transition">
                                        <svg class="w-6 h-6 text-[#6366f1]" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M12 16.5V9m0 0l-3 3m3-3l3 3M6 20.25h12A2.25 2.25 0 0020.25 18V9a2.25 2.25 0 00-2.25-2.25h-1.379a1.5 1.5 0 01-1.06-.44l-1.122-1.12a1.5 1.5 0 00-1.06-.44H8.371a1.5 1.5 0 00-1.06.44l-1.122 1.12a1.5 1.5 0 01-1.06.44H3.75A2.25 2.25 0 001.5 9v9a2.25 2.25 0 002.25 2.25z" />
                                        </svg>
                                        <span class="text-xs text-slate-500"
                                            x-text="fileNames.representative_id_card || 'JPG, PNG or PDF, max 5mb'"></span>
                                        <input type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf"
                                            @change="onFile('representative_id_card', $event)" />
                                    </label>
                                    <p class="mt-1 text-xs text-red-500" x-show="errors.representative_id_card"
                                        x-text="errors.representative_id_card"></p>
                                </div>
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
                                        x-text="fileNames.additional_documents || 'Select multiple files — Utility bills, bank statements, etc.'"></span>
                                    <input type="file" multiple class="hidden" accept=".jpg,.jpeg,.png,.pdf"
                                        @change="onFile('additional_documents', $event, true)" />
                                </label>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-2">How did you know about
                                    us?</label>
                                <div class="flex flex-wrap gap-2">
                                    <template
                                        x-for="option in ['SMS', 'Email', 'Radio', 'Flyers', 'Social Media', 'Bill Board', 'Website', 'Referral', 'Sales Person']"
                                        :key="option">
                                        <button type="button" @click="form.how_did_you_know = option"
                                            class="px-4 py-2 rounded-lg text-xs font-semibold border transition"
                                            :class="form.how_did_you_know === option ?
                                                'bg-[#031c4f] text-white border-[#031c4f]' :
                                                'bg-white text-slate-700 border-slate-200 hover:border-slate-300'"
                                            x-text="option"></button>
                                    </template>
                                </div>
                            </div>

                            <div class="border-t border-slate-100 pt-5">
                                <h3 class="text-sm font-semibold text-[#0066ff] mb-2">Confirmation &amp; Acceptance
                                </h3>
                                <div
                                    class="bg-slate-50 border border-slate-100 rounded-lg p-4 text-xs text-slate-500 leading-relaxed">
                                    I hereby confirm my application for the above facility and certify that all
                                    information provided is correct and complete. I authorize Rex to make any enquiry
                                    necessary for evaluating this application.
                                </div>
                            </div>

                            <label class="flex items-start gap-2.5 text-xs text-slate-600">
                                <input type="checkbox" x-model="form.terms_accepted"
                                    class="mt-0.5 rounded border-slate-300 text-[#0066ff] focus:ring-[#0066ff]/30" />
                                I confirm that all information provided is true, complete and accurate. I authorize Rex
                                to make any enquiries necessary to evaluate my application.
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
                                Your RexCredit Corporate Loan application has been logged successfully. We've sent a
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
        function corporateLoanApplication() {
            return {
                step: 1,
                totalSteps: 5,
                stepTitles: [
                    'Company Details',
                    'Representative Details',
                    'Directors Details (Total shares should be at least 70%)',
                    'Cashflow Breakdown, Loan Details & Disbursement Details',
                    'Documents',
                ],
                form: {
                    company_name: '',
                    company_type: '',
                    rc_number: '',
                    official_phone_1: '',
                    official_phone_2: '',
                    official_email: '',
                    official_address: '',
                    state: '',
                    city: '',
                    lga: '',
                    address_status: '',
                    years_at_location: '',
                    industry: '',

                    rep_first_name: '',
                    rep_last_name: '',
                    rep_is_director: '',
                    rep_bvn: '',
                    rep_date_of_birth: '',
                    rep_gender: '',
                    rep_mobile_1: '',
                    rep_mobile_2: '',
                    rep_state: '',
                    rep_city: '',
                    rep_lga: '',
                    rep_home_address: '',

                    director1_name: '',
                    director1_date_of_birth: '',
                    director1_phone: '',
                    director1_email: '',
                    director1_bvn: '',
                    director1_shares: '',

                    director2_name: '',
                    director2_date_of_birth: '',
                    director2_phone: '',
                    director2_email: '',
                    director2_bvn: '',
                    director2_shares: '',

                    board_resolution_submitted: '',

                    avg_monthly_turnover: '',
                    avg_monthly_expenses: '',
                    avg_monthly_income: '',

                    loan_type: '',
                    loan_amount_requested: '',
                    loan_tenure_months: '',
                    purpose_of_loan: '',

                    bank_name: '',
                    account_name: '',
                    account_number: '',

                    how_did_you_know: '',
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

                    ['cac_documents', 'representative_id_card'].forEach((key) => {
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
                        const response = await fetch('{{ route('corporate-loan.store') }}', {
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
                                ['company_name', 'company_type', 'rc_number', 'official_phone_1', 'official_email',
                                    'official_address', 'state', 'city', 'lga', 'address_status',
                                    'years_at_location', 'industry'
                                ],
                                ['rep_first_name', 'rep_last_name', 'rep_is_director', 'rep_bvn',
                                    'rep_date_of_birth', 'rep_gender', 'rep_mobile_1', 'rep_state', 'rep_city',
                                    'rep_lga', 'rep_home_address'
                                ],
                                ['director1_name', 'director1_date_of_birth', 'director1_phone', 'director1_email',
                                    'director1_bvn', 'director1_shares', 'board_resolution_submitted'
                                ],
                                ['avg_monthly_turnover', 'avg_monthly_expenses', 'avg_monthly_income', 'loan_type',
                                    'loan_amount_requested', 'loan_tenure_months', 'bank_name', 'account_name',
                                    'account_number'
                                ],
                                ['cac_documents', 'representative_id_card', 'terms_accepted'],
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
