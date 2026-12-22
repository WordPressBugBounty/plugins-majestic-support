<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

/*
 * Brings the tables of an existing help desk up to what this version needs:
 * four-byte text (so an emoji no longer loses the ticket) and the indexes the
 * ticket screens rely on.
 *
 * Unlike the numbered .sql files, every step looks at the real state of the
 * table first. It can therefore be run again safely, and the version is only
 * recorded once the work is really done.
 */
class MJTC_schema {

    const VERSION = '129';
    const OPTION = 'mjtc_support_schema';
    const LOCK = 'mjtc_support_schema_lock';

    /* Tables that hold text written by people. */
    private static function MJTC_textTables() {
        return array('tickets', 'replies', 'smartreplies', 'departments', 'emailtemplates', 'priorities',
            'statuses', 'products', 'fieldsordering', 'users', 'attachments', 'system_errors', 'config');
    }

    private static function MJTC_indexes() {
        return array(
            'replies' => array('mjtc_ticketid' => array('ticketid')),
            'attachments' => array('mjtc_ticketid' => array('ticketid', 'replyattachmentid')),
            'tickets' => array(
                'mjtc_uid' => array('uid'),
                'mjtc_status' => array('status'),
                'mjtc_departmentid' => array('departmentid'),
                'mjtc_staffid' => array('staffid'),
                'mjtc_ticketid' => array('ticketid'),
            ),
            'users' => array('mjtc_wpuid' => array('wpuid')),
            'mjtcsessiondata' => array('mjtc_session' => array('usersessionid')),
        );
    }

    static function MJTC_isCurrent() {
        return get_option(self::OPTION) === self::VERSION;
    }

    /* Returns true when everything is in place. */
    static function MJTC_run() {
        global $wpdb;
        if (self::MJTC_isCurrent()) {
            return true;
        }
        // add_option() is atomic, so two admin screens cannot both start this.
        if (!add_option(self::LOCK, time(), '', 'no')) {
            if ((int) get_option(self::LOCK) > time() - 15 * MINUTE_IN_SECONDS) {
                return false;
            }
            update_option(self::LOCK, time(), 'no');
        }
        if (function_exists('ignore_user_abort')) {
            ignore_user_abort(true);
        }
        $MJTC_done = true;
        foreach (self::MJTC_indexes() as $MJTC_table => $MJTC_keys) {
            foreach ($MJTC_keys as $MJTC_name => $MJTC_columns) {
                $MJTC_done = self::MJTC_ensureIndex($wpdb->prefix . 'mjtc_support_' . $MJTC_table, $MJTC_name, $MJTC_columns) && $MJTC_done;
            }
        }
        if ($wpdb->has_cap('utf8mb4')) {
            foreach (self::MJTC_textTables() as $MJTC_table) {
                $MJTC_table = $wpdb->prefix . 'mjtc_support_' . $MJTC_table;
                if (self::MJTC_tableExists($MJTC_table)) {
                    // A table that cannot be converted keeps working: the
                    // record layer stores emoji as entities there.
                    self::MJTC_toFourBytes($MJTC_table);
                }
            }
        }
        self::MJTC_cleanDefaultEmails();
        // Counter that used to be written on every page view.
        delete_option('_wpms_session_');

        if ($MJTC_done) {
            update_option(self::OPTION, self::VERSION);
        }
        delete_option(self::LOCK);
        return $MJTC_done;
    }

