# Encrypting the national ID (prepared, not run)

Today `memberships.national_id` and `trial_claims.national_id` are plain text (also inside `member_logs` and
`national_id_change_requests`). `wallet_withdrawals.national_id` is already encrypted.

Steps, each a separate, reviewed change:

1. Back up the database and verify the backup.
2. `php artisan migrate --path=database/migrations-manual --force` (adds two empty columns to each table).
3. Deploy code that writes `national_id_encrypted` (Crypt) and `national_id_hash` (HMAC-SHA256 with APP_KEY) on every save,
   and backfill the existing rows. **Not written yet.**
4. Move the uniqueness check and admin search to the hash, and reads to the encrypted column.
5. Only after that is verified, and with a second backup, clear the plain column.

APP_KEY becomes part of the data: losing or rotating it loses the national IDs.
