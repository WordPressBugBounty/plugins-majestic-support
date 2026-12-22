<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
$majesticsupport_js ="
    function resetFrom() {
        document.getElementById('departmentname').value = '';
        document.getElementById('majesticsupportform').submit();
    }

    jQuery(document).ready(function () {
        jQuery('div#jsvm_full_background').click(function () {
            searchclosePopup();
        });

        jQuery('table#majestic-support-table tbody').sortable({
            handle : '.ms-order-grab-column',
            update  : function () {
                jQuery('.mjtc-form-button').slideDown('slow');
                var abc =  jQuery('table#majestic-support-table tbody').sortable('serialize');
                jQuery('input#fields_ordering_new').val(abc);
            }
        });
    });

";
wp_add_inline_script('majestic-support-cmain-js',$majesticsupport_js);
?>  

<?php
wp_enqueue_script('jquery-ui-sortable');
$MJTC_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
wp_enqueue_style('majesticsupport-jquery-ui-css', MJTC_PLUGIN_URL . 'includes/css/jquery-ui-smoothness.css', array(), majesticsupport::$_currentversion);
MJTC_message::MJTC_getMessage(); ?>
<div id="msadmin-wrapper">
    <div id="msadmin-leftmenu">
        <?php  MJTC_includer::MJTC_getClassesInclude('msadminsidemenu'); ?>
    </div>
    <div id="msadmin-data">
        <?php MJTC_includer::MJTC_getModel('majesticsupport')->getPageTitle('depertments'); ?>
        <div id="msadmin-data-wrp">
            <form class="mjtc-filter-form" name="majesticsupportform" id="majesticsupportform" method="post" action="<?php echo esc_url(wp_nonce_url(admin_url("admin.php?page=majesticsupport_department&mjslay=departments"),"departments")); ?>">
                <?php echo wp_kses(MJTC_formfield::MJTC_text('departmentname', majesticsupport::$_data['filter']['departmentname'], array('placeholder' => esc_html(__('Department Name', 'majestic-support')),'class' => 'mjtc-form-input-field')), MJTC_ALLOWED_TAGS); ?>
                <?php echo wp_kses(MJTC_formfield::MJTC_hidden('MS_form_search', 'MS_SEARCH'), MJTC_ALLOWED_TAGS); ?>
                <?php echo wp_kses(MJTC_formfield::MJTC_submitbutton('go', esc_html(__('Search', 'majestic-support')), array('class' => 'button mjtc-form-search')), MJTC_ALLOWED_TAGS); ?>
                <?php echo wp_kses(MJTC_formfield::MJTC_button('reset', esc_html(__('Reset', 'majestic-support')), array('class' => 'button mjtc-form-reset', 'onclick' => 'resetFrom();')), MJTC_ALLOWED_TAGS); ?>
                <?php echo wp_kses(MJTC_formfield::MJTC_select('pagesize', array((object) array('id'=>20,'text'=>20), (object) array('id'=>50,'text'=>50), (object) array('id'=>100,'text'=>100)), majesticsupport::$_data['filter']['pagesize'],esc_html(__("Records per page",'majestic-support')), array('class' => 'mjtc-form-select-field mjtc-right','onchange'=>'document.majesticsupportform.submit();')), MJTC_ALLOWED_TAGS); ?>
            </form>
            <?php if (!empty(majesticsupport::$_data[0])) { ?>
                <form class="msadmin-form" method="post" action="<?php echo esc_url(wp_nonce_url(admin_url("admin.php?page=majesticsupport_majesticsupport&task=saveordering"),"save-ordering")); ?>">
                    <table id="majestic-support-table">
                        <tr class="majestic-support-table-heading">
                            <th class="majestic-support-table-ordering"><?php echo esc_html(__('Ordering', 'majestic-support')); ?></th>
                            <th class="left majestic-support-table-title"><?php echo esc_html(__('Department Name', 'majestic-support')); ?></th>
                            <th class="left majestic-support-table-requestemail"><?php echo esc_html(__('Outgoing Email', 'majestic-support')); ?></th>
                            <th class="majestic-support-table-status"><?php echo esc_html(__('Default', 'majestic-support')); ?></th>
                            <th class="majestic-support-table-status"><?php echo esc_html(__('Status', 'majestic-support')); ?></th>
                            <th class="majestic-support-table-created-date"><?php echo esc_html(__('Created', 'majestic-support')); ?></th>
                            <th class="majestic-support-table-actions"><?php echo esc_html(__('Action', 'majestic-support')); ?></th>
                        </tr>
                        <?php
                        $MJTC_number = 0;
                        $MJTC_count = COUNT(majesticsupport::$_data[0]) - 1; //For zero base indexing
                        $MJTC_pagenum = MJTC_request::MJTC_getVar('pagenum', 'get', 1);
                        $MJTC_islastordershow = MJTC_pagination::MJTC_isLastOrdering(majesticsupport::$_data['total'], $MJTC_pagenum);
                        foreach (majesticsupport::$_data[0] AS $MJTC_department) {
                            if ($MJTC_department->isdefault == 1) {
                                $MJTC_default = __('Yes', 'majestic-support');
                                $MJTC_defaultclass = 'majestic-support-yes';
                            } elseif ($MJTC_department->isdefault == 2) {
                                $MJTC_default = __('Yes with auto assign', 'majestic-support');
                                $MJTC_defaultclass = 'majestic-support-yes';
                            } else {
                                $MJTC_default = __('No', 'majestic-support');
                                $MJTC_defaultclass = 'majestic-support-no';
                            }
                            $MJTC_status = ($MJTC_department->status == 1) ? __('Active', 'majestic-support') : __('Disabled', 'majestic-support');
                            $MJTC_class = ($MJTC_department->status == 1)  ? 'majestic-support-active' : 'majestic-support-disabled';
                            ?>
                            <tr id="id_<?php echo esc_attr($MJTC_department->id); ?>" style="width: 100%;" >
                                <td class="mjtc-textaligncenter ms-order-grab-column majestic-support-table-ordering">
                                    <span class="majestic-support-table-responsive-heading">
                                        <?php echo esc_html(__('Ordering', 'majestic-support')); echo esc_html(" : "); ?>
                                    </span>
                                    <div class="ms-grab-handle" title="Drag to reorder">
                                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M11 18c0 1.1-.9 2-2 2s-2-.9-2-2 .9-2 2-2 2 .9 2 2zm-2-8c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0-6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm6 4c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"></path></svg>
                                    </div>
                                </td>
                                <td class="left ms-left-row majestic-support-table-title"><span class="majestic-support-table-responsive-heading"><?php echo esc_html(__('Department', 'majestic-support'));
                        echo esc_html(" : "); ?></span><a title="<?php echo esc_attr(__('Department','majestic-support')); ?>" href="?page=majesticsupport_department&mjslay=adddepartment&majesticsupportid=<?php echo esc_attr($MJTC_department->id); ?>"><?php echo esc_html(majesticsupport::MJTC_getVarValue($MJTC_department->departmentname)); ?></a></td>
                                <td class="left majestic-support-table-requestemail"><span class="majestic-support-table-responsive-heading"><?php echo esc_html(__('Outgoing Email', 'majestic-support'));
                        echo esc_html(" : "); ?></span><?php echo esc_html($MJTC_department->outgoingemail); ?></td>
                                <td class="majestic-support-table-status <?php echo esc_attr($MJTC_defaultclass); ?>"><span class="majestic-support-table-responsive-heading"><?php echo esc_html(__('Status', 'majestic-support'));
                                echo esc_html(" : "); ?></span>
                                <?php if($MJTC_department->isdefault == 2){ ?>
                                    <a title="<?php echo esc_attr(__('Default','majestic-support')); ?>"> <span class="majestic-support-table-status-dot"></span><?php echo esc_html($MJTC_default); ?></a>
                                <?php }else{ ?>
                                    <a title="<?php echo esc_attr(__('Default','majestic-support')); ?>" href="<?php echo esc_url(wp_nonce_url('?page=majesticsupport_department&task=changedefault&action=mstask&departmentid='. esc_attr($MJTC_department->id) .'&default='. esc_attr($MJTC_department->isdefault), 'change-default-'.esc_attr($MJTC_department->id)));?>"> <span class="majestic-support-table-status-dot"></span><?php echo esc_html($MJTC_default); ?></a>
                                <?php } ?>
                                </td>
                                <td class="majestic-support-table-status <?php echo esc_attr($MJTC_class); ?>"><span class="majestic-support-table-responsive-heading"><?php echo esc_html(__('Status', 'majestic-support'));
                                echo esc_html(" : "); ?></span><a title="<?php echo esc_attr(__('Status','majestic-support')); ?>" href="<?php echo esc_url(wp_nonce_url('?page=majesticsupport_department&task=changestatus&action=mstask&departmentid='.esc_attr($MJTC_department->id),'change-status-'.esc_attr($MJTC_department->id)));?>"> <span class="majestic-support-table-status-dot"></span><?php echo esc_html($MJTC_status); ?> </a></td>
                                <td class="majestic-support-table-created-date"><span class="majestic-support-table-responsive-heading"><?php echo esc_html(__('Created', 'majestic-support'));
                        echo esc_html(" : "); ?></span><?php echo esc_html(date_i18n(majesticsupport::$_config['date_format'], MJTC_majesticsupportphplib::MJTC_strtotime($MJTC_department->created))); ?></td>
                                <td class="majestic-support-table-actions">
                                    <a title="<?php echo esc_attr(__('Edit','majestic-support')); ?>" class="action-btn majestic-support-table-edit-action" href="?page=majesticsupport_department&mjslay=adddepartment&majesticsupportid=<?php echo esc_attr($MJTC_department->id); ?>">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"></path></svg>
                                    </a>
                                    <a title="<?php echo esc_attr(__('Delete','majestic-support')); ?>" class="action-btn majestic-support-table-delete-action" onclick="return confirm('<?php echo esc_html(__('Are you sure you want to delete?', 'majestic-support')); ?>');" href="<?php echo esc_url(wp_nonce_url('?page=majesticsupport_department&task=deletedepartment&action=mstask&departmentid='.esc_attr($MJTC_department->id),'delete-department-'.esc_attr($MJTC_department->id)));?>">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"></path></svg>
                                    </a>
                                </td>
                            </tr>
                        <?php
                        $MJTC_number++;
                }
                    ?>
                    </table>
                    <?php echo wp_kses(MJTC_formfield::MJTC_hidden('fields_ordering_new', '123'), MJTC_ALLOWED_TAGS); ?>
                    <?php echo wp_kses(MJTC_formfield::MJTC_hidden('form_request', 'majesticsupport'), MJTC_ALLOWED_TAGS); ?>
                    <?php echo wp_kses(MJTC_formfield::MJTC_hidden('ordering_for', 'department'), MJTC_ALLOWED_TAGS); ?>
                    <?php echo wp_kses(MJTC_formfield::MJTC_hidden('pagenum_for_ordering', MJTC_request::MJTC_getVar('pagenum', 'get', 1)), MJTC_ALLOWED_TAGS); ?>
                    <div class="mjtc-form-button" style="display: none;">
                        <?php echo wp_kses(MJTC_formfield::MJTC_submitbutton('save', esc_html(__('Save Ordering', 'majestic-support')), array('class' => 'button mjtc-form-save')), MJTC_ALLOWED_TAGS); ?>
                    </div>
                </form>
                <?php
                if (majesticsupport::$_data[1]) {
                    $MJTC_deptData = '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post(majesticsupport::$_data[1]) . '</div></div>';
                    echo wp_kses($MJTC_deptData, MJTC_ALLOWED_TAGS);
                }
            } else {
                MJTC_layout::MJTC_getNoRecordFound();
            }
            ?>
        </div>
    </div>
</div>
