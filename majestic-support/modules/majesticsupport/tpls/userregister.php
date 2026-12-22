<?php
if (!defined('ABSPATH'))
    die('Restricted Access');
if (MJTC_includer::MJTC_getObjectClass('user')->MJTC_isguest() && majesticsupport::$_config['show_captcha_on_visitor_from_ticket'] == 1 && majesticsupport::$_config['captcha_selection'] == 1) {
    wp_enqueue_script( 'majesticsupport-recaptcha', 'https://www.google.com/recaptcha/api.js', array(), majesticsupport::$_currentversion, true );
}
$majesticsupport_js ="
    jQuery(document).ready(function ($) {
        $.validate();    
    });
    function onSubmit(token) {
        document.getElementById('ms_registration_form').submit();
    }
";
wp_add_inline_script('majestic-support-cmain-js',$majesticsupport_js);
?>
<div class="ms-main-up-wrapper">
<?php
if (majesticsupport::$_config['offline'] == 2) {
    if (MJTC_includer::MJTC_getObjectClass('user')->MJTC_isguest()) {
        // check to make sure user registration is enabled
        $MJTC_is_enable = get_option('users_can_register');
        // only show the registration form if allowed
        if ($MJTC_is_enable) {
            MJTC_message::MJTC_getMessage();
            include_once(MJTC_PLUGIN_PATH . 'includes/header.php'); ?>
            <div class="mjtc-support-top-sec-header">
                <img class="mjtc-transparent-header-img1" alt="<?php echo esc_attr(__('Image', 'majestic-support')); ?>"
                    src="<?php echo esc_url(MJTC_PLUGIN_URL); ?>includes/images/tp-image.png" />
                <div class="mjtc-support-top-sec-left-header">
                    <div class="mjtc-support-main-heading">
                        <?php echo esc_html(__("Register",'majestic-support')); ?>
                    </div>
                    <div class="mjtc-support-sub-heading"><?php echo esc_html(__("Create a new account to access all support features and stay connected with our team.",'majestic-support')); ?></div>
                </div>
            </div>
    <div class="mjtc-support-cont-main-wrapper">
        <div class="mjtc-support-cont-wrapper mjtc-support-cont-wrapper-color">
            <div class="mjtc-support-add-form-main-wrapper">
                <?php MJTC_show_error_messages();?> <!-- show any error messages after form submission -->
                <form id="ms_registration_form" class="ms_form" action="" method="POST">
                    <div class="mjtc-support-from-field-wrp mjtc-support-from-field-wrp-full-width">
                        <div class="mjtc-support-from-field-title">
                            <?php echo esc_html(__('Username','majestic-support')); ?> <span style="color:red">*</span>
                        </div>
                        <div class="mjtc-support-from-field">
                            <input name="ms_user_login" id="ms_user_login" class="required mjtc-support-form-field-input" type="text" data-validation="required"/>
                        </div>
                    </div>
                    <div class="mjtc-support-from-field-wrp mjtc-support-from-field-wrp-full-width">
                        <div class="mjtc-support-from-field-title">
                            <?php echo esc_html(__('Email','majestic-support')); ?> <span style="color:red">*</span>
                        </div>
                        <div class="mjtc-support-from-field">
                            <input name="MJTC_user_email" id="MJTC_user_email" class="required mjtc-support-form-field-input" type="text" data-validation="required"/>
                        </div>
                    </div>
                    <div class="mjtc-support-from-field-wrp mjtc-support-from-field-wrp-full-width">
                        <div class="mjtc-support-from-field-title">
                            <?php echo esc_html(__('First Name','majestic-support')); ?>
                        </div>
                        <div class="mjtc-support-from-field">
                            <input name="MJTC_user_first" id="MJTC_user_first" class="required mjtc-support-form-field-input" type="text"/>
                        </div>
                    </div>
                    <div class="mjtc-support-from-field-wrp mjtc-support-from-field-wrp-full-width">
                        <div class="mjtc-support-from-field-title">
                            <?php echo esc_html(__('Last Name','majestic-support')); ?>
                        </div>
                        <div class="mjtc-support-from-field">
                            <input name="MJTC_user_last" id="MJTC_user_last" class="required mjtc-support-form-field-input" type="text"/>
                        </div>
                    </div>
                    <div class="mjtc-support-from-field-wrp mjtc-support-from-field-wrp-full-width">
                        <div class="mjtc-support-from-field-title">
                            <?php echo esc_html(__('Password','majestic-support')); ?> <span style="color:red">*</span>
                        </div>
                        <div class="mjtc-support-from-field">
                            <input name="MJTC_ms_user_pass" id="password" class="required mjtc-support-form-field-input" type="password" data-validation="required"/>
                        </div>
                    </div>
                    <div class="mjtc-support-from-field-wrp mjtc-support-from-field-wrp-full-width">
                        <div class="mjtc-support-from-field-title">
                            <?php echo esc_html(__('Repeat Password','majestic-support')); ?> <span style="color:red">*</span>
                        </div>
                        <div class="mjtc-support-from-field">
                            <input name="MJTC_MJTC_user_pass_confirm" id="password_again" class="required mjtc-support-form-field-input" type="password" data-validation="required"/>
                        </div>
                    </div>

                    <?php
                    if(in_array('mailchimp',majesticsupport::$_active_addons)){
                        ?>
                        <div class="mjtc-support-from-field-wrp mjtc-support-from-field-wrp-full-width">
                            <div class="mjtc-support-from-field">
                                <label class="mjtc-support-subscribe">
                                    <input name="ms_mailchimp_subscribe" id="ms_mailchimp_subscribe" value="1" class="" type="checkbox"/>
                                    <?php echo esc_html(__('Subscribe to the newsletter','majestic-support')); ?>
                                </label>
                            </div>
                        </div>
                        <?php
                    }
                    MJTC_includer::MJTC_getModel('fieldordering')->getFieldsOrderingforForm(3);
                    foreach (majesticsupport::$_data['fieldordering'] as $MJTC_field) {
                        // Added (string) to prevent null passing
                        wp_kses((string) MJTC_includer::MJTC_getObjectClass('customfields')->MJTC_formCustomFields($MJTC_field), MJTC_ALLOWED_TAGS);
                    }
                    $MJTC_google_recaptcha_3 = false;
                    if (majesticsupport::$_config['captcha_on_registration'] == 1) { ?>
                        <div class="mjtc-support-from-field-wrp mjtc-support-from-field-wrp-full-width">
                            <div class="mjtc-support-from-field-title">
                                <?php echo esc_html(__('Captcha', 'majestic-support')); ?>
                            </div>
                            <div class="mjtc-support-from-field">
                                <?php
                                if (majesticsupport::$_config['captcha_selection'] == 1) { // Google recaptcha
                                    $MJTC_error = null;
                                    if (majesticsupport::$_config['recaptcha_version'] == 1) {
                                        // Added (string) before the config array
                                        $MJTC_data = '<div class="g-recaptcha" data-sitekey="'.wp_kses_post((string) majesticsupport::$_config['recaptcha_publickey']).'"></div>';
                                        echo wp_kses($MJTC_data, MJTC_ALLOWED_TAGS);
                                    } else {
                                        $MJTC_google_recaptcha_3 = true;
                                    }
                                } else { // own captcha
                                    $MJTC_captcha = new MJTC_captcha;
                                    echo wp_kses($MJTC_captcha->MJTC_getCaptchaForForm(), MJTC_ALLOWED_TAGS);
                                } ?>
                            </div>
                        </div>
                        <?php
                    } ?>
                    <input type="hidden" name="ms_support_register_nonce" value="<?php echo esc_attr(wp_create_nonce('ms-support-register-nonce')); ?>"/>
                    <div class="mjtc-support-form-btn-wrp">
                        <?php
                        if($MJTC_google_recaptcha_3 == true && MJTC_includer::MJTC_getObjectClass('user')->MJTC_isguest()){ // to handle case of google recpatcha version 3
                            echo wp_kses(MJTC_formfield::MJTC_button('save', esc_html(__('Register', 'majestic-support')), array('class' => 'mjtc-support-save-button g-recaptcha', 'data-callback' => 'onSubmit', 'data-action' => 'submit', 'data-sitekey' => esc_attr(majesticsupport::$_config['recaptcha_publickey']))), MJTC_ALLOWED_TAGS);
                        } else {
                            echo wp_kses(MJTC_formfield::MJTC_submitbutton('save', esc_html(__('Register', 'majestic-support')), array('class' => 'mjtc-support-save-button')), MJTC_ALLOWED_TAGS);
                        } ?>
                        <a href="<?php echo esc_url(majesticsupport::makeUrl(array('mjsmod'=>'majesticsupport', 'mjslay'=>'controlpanel')));?>" class="mjtc-support-cancel-button"><?php echo esc_html(__('Cancel','majestic-support')); ?></a>
                    </div>
                </form>
            </div>
            <?php
        } else {
            MJTC_layout::MJTC_getRegistrationDisabled();
        }
    }else{
            MJTC_layout::MJTC_getYouAreLoggedIn();
    }
}
if(isset($MJTC_google_recaptcha) && $MJTC_google_recaptcha){
    wp_enqueue_script( 'majesticsupport-recaptcha', 'https://www.google.com/recaptcha/api.js', array(), majesticsupport::$_currentversion, true );
}
?>
        </div>
    </div>
</div>
