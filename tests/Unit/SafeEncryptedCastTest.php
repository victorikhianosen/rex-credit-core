<?php

namespace Tests\Unit;

use App\Casts\SafeEncrypted;
use App\Models\Borrower;
use App\Support\SafeDate;
use Tests\TestCase;

class SafeEncryptedCastTest extends TestCase
{
    private function read(?string $stored): ?string
    {
        return (new SafeEncrypted())->get(new Borrower(), 'dob', $stored, []);
    }

    public function test_decrypts_a_normal_value(): void
    {
        $this->assertSame('1990-05-01', $this->read(encrypt('1990-05-01')));
    }

    public function test_unwraps_a_double_encrypted_value(): void
    {
        $this->assertSame('1990-05-01', $this->read(encrypt(encrypt('1990-05-01'))));
    }

    public function test_undecryptable_value_is_returned_as_is_and_plain_values_pass_through(): void
    {
        $this->assertSame('1990-05-01', $this->read('1990-05-01'));
        $this->assertNull($this->read(null));
    }

    public function test_safe_date_never_throws_on_ciphertext(): void
    {
        $this->assertSame('01 May 1990', SafeDate::format('1990-05-01'));
        $this->assertNull(SafeDate::format('eyJpdiI6IlZ0SFNjY3F6bWQyOFlraTI0L1lmZWc9PSIs'));
        $this->assertNull(SafeDate::format(null));
        $this->assertNull(SafeDate::format(''));
    }

    public function test_falls_back_to_previous_keys_and_still_writes_with_app_key(): void
    {
        $brmKey = 'base64:' . base64_encode(random_bytes(32));
        $brm = new \Illuminate\Encryption\Encrypter(base64_decode(substr($brmKey, 7)), 'AES-256-CBC');
        $foreign = $brm->encrypt('22298403561');

        // Without the previous key the raw ciphertext comes back (current behaviour).
        config(['app.previous_keys' => []]);
        $this->assertSame($foreign, $this->read($foreign));

        config(['app.previous_keys' => ['base64:' . base64_encode(random_bytes(32)), $brmKey]]);
        $this->assertSame('22298403561', $this->read($foreign));

        // double-encrypted by BRM's key
        $this->assertSame('22298403561', $this->read($brm->encrypt($foreign)));

        // writes use APP_KEY, not a previous key
        $stored = (new SafeEncrypted())->set(new Borrower(), 'bvn', '22298403561', []);
        $this->assertSame('22298403561', decrypt($stored));
    }

    public function test_malformed_previous_key_is_ignored(): void
    {
        config(['app.previous_keys' => ['base64:not-a-real-key']]);
        $this->assertSame('x', $this->read(encrypt('x')));
        $this->assertSame('eyJpdiI6bad', $this->read('eyJpdiI6bad'));
    }
}
