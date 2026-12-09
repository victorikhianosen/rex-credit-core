<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <link rel="icon" href="{{ asset('site/favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('site/favicon.svg') }}" type="image/svg+xml">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>RexCredit Personal Loan Application - Rex</title>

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
        [x-cloak] { display: none !important; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    @include('site.new.layout.appsflyer')
</head>
<body
    x-data="rexCreditForm()"
    class="text-slate-900 antialiased font-sans min-h-screen w-full bg-white"
>

    <!-- TOP GRADIENT HEADER + NAV -->
    <div class="bg-gradient-to-b from-[#eaf2ff] via-[#dbe8ff] to-white pb-24 sm:pb-32">

        <!-- Navigation Bar -->
        @include('site.new.layout.navbar')

        <!-- Page Heading -->
        <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 sm:pt-14 text-center space-y-2">
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold tracking-tight text-[#031c4f]">
                RexCredit Personal Loan Application
            </h1>
            <p class="text-[#36393F] text-sm sm:text-base font-normal">
                For salaried individuals, self-employed, and business owners seeking personal financing.
            </p>
        </div>
    </div>

    <!-- FORM CARD (pulled up over the gradient, like the reference) -->
    <div class="max-w-3xl mx-auto px-4 sm:px-6 -mt-16 sm:-mt-20 pb-20 sm:pb-28 relative z-10">
        <div class="bg-white rounded-[12px] shadow-xl border border-slate-100 p-6 sm:p-10">

            <!-- Step Title + Progress -->
            <div class="mb-6 sm:mb-8 space-y-3">
                <h2 class="text-lg sm:text-xl font-semibold text-[#031c4f]" x-text="stepTitles[step - 1]"></h2>
                <p class="text-xs sm:text-sm text-slate-400 font-medium">
                    Step <span x-text="step"></span> of <span x-text="totalSteps"></span>
                </p>
                <div class="w-full h-2 bg-[#dbe8ff] rounded-full overflow-hidden">
                    <div
                        class="h-full bg-[#031c4f] rounded-full transition-all duration-300"
                        :style="`width: ${(step / totalSteps) * 100}%`"
                    ></div>
                </div>
            </div>

            <!-- ============================= -->
            <!-- STEP 1: Personal Details -->
            <!-- ============================= -->
            <div x-show="step === 1" x-cloak class="space-y-5">

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Title</label>
                    <select x-model="form.title" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue">
                        <option value="">Select</option>
                        <option>Mr</option>
                        <option>Mrs</option>
                        <option>Miss</option>
                        <option>Dr</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">First Name</label>
                        <input type="text" x-model="form.firstName" placeholder="First name" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Middle Name</label>
                        <input type="text" x-model="form.middleName" placeholder="Middle name" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Last Name</label>
                        <input type="text" x-model="form.lastName" placeholder="Last name" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Bank Verification Number (BVN)</label>
                        <input type="text" x-model="form.bvn" maxlength="11" placeholder="11-digit BVN" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">National Identity Number (NIN)</label>
                        <input type="text" x-model="form.nin" maxlength="11" placeholder="11-digit NIN" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Date of Birth</label>
                        <input type="date" x-model="form.dob" placeholder="dd/mm/yyyy" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Gender</label>
                        <select x-model="form.gender" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue">
                            <option value="">Select</option>
                            <option>Male</option>
                            <option>Female</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Mobile Number</label>
                        <input type="tel" x-model="form.mobile" placeholder="e.g. 08012345768" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Other Number</label>
                        <input type="tel" x-model="form.otherNumber" placeholder="Alternate number" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Social Media Handle</label>
                        <input type="text" x-model="form.socialMedia" placeholder="e.g. @yourhandle" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Email Address</label>
                        <input type="email" x-model="form.email" placeholder="you@example.com" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Home Address</label>
                    <input type="text" x-model="form.homeAddress" placeholder="Street address" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">State</label>
                        <input type="text" x-model="form.state" placeholder="e.g. Lagos" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">City</label>
                        <input type="text" x-model="form.city" placeholder="e.g. Ikeja" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">LGA</label>
                        <input type="text" x-model="form.lga" placeholder="Local Govt. Area" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Landmark</label>
                        <input type="text" x-model="form.landmark" placeholder="Nearest landmark" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Residential Status</label>
                        <select x-model="form.residentialStatus" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue">
                            <option value="">Select</option>
                            <option>Owned</option>
                            <option>Rented</option>
                            <option>Living with Family</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">When did you start living here</label>
                        <input type="date" x-model="form.livingSince" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Living with</label>
                        <select x-model="form.livingWith" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue">
                            <option value="">Select</option>
                            <option>Alone</option>
                            <option>Family</option>
                            <option>Roommate</option>
                            <option>Spouse</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Means of Identification</label>
                        <select x-model="form.meansOfId" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue">
                            <option value="">Select</option>
                            <option>National ID Card</option>
                            <option>Driver's License</option>
                            <option>International Passport</option>
                            <option>Voter's Card</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">ID Number</label>
                        <input type="text" x-model="form.idNumber" placeholder="Enter ID Number" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                </div>

            </div>

            <!-- ============================= -->
            <!-- STEP 2: Marital Status & Dependants -->
            <!-- ============================= -->
            <div x-show="step === 2" x-cloak class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Marital Status</label>
                        <select x-model="form.maritalStatus" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue">
                            <option value="">Select</option>
                            <option>Single</option>
                            <option>Married</option>
                            <option>Divorced</option>
                            <option>Widowed</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Number of Children</label>
                        <input type="number" min="0" x-model="form.numberOfChildren" placeholder="0" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Number of Dependants</label>
                        <input type="number" min="0" x-model="form.numberOfDependants" placeholder="0" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                </div>
            </div>

            <!-- ============================= -->
            <!-- STEP 3: Next of Kin Details -->
            <!-- ============================= -->
            <div x-show="step === 3" x-cloak class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Full Name</label>
                        <input type="text" x-model="form.kinFullName" placeholder="Full name" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Phone Number</label>
                        <input type="tel" x-model="form.kinPhone" placeholder="Enter Phone Number" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Home Address</label>
                        <input type="text" x-model="form.kinAddress" placeholder="Street address" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                    </div>
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Relationship</label>
                        <select x-model="form.kinRelationship" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue">
                            <option value="">Select</option>
                            <option>Parent</option>
                            <option>Sibling</option>
                            <option>Spouse</option>
                            <option>Child</option>
                            <option>Other</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- ============================= -->
            <!-- STEP 4: Educational Status & Employment Details -->
            <!-- ============================= -->
            <div x-show="step === 4" x-cloak class="space-y-6">

                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-[#031c4f] mb-3">Educational Status</label>
                    <div class="flex flex-wrap gap-2 sm:gap-3">
                        <template x-for="option in ['Primary School Cert.', 'Secondary School Cert.', 'Graduate', 'Post Graduate']" :key="option">
                            <button
                                type="button"
                                @click="form.educationalStatus = option"
                                class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border transition"
                                :class="form.educationalStatus === option
                                    ? 'bg-[#031c4f] text-white border-[#031c4f]'
                                    : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'"
                                x-text="option"
                            ></button>
                        </template>
                    </div>
                </div>

                <hr class="border-slate-100" />

                <div>
                    <h3 class="text-xs sm:text-sm font-semibold text-[#031c4f] mb-4">Employment Details</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Employment Status</label>
                            <select x-model="form.employmentStatus" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue">
                                <option value="">Select</option>
                                <option>Salaried</option>
                                <option>Self-Employed</option>
                                <option>Business Owner</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Company Name</label>
                            <input type="text" x-model="form.companyName" placeholder="Employer / company name" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5 mt-4 sm:mt-5">
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Industry</label>
                            <select x-model="form.industry" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue">
                                <option value="">Select</option>
                                <option>Technology</option>
                                <option>Finance</option>
                                <option>Healthcare</option>
                                <option>Education</option>
                                <option>Retail</option>
                                <option>Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Employment Month & Year</label>
                            <input type="month" x-model="form.employmentDate" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5 mt-4 sm:mt-5">
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Monthly Net Salary (₦)</label>
                            <input type="number" x-model="form.monthlyNetSalary" placeholder="e.g. 200000.00" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Monthly Net Expenses (₦)</label>
                            <input type="number" x-model="form.monthlyNetExpenses" placeholder="e.g. 80000.00" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5 mt-4 sm:mt-5">
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Current Salary Pay Dates (₦)</label>
                            <input type="text" x-model="form.salaryPayDates" placeholder="e.g. 25th of every month" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Head Office / Work Address (₦)</label>
                            <input type="text" x-model="form.workAddress" placeholder="Place of work address" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                    </div>

                    <!-- Fill at least one of the following -->
                    <div class="mt-5 sm:mt-6 bg-[#eef4ff] rounded-[12px] p-4 sm:p-6">
                        <p class="text-[10px] sm:text-xs font-semibold tracking-wider text-rexBlue uppercase mb-4">
                            Fill at least one of the following
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Official Work Email</label>
                                <input type="email" x-model="form.workEmail" placeholder="you@company.com" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue bg-white" />
                                <p class="text-[10px] sm:text-xs text-slate-400 mt-1">Should be your personal company email, not a general company inbox</p>
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Company Phone Number</label>
                                <input type="tel" x-model="form.companyPhone" placeholder="Company Phone" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue bg-white" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5 mt-4 sm:mt-5">
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Colleague's Name</label>
                                <input type="text" x-model="form.colleagueName" placeholder="Colleague at workplace" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue bg-white" />
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Colleague's Phone Number</label>
                                <input type="tel" x-model="form.colleaguePhone" placeholder="Colleague's phone" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue bg-white" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================= -->
            <!-- STEP 5: Loan Details & Disbursement Details -->
            <!-- ============================= -->
            <div x-show="step === 5" x-cloak class="space-y-6">

                <div>
                    <h3 class="text-xs sm:text-sm font-semibold text-[#031c4f] mb-4">Loan Details</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Required Loan Amount (₦)</label>
                            <input type="number" x-model="form.loanAmount" placeholder="e.g. 3000000" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Loan Tenure (Months)</label>
                            <input type="number" x-model="form.loanTenure" placeholder="e.g. 12" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Purpose of Loan</label>
                            <input type="text" x-model="form.loanPurpose" placeholder="Purpose" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                    </div>
                </div>

                <hr class="border-slate-100" />

                <div>
                    <h3 class="text-xs sm:text-sm font-semibold text-[#031c4f] mb-4">Disbursement Details</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Bank Name</label>
                            <input type="text" x-model="form.bankName" placeholder="e.g. GTBank" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Account Name</label>
                            <input type="text" x-model="form.accountName" placeholder="Account name" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Account Number</label>
                            <input type="text" maxlength="10" x-model="form.accountNumber" placeholder="10-digit account number" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-rexBlue/30 focus:border-rexBlue" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================= -->
            <!-- STEP 6: Documents -->
            <!-- ============================= -->
            <div x-show="step === 6" x-cloak class="space-y-6">

                <h3 class="text-xs sm:text-sm font-semibold text-[#031c4f]">Documents</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">

                    <!-- Passport Photograph -->
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Passport Photograph</label>
                        <label class="cursor-pointer flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#c3d9ff] bg-[#eef4ff] rounded-[12px] px-4 py-8 text-center hover:bg-[#e4eeff] transition">
                            <input type="file" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="onFile('passport_photo', $event)" />
                            <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                                <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16" />
                                </svg>
                            </div>
                            <span class="text-xs sm:text-sm font-semibold text-slate-700" x-text="fileNames.passport_photo || 'Passport Photo'"></span>
                            <span class="text-[10px] sm:text-xs text-slate-400">JPG, PNG or PDF - Max 5mb</span>
                        </label>
                        <p class="mt-1 text-xs text-red-500" x-show="errors.passport_photo" x-text="errors.passport_photo"></p>
                    </div>

                    <!-- Payslip or Employment Letter -->
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Payslip or Employment Letter</label>
                        <label class="cursor-pointer flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#c3d9ff] bg-[#eef4ff] rounded-[12px] px-4 py-8 text-center hover:bg-[#e4eeff] transition">
                            <input type="file" accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="onFile('payslip', $event)" />
                            <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                                <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16" />
                                </svg>
                            </div>
                            <span class="text-xs sm:text-sm font-semibold text-slate-700" x-text="fileNames.payslip || 'Payslip or employment letter'"></span>
                            <span class="text-[10px] sm:text-xs text-slate-400">JPG, PNG or PDF - Max 5mb</span>
                        </label>
                        <p class="mt-1 text-xs text-red-500" x-show="errors.payslip" x-text="errors.payslip"></p>
                    </div>
                </div>

                <!-- Additional Documents -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-1.5">Additional Documents</label>
                    <label class="cursor-pointer flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#c3d9ff] bg-[#eef4ff] rounded-[12px] px-4 py-8 text-center hover:bg-[#e4eeff] transition">
                        <input type="file" multiple accept=".jpg,.jpeg,.png,.pdf" class="hidden" @change="onFile('additional_documents', $event, true)" />
                        <div class="w-9 h-9 rounded-lg bg-[#dbe8ff] flex items-center justify-center">
                            <svg class="w-5 h-5 text-rexBlue" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16" />
                            </svg>
                        </div>
                        <span class="text-xs sm:text-sm font-semibold text-slate-700" x-text="fileNames.additional_documents || 'Select Multiple Files'"></span>
                        <span class="text-[10px] sm:text-xs text-slate-400">Utility bills, bank statements, ID card etc.</span>
                    </label>
                </div>

                <div class="rounded-lg bg-red-50 border border-red-200 p-3.5 text-sm text-red-700 leading-relaxed whitespace-pre-line" x-show="generalError" x-cloak x-text="generalError"></div>

                <!-- How did you know about us -->
                <div>
                    <label class="block text-xs sm:text-sm font-semibold text-[#031c4f] mb-3">How did you know about us?</label>
                    <div class="flex flex-wrap gap-2 sm:gap-3">
                        <template x-for="option in ['SMS', 'Email', 'Radio', 'Flyers', 'Social Media', 'Bill Board', 'Website', 'Referral', 'Sales Person']" :key="option">
                            <button
                                type="button"
                                @click="form.howDidYouKnow = option"
                                class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold border transition"
                                :class="form.howDidYouKnow === option
                                    ? 'bg-[#031c4f] text-white border-[#031c4f]'
                                    : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'"
                                x-text="option"
                            ></button>
                        </template>
                    </div>
                </div>

                <!-- Confirmation Checkbox -->
                <label class="flex items-start gap-3 bg-[#eef4ff] rounded-[12px] p-4 sm:p-5 cursor-pointer">
                    <input type="checkbox" x-model="form.confirmed" class="mt-0.5 w-4 h-4 rounded border-slate-300 text-rexBlue focus:ring-rexBlue/30 shrink-0" />
                    <span class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        I confirm that all information provided is true, complete and accurate. I authorise Rex to make enquiries necessary to evaluate my application.
                    </span>
                </label>
            </div>

            <!-- ============================= -->
            <!-- NAVIGATION BUTTONS -->
            <!-- ============================= -->
            <div class="flex items-center justify-end gap-3 mt-8 sm:mt-10">
                <button
                    type="button"
                    x-show="step > 1"
                    @click="prevStep()"
                    class="px-6 py-2.5 rounded-xl text-sm font-semibold bg-[#dbe8ff] text-[#031c4f] hover:bg-[#c3d9ff] transition"
                >
                    Back
                </button>

                <button
                    type="button"
                    x-show="step < totalSteps"
                    @click="nextStep()"
                    class="px-6 py-2.5 rounded-xl text-sm font-semibold bg-[#031c4f] text-white hover:bg-[#052161] transition shadow-md"
                >
                    Proceed
                </button>

                <button
                    type="button"
                    x-show="step === totalSteps"
                    :disabled="!form.confirmed || submitting"
                    :class="form.confirmed ? 'bg-[#031c4f] hover:bg-[#052161] cursor-pointer' : 'bg-slate-300 cursor-not-allowed'"
                    @click="submit()"
                    class="px-6 py-2.5 rounded-xl text-sm font-semibold text-white transition shadow-md disabled:opacity-60"
                >
                    <span x-show="!submitting">Submit Application</span>
                    <span x-show="submitting" x-cloak>Submitting...</span>
                </button>
            </div>

        </div>
    </div>

    <!-- ============================= -->
    <!-- SUCCESS MODAL -->
    <!-- ============================= -->
    <div
        x-show="showSuccess"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm px-4"
    >
        <div
            x-show="showSuccess"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            @click.outside="showSuccess = false"
            class="bg-white rounded-[12px] shadow-2xl max-w-md w-full p-6 sm:p-8 text-center space-y-5"
        >
            <!-- Success Icon -->
            <div class="mx-auto w-16 h-16 rounded-full bg-emerald-500 flex items-center justify-center">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                </svg>
            </div>

            <div class="space-y-1.5">
                <h3 class="text-lg sm:text-xl font-semibold text-[#031c4f]">Thank You, Application Received!</h3>
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                    Your RexCredit Personal Loan application has been logged successfully. We sent a verification email with full terms and conditions to your registered email address.
                </p>
            </div>

            <!-- Application Summary -->
            <div class="bg-[#eef4ff] rounded-[12px] p-4 sm:p-5 text-left space-y-2.5">
                <p class="text-xs sm:text-sm font-semibold text-[#031c4f] mb-1">Application Summary</p>
                <div class="flex items-center justify-between text-xs sm:text-sm">
                    <span class="text-slate-500">Application Reference</span>
                    <span class="font-semibold text-[#031c4f]" x-text="applicationRef"></span>
                </div>
                <div class="flex items-center justify-between text-xs sm:text-sm">
                    <span class="text-slate-500">Loan Type</span>
                    <span class="font-semibold text-[#031c4f]" x-text="loanType"></span>
                </div>
                <div class="flex items-center justify-between text-xs sm:text-sm">
                    <span class="text-slate-500">Submission Date</span>
                    <span class="font-semibold text-[#031c4f]" x-text="submissionDate"></span>
                </div>
                <div class="flex items-center justify-between text-xs sm:text-sm">
                    <span class="text-slate-500">Status</span>
                    <span class="font-semibold text-rexBlue">Under Review (Est. 24h)</span>
                </div>
            </div>

            <button
                type="button"
                @click="showSuccess = false"
                class="w-full py-3 rounded-xl text-sm font-semibold bg-[#031c4f] text-white hover:bg-[#052161] transition"
            >
                Ok
            </button>
        </div>
    </div>

    @include('site.new.layout.footer')

    <script>
        function rexCreditForm() {
            return {
                step: 1,
                totalSteps: 6,
                showSuccess: false,
                applicationRef: '',
                loanType: 'RexCredit Personal Loan',
                submissionDate: '',
                submitting: false,
                errors: {},
                generalError: '',
                files: {},
                fileNames: {},
                stepTitles: [
                    'Personal Details',
                    'Marital Status & Dependants',
                    'Next of Kin Details',
                    'Educational Status & Employment Details',
                    'Loan Details & Disbursement Details',
                    'Documents',
                ],
                form: {
                    // Step 1
                    title: '', firstName: '', middleName: '', lastName: '',
                    bvn: '', nin: '', dob: '', gender: '', mobile: '', otherNumber: '',
                    socialMedia: '', email: '', homeAddress: '', state: '', city: '', lga: '',
                    landmark: '', residentialStatus: '', livingSince: '', livingWith: '',
                    meansOfId: '', idNumber: '',
                    // Step 2
                    maritalStatus: '', numberOfChildren: '', numberOfDependants: '',
                    // Step 3
                    kinFullName: '', kinPhone: '', kinAddress: '', kinRelationship: '',
                    // Step 4
                    educationalStatus: '', employmentStatus: '', companyName: '', industry: '',
                    employmentDate: '', monthlyNetSalary: '', monthlyNetExpenses: '',
                    salaryPayDates: '', workAddress: '', workEmail: '', companyPhone: '',
                    colleagueName: '', colleaguePhone: '',
                    // Step 5
                    loanAmount: '', loanTenure: '', loanPurpose: '',
                    bankName: '', accountName: '', accountNumber: '',
                    // Step 6
                    howDidYouKnow: '', confirmed: false,
                },
                nextStep() {
                    if (this.step < this.totalSteps) {
                        this.step++;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                },
                prevStep() {
                    if (this.step > 1) {
                        this.step--;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                },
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
                async submit() {
                    if (!this.form.confirmed || this.submitting) return;

                    this.errors = {};
                    this.generalError = '';

                    const oversized = [];
                    Object.values(this.files).forEach((val) => {
                        const list = Array.isArray(val) ? val : (val ? [val] : []);
                        list.forEach((f) => { if (f && f.size > 20 * 1024 * 1024) oversized.push(f.name); });
                    });
                    if (oversized.length) {
                        this.generalError = 'These files are larger than the 20MB limit: ' + oversized.join(', ');
                        return;
                    }

                    this.submitting = true;

                    const fieldMap = {
                        title: 'title', firstName: 'first_name', middleName: 'middle_name', lastName: 'last_name',
                        bvn: 'bvn', nin: 'nin', dob: 'date_of_birth', gender: 'gender', mobile: 'mobile',
                        otherNumber: 'other_number', socialMedia: 'social_media', email: 'email',
                        homeAddress: 'home_address', state: 'state', city: 'city', lga: 'lga',
                        landmark: 'landmark', residentialStatus: 'residential_status', livingSince: 'living_since',
                        livingWith: 'living_with', meansOfId: 'means_of_id', idNumber: 'id_number',
                        maritalStatus: 'marital_status', numberOfChildren: 'number_of_children',
                        numberOfDependants: 'number_of_dependants',
                        kinFullName: 'kin_full_name', kinPhone: 'kin_phone', kinAddress: 'kin_address',
                        kinRelationship: 'kin_relationship',
                        educationalStatus: 'educational_status', employmentStatus: 'employment_status',
                        companyName: 'company_name', industry: 'industry', employmentDate: 'employment_month_year',
                        monthlyNetSalary: 'monthly_net_salary', monthlyNetExpenses: 'monthly_net_expenses',
                        salaryPayDates: 'salary_pay_dates', workAddress: 'work_address', workEmail: 'work_email',
                        companyPhone: 'company_phone', colleagueName: 'colleague_name', colleaguePhone: 'colleague_phone',
                        loanAmount: 'loan_amount', loanTenure: 'loan_tenure', loanPurpose: 'loan_purpose',
                        bankName: 'bank_name', accountName: 'account_name', accountNumber: 'account_number',
                        howDidYouKnow: 'how_did_you_know', confirmed: 'confirmed',
                    };

                    const data = new FormData();
                    Object.entries(fieldMap).forEach(([localKey, remoteKey]) => {
                        const value = this.form[localKey];
                        if (remoteKey === 'confirmed') {
                            data.append(remoteKey, value ? '1' : '0');
                        } else {
                            data.append(remoteKey, value ?? '');
                        }
                    });

                    ['passport_photo', 'payslip'].forEach((key) => {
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
                        const response = await fetch('{{ route('personal-loan.store') }}', {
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
                                this.generalError = 'Your uploaded files are too large. Please upload smaller files and try again.';
                            } else if (response.status === 419) {
                                this.generalError = 'Your session expired. Please refresh the page and submit again.';
                            } else {
                                this.generalError = 'Server error (HTTP ' + response.status + '): '
                                    + (rawBody ? rawBody.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 300) : 'empty response.');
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
                                ['first_name', 'last_name', 'bvn', 'nin', 'date_of_birth', 'gender', 'mobile', 'email', 'home_address', 'state', 'city', 'lga', 'residential_status', 'means_of_id', 'id_number'],
                                ['marital_status'],
                                ['kin_full_name', 'kin_phone', 'kin_relationship'],
                                ['educational_status', 'employment_status', 'company_name', 'industry', 'monthly_net_salary', 'work_email'],
                                ['loan_amount', 'loan_tenure', 'bank_name', 'account_name', 'account_number'],
                                ['passport_photo', 'payslip', 'confirmed'],
                            ];
                            const firstErrorField = Object.keys(this.errors)[0];
                            const failingStep = stepFields.findIndex((fields) => fields.includes(firstErrorField));
                            if (failingStep !== -1) this.step = failingStep + 1;

                            return;
                        }

                        if (!response.ok || !result.success) {
                            const apiErrors = (result.errors && typeof result.errors === 'object')
                                ? Object.values(result.errors).flat()
                                : [];
                            this.generalError = [
                                result.message || 'We could not submit your application right now. Please try again.',
                                ...apiErrors,
                            ].filter(Boolean).join('\n');
                            return;
                        }

                        this.applicationRef = result.application.reference;
                        this.loanType = result.application.loan_type;
                        this.submissionDate = result.application.submission_date;
                        this.showSuccess = true;
                    } catch (e) {
                        this.generalError = 'We could not submit your application right now. Please check your connection and try again.';
                    } finally {
                        this.submitting = false;
                    }
                }
            }
        }
    </script>

    <script src="{{ asset('site/js/quick-form-check.js') }}"></script>
</body>
</html>