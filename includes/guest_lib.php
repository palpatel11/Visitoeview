<?php
/** Pure helper functions for guest identity (no database access - unit-testable). */

const RECOVERY_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // no 0/O/1/I/L: easy to read from a TV or phone

/** Display name: letters (incl. combining marks, e.g. Devanagari vowel signs), numbers, space . ' _ - only; 1-60 chars. Returns null if nothing usable is left. */
function clean_display_name(string $name): ?string {
    $name = preg_replace('/[^\p{L}\p{M}\p{N} .\'’_-]/u', '', $name) ?? '';
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    $name = mb_substr($name, 0, 60);
    $name = trim($name);
    return $name === '' ? null : $name;
}

/** Random 256-bit token kept in the visitor's cookie. Only its hash is stored in the database. */
function new_guest_token(): string { return bin2hex(random_bytes(32)); }
function token_hash(string $token): string { return hash('sha256', $token); }

/** Personal recovery code "<guestId>-<8 chars>". Returns [codeToShowOnce, bcryptHashOfSecretPart]. */
function new_recovery_code(int $guestId): array {
    $secret = '';
    $n = strlen(RECOVERY_ALPHABET);
    for ($i = 0; $i < 8; $i++) $secret .= RECOVERY_ALPHABET[random_int(0, $n - 1)];
    return [$guestId . '-' . $secret, password_hash($secret, PASSWORD_DEFAULT)];
}

/** "1042-k7m3 qxab" -> [1042, 'K7M3QXAB'] or null */
function parse_recovery_code(string $input): ?array {
    $s = strtoupper(preg_replace('/\s+/', '', $input) ?? '');
    if (!preg_match('/^(\d{1,10})-([A-Z0-9]{8})$/', $s, $m)) return null;
    return [(int)$m[1], $m[2]];
}

function verify_recovery_code(string $input, int $guestId, ?string $hash): bool {
    $p = parse_recovery_code($input);
    return $p !== null && $hash !== null && $p[0] === $guestId && password_verify($p[1], $hash);
}
