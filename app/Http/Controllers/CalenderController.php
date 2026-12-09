<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use App\Models\Event;
use App\Models\Loan;
use App\Models\Schedule;
use Carbon\Carbon;
use PDO;

class CalenderController extends Controller
{
    public function index()
    {
        
        return view("calendar.view_calendar" );
    }

    public function events(Request $request)
    {
        $today = Carbon::today();
        $start = $request->query('start');
        $end = $request->query('end');
        $startDate = $start ? Carbon::parse($start)->startOfDay() : null;
        $endDate = $end ? Carbon::parse($end)->endOfDay() : null;

        $events = collect();

        // Calendar events from the events table.
        $calendarEvents = Event::query();
        if ($startDate && $endDate) {
            $calendarEvents->whereBetween('event_from_date', [$startDate->toDateString(), $endDate->toDateString()]);
        }

        $events = $events->merge($calendarEvents->get()->map(function ($event) {
            return [
                'title' => $event->event_title,
                'start' => $event->event_from_date . 'T' . $event->event_from_time,
                'url' => $this->generateEventUrl($event),
                'backgroundColor' => '#c78100',
                'borderColor' => '#c78100',
            ];
        }));

        // Loan disbursals.
        $loanDisbursals = Loan::query()
            ->select('id', 'loan_release_date', 'loan_amount', 'borrower_name', 'borrower_id', 'loan_account_number')
            ->whereNotNull('loan_release_date')
            ->with(['borrower:id,first_name,last_name']);
        if ($startDate && $endDate) {
            $loanDisbursals->whereBetween('loan_release_date', [$startDate->toDateString(), $endDate->toDateString()]);
        }

        $events = $events->merge($loanDisbursals->get()->map(function ($loan) {
            $borrowerName = trim((string)($loan->borrower_name ?: (($loan->borrower->first_name ?? '') . ' ' . ($loan->borrower->last_name ?? ''))));
            $account = $loan->loan_account_number ?: ('Loan #' . $loan->id);
            $title = 'Disbursed NGN ' . number_format((float)$loan->loan_amount, 2) . ' - ' . ($borrowerName !== '' ? $borrowerName . ' (' . $account . ')' : $account);

            return [
                'title' => $title,
                'start' => $loan->loan_release_date,
                'url' => '/loans/view_loan_details?loan_id=' . $loan->id,
                'allDay' => true,
                'backgroundColor' => '#28a745',
                'borderColor' => '#28a745',
            ];
        }));

        // Loan maturity dates.
        $loanMaturities = Loan::query()
            ->select('id', 'maturity_date', 'loan_amount', 'borrower_name', 'borrower_id', 'loan_account_number')
            ->whereNotNull('maturity_date')
            ->with(['borrower:id,first_name,last_name']);
        if ($startDate && $endDate) {
            $loanMaturities->whereBetween('maturity_date', [$startDate->toDateString(), $endDate->toDateString()]);
        }

        $events = $events->merge($loanMaturities->get()->map(function ($loan) {
            $borrowerName = trim((string)($loan->borrower_name ?: (($loan->borrower->first_name ?? '') . ' ' . ($loan->borrower->last_name ?? ''))));
            $account = $loan->loan_account_number ?: ('Loan #' . $loan->id);
            $title = 'Maturity NGN ' . number_format((float)$loan->loan_amount, 2) . ' - ' . ($borrowerName !== '' ? $borrowerName . ' (' . $account . ')' : $account);

            return [
                'title' => $title,
                'start' => $loan->maturity_date,
                'url' => '/loans/view_loan_details?loan_id=' . $loan->id,
                'allDay' => true,
                'backgroundColor' => '#dc3545',
                'borderColor' => '#dc3545',
            ];
        }));

        // Loan repayment schedules (due amounts).
        $scheduleQuery = Schedule::query()
            ->select('id', 'loan_id', 'repayment_date', 'due_amount', 'status')
            ->whereNotNull('repayment_date')
            ->with(['loan:id,loan_account_number,borrower_name,borrower_id', 'loan.borrower:id,first_name,last_name']);
        if ($startDate && $endDate) {
            $scheduleQuery->whereDate('repayment_date', '>=', $startDate->toDateString())
                ->whereDate('repayment_date', '<=', $endDate->toDateString());
        }

        $events = $events->merge($scheduleQuery->get()->map(function ($schedule) use ($today) {
            $loan = $schedule->loan;
            $borrowerName = '';
            $account = 'Loan #' . $schedule->loan_id;
            if ($loan) {
                $borrowerName = trim((string)($loan->borrower_name ?: (($loan->borrower->first_name ?? '') . ' ' . ($loan->borrower->last_name ?? ''))));
                $account = $loan->loan_account_number ?: $account;
            }

            $status = strtolower(trim((string)$schedule->status));
            $repaymentDate = $schedule->repayment_date ? Carbon::parse($schedule->repayment_date) : null;
            $isDue = $repaymentDate ? $repaymentDate->lessThanOrEqualTo($today) : false;

            $titlePrefix = 'Payment Schedule';
            $color = '#007bff';

            if ($status === Schedule::$completed) {
                $titlePrefix = 'Payment Completed';
                $color = '#6c757d';
            } elseif ($status === 'partial') {
                $titlePrefix = 'Payment Partial';
                $color = '#ffc107';
            } elseif ($status === Schedule::$pending && $isDue) {
                $titlePrefix = 'Due';
                $color = '#17a2b8';
            }

            $title = $titlePrefix . ' NGN ' . number_format((float)($schedule->due_amount ?? 0), 2) . ' - ' . ($borrowerName !== '' ? $borrowerName . ' (' . $account . ')' : $account);

            return [
                'title' => $title,
                'start' => $repaymentDate ? $repaymentDate->toDateString() : $schedule->repayment_date,
                'url' => '/loans/view_loan_details?loan_id=' . $schedule->loan_id,
                'allDay' => true,
                'backgroundColor' => $color,
                'borderColor' => $color,
            ];
        }));

        return response()->json($events->values());
    }

