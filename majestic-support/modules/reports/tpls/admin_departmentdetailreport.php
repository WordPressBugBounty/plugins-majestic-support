<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
$MJTC_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
wp_enqueue_script('jquery-ui-datepicker');
wp_enqueue_style('majesticsupport-jquery-ui-css', MJTC_PLUGIN_URL . 'includes/css/jquery-ui-smoothness.css', array(), majesticsupport::$_currentversion);
wp_enqueue_style('majesticsupport-status-graph', MJTC_PLUGIN_URL . 'includes/css/status_graph.css', array(), majesticsupport::$_currentversion);
wp_enqueue_script('majesticsupport-google-charts', MJTC_PLUGIN_URL . 'includes/js/google-charts.js', array(), majesticsupport::$_currentversion, true);
wp_register_script( 'majesticsupport-google-charts-handle', false, array(), majesticsupport::$_currentversion, true );
wp_enqueue_script( 'majesticsupport-google-charts-handle' );
$mjtc_scriptdateformat = MJTC_includer::MJTC_getModel('majesticsupport')->MJTC_getDateFormat();
$majesticsupport_js ="
	function resetFrom(){
		document.getElementById('date_start').value = '';
		document.getElementById('date_end').value = '';
		document.getElementById('majesticsupportform').submit();
	}