    private static function MJTC_tableExists($MJTC_table) {
        global $wpdb;
        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($MJTC_table))) === $MJTC_table;
    }

    /*
     * WordPress's own maybe_convert_table_to_utf8mb4() only knows the name
     * "utf8"; MySQL 8 and MariaDB 10.6 report "utf8mb3" and are skipped by it.
     */
    private static function MJTC_toFourBytes($MJTC_table) {
        global $wpdb;
        $MJTC_needed = false;
        foreach ((array) $wpdb->get_results("SHOW FULL COLUMNS FROM `" . esc_sql($MJTC_table) . "`") as $MJTC_column) {
            if (empty($MJTC_column->Collation)) {
                continue;
            }
            $MJTC_charset = strtok($MJTC_column->Collation, '_');
            if ($MJTC_charset === 'utf8' || $MJTC_charset === 'utf8mb3') {
                $MJTC_needed = true;
            } elseif ($MJTC_charset !== 'utf8mb4') {
                return; // somebody chose another character set: leave it alone
            }
        }
        if ($MJTC_needed) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- fixed names from MJTC_textTables().
            $wpdb->query("ALTER TABLE `" . esc_sql($MJTC_table) . "` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
    }

    private static function MJTC_ensureIndex($MJTC_table, $MJTC_name, $MJTC_columns) {
        global $wpdb;
        if (!self::MJTC_tableExists($MJTC_table)) {
            return true;
        }
        // An equivalent index under another name (added by hand, say) is fine.
        $MJTC_existing = array();
        foreach ((array) $wpdb->get_results("SHOW INDEX FROM `" . esc_sql($MJTC_table) . "`") as $MJTC_row) {
            if ($MJTC_row->Index_type !== 'FULLTEXT') {
                $MJTC_existing[$MJTC_row->Key_name][(int) $MJTC_row->Seq_in_index] = $MJTC_row->Column_name;
            }
        }
        foreach ($MJTC_existing as $MJTC_have) {
            ksort($MJTC_have);
            if (array_slice(array_values($MJTC_have), 0, count($MJTC_columns)) === $MJTC_columns) {
                return true;
            }
        }
        $MJTC_list = '`' . implode('`,`', array_map('esc_sql', $MJTC_columns)) . '`';
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- fixed names from MJTC_indexes().
        return false !== $wpdb->query("ALTER TABLE `" . esc_sql($MJTC_table) . "` ADD INDEX `" . esc_sql($MJTC_name) . "` (" . $MJTC_list . ")");
    }

    /*
     * The stock e-mails promised customers a 24 hour reply the site owner never
     * agreed to, and linked "Search Knowledge Base", "View System Status" and
     * the footer to the plugin author's site. Only that exact stock wording is
     * replaced; anything the owner has written is left alone.
     */
    static function MJTC_cleanStockEmail($MJTC_body) {
        $MJTC_vendor = 'href="https://www\.majesticsupport\.com"';
        $MJTC_changes = array(
            // Two buttons that led to the plugin author's home page.
            '~<table width="100%"[^>]*>\s*<tr>\s*<td width="50%"[^>]*>\s*<div[^>]*>\s*<a ' . $MJTC_vendor . '[^>]*>Search Knowledge Base &rarr;</a>\s*</div>\s*</td>\s*<td width="50%"[^>]*>\s*<div[^>]*>\s*<a ' . $MJTC_vendor . '[^>]*>View System Status &rarr;</a>\s*</div>\s*</td>\s*</tr>\s*</table>~' => '',
            '~<a ' . $MJTC_vendor . '[^>]*>\s*(?:<span[^>]*>\s*)?Majestic Support System\s*(?:</span>\s*)?</a>~' => '{SITETITLE}',
            '~Our typical Service Level Agreement \(SLA\) response time is within 24 hours\. You may be able to find an immediate resolution in our centralized documentation\.~' => 'We will email you as soon as we reply. You can open your ticket at any time to add more details.',
            '~We try to reply all tickets as soon as possible, usually within 24 hours\.~' => 'We will reply as soon as we can.',
        );
        foreach ($MJTC_changes as $MJTC_find => $MJTC_replace) {
            $MJTC_new = preg_replace($MJTC_find, $MJTC_replace, $MJTC_body);
            if (is_string($MJTC_new)) {
                $MJTC_body = $MJTC_new;
            }
        }
        return $MJTC_body;
    }

    private static function MJTC_cleanDefaultEmails() {
        global $wpdb;
        $MJTC_table = $wpdb->prefix . 'mjtc_support_emailtemplates';
        if (!self::MJTC_tableExists($MJTC_table)) {
            return;
        }
        foreach ((array) $wpdb->get_results("SELECT id, body FROM `" . esc_sql($MJTC_table) . "`") as $MJTC_row) {
            $MJTC_body = self::MJTC_cleanStockEmail((string) $MJTC_row->body);
            if ($MJTC_body !== (string) $MJTC_row->body) {
                $wpdb->update($MJTC_table, array('body' => $MJTC_body), array('id' => $MJTC_row->id));
            }
        }
    }
}

?>