    // Helper method to generate the URL for the event
    protected function generateEventUrl($event)
    {
        // Customize this URL generation based on your application logic
        // For example, using the event's ID to generate a URL
        return '/loans/view_loan_details?loan_id=' . $event->id;
    }

    public function add_email_account(Request $request){

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'from_name' => 'required|string|max:255',
                'email_address' => 'required|email',
                'email_signature' => 'required|string',
                'email_account_access_ids' => 'array', // Optional field
            ]);

            // Extract email address
            $email = $validated['email_address'];

            // Generate a random verification code (you can use a more complex method if needed)
            $verificationCode = rand(100000, 999999);

            // Store or process the form data as needed (e.g., save to the database)
            // Example: EmailAccount::create([...]);

            // Send the verification code to the email address
            Mail::raw("Your verification code is: $verificationCode", function ($message) use ($email) {
                $message->to($email)
                    ->subject('Email Verification Code');
            });

            // Return a success response or redirect back with a message
            return redirect()->route('email.add.form')->with('success', 'Verification code sent to the provided email address.');
        
        }

        return view("admin.email.add_email_account",);
    }


    public function showForm()
    {
        // Render the view for the form
         $staff = [];

        return view('calendar.add_event', compact(['staff']));
    }

    // Handle the form submission
    public function submitForm(Request $request)
    {
        // Validate the incoming request
        $request->validate([
            'email_account_id' => 'required',
            'event_title' => 'required|string|max:255',
            'event_from_date' => 'required',
            'event_from_time' => 'required',
            'event_to_date' => 'nullable',
            'event_to_time' => 'nullable',
            'event_timezone' => 'required|string',
            'event_location' => 'nullable|string|max:255',
            'event_invite_staff.*' => 'nullable',
            'event_invite_guests' => 'nullable|string',
            'event_notification' => 'nullable|string',
            'event_description' => 'nullable|string',
        ]);

        $myuser = auth()->user();

        // Create a new event record
        $event = Event::create([
            'email_account_id' => $request->input('email_account_id'),
            'event_title' => $request->input('event_title'),
            'event_from_date' => \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('event_from_date'))->format('Y-m-d'),
            'event_from_time' => \Carbon\Carbon::createFromFormat('h:i A', $request->input('event_from_time'))->format('H:i:s'),
            'event_to_date' => $request->input('event_to_date') ? \Carbon\Carbon::createFromFormat('d/m/Y', $request->input('event_to_date'))->format('Y-m-d') : null,
            'event_to_time' => $request->input('event_to_time') ? \Carbon\Carbon::createFromFormat('h:i A', $request->input('event_to_time'))->format('H:i:s') : null,
            'event_timezone' => $request->input('event_timezone'),
            'event_location' => $request->input('event_location'),
            'event_description' => $request->input('event_description'),
            'event_invite_guests' => $request->input('event_invite_guests'),
            'event_notification' => $request->input('event_notification'),
            "company_id"=> $myuser->company_id,
            "branch_id" => $myuser->branch_id,
        ]);

        // Example: Send email notification to invitees
        // $this->sendNotificationEmail($event, $request->input('event_invite_guests'));

        // Redirect to the back URL with a success message
        return Redirect::to('/calendar/view_calendar')->with('success', 'Event added successfully!');
    }

    // Method to send email notifications
    protected function sendNotificationEmail($event, $guestEmails)
    {
        $guestEmailsArray = explode(',', $guestEmails);

        foreach ($guestEmailsArray as $email) {
            $email = trim($email);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Mail::raw(
                    "You are invited to the event titled '{$event->event_title}'.\n\nDetails:\nDate: {$event->event_from_date}\nTime: {$event->event_from_time}\nLocation: {$event->event_location}\nDescription: {$event->event_description}",
                    function ($message) use ($email) {
                        $message->to($email)
                            ->subject('Event Invitation');
                    }
                );
            }
        }
    }
}
