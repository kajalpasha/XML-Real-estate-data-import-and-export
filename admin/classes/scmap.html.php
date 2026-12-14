<?php
/*
# Remote Template
*/
// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HTML_OSGh4uScmap {
	/**
	* Show SC list
	*/	
	static function listScmaps($rows, $pageNav, $list) {
		global $mainframe;
		
		ToolbarHelper::title(Text::_('COM_GH4U_OSIMPORT_LIST_SCMAP'));
		HTMLHelper::_('bootstrap.framework');
		//HTMLHelper::_('formbehavior.chosen', 'select')
		?>

		<div style="width:100%; float:right;">
			<form method="POST" action="index.php" id="adminForm" name="adminForm">
				<table class="table table-striped">
					<thead>
						<tr>
							<th width="2%" class="hidden-phone" style="text-align:center;">
								#
							</th>
							<th width="15%" style="text-align:center;">
								<?php echo Text::_('COM_GH4U_OSIMPORT_HEADING_TITLE'); ?>
							</th>
							<th width="14%" style="text-align:center;">
								<?php echo Text::_('COM_GH4U_OSIMPORT_HEADING_FEED_STATE'); ?>
							</th>
							<th width="14%" style="text-align:center;">
								<?php echo Text::_('COM_GH4U_OSIMPORT_HEADING_FEED_CITY');?>
							</th>
							<th width="14%" style="text-align:center;">
								<?php echo Text::_('COM_GH4U_OSIMPORT_HEADING_OSP_STATE');?>
							</th>
							<th width="14%" style="text-align:center;">
								<?php echo Text::_('COM_GH4U_OSIMPORT_HEADING_OSP_CITY');?>
							</th>
							<th width="27%" style="text-align:center;">
								<?php echo Text::_('COM_GH4U_OSIMPORT_HEADING_ACTIONS');?>
							</th>
						</tr>
					</thead>
					<tfoot>
						<tr>
							<td colspan="11" style="text-align:center;">
								<?php echo $pageNav->getListFooter(); ?>
							</td>
						</tr>
					</tfoot>
					<tbody>
						<?php
							$n = count($rows);
							$k = 0;
							for($i=0; $i<$n; $i++) {
								$row = $rows[$i];
								$checked = HTMLHelper::_('grid.id', $i, $row->id);
						?>
						<tr class="<?php echo "row$k"; ?>" id="gh4u-scmap-<?php echo $row->id; ?>">
							<td align="center" style="text-align:center;">
								<?php echo $pageNav->getRowOffset($i); ?>
							</td>
							<td style="text-align:center;">
								<a href="index.php?option=com_gh4uosimport&task=crons_edit&id=<?php echo $row->id; ?>" target="_blank">
									<?php echo $row->title; ?>
								</a>
							</td>
							<td id="msc-rstate-<?php echo $row->id; ?>" style="text-align:center;">
								<?php echo $row->rstate; ?>
							</td>
							<td id="msc-rcity-<?php echo $row->id; ?>" style="text-align:center;">
								<?php echo $row->rcity; ?>
							</td>
							<td id="msc-lstate-<?php echo $row->id; ?>" style="text-align:center;">
								<?php echo $row->state_name; ?>
							</td>
							<td id="msc-lcity-<?php echo $row->id; ?>" style="text-align:center;">
								<?php echo $row->city; ?>
							</td>
							<td style="text-align:center;">
								<button id="btnRemap-<?php echo $row->id; ?>" type="button" class="btn btn-primary" onclick="mapSC(<?php echo $row->id; ?>);" <?php echo !$row->mapped ? 'style="display:none;"' : ''; ?>>
									<?php echo Text::_('COM_GH4U_OSIMPORT_BTN_REMAP'); ?>
								</button>
								<button id="btnMap-<?php echo $row->id; ?>" type="button" class="btn btn-warning" onclick="mapSC(<?php echo $row->id; ?>);" <?php echo $row->mapped ? 'style="display:none;"' : ''; ?>>
									<?php echo Text::_('COM_GH4U_OSIMPORT_BTN_MAP'); ?>
								</button>
								
								<button type="button" class="btn btn-info" onclick="addOSP(<?php echo $row->id; ?>);">
									<?php echo Text::_('COM_GH4U_OSIMPORT_BTN_ADDOSP'); ?>
								</button>
								<button type="button" class="btn btn-danger" onclick="removeSC(<?php echo $row->id; ?>);">
									<?php echo Text::_('COM_GH4U_OSIMPORT_BTN_DELETE'); ?>
								</button>
								<input type="hidden" id="msc-idlstate-<?php echo $row->id; ?>" value="<?php echo $row->lstate; ?>" />
							</td>
						</tr>
						<?php
								$k = 1 - $k;
							}
						?>
					</tbody>
				</table>
				<input type="hidden" name="option" value="com_gh4uosimport" />
				<input type="hidden" name="task" id="task" value="scmap_list" />
				<input type="hidden" name="boxchecked" value="0" />
			</form>
		</div>
		<div id="mapModal" class="modal fade" tabindex="-1" aria-labelledby="mapModalLabel" aria-hidden="true">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="mapModalLabel">Map State and City</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body text-center">
						<div class="modal-field">
							<p>Select state for <strong><span id="modal-rstate"></span>:</strong></p>
							<?php echo $list['states']; ?>
						</div>
						<div class="modal-field">
							<p>Or, add a new state</p>
							<input type="text" id="msc_nstate" name="msc_nstate" />
						</div>
						<div class="modal-field">
							<p>Select city for <strong><span id="modal-rcity"></span>:</strong></p>
							<?php echo $list['cities']; ?>
						</div>
						<div class="modal-field">
							<p>Or, add a new city</p>
							<input type="text" id="msc_ncity" name="msc_ncity" />
						</div>
						<div id="mapFormError" class="modal-field"></div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
						<button type="button" class="btn btn-primary" id="saveMap">Save</button>
						<input type="hidden" id="save-map-id" value="" />
					</div>
				</div>
			</div>
		</div>
		<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.4.2/chosen.min.css" />
		<script src="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.jquery.min.js"></script>
		<script>
			jQuery(document).ready(function(){
				jQuery('select').chosen({width: "200px"});
				
				jQuery("#state_id").change(function(){
					jQuery('#mapModal button').prop('disabled', true);
					
					var state_id = jQuery("#state_id").val();
					populateCities(state_id);
				});
				
				jQuery("#saveMap").click(function(){
					jQuery('#mapFormError').html('').removeClass('green').removeClass('red');
					jQuery('#mapModal button, #mapModal select').prop('disabled', true);
					jQuery('#mapModal').css('opacity', '0.75');
					
					var id = jQuery('#save-map-id').val();
					var state_id = jQuery("#state_id").val();
					var city_id = jQuery("#city_id").val();
					var msc_nstate = jQuery("#msc_nstate").val().trim();
					var msc_ncity = jQuery("#msc_ncity").val().trim();
					state_id = parseInt(state_id);
					city_id = parseInt(city_id);
					
					if (!((state_id || msc_nstate) && (city_id || msc_ncity))) {
						jQuery('#mapFormError').html('<?php echo Text::_('COM_GH4U_OSIMPORT_SCMAP_SELECT_BOTH'); ?>').removeClass('green').addClass('red');
						jQuery('#mapModal button, #mapModal select').prop('disabled', false);
						jQuery('#mapModal').css('opacity', '1');
						return false;
					}
					
					if (msc_nstate && !msc_ncity) {
						jQuery('#mapFormError').html('<?php echo Text::_('COM_GH4U_OSIMPORT_SCMAP_ADDNEW_STATECITY_ERROR'); ?>').removeClass('green').addClass('red');
						jQuery('#mapModal button, #mapModal select').prop('disabled', false);
						jQuery('#mapModal').css('opacity', '1');
						return false;
					}
					
					jQuery.ajax({
						type: 'GET',
						url: "index.php?option=com_gh4uosimport&task=scmap_map&id="+id+"&state_id="+state_id+"&city_id="+city_id+"&msc_nstate="+msc_nstate+"&msc_ncity="+msc_ncity,
						success:function(response) {
							if (response.status == 1) {
								jQuery('#mapFormError').html(response.msg).removeClass('red').addClass('green');
								jQuery('#msc-idlstate-'+id).val(response.lstate);
								jQuery('#btnRemap-'+id).show();
								jQuery('#btnMap-'+id).hide();
								jQuery('#msc-lstate-'+id).html(response.sname);
								jQuery('#msc-lcity-'+id).html(response.cname);
								
								Joomla.renderMessages({"success":[response.msg]});
								jQuery('#mapModal').modal('hide')
								
							} else {
								jQuery('#mapFormError').html(response.msg).removeClass('green').addClass('red');
							}
							
							jQuery('#mapModal button, #mapModal select').prop('disabled', false);
							jQuery('#mapModal').css('opacity', '1');
						},
						error:function() {
							
							jQuery('#mapModal button, #mapModal select').prop('disabled', false);
							jQuery('#mapModal').css('opacity', '1');
						}
					});
				});
			}); // document ready
			
			function mapSC(id) {
				var state_id = jQuery('#msc-idlstate-'+id).val();
				populateStates(state_id);
				
				jQuery('#msc_nstate').val('');
				jQuery('#msc_ncity').val('');
				
				jQuery('#mapFormError').html('').removeClass('green').removeClass('red');
				jQuery('#save-map-id').val(id);
				jQuery('#modal-rstate').html(jQuery('#msc-rstate-'+id).html());
				jQuery('#modal-rcity').html(jQuery('#msc-rcity-'+id).html());
				jQuery("#city_id").html('').chosen().trigger("chosen:updated");
				populateCities(state_id);
				
				jQuery('#mapModal').modal('show');
			}
			
			function addOSP(id) {
				jQuery('#adminForm button').prop('disabled', true);
				jQuery('#adminForm').css('opacity', '0.5');
				
				jQuery.ajax({
					type: 'GET',
					url: "index.php?option=com_gh4uosimport&task=scmap_osadd&id="+id,
					success:function(response) {
						if (response.status == 1) {
							jQuery('#gh4u-scmap-'+id).remove();
							Joomla.renderMessages({"success":[response.msg]});							
						} else {
							Joomla.renderMessages({"error":[response.msg]});
						}
						
						jQuery('#adminForm button').prop('disabled', false);
						jQuery('#adminForm').css('opacity', '1');
					},
					error:function() {
						Joomla.renderMessages({"error":["<?php echo Text::_('COM_GH4U_OSIMPORT_SCMAP_AJAX_ERROR'); ?>"]});
						
						jQuery('#adminForm button').prop('disabled', false);
						jQuery('#adminForm').css('opacity', '1');
					}
				});
			}
			
			function removeSC(id) {
				jQuery('#adminForm button').prop('disabled', true);
				jQuery('#adminForm').css('opacity', '0.5');
				
				if (confirm('<?php echo Text::_('COM_GH4U_OSIMPORT_SCMAP_DELETE_CONFIRM'); ?>') == true) {
					jQuery.ajax({
						type: 'GET',
						url: "index.php?option=com_gh4uosimport&task=scmap_remove&id="+id,
						success:function(response) {
							if (response.status == 1) {
								jQuery('#gh4u-scmap-'+id).remove();
								Joomla.renderMessages({"success":[response.msg]});								
							} else {
								Joomla.renderMessages({"error":[response.msg]});
							}
							
							jQuery('#adminForm button').prop('disabled', false);
							jQuery('#adminForm').css('opacity', '1');
						},
						error:function() {
							Joomla.renderMessages({"error":["<?php echo Text::_('COM_GH4U_OSIMPORT_SCMAP_AJAX_ERROR'); ?>"]});
							
							jQuery('#adminForm button').prop('disabled', false);
							jQuery('#adminForm').css('opacity', '1');
						}
					});
				} else {
					jQuery('#adminForm button').prop('disabled', false);
					jQuery('#adminForm').css('opacity', '1');
				}
			}
			
			function populateCities(state_id) {
				jQuery('#mapFormError').html('').removeClass('green').removeClass('red');
				jQuery.ajax({
					type: 'GET',
					url: "index.php?option=com_gh4uosimport&task=scmap_cities&state_id="+state_id,
					success:function(response) {
						if (response.status == 1) {
							jQuery("#city_id").html(response.msg).chosen().trigger("chosen:updated");
						} else {
							jQuery("#city_id").html('').chosen().trigger("chosen:updated");
							
							if (parseInt(state_id) != 0)
								alert("<?php echo Text::_('COM_GH4UOSIMPORT_NO_CITY'); ?>");
						}
						
						jQuery('#mapModal button').prop('disabled', false);
					},
					error:function() {
						alert("<?php echo Text::_('COM_GH4U_OSIMPORT_SCMAP_AJAX_ERROR'); ?>");
						
						jQuery('#mapModal button').prop('disabled', false);
					}
				});
			}
			
			function populateStates(state_id) {
				jQuery.ajax({
					type: 'GET',
					url: "index.php?option=com_gh4uosimport&task=scmap_states",
					success:function(response) {
						if (response.status == 1) {
							jQuery("#state_id").html(response.msg);
							jQuery('#state_id').val(state_id).chosen().trigger("chosen:updated");
						}
						
						jQuery('#mapModal button').prop('disabled', false);
					},
					error:function() {
						//alert("<?php echo Text::_('COM_GH4U_OSIMPORT_SCMAP_AJAX_ERROR'); ?>");
					}
				});
			}
		</script>
		<?php
	}
}