<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\BorrowerLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LocationService
{
    /**
     * Extract lat/lon from request headers. Returns null if absent or malformed.
     */
    public function extractFromRequest(Request $request): ?array
    {
        $lat = $request->header('x-lat');
        $lon = $request->header('x-lon');

        if ($lat === null || $lon === null) {
            return null;
        }

        $lat = (float) $lat;
        $lon = (float) $lon;

        // Basic sanity: lat must be -90..90, lon -180..180, both non-zero
        if ($lat === 0.0 && $lon === 0.0) {
            return null;
        }

        if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
            return null;
        }

        return ['lat' => $lat, 'lon' => $lon];
    }

    /**
     * Returns true when the given coordinates are more than the configured
     * radius away from the borrower's last known location.
     * Always returns true (treat as new) when no prior location exists.
     */
    public function isNewLocation(Borrower $borrower, float $lat, float $lon): bool
    {
        if ($borrower->last_known_lat === null || $borrower->last_known_lon === null) {
            return true;
        }

        $distance = $this->haversineKm(
            (float) $borrower->last_known_lat,
            (float) $borrower->last_known_lon,
            $lat,
            $lon
        );

        return $distance > (float) config('fraud.location_radius_km', 50);
    }

    /**
     * Log a login-origin location. Skips if an entry was already made within
     * the configured interval (default 60 min) to avoid flooding the table.
     * Updates the borrower's last_known snapshot unconditionally.
     */
    public function logLoginLocation(Borrower $borrower, float $lat, float $lon, Request $request): void
    {
        $intervalMinutes = (int) config('fraud.location_log_interval_minutes', 60);
        $now = now();

        $shouldLog = $borrower->last_location_logged_at === null
            || (int) $now->diffInMinutes($borrower->last_location_logged_at, true) >= $intervalMinutes;

        if ($shouldLog) {
            BorrowerLocation::create([
                'borrower_id' => $borrower->id,
                'latitude'    => $lat,
                'longitude'   => $lon,
                'source'      => 'login',
                'ip_address'  => $request->ip(),
                'device_id'   => $request->header('x-device-id'),
                'is_flagged'  => false,
                'recorded_at' => $now,
            ]);
        }

        // Always refresh the snapshot so next comparison is accurate.
        $borrower->last_known_lat          = $lat;
        $borrower->last_known_lon          = $lon;
        $borrower->last_location_logged_at = $now;
        $borrower->save();
    }

    /**
     * Issue a location-verification OTP for a new-location login attempt.
     * Stores state in cache keyed by a UUID token and emails the OTP.
     * Returns the otp_token the client must present at /verify-location-otp.
     */
    public function issueLocationOtp(Borrower $borrower, float $lat, float $lon): string
    {
        $plain = (string) random_int(100000, 999999);
        $token = Str::uuid()->toString();
        $ttl   = (int) config('fraud.location_otp_ttl_minutes', 10);

        Cache::put("loc_otp:{$token}", [
            'borrower_id' => $borrower->id,
            'otp'         => base64_encode($plain),
            'lat'         => $lat,
            'lon'         => $lon,
        ], now()->addMinutes($ttl));

        $this->sendLocationOtpEmail($borrower, $plain);

        return $token;
    }

    /**
     * Verify an OTP token. On success returns the borrower + coordinates so
     * the controller can log the location and issue the JWT.
     * On failure returns null.
     */
    public function verifyLocationOtp(string $token, string $inputOtp): ?array
    {
        $cacheKey = "loc_otp:{$token}";
        $payload  = Cache::get($cacheKey);

        if (!$payload) {
            return null;
        }

        if ((string) $inputOtp !== (string) base64_decode($payload['otp'])) {
            return null;
        }

        Cache::forget($cacheKey);

        $borrower = Borrower::find($payload['borrower_id']);
        if (!$borrower) {
            return null;
        }

        return [
            'borrower' => $borrower,
            'lat'      => (float) $payload['lat'],
            'lon'      => (float) $payload['lon'],
        ];
    }

    /**
     * Log a transaction-origin location to borrower_locations.
     * Called after a debit posts successfully (transfer / bill payment).
     * Null-safe: does nothing if lat/lon are absent.
     */
    public function logTransactionLocation(
        int $borrowerId,
        float $lat,
        float $lon,
        string $source,
        string $reference,
        Request $request
    ): void {
        try {
            BorrowerLocation::create([
                'borrower_id' => $borrowerId,
                'latitude'    => $lat,
                'longitude'   => $lon,
                'source'      => $source,
                'ip_address'  => $request->ip(),
                'device_id'   => $request->header('x-device-id'),
                'is_flagged'  => false,
                'reference'   => $reference,
                'recorded_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('LocationService: failed to log transaction location.', [
                'borrower_id' => $borrowerId,
                'reference'   => $reference,
                'error'       => $e->getMessage(),
            ]);
        }
    }

    /**
     * Haversine great-circle distance in kilometres.
     */
    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $earthRadius * 2 * asin(sqrt($a));
    }

    private function sendLocationOtpEmail(Borrower $borrower, string $otp): void
    {
        $ttl = (int) config('fraud.location_otp_ttl_minutes', 10);
        $msg = "A login attempt was detected from a new location.\n\n"
             . "Your verification code is: {$otp}\n\n"
             . "This code expires in {$ttl} minutes.\n\n"
             . "If this was not you, please change your password immediately.";

        $view = view('emails.generic', ['msg' => $msg]);
        tribearcSendMail(config('app.name') . ' - New Location Detected', $view, $borrower->email);
    }
}
