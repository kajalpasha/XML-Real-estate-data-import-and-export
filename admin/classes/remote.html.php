<?php
/*
# Remote Template
*/
// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

class HTML_OSGh4uRemote {
	/*
	* The Rightmove Page
	*/
	static function showRMSettingsForm($lists, $current) {
		global $mainframe;

		$doc = Factory::getDocument();
		
		ToolbarHelper::title(Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_TITLE'));
		ToolbarHelper::apply('remote_save');
		
		$css = '';
		$css .= '.gh4u-form-title{text-align:left;padding:10px;background-color:#efefef;border-right:1px solid #CCC;border-bottom:1px solid #CCC;width:30%;}';
		$css .= '.gh4u-form-field{text-align:left;padding:10px;border-bottom:1px solid #CCC;width:70%;}';
		$css .= '#system-message-container{width:100%;}';
		$doc->addStyleDeclaration($css);
		?>

		<div style="width:100%; float:right;">
			<form method="POST" action="index.php" name="adminForm" id="adminForm" enctype="multipart/form-data">
				<div class="row-fluid">
					<div class="span11" style="text-align:center;margin-left:0px;">
						<h2>
							<?php echo Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_TITLE');?>
						</h2>
						<table width="100%" class="img img-polaroid" style="border:1px solid #CCC;padding:20px;">
							<tr>
								<td class="key gh4u-form-title">
									<strong><?php echo Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_MODE'); ?></strong>
								</td>
								<td class="gh4u-form-field">
									<?php echo $lists['mode']; ?>
								</td>
							</tr>
							<tr>
								<td class="key gh4u-form-title">
									<strong><?php echo Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_NETWORKID'); ?></strong>
								</td>
								<td class="gh4u-form-field">
									<input type="text" name="network_id" id="network_id" value="<?php echo $current->network_id ? $current->network_id : ''; ?>" />
								</td>
							</tr>
							<tr>
								<td class="key gh4u-form-title">
									<strong><?php echo Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_BRANCHID'); ?></strong>
								</td>
								<td class="gh4u-form-field">
									<input type="text" name="branch_id" id="branch_id" value="<?php echo $current->branch_id ? $current->branch_id : ''; ?>" />
								</td>
							</tr>
							<tr>
								<td class="key gh4u-form-title">
									<strong><?php echo Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_KEYPASS'); ?></strong>
								</td>
								<td class="gh4u-form-field">
									<input type="text" name="key_pass" id="key_pass" value="<?php echo $current->key_pass; ?>" />
								</td>
							</tr>
							<tr>
								<td class="key gh4u-form-title">
									<strong><?php echo Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_UPLOAD'); ?></strong>
								</td>
								<td class="gh4u-form-field">
									<input type="file" name="pem" id="pem" accept=".pem" />
								</td>
							</tr>
						</table>				
						<BR /><BR />
					</div>
				</div>
				<input type="hidden" name="id" value="<?php echo $current->id; ?>" />
				<input type="hidden" name="option" value="com_gh4uosimport" />
				<input type="hidden" name="task" value="remote_save" />
				<input type="hidden" name="boxchecked" value="0" id="boxchecked" />
			</form>		
		</div>
		<script>			
			Joomla.submitbutton = function(pressbutton)
			{
				form = document.adminForm;

				if(form.network_id.value.trim() == ""){
					alert("<?php echo Text::_('OS_PLEASE_ENTER_NETWORK'); ?>");
					return;
				}
					
				if(form.branch_id.value.trim() == ""){
					alert("<?php echo Text::_('OS_PLEASE_ENTER_BRANCH'); ?>");
					return;
				}
				
				if(form.key_pass.value == ""){
					alert("<?php echo Text::_('OS_PLEASE_ENTER_KEYPASS'); ?>");
					return;
				}
				
				if(form.pem.files.length != 0) {
					var fname = form.pem.files[0].name;
					var ftype = fname.substring(fname.lastIndexOf('.') + 1);
					
					if(ftype != "pem"){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_PEM'); ?>");
						return;
					}
				}

				Joomla.submitform( pressbutton );
			}
		</script>
		<?php
	}
	
	/**
	* Show Config Params
	*/	
	static function showRMActions($lists) {
		global $mainframe;
		$doc = Factory::getDocument();
		
		ToolbarHelper::title(Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_ACTIONS_TITLE'));
		
		$css = '';
		$css .= '.gh4u-box{text-align:center;margin-left:0px !important;margin-bottom:15px;border:2px solid #CCC;border-radius:5px;padding:5px}';
		$doc->addStyleDeclaration($css);
		?>

		<div class="container-fluid">
			<div class="row-fluid">
				<div id="rm-status" class="span-12 text-center text-danger" style="display:none;">
					<?php echo Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_UPDATE');?>
				</div>
				<div class="col-12 gh4u-box">
					<h2>
						<?php echo Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_EXPORT');?>
					</h2>
					<div>
						<h3><?php echo Text::_('OS_SELECT_EXPORT_SCHEMA'); ?></h3>
					</div>
					<div>
						<?php echo $lists['schema']; ?>
					</div>
					<div class="pt-2">
						<button type="button" id="rm-export" class="btn btn-primary btn-lg btn-large">
							<?php echo Text::_('COM_GH4UOSIMPORT_RMBTN_EXPORT');?>
						</button>
					</div>
				</div>
				
				<div class="col-12 gh4u-box">
					<h2>
						<?php echo Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_REMOVE');?>
					</h2>
					<div>
						<h3><?php echo Text::_('OS_SELECT_REASON'); ?></h3>
					</div>
					<div class="pb-2">
						<?php echo $lists['reason']; ?>
					</div>
					<div>
						<h3><?php echo Text::_('OS_SELECT_REMOVE_SCHEMA'); ?></h3>
					</div>
					<div class="pb-2">
						<?php echo $lists['remove']; ?>
					</div>
					<div>
						<h3><?php echo Text::_('OS_SELECT_CATEGORY'); ?></h3>
					</div>
					<div class="pb-2">
						<?php echo $lists['cats']; ?>
					</div>
					<div>
						<h3><?php echo Text::_('OS_SELECT_PROPERTY'); ?></h3>
					</div>
					<div class="pb-2">
						<?php echo $lists['prop']; ?>
					</div>
					<div>
						<button type="button" id="rm-remove" class="btn btn-danger btn-lg btn-large">
							<?php echo Text::_('COM_GH4UOSIMPORT_RMBTN_REMOVE');?>
						</button>
					</div>
				</div>
			</div>
		</div>
		<script>
			jQuery(document).ready(function(){
				jQuery("#rm-export").click(function(){
					var eid = jQuery("#schema").val();
					if (eid == 0 || eid == '0') {
						alert("<?php echo Text::_('OS_SELECT_EXPORT_SCHEMA'); ?>");
						return false;
					}
					
					jQuery(".gh4u-box button").prop('disabled', true);
					jQuery("#rm-status").show();
					
					window.location = 'index.php?option=com_gh4uosimport&task=remote_rmexport&eid='+eid;
				});
				
				jQuery("#catid").change(function(){
					var catid = jQuery("#catid").val();
					
					if (catid == 0 || catid == '0') return false;
					
					jQuery.ajax({
						type: 'GET',
						url: "index.php?option=com_gh4uosimport&task=remote_getprops&catid="+catid,
						success:function(response) {
							if (response.status == 1) {
								jQuery("#pro_id").html(response.msg);
							} else {
								jQuery("#pro_id").html('<option value="0">Select Property</option>');
								alert("<?php echo Text::_('COM_GH4UOSIMPORT_NO_PROP'); ?>");
							}
						},
						error:function() {
							alert("<?php echo Text::_('COM_GH4UOSIMPORT_LOCAL_ERROR'); ?>");
						}
					});
				});
				
				jQuery("#rm-remove").click(function(){
					var eid = jQuery("#remove").val();
					var pro_id = jQuery("#pro_id").val();					
					var reason = jQuery("#reason").val();
					
					if (reason == 0 || reason == '0') {
						alert("<?php echo Text::_('COM_GH4UOSIMPORT_SELECT_REASON'); ?>");
						return false;
					}
					
					if ((pro_id == 0 || pro_id == '0') && (eid == 0 || eid == '0')) {
						alert("<?php echo Text::_('COM_GH4UOSIMPORT_SELECTION'); ?>");
						return false;
					}
					
					if (eid != 0 || eid != '0')
						window.location = 'index.php?option=com_gh4uosimport&task=remote_rmremove&eid='+eid+'&reason='+reason;
					
					jQuery(".gh4u-box button").prop('disabled', true);
					jQuery("#rm-status").show();
					
					jQuery.ajax({
						type: 'GET',
						url: "index.php?option=com_gh4uosimport&task=remote_rmpremove&reason="+reason+"&pro_id="+pro_id,
						success:function(response) {
							if (response.status == 1) {
								Joomla.renderMessages({"success":[response.msg]});
							} else {
								Joomla.renderMessages({"error":[response.msg]});
							}
							
							jQuery(".gh4u-box button").prop('disabled', false);
							jQuery("#rm-status").hide();
						},
						error:function() {
							Joomla.renderMessages({"error":["<?php echo Text::_('COM_GH4UOSIMPORT_RMEXPORT_ERROR'); ?>"]});
							
							jQuery(".gh4u-box button").prop('disabled', false);
							jQuery("#rm-status").hide();
						}
					});
				});
			});
		</script>
		<?php
	}
	
	static function rightmoveStart() {
		global $mainframe, $jinput;
		
		$eid = $jinput->getInt('eid', 0);
		if(!$eid)
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove", Text::_('OS_CRONS_RMEXPORT_NO_EXPORT_SCHEMA'), 'error');
		
		ToolbarHelper::title(Text::_('OS_CRONS_RMEXPORT_EXPORT_START_TITLE'));
		?>
		<form method="POST" action="index.php" name="adminForm" id="adminForm">
			<div class="row-fluid">
				<div class="span2" style="margin-left:0px;"></div>
				<div class="span9" style="text-align:center;margin-left:0px;">
					<table width="100%" class="img img-polaroid" style="border:1px solid #CCC;padding:20px;">
						<tr>
							<td class="key" style="text-align:center;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" colspan="2">
								<font color="Red">
									<?php echo Text::_('OS_CRONS_RMEXPORT_EXPORT_NOTICE');?>
								</font>
								<BR />
								<a class="btn btn-info" href="index.php?option=com_gh4uosimport&task=remote_processing&eid=<?php echo $eid; ?>"/>
									<i class="icon-upload"></i>&nbsp;<?php echo Text::_('OS_CRONS_RMEXPORT_EXPORT_START');?>
								</a>
							</td>
						</tr>
					</table>
				</div>
			</div>
			<input type="hidden" name="option" value="com_gh4uosimport" />
			<input type="hidden" name="task" value="" />
			<input type="hidden" name="boxchecked" value="0" />
		</form>
		<?php
	}
	
	static function rightmoveDStart() {
		global $mainframe, $jinput;
		$sidebar = OSGh4uCrons::addSubmenu();
		
		$eid = $jinput->getInt('eid', 0);
		$reason = $jinput->getInt('reason');
		
		if(!$eid)
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove", Text::_('OS_CRONS_RMEXPORT_NO_DELETE_SCHEMA'), 'error');
			
		if(!$reason)
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove", Text::_('OS_CRONS_RMEXPORT_NO_DELETE_REASON'), 'error');
		
		ToolbarHelper::title(Text::_('OS_CRONS_RMEXPORT_REMOVE_START_TITLE'));
		?>
		<form method="POST" action="index.php" name="adminForm" id="adminForm">
			<div class="row-fluid">
				<div class="span2" style="margin-left:0px;"></div>
				<div class="span9" style="text-align:center;margin-left:0px;">
					<table width="100%" class="img img-polaroid" style="border:1px solid #CCC;padding:20px;">
						<tr>
							<td class="key" style="text-align:center;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" colspan="2">
								<font color="Red">
									<?php echo Text::_('OS_CRONS_RMEXPORT_EXPORT_NOTICE');?>
								</font>
								<BR />
								<a class="btn btn-info" href="index.php?option=com_gh4uosimport&task=remote_dprocessing&eid=<?php echo $eid; ?>&reason=<?php echo $reason; ?>"/>
									<i class="icon-upload"></i>&nbsp;<?php echo Text::_('OS_CRONS_RMEXPORT_REMOVE_START');?>
								</a>
							</td>
						</tr>
					</table>
				</div>
			</div>
			<input type="hidden" name="option" value="com_gh4uosimport" />
			<input type="hidden" name="task" value="" />
			<input type="hidden" name="boxchecked" value="0" />
		</form>
		<?php
	}
}