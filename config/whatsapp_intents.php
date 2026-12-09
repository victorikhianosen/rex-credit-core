<?php

return [
    'version' => 1,

    /*
    |--------------------------------------------------------------------------
    | Currency aliases — maps anything a user might type to an ISO currency code.
    | Keys are lowercase. Used by SavingsAccountResolver::normalizeCurrency().
    |--------------------------------------------------------------------------
    */
    'currency_aliases' => [
        // NGN
        'ngn'          => 'NGN',
        'naira'        => 'NGN',
        'nigerian naira' => 'NGN',
        '₦'            => 'NGN',
        // USD
        'usd'          => 'USD',
        'dollar'       => 'USD',
        'dollars'      => 'USD',
        'us dollar'    => 'USD',
        'us dollars'   => 'USD',
        'american dollar' => 'USD',
        '$'            => 'USD',
        // USDC
        'usdc'         => 'USDC',
        'usd coin'     => 'USDC',
        'stable coin'  => 'USDC',
        'stablecoin'   => 'USDC',
        // GBP
        'gbp'          => 'GBP',
        'pound'        => 'GBP',
        'pounds'       => 'GBP',
        'sterling'     => 'GBP',
        'british pound' => 'GBP',
        '£'            => 'GBP',
        // EUR
        'eur'          => 'EUR',
        'euro'         => 'EUR',
        'euros'        => 'EUR',
        '€'            => 'EUR',
    ],

    'cancel_keywords' => [
        'cancel', 'stop', 'quit', 'exit', 'abort', 'nevermind', 'never mind',
    ],

    'normalizers' => [
        'networks' => [
            'mtn' => ['mtn', 'mtn nigeria'],
            'airtel' => ['airtel', 'zain'],
            'glo' => ['glo', 'globacom'],
            '9mobile' => ['9mobile', 'etisalat'],
        ],
        'tv_providers' => [
            'DSTV' => ['dstv', 'ds tv'],
            'GOTV' => ['gotv', 'go tv'],
            'STARTIMES' => ['startimes', 'star times'],
        ],
        'electricity_aliases' => [
            'electricity', 'light bill', 'power bill', 'meter recharge', 'token', 'nepa', 'phcn',
        ],
        'number_suffixes' => [
            'k' => 1000,
            'm' => 1000000,
        ],
    ],

    'slot_hints' => [
        'amount' => ['amount', 'sum', '₦', 'naira', 'k'],
        'phone_number' => ['phone', 'number', 'line', 'mobile'],
        'account_number' => ['account', 'acct', 'a/c'],
        'bank_name' => ['bank', 'gtbank', 'uba', 'access', 'opay', 'palmpay', 'moniepoint', 'kuda'],
        'date_range' => ['today', 'yesterday', 'this week', 'this month', 'last month', 'recent', 'latest'],
        'transaction_type' => ['credit', 'debit', 'transfer', 'airtime', 'data', 'electricity', 'tv'],
    ],

    'intents' => [
        'greeting' => [
            'description' => 'Greeting, hello, conversational opener.',
            'state' => 'idle',
            'keywords' => ['hi', 'hello', 'hey', 'good morning', 'good afternoon', 'good evening'],
            'phrases' => ['hello rex', 'hi rex', 'hey there', 'how are you'],
            'required_slots' => [],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'help' => [
            'description' => 'Ask what the bot can do.',
            'state' => 'idle',
            'keywords' => ['help', 'menu', 'options', 'services', 'commands'],
            'phrases' => ['what can you do', 'how can you help', 'show menu', 'show options'],
            'required_slots' => [],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'register' => [
            'description' => 'Create a new customer profile for someone who has never banked with us before.',
            'state' => 'registering',
            'keywords' => ['register', 'signup', 'sign up', 'onboard', 'new customer'],
            'phrases' => ['register me', 'i am new', 'i am a new customer', 'i want to register', 'sign me up', 'become a customer', 'i am not yet registered'],
            'required_slots' => ['first_name', 'last_name', 'email', 'dob', 'id_type', 'id_value', 'passport_media_id'],
            'optional_slots' => ['phone'],
            'risk_level' => 'medium',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'open_account' => [
            'description' => 'Open a savings account or get an account number — for existing registered customers.',
            'state' => 'opening_account',
            'keywords' => ['open account', 'activate account', 'create account', 'i want account', 'i need account'],
            'phrases' => ['open an account', 'get account number', 'create my wallet', 'open savings account', 'i want an account', 'get me an account', 'create account for me'],
            'required_slots' => [],
            'optional_slots' => [],
            'risk_level' => 'medium',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'get_account_number' => [
            'description' => 'Return the user account number or receiving details. Use this when the user wants to receive money, fund their account, load money, top up, or asks for their account/bank details.',
            'state' => 'idle',
            'keywords' => [
                'account number', 'account details', 'bank details',
                'fund', 'top up', 'topup', 'load', 'receive',
            ],
            'phrases' => [
                'what is my account number', 'send my account number',
                'how can i receive money', 'show my account details',
                'fund my account', 'i want to fund', 'how do i fund',
                'load my account', 'i want to load', 'load money',
                'top up my account', 'i want to top up', 'top up',
                'how can someone send me', 'how do i receive money',
                'what is my bank details', 'my account number', 'my account details',
            ],
            'required_slots' => [],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'check_balance' => [
            'description' => 'Show current savings balance.',
            'state' => 'idle',
            'keywords' => [
                'balance', 'account balance', 'available balance', 'wallet balance',
                'current balance', 'my balance', 'check balance', 'show balance',
                'update balance', 'refresh balance', 'account update', 'update account',
                'update account balance', 'my account balance',
                // currency-qualified variants
                'ngn balance', 'naira balance', 'my ngn balance', 'my naira balance',
                // pidgin variants
                'wetin be my balance', 'how much i get', 'how much i have',
                'check my account', 'wetin remain for my account',
            ],
            'phrases' => [
                'what is my balance', 'what\'s my balance', 'tell me my balance',
                'how much do i have', 'how much is in my account',
                'show my balance', 'show my account balance',
                'what is my account balance', 'my current balance',
                'update my account balance', 'update account balance',
                'refresh my account', 'refresh my balance',
                'check balance', 'check my balance', 'check my account balance',
                // pidgin
                'how much i get for my account', 'wetin be my balance',
                'check my acct', 'see my balance',
            ],
            'required_slots' => [],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'send_money' => [
            'description' => 'Transfer funds to another account.',
            'state' => 'sending_money',
            'keywords' => ['send money', 'transfer', 'bank transfer', 'pay someone'],
            'phrases' => ['send 5k to', 'transfer 10000 to', 'make transfer', 'move money', 'pay john'],
            'required_slots' => ['amount', 'recipient_account', 'recipient_bank'],
            'optional_slots' => ['recipient_name', 'narration'],
            'risk_level' => 'high',
            'confirmation_required' => true,
            'otp_required' => true,
        ],

        'buy_airtime' => [
            'description' => 'Buy airtime for a phone number.',
            'state' => 'buying_airtime',
            'keywords' => ['airtime', 'recharge', 'top up', 'topup'],
            'phrases' => ['buy airtime', 'recharge my phone', 'load airtime', 'top up my line', 'send airtime'],
            'required_slots' => ['phone_number', 'network', 'amount'],
            'optional_slots' => [],
            'risk_level' => 'high',
            'confirmation_required' => true,
            'otp_required' => true,
        ],

        'buy_data' => [
            'description' => 'Buy mobile data bundle.',
            'state' => 'buying_data',
            'keywords' => ['data', 'bundle', 'internet', 'data plan'],
            'phrases' => ['buy data', 'subscribe data', 'buy internet', 'activate data plan', 'send data'],
            'required_slots' => ['phone_number', 'network', 'tariffTypeId'],
            'optional_slots' => ['data_plan', 'amount'],
            'risk_level' => 'high',
            'confirmation_required' => true,
            'otp_required' => true,
        ],

        'buy_electricity' => [
            'description' => 'Pay electricity bill or vend prepaid token.',
            'state' => 'buying_electricity',
            'keywords' => ['electricity', 'meter', 'token', 'light bill', 'power bill', 'nepa', 'phcn'],
            'phrases' => ['buy electricity', 'recharge meter', 'pay light bill', 'generate token', 'meter recharge'],
            'required_slots' => ['meter_number', 'disco', 'amount', 'phone'],
            'optional_slots' => ['meter_type'],
            'risk_level' => 'high',
            'confirmation_required' => true,
            'otp_required' => true,
        ],

        'buy_tv' => [
            'description' => 'Pay cable TV subscription.',
            'state' => 'buying_cable_tv',
            'keywords' => ['dstv', 'gotv', 'startimes', 'tv subscription', 'cable'],
            'phrases' => ['pay dstv', 'renew gotv', 'buy tv', 'pay cable bill', 'renew bouquet'],
            'required_slots' => ['smartcard_number', 'tv_provider', 'tariff_class', 'amount'],
            'optional_slots' => ['phone'],
            'risk_level' => 'high',
            'confirmation_required' => true,
            'otp_required' => true,
        ],

        'transaction_history' => [
            'description' => 'Analyse, summarise, or show recent transactions and spending patterns.',
            'state' => 'idle',
            'keywords' => [
                'transactions', 'statement', 'history', 'recent transactions', 'mini statement',
                'summary', 'summarize', 'spending', 'income', 'analyse', 'analyze',
                'what came in', 'what went out', 'total credits', 'total debits',
                'income vs spending', 'inflow', 'outflow',
            ],
            'phrases' => [
                'show my transactions', 'last 5 transactions', 'my latest transactions',
                'show debits', 'show credits', 'summarize my account', 'how much did i spend',
                'what came into my account', 'total credits this month', 'give me a summary',
                'analyse my spending', 'what did i spend',
            ],
            'required_slots' => [],
            'optional_slots' => ['limit', 'period', 'type'],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'transaction_search' => [
            'description' => 'Search for a specific transaction by keyword, amount, or type.',
            'state' => 'idle',
            'keywords' => ['find transaction', 'search transaction', 'locate transaction'],
            'phrases' => ['did i pay', 'find my airtime purchase', 'search for salary credit', 'show transfers above 5000', 'find debit below 1000'],
            'required_slots' => [],
            'optional_slots' => ['keyword', 'amount', 'amount_op', 'type', 'period'],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'account_summary' => [
            'description' => 'Show current account balance(s). No analysis or transaction history.',
            'state' => 'idle',
            'keywords' => ['balance', 'my balance', 'account balance', 'available balance', 'wallet balance', 'current balance'],
            'phrases' => [
                'check my balance', 'what is my balance', 'what\'s my balance', 'show my balance',
                'how much do i have', 'how much is in my account', 'my current balance',
                'check balance', 'show account balance',
            ],
            'required_slots' => [],
            'optional_slots' => ['currency', 'account_label'],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'income_vs_spending' => [
            'description' => 'Compare inflow and outflow over a period.',
            'state' => 'idle',
            'keywords' => ['income vs spending', 'income versus spending', 'inflow vs outflow'],
            'phrases' => ['compare income and spending', 'am i spending more than i earn', 'compare credits and debits', 'do i save enough'],
            'required_slots' => [],
            'optional_slots' => ['period'],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'statement_request' => [
            'description' => 'Request downloadable or emailed statement.',
            'state' => 'idle',
            'keywords' => ['statement pdf', 'download statement', 'email statement'],
            'phrases' => ['send my statement', 'i need my bank statement', 'download my statement'],
            'required_slots' => [],
            'optional_slots' => ['period', 'delivery_channel'],
            'risk_level' => 'medium',
            'confirmation_required' => false,
            'otp_required' => true,
        ],

        'loan_balance' => [
            'description' => 'Check outstanding loan balance.',
            'state' => 'idle',
            'keywords' => ['loan balance', 'outstanding loan', 'debt balance'],
            'phrases' => ['how much is my loan balance', 'what do i still owe', 'loan outstanding'],
            'required_slots' => [],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'loan_status' => [
            'description' => 'Check loan status or due date.',
            'state' => 'idle',
            'keywords' => ['loan status', 'repayment due', 'loan due date'],
            'phrases' => ['when is my next repayment', 'is my loan active', 'when is my loan due'],
            'required_slots' => [],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'report_failed_transfer' => [
            'description' => 'Report failed or pending transfer.',
            'state' => 'idle',
            'keywords' => ['failed transfer', 'pending transfer', 'reversed transfer'],
            'phrases' => ['my transfer failed', 'i sent money but it did not arrive', 'money was debited but not received'],
            'required_slots' => [],
            'optional_slots' => ['reference', 'amount', 'recipient_account'],
            'risk_level' => 'medium',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'report_fraud' => [
            'description' => 'Fraud alert, unauthorized transaction, account compromise.',
            'state' => 'idle',
            'keywords' => ['fraud', 'scam', 'unauthorized', 'hacked', 'stolen'],
            'phrases' => ['i did not do this transaction', 'someone accessed my account', 'block my account now'],
            'required_slots' => [],
            'optional_slots' => ['reference', 'amount'],
            'risk_level' => 'high',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'freeze_account' => [
            'description' => 'Temporarily block the account on customer request.',
            'state' => 'idle',
            'keywords' => ['freeze account', 'block account', 'lock account'],
            'phrases' => ['disable my account', 'stop all transactions', 'freeze my account now'],
            'required_slots' => [],
            'optional_slots' => ['reason'],
            'risk_level' => 'high',
            'confirmation_required' => true,
            'otp_required' => true,
        ],

        'charges_fees' => [
            'description' => 'Ask about charges or fees.',
            'state' => 'idle',
            'keywords' => ['charge', 'fee', 'stamp duty', 'vat'],
            'phrases' => ['why was i charged', 'what are your transfer fees', 'explain this fee'],
            'required_slots' => [],
            'optional_slots' => ['keyword', 'amount'],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'limits' => [
            'description' => 'Ask about transaction or withdrawal limits.',
            'state' => 'idle',
            'keywords' => ['limit', 'daily limit', 'maximum transfer'],
            'phrases' => ['what is my transfer limit', 'how much can i send', 'daily withdrawal limit'],
            'required_slots' => [],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'set_transfer_limit' => [
            'description' => 'Set or update the no-OTP instant transfer limit for WhatsApp payments.',
            'state' => 'idle',
            'keywords' => ['transfer limit', 'instant limit', 'no otp limit', 'otp limit', 'set limit', 'change limit', 'update limit'],
            'phrases' => [
                'set my transfer limit', 'change my transfer limit', 'update my transfer limit',
                'set instant transfer limit', 'set no otp limit', 'i want to set my limit',
                'set limit to', 'change limit to',
            ],
            'required_slots' => ['amount'],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'feedback' => [
            'description' => 'Capture customer feedback, complaints, or suggestions.',
            'state' => 'feedbacking',
            'keywords' => ['feedback', 'complaint', 'suggestion', 'issue', 'problem', 'report issue'],
            'phrases' => ['i have feedback', 'i want to complain', 'i have a complaint', 'i have a suggestion', 'i want to report an issue'],
            'required_slots' => ['feedback_message'],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'smalltalk' => [
            'description' => 'General chat not tied to a banking action.',
            'state' => 'idle',
            'keywords' => ['thanks', 'thank you', 'okay', 'alright'],
            'phrases' => ['how are you', 'good job', 'nice one'],
            'required_slots' => [],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],

        'unknown' => [
            'description' => 'Fallback when the message does not map cleanly.',
            'state' => 'idle',
            'keywords' => [],
            'phrases' => [],
            'required_slots' => [],
            'optional_slots' => [],
            'risk_level' => 'low',
            'confirmation_required' => false,
            'otp_required' => false,
        ],
    ],
];
