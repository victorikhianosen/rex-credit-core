<a href="tribearc.com">site</a>

## NFC card security
MIFARE Ultralight cards are not tamper-resistant and can be cloned or read. This system does NOT store account numbers, balances, PINs, or secrets on the card. The NFC payload contains only a random `card_id`, a version, and a CRC16 checksum for accidental corruption detection. Security relies on backend verification, anti-replay controls, and PIN validation for higher-risk transactions.



php artisan migrate --path=database/migrations/2026_02_12_133613_create_nfc_offline_transactions_table.php
php artisan migrate --path=database/migrations/2026_02_12_182007_create_nfc_tokens_table.php
php artisan migrate --path=database/migrations/2026_02_16_164119_balance_to_card.php