";
wp_add_inline_script('majestic-support-cmain-js',$majesticsupport_js);
$majesticsupport_js ="
    jQuery(document).ready(function ($) {
        $('.custom_date').datepicker({
            dateFormat: '". esc_html($mjtc_scriptdateformat) ."'
        });
        google.charts.load('current', {packages: ['corechart']});
		google.setOnLoadCallback(drawChart);
	});

	function drawChart() {
      	var data = new google.visualization.DataTable();
		data.addColumn('date', \"". esc_html(__('Dates','majestic-support'))."\");
        data.addColumn('number', \"". esc_html(__('New','majestic-support'))."\");
        data.addColumn('number', \"". esc_html(__('Answered','majestic-support'))."\");
        data.addColumn('number', \"". esc_html(__('Pending','majestic-support'))."\");
        data.addColumn('number', \"". esc_html(__('Overdue','majestic-support'))."\");
        data.addColumn('number', \"". esc_html(__('Closed','majestic-support'))."\");
		data.addRows([
			". majesticsupport::$_data['line_chart_json_array']."
        ]);

        var options = {
          colors:['#159667','#2168A2','#f39f10','#B82B2B','#3D355A'],
          curveType: 'function',
          legend: { position: 'bottom' },
          pointSize: 6,
		  // This line will make you select an entire row of data at a time
		  focusTarget: 'category',
		  chartArea: {width:'90%',top:50}
		};

        var chart = new google.visualization.LineChart(document.getElementById('curve_chart'));
        chart.draw(data, options);
    }
";
wp_add_inline_script('majesticsupport-google-charts-handle',$majesticsupport_js);
MJTC_message::MJTC_getMessage();
$MJTC_department = majesticsupport::$_data['depatments_report'];
$MJTC_t_name = 'getdepartmentmemberexportbydepartmentid';
$MJTC_link_export = admin_url('admin.php?page=majesticsupport_export&task='.esc_attr($MJTC_t_name).'&action=mstask&id='.esc_attr(majesticsupport::$_data['filter']['id']).'&date_start='.esc_attr(majesticsupport::$_data['filter']['date_start']).'&date_end='.esc_attr(majesticsupport::$_data['filter']['date_end']));
?>
<div id="msadmin-wrapper">
    <div id="msadmin-leftmenu">
        <?php  MJTC_includer::MJTC_getClassesInclude('msadminsidemenu'); ?>
    </div>
    <div id="msadmin-data">
    	<?php MJTC_includer::MJTC_getModel('majesticsupport')->getPageTitle('departmentdetail_reports'); ?>
        <div id="msadmin-data-wrp">
		    <a href="<?php echo esc_url(admin_url('admin.php?page=majesticsupport_reports&mjslay=departmentdetailreport&id='.esc_attr($MJTC_department->id).'&date_start='.esc_attr(majesticsupport::$_data['filter']['date_start']).'&date_end='.esc_attr(majesticsupport::$_data['filter']['date_end']))); ?>"></a>
			<form class="mjtc-filter-form mjtc-report-form" name="majesticsupportform" id="majesticsupportform" method="post" action="<?php echo esc_url(wp_nonce_url(admin_url("admin.php?page=majesticsupport_reports&mjslay=departmentdetailreport&id=".esc_attr($MJTC_department->id)),"reports")); ?>">
			    <?php
			        $MJTC_curdate = date_i18n('Y-m-d');
			        $MJTC_enddate = date_i18n('Y-m-d', MJTC_majesticsupportphplib::MJTC_strtotime("now -1 month"));
			        $MJTC_date_start = !empty(majesticsupport::$_data['filter']['date_start']) ? majesticsupport::$_data['filter']['date_start'] : $MJTC_curdate;
			        $MJTC_date_end = !empty(majesticsupport::$_data['filter']['date_end']) ? majesticsupport::$_data['filter']['date_end'] : $MJTC_enddate;
			    	echo wp_kses(MJTC_formfield::MJTC_text('date_start', date_i18n(majesticsupport::$_config['date_format'], MJTC_majesticsupportphplib::MJTC_strtotime($MJTC_date_start)), array('class' => 'custom_date mjtc-form-date-field','placeholder' => esc_html(__('Start Date','majestic-support')))), MJTC_ALLOWED_TAGS);
			    	echo wp_kses(MJTC_formfield::MJTC_text('date_end', date_i18n(majesticsupport::$_config['date_format'], MJTC_majesticsupportphplib::MJTC_strtotime($MJTC_date_end)), array('class' => 'custom_date mjtc-form-date-field','placeholder' => esc_html(__('End Date','majestic-support')))), MJTC_ALLOWED_TAGS);
			    	echo wp_kses(MJTC_formfield::MJTC_hidden('MS_form_search', 'MS_SEARCH'), MJTC_ALLOWED_TAGS);
				?>
			    <?php echo wp_kses(MJTC_formfield::MJTC_submitbutton('go', esc_html(__('Search', 'majestic-support')), array('class' => 'button mjtc-form-search')), MJTC_ALLOWED_TAGS); ?>
				<?php echo wp_kses(MJTC_formfield::MJTC_button('reset', esc_html(__('Reset', 'majestic-support')), array('class' => 'button mjtc-form-reset', 'onclick' => 'resetFrom();')), MJTC_ALLOWED_TAGS); ?>
			</form>
			<div class="mjtc-admin-report">
				<div class="mjtc-admin-subtitle"><?php echo esc_html(__('Department Statistics','majestic-support')); ?></div>
				<div class="mjtc-admin-rep-graph" id="curve_chart" style="height:400px;width:98%; "></div>
			</div>
			<?php if(!empty($MJTC_department)){ ?>
				<div class="mjtc-admin-staff-wrapper dept-reprt">
					<div class="mjtc-admin-staff-cnt">
						<div class="mjtc-report-staff-cnt">
							<div class="mjtc-report-staff-info mjtc-report-staff-name">
								<?php
									echo esc_html(majesticsupport::MJTC_getVarValue($MJTC_department->departmentname));
								?>
							</div>
							<div class="mjtc-report-staff-info mjtc-report-staff-email">
								<?php
									echo esc_html($MJTC_department->email);
								?>
							</div>
						</div>
					</div>
					<div class="mjtc-admin-staff-boxes">
						<?php
							$MJTC_open_percentage = 0;
							$MJTC_close_percentage = 0;
							$MJTC_answered_percentage = 0;
							$MJTC_pending_percentage = 0;
							$MJTC_overdue_percentage = 0;
							if(isset($MJTC_department) && isset($MJTC_department->allticket) && $MJTC_department->allticket != 0){
							    $MJTC_open_percentage = round(($MJTC_department->openticket / $MJTC_department->allticket) * 100);
							    $MJTC_close_percentage = round(($MJTC_department->closeticket / $MJTC_department->allticket) * 100);
							    $MJTC_overdue_percentage = round(($MJTC_department->overdueticket / $MJTC_department->allticket) * 100);
							    $MJTC_answered_percentage = round(($MJTC_department->answeredticket / $MJTC_department->allticket) * 100);
							    $MJTC_pending_percentage = round(($MJTC_department->pendingticket / $MJTC_department->allticket) * 100);
							}
							if(isset($MJTC_department) && isset($MJTC_department->allticket) && $MJTC_department->allticket != 0){
							    $MJTC_allticket_percentage = 100;
							}
						?>
						<div class="mjtc-support-count">
						    <div class="mjtc-support-link">
						        <a class="mjtc-support-link mjtc-support-green" href="#" data-tab-number="1" title="<?php echo esc_attr(__('Open Ticket','majestic-support')); ?>">
						            <div class="mjtc-support-cricle-wrp" data-per="<?php echo esc_attr($MJTC_open_percentage); ?>" data-tab-number="1">
						                <div class="mjtc-mr-rp" data-progress="<?php echo esc_attr($MJTC_open_percentage); ?>">
						                    <div class="circle">
						                        <div class="mask full">
						                             <div class="fill mjtc-support-open"></div>
						                        </div>
						                        <div class="mask half">
						                            <div class="fill mjtc-support-open"></div>
						                            <div class="fill fix"></div>
						                        </div>
						                        <div class="shadow"></div>
						                    </div>
						                    <div class="inset">
						                    </div>
						                </div>
						            </div>
						            <div class="mjtc-support-link-text mjtc-support-green">
						                <?php
						                    $MJTC_data = esc_html(__('Open', 'majestic-support')).' ( '.esc_html($MJTC_department->openticket).' )';
						                    echo wp_kses($MJTC_data, MJTC_ALLOWED_TAGS);
						                ?>
						            </div>
						        </a>
						    </div>
						    <div class="mjtc-support-link">
						        <a class="mjtc-support-link mjtc-support-brown" href="#" data-tab-number="2" title="<?php echo esc_attr(__('Answered Tickets','majestic-support')); ?>">
						            <div class="mjtc-support-cricle-wrp" data-per="<?php echo esc_attr($MJTC_answered_percentage); ?>" >
						                <div class="mjtc-mr-rp" data-progress="<?php echo esc_attr($MJTC_answered_percentage); ?>">
						                    <div class="circle">
						                        <div class="mask full">
						                             <div class="fill mjtc-support-answer"></div>
						                        </div>
						                        <div class="mask half">
						                            <div class="fill mjtc-support-answer"></div>
						                            <div class="fill fix"></div>
						                        </div>
						                        <div class="shadow"></div>
						                    </div>
						                    <div class="inset">
						                    </div>
						                </div>
						            </div>
						            <div class="mjtc-support-link-text mjtc-support-brown">
						                <?php
						                    $MJTC_data = esc_html(__('Answered', 'majestic-support')).' ( '. esc_html($MJTC_department->answeredticket).' )';
						                    echo wp_kses($MJTC_data, MJTC_ALLOWED_TAGS);
						                ?>
						            </div>
						        </a>
						    </div>
						    <div class="mjtc-support-link">
			                    <a class="mjtc-support-link mjtc-support-yellow" href="#" data-tab-number="3" title="<?php echo esc_attr(__('pending tickets','majestic-support')); ?>">
			                        <div class="mjtc-support-cricle-wrp" data-per="<?php echo esc_attr($MJTC_pending_percentage); ?>">
			                            <div class="mjtc-mr-rp" data-progress="<?php echo esc_attr($MJTC_pending_percentage); ?>">
			                                <div class="circle">
			                                    <div class="mask full">
			                                         <div class="fill mjtc-support-pending"></div>
			                                    </div>
			                                    <div class="mask half">
			                                        <div class="fill mjtc-support-pending"></div>
			                                        <div class="fill fix"></div>
			                                    </div>
			                                    <div class="shadow"></div>
			                                </div>
			                                <div class="inset">
			                                </div>
			                            </div>
			                        </div>
			                        <div class="mjtc-support-link-text mjtc-support-yellow">
			                            <?php
			                                $MJTC_data = esc_html(__('Pending', 'majestic-support')).' ( '. esc_html($MJTC_department->pendingticket).' )';
			                                echo wp_kses($MJTC_data, MJTC_ALLOWED_TAGS);
			                            ?>
			                        </div>
			                    </a>
			                </div>
			                <?php if(in_array('overdue', majesticsupport::$_active_addons)){ ?>
						    <div class="mjtc-support-link">
							        <a class="mjtc-support-link mjtc-support-orange" href="#" data-tab-number="4" title="<?php echo esc_attr(__('Overdue Tickets','majestic-support')); ?>">
							            <div class="mjtc-support-cricle-wrp" data-per="<?php echo esc_attr($MJTC_overdue_percentage); ?>" >
							                <div class="mjtc-mr-rp" data-progress="<?php echo esc_attr($MJTC_overdue_percentage); ?>">
							                    <div class="circle">
							                        <div class="mask full">
							                             <div class="fill mjtc-support-overdue"></div>
							                        </div>
							                        <div class="mask half">
							                            <div class="fill mjtc-support-overdue"></div>
							                            <div class="fill fix"></div>
							                        </div>
							                        <div class="shadow"></div>
							                    </div>
							                    <div class="inset">
							                    </div>
							                </div>
							            </div>
							            <div class="mjtc-support-link-text mjtc-support-orange">
							                <?php
							                    $MJTC_data = esc_html(__('Overdue', 'majestic-support')).' ( '. esc_html($MJTC_department->overdueticket).' )';
							                    echo wp_kses($MJTC_data, MJTC_ALLOWED_TAGS);
							                ?>
							            </div>
							        </a>
							    </div>
							<?php } ?>
						    <div class="mjtc-support-link">
						        <a class="mjtc-support-link mjtc-support-red" href="#" data-tab-number="5" title="<?php echo esc_attr(__('Close Ticket','majestic-support')); ?>">
						            <div class="mjtc-support-cricle-wrp" data-per="<?php echo esc_attr($MJTC_close_percentage); ?>" >
						                <div class="mjtc-mr-rp" data-progress="<?php echo esc_attr($MJTC_close_percentage); ?>">
						                    <div class="circle">
						                        <div class="mask full">
						                             <div class="fill mjtc-support-close"></div>
						                        </div>
						                        <div class="mask half">
						                            <div class="fill mjtc-support-close"></div>
						                            <div class="fill fix"></div>
						                        </div>
						                        <div class="shadow"></div>
						                    </div>
						                    <div class="inset">
						                    </div>
						                </div>
						            </div>
						            <div class="mjtc-support-link-text mjtc-support-red">
						                <?php
						                    $MJTC_data = esc_html(__('Closed', 'majestic-support')).' ( '. esc_html($MJTC_department->closeticket).' )';
						                    echo wp_kses($MJTC_data, MJTC_ALLOWED_TAGS);
						                ?>
						            </div>
						        </a>
						    </div>
						</div>
					</div>
				</div>
			<?php } ?>
			<div class="mjtc-admin-report">
				<div class="mjtc-admin-subtitle"><?php echo esc_html(__('Tickets','majestic-support')); ?></div>
				<?php
				if(!empty(majesticsupport::$_data['department_tickets'])){ ?>
					<table id="majestic-support-table" class="mjtc-admin-report-tickets">
						<tr class="majestic-support-table-heading">
							<th class="left majestic-support-table-title majestic-support-table-detailreport"><?php echo esc_html(__('Subject','majestic-support')); ?></th>
							<th class="majestic-support-table-ticketstatus"><?php echo esc_html(__('Status','majestic-support')); ?></th>
							<th class="majestic-support-table-ticketstatus"><?php echo esc_html(__('Priority','majestic-support')); ?></th>
							<th class="majestic-support-table-created-date"><?php echo esc_html(__('Created','majestic-support')); ?></th>
							<?php if(in_array('feedback', majesticsupport::$_active_addons)){ ?>
								<th class="majestic-support-table-rating"><?php echo esc_html(__('Rating','majestic-support')); ?></th>
							<?php } ?>
							<?php if(in_array('timetracking', majesticsupport::$_active_addons)){ ?>
								<th class="majestic-support-table-time-taken"><?php echo esc_html(__('Time Taken','majestic-support')); ?></th>
							<?php } ?>
						</tr>
					<?php
					foreach(majesticsupport::$_data['department_tickets'] AS $MJTC_ticket){ 
						if(in_array('timetracking', majesticsupport::$_active_addons)){
							$MJTC_hours = floor($MJTC_ticket->time / 3600);
				            $MJTC_mins = floor($MJTC_ticket->time / 60);
				            $MJTC_mins = floor($MJTC_mins % 60);
				            $MJTC_secs = floor($MJTC_ticket->time % 60);
				            $MJTC_avgtime = esc_html(sprintf('%02d:%02d:%02d', $MJTC_hours, $MJTC_mins, $MJTC_secs));
				        }

						if(in_array('feedback', majesticsupport::$_active_addons)){
				            $MJTC_rating_color = 0;
				            if($MJTC_ticket->rating > 4){
				            	$MJTC_rating_color = '#ea1d22';
				            }elseif($MJTC_ticket->rating > 3){
				            	$MJTC_rating_color = '#f58634';
				            }elseif($MJTC_ticket->rating > 2){
				            	$MJTC_rating_color = '#a8518a';
				            }elseif($MJTC_ticket->rating > 1){
				            	$MJTC_rating_color = '#0098da';
				            }elseif($MJTC_ticket->rating > 0){
				            	$MJTC_rating_color = '#069a2e';
				            }
			            }

						?>
						<tr>
							<td class="left majestic-support-table-title majestic-support-table-detailreport">
								<a target="_blank" href="<?php echo esc_url(admin_url('admin.php?page=majesticsupport_ticket&mjslay=ticketdetail&majesticsupportid='.esc_attr($MJTC_ticket->id))); ?>" title="<?php echo esc_attr(__('Department','majestic-support')); ?>">
									<div class="mjtc-admin-staff-wrapper mjtc-rep-tkt-list">
										<div class="mjtc-admin-staff-cnt">
											<div class="mjtc-report-staff-image">
									            <?php  echo wp_kses(MJTC_get_avatar($MJTC_ticket->uid), MJTC_ALLOWED_TAGS); ?>
											</div>
											<div class="mjtc-report-staff-cnt">
												<div class="mjtc-report-staff-info mjtc-report-staff-name">
													<?php
														echo esc_html($MJTC_ticket->name);
													?>
												</div>
												<div class="mjtc-report-staff-info mjtc-report-staff-post">
													<?php echo esc_html($MJTC_ticket->subject); ?>
												</div>
												<div class="mjtc-report-staff-info mjtc-report-staff-email">
													<?php
														echo esc_html($MJTC_ticket->email);
													?>
												</div>
											</div>
										</div>
									</div>
								</a>
							</td>
							<td class="majestic-support-table-ticketstatus">
								<?php
						            // 1 -> New Ticket
						            // 2 -> Waiting admin/staff reply
						            // 3 -> in progress
						            // 4 -> waiting for customer reply
						            // 5 -> close ticket
									$MJTC_status = '';
									/*switch($MJTC_ticket->status){
										case 0:
											$MJTC_status = '<font color="#159667">'. esc_html(__('New','majestic-support')).'</font>';
											if($MJTC_ticket->isoverdue == 1)
												$MJTC_status = '<font color="#B82B2B">'. esc_html(__('Overdue','majestic-support')).'</font>';
										break;
										case 1:
											$MJTC_status = '<font color="#f39f10">'. esc_html(__('Pending','majestic-support')).'</font>';
											if($MJTC_ticket->isoverdue == 1)
												$MJTC_status = '<font color="#B82B2B">'. esc_html(__('Overdue','majestic-support')).'</font>';
										break;
										case 2:
											$MJTC_status = '<font color="#f39f10">'. esc_html(__('In Progress','majestic-support')).'</font>';
											if($MJTC_ticket->isoverdue == 1)
												$MJTC_status = '<font color="#B82B2B">'. esc_html(__('Overdue','majestic-support')).'</font>';
										break;
										case 3:
											$MJTC_status = '<font color="#2168A2">'. esc_html(__('Answered','majestic-support')).'</font>';
											if($MJTC_ticket->isoverdue == 1)
												$MJTC_status = '<font color="#B82B2B">'. esc_html(__('Overdue','majestic-support')).'</font>';
										break;
										case 4:
											$MJTC_status = '<font color="#3D355A">'. esc_html(__('Closed','majestic-support')).'</font>';
										break;
										case 5:
											$MJTC_status = '<font color="#3D355A">'. esc_html(__('Merged and closed','majestic-support')).'</font>';
										break;
									}*/
									if (!in_array($MJTC_ticket->status, [5, 6]) && $MJTC_ticket->isoverdue == 1) {
										$MJTC_status = __('Overdue','majestic-support');
						                $MJTC_color = '#FFFFFF';
						                $MJTC_bgcolor = '#DB624C';
					                } else {
					                	$MJTC_status = $MJTC_ticket->statustitle;
						                $MJTC_color = $MJTC_ticket->statuscolour;
						                $MJTC_bgcolor = $MJTC_ticket->statusbgcolour;
					                }
								?>
								<span class="priority" style="background:<?php echo esc_attr($MJTC_bgcolor); ?>;color:<?php echo esc_attr($MJTC_color); ?>">
									<?php echo esc_html(majesticsupport::MJTC_getVarValue($MJTC_status)); ?>
								</span>
							</td>
							<td class="majestic-support-table-ticketstatus"> <span class="priority" style="background: <?php echo esc_attr($MJTC_ticket->prioritycolour); ?>;"><?php echo esc_html(majesticsupport::MJTC_getVarValue($MJTC_ticket->priority)); ?></span></td>
							<td class="majestic-support-table-created-date"><?php echo esc_html(date_i18n(majesticsupport::$_config['date_format'],MJTC_majesticsupportphplib::MJTC_strtotime($MJTC_ticket->created))); ?></td>
							<?php if(in_array('feedback', majesticsupport::$_active_addons)){ ?>
								<td class="majestic-support-table-rating">
									<?php if($MJTC_ticket->rating > 0){ ?>
										<span style="color:<?php echo esc_attr($MJTC_rating_color); ?>;font-weight:bold;font-size:16px;" > <?php echo esc_html($MJTC_ticket->rating);?></span>
										<?php echo wp_kses(esc_html(__('Out of','majestic-support')).'<span style="font-weight:bold;font-size:15px;" >&nbsp;5</span>', MJTC_ALLOWED_TAGS);
									}else{
										echo esc_html('NA');
									} ?>
								</td>
							<?php
							}
							if(in_array('timetracking', majesticsupport::$_active_addons)){ ?>
								<td class="majestic-support-table-time-taken"><?php echo esc_html($MJTC_avgtime); ?></td>
							<?php }?>
						</tr>
					<?php
					} ?>
					</table>
					<?php
				    if (majesticsupport::$_data[1]) {
				        $MJTC_data = '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post(majesticsupport::$_data[1]) . '</div></div>';
				        echo wp_kses($MJTC_data, MJTC_ALLOWED_TAGS);;
				    }
				} else {
					MJTC_layout::MJTC_getNoRecordFound();
				} ?>
			</div>
		</div>
	</div>
</div>
