<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

/*
 * Wraps a short payload (a ticket token, or an email + tracking id) so it can
 * travel in a cookie or a status-link URL and be trusted when it comes back.
 *
 * Earlier releases "encrypted" with base64 alone, which is encoding, not
 * protection: anyone could rewrite the payload. The contents are still checked
 * against the database, so that was not directly exploitable, but it invited
 * misplaced trust. This now signs the payload with HMAC-SHA256 under a secret
 * kept only in the database, so a tampered value is rejected before the lookup.
 *
 * Values issued by the old scheme (plain base64) are still accepted on read, so
 * status links already sent out by email keep working after an upgrade.
 */
class MJTC_encoder {

    private $MJTC_securekey, $MJTC_iv;

    function __construct($MJTC_textkey = '') {
    }

    function MJTC_encrypt($MJTC_input) {
        if ($MJTC_input === '' || $MJTC_input === null) {
            return MJTC_majesticsupportphplib::MJTC_safe_encoding($MJTC_input);
        }
        $MJTC_payload = rtrim(strtr(base64_encode($MJTC_input), '+/', '-_'), '=');
        $MJTC_mac = hash_hmac('sha256', $MJTC_payload, self::MJTC_key());
        return 'v1.' . $MJTC_payload . '.' . $MJTC_mac;
    }

    function MJTC_decrypt($MJTC_input) {
        if ($MJTC_input === '' || $MJTC_input === null) {
            return $MJTC_input;
        }
        if (is_string($MJTC_input) && strpos($MJTC_input, 'v1.') === 0) {
            $MJTC_parts = explode('.', $MJTC_input);
            if (count($MJTC_parts) !== 3 || $MJTC_parts[1] === '' || $MJTC_parts[2] === '') {
                return '';
            }
            $MJTC_expected = hash_hmac('sha256', $MJTC_parts[1], self::MJTC_key());
            if (!hash_equals($MJTC_expected, $MJTC_parts[2])) {
                return ''; // tampered or signed with a different secret
            }
            $MJTC_b64 = strtr($MJTC_parts[1], '-_', '+/');
            $MJTC_pad = strlen($MJTC_b64) % 4;
            if ($MJTC_pad) {
                $MJTC_b64 .= str_repeat('=', 4 - $MJTC_pad);
            }
            return (string) base64_decode($MJTC_b64);
        }
        // Legacy value issued before signing. Its payload is still verified
        // against the database by the caller, so accept it for continuity.
        return MJTC_majesticsupportphplib::MJTC_safe_decoding($MJTC_input);
    }

    /*
     * A per-site secret, created once and stored (not autoloaded). Kept separate
     * from the WordPress salts so rotating those does not invalidate links.
     */
    private static function MJTC_key() {
        $MJTC_secret = get_option('mjtc_token_secret');
        if (!is_string($MJTC_secret) || strlen($MJTC_secret) < 32) {
            $MJTC_secret = wp_generate_password(64, true, true);
            update_option('mjtc_token_secret', $MJTC_secret, false);
        }
        return $MJTC_secret;
    }

}

?>
