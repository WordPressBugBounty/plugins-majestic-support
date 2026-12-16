<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class MJTC_gdprController {

    function __construct() {
        self::handleRequest();
    }

    function handleRequest() {
        $MJTC_layout = MJTC_request::MJTC_getLayout('mjslay', null, 'gdpr');
        if (self::canaddfile($MJTC_layout)) {
            switch ($MJTC_layout) {
                case 'admin_gdprfields':
                    MJTC_includer::MJTC_getModel('gdpr')->getGDPRFeilds();
                    break;
                case 'admin_addgdprfield':
                    $MJTC_id = MJTC_request::MJTC_getVar('majesticsupportid');
                    MJTC_includer::MJTC_getModel('fieldordering')->getUserFieldbyId($MJTC_id,3);
                    break;
                case 'admin_erasedatarequests':
                    MJTC_includer::MJTC_getModel('gdpr')->getEraseDataRequests();
                    break;
                case 'adderasedatarequest':
                    MJTC_includer::MJTC_getModel('gdpr')->getUserEraseDataRequest();
                    break;
                default:
                    exit;
            }
            $MJTC_module = (is_admin()) ? 'page' : 'mjsmod';
            $MJTC_module = MJTC_request::MJTC_getVar($MJTC_module, null, 'gdpr');
            $MJTC_module = MJTC_majesticsupportphplib::MJTC_str_replace('majesticsupport_', '', $MJTC_module);
            MJTC_includer::MJTC_include_file($MJTC_layout, $MJTC_module);
        }
    }

    function canaddfile($MJTC_layout) {
        // Decides only whether a layout is rendered: never while a task is being
        // dispatched, never an admin_ layout on the front end. Who may see a layout
        // is decided in handleRequest(). (The nonce once checked here was created
        // by the same request, so it could not fail.)
        {
            if (isset($_POST['form_request']) && $_POST['form_request'] == 'majesticsupport') {
                return false;
            } elseif (isset($_GET['action']) && $_GET['action'] == 'mstask') {
                return false;
            } else {
                if(!is_admin() && MJTC_majesticsupportphplib::MJTC_strpos($MJTC_layout, 'admin_') === 0){
                    return false;
                }
                return true;
            }
        }
    }

    static function savegdprfield() {
        if (!current_user_can('manage_options')) { //only admin can change it.
            return false;
        }
        $MJTC_id = MJTC_request::MJTC_getVar('id');
        $MJTC_nonce = MJTC_request::MJTC_getVar('_wpnonce');
        if (! wp_verify_nonce( $MJTC_nonce, 'save-gdprfield-'.$MJTC_id) ) {
            die( 'Security check Failed' );
        }
        $MJTC_data = MJTC_request::get('post');
        MJTC_includer::MJTC_getModel('fieldordering')->storeUserField($MJTC_data);
        $MJTC_url = admin_url("admin.php?page=majesticsupport_gdpr&mjslay=gdprfields");
        wp_safe_redirect($MJTC_url);
        exit;
    }

    static function saveusereraserequest() {
        $MJTC_id = MJTC_request::MJTC_getVar('id');
        $MJTC_nonce = MJTC_request::MJTC_getVar('_wpnonce');
        if (! wp_verify_nonce( $MJTC_nonce, 'save-usereraserequest-'.$MJTC_id) ) {
            die( 'Security check Failed' );
        }
        $MJTC_data = MJTC_request::get('post');
        if($MJTC_data['subject'] == "" || $MJTC_data['message'] == "") {
            MJTC_formfield::MJTC_setFormData($MJTC_data);
            MJTC_message::MJTC_setMessage(esc_html(__('Please fill required fields.', 'majestic-support')), 'error');
        } else {
            MJTC_includer::MJTC_getModel('gdpr')->storeUserEraseRequest($MJTC_data);
        }
        $MJTC_url = majesticsupport::makeUrl(array('mjsmod'=>'gdpr', 'mjslay'=>'adderasedatarequest'));
        
        wp_safe_redirect($MJTC_url);
        exit;
    }

    static function deletegdpr() {
        if (!current_user_can('manage_options')) { //only admin may delete a GDPR field definition
            return false;
        }
        $MJTC_id = MJTC_request::MJTC_getVar('gdprid');
        $MJTC_nonce = MJTC_request::MJTC_getVar('_wpnonce');
        if (! wp_verify_nonce( $MJTC_nonce, 'delete-gdpr-'.$MJTC_id) ) {
            die( 'Security check Failed' );
        }
        MJTC_includer::MJTC_getModel('fieldordering')->deleteUserField($MJTC_id);
        if (is_admin()) {
            $MJTC_url = admin_url("admin.php?page=majesticsupport_gdpr&mjslay=gdprfields");
        } else {
            $MJTC_url = majesticsupport::makeUrl(array('mjsmod'=>'gdpr', 'mjslay'=>'adderasedatarequest'));
        }
        wp_safe_redirect($MJTC_url);
        exit;
    }

    static function removeusereraserequest() {
        $MJTC_id = MJTC_request::MJTC_getVar('majesticsupportid');
        $MJTC_nonce = MJTC_request::MJTC_getVar('_wpnonce');
        if (! wp_verify_nonce( $MJTC_nonce, 'delete-usereraserequest-'.$MJTC_id) ) {
            die( 'Security check Failed' );
        }
        MJTC_includer::MJTC_getModel('gdpr')->deleteUserEraseRequest($MJTC_id);
        $MJTC_url = majesticsupport::makeUrl(array('mjsmod'=>'gdpr', 'mjslay'=>'adderasedatarequest'));
        wp_safe_redirect($MJTC_url);
        exit;
    }

    static function exportusereraserequest() {
        // get current user ID by function due to security reasons
        $MJTC_uid  = MJTC_includer::MJTC_getObjectClass('user')->MJTC_uid();
        $MJTC_nonce = MJTC_request::MJTC_getVar('_wpnonce');

        if (! wp_verify_nonce( $MJTC_nonce, 'export-usereraserequest-'.$MJTC_uid) ) {
            die( 'Security check Failed' );
        }
        $MJTC_return_value = MJTC_includer::MJTC_getModel('gdpr')->setUserExportByuid($MJTC_uid);
        if (!empty($MJTC_return_value)) {
            // Push the report now!
            $msg = esc_html(__('User Data', 'majestic-support'));
            $MJTC_name = 'export-overalll-reports';
            header("Content-type: application/octet-stream");
            header("Content-Disposition: attachment; filename=" . esc_attr($MJTC_name) . ".xls");
            header("Pragma: no-cache");
            header("Expires: 0");
            header("Lacation: excel.htm?id=yes");
            print wp_kses($MJTC_return_value, MJTC_ALLOWED_TAGS);
            exit;
        }
        MJTC_message::MJTC_setMessage(esc_html(__('There was no record found', 'majestic-support')), 'error');
        if (is_admin()) {
            $MJTC_url = admin_url("admin.php?page=majesticsupport_gdpr&mjslay=erasedatarequests");
        } else {
            $MJTC_url = majesticsupport::makeUrl(array('mjsmod'=>'gdpr', 'mjslay'=>'adderasedatarequest'));
        }
        wp_safe_redirect($MJTC_url);
        die();
    }

    static function deleteuserdata() {
        if (!current_user_can('manage_options')) { //destructive: only admin may delete a user's data
            return false;
        }
        $MJTC_uid  = MJTC_request::MJTC_getVar('majesticsupportid');
        $MJTC_nonce = MJTC_request::MJTC_getVar('_wpnonce');

        if (! wp_verify_nonce( $MJTC_nonce, 'delete-userdata-'.$MJTC_uid) ) {
            die( 'Security check Failed' );
        }
        $MJTC_return_value = MJTC_includer::MJTC_getModel('gdpr')->deleteUserData($MJTC_uid);
        $MJTC_url = admin_url("admin.php?page=majesticsupport_gdpr&mjslay=erasedatarequests");
        wp_safe_redirect($MJTC_url);
        die();
    }

    static function eraseidentifyinguserdata() {
        if (!current_user_can('manage_options')) { //destructive: only admin may anonymize a user's data
            return false;
        }
        $MJTC_uid  = MJTC_request::MJTC_getVar('majesticsupportid');
        $MJTC_nonce = MJTC_request::MJTC_getVar('_wpnonce');
        if (! wp_verify_nonce( $MJTC_nonce, 'erase-userdata-'.$MJTC_uid) ) {
            die( 'Security check Failed' );
        }
        $MJTC_return_value = MJTC_includer::MJTC_getModel('gdpr')->anonymizeUserData($MJTC_uid);
        $MJTC_url = admin_url("admin.php?page=majesticsupport_gdpr&mjslay=erasedatarequests");
        wp_safe_redirect($MJTC_url);
        die();
    }

}
$MJTC_gdprController = new MJTC_gdprController();
?>
