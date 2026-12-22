<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

/*
 * A visitor's help-desk session: it carries notices, a refilled form and the
 * captcha answer between two requests.
 *
 * The id lives in memory until something needs it. The cookie is sent only on
 * help-desk pages, or when there is something to remember, so the rest of the
 * site stays free of cookies and can be served from a page cache.
 */
class MJTC_wphdsession {

    const COOKIE = '_wpms_session_';
    const LIFETIME = 21600; // six hours: long enough to write a careful ticket

    public $sessionid;
    public $sessionexpire;
    private $MJTC_cookie_received = false;
    private $MJTC_cookie_sent = false;

    function __construct( ) {
        $this->init();
        add_action( 'wp', array($this , 'MJTC_startOnHelpdeskPage') );
        if(in_array('sociallogin', majesticsupport::$_active_addons)){
            add_action( 'parse_request', array($this , 'MJTC_custom_session_handling') );

        }
    }

    function MJTC_getSessionId(){
        return $this->sessionid;
    }

    function init(){
        $this->sessionexpire = time() + self::LIFETIME;
        if (isset($_COOKIE[self::COOKIE]) && is_string($_COOKIE[self::COOKIE])) {
            $MJTC_cookie = majesticsupport::MJTC_sanitizeData(MJTC_majesticsupportphplib::MJTC_stripslashes($_COOKIE[self::COOKIE]));// MJTC_sanitizeData() function uses wordpress santize functions
            $MJTC_user_cookie = MJTC_majesticsupportphplib::MJTC_explode('/', $MJTC_cookie);
            $this->sessionid = substr(MJTC_majesticsupportphplib::MJTC_preg_replace("/[^A-Za-z0-9_]/", '', $MJTC_user_cookie[0]), 0, 64);
            $this->MJTC_cookie_received = ($this->sessionid != '');
        }
        if (!$this->MJTC_cookie_received) {
            $this->sessionid = bin2hex(random_bytes(16));
        }
        return $this->sessionid;
    }

    /*
     * Make sure the browser holds the session id. Returns false when it does
     * not and can no longer be told, because output has already started.
     */
    function MJTC_start(){
        if ($this->MJTC_cookie_sent) {
            return true;
        }
        if (headers_sent()) {
            return $this->MJTC_cookie_received;
        }
        MJTC_majesticsupportphplib::MJTC_setcookie( self::COOKIE, $this->sessionid, $this->sessionexpire, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
        $this->MJTC_cookie_sent = true;
        return true;
    }

    function MJTC_startOnHelpdeskPage(){
        if (is_admin() || !majesticsupport::MJTC_isHelpdeskRequest()) {
            return;
        }
        // These pages carry one visitor's tickets, nonces and captcha: a shared
        // cached copy would break the form and could show them to someone else.
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        $this->MJTC_start();
    }

    public function MJTC_custom_session_handling(){
        if(function_exists('session_start')){
            if(session_status() == PHP_SESSION_NONE){
                session_start();
            }
        }
    }

}

?>
