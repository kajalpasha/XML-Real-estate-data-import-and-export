<?php
/*
#------------------------------------------------------------------------
# config.html.php - HTML for Config View
# ------------------------------------------------------------------------
# author    Nasim Kajal
# copyright Copyright (C) 2016 Nasim Kajal. All Rights Reserved.
# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL# Technical Support:  nasimkajal@gmail.com
*/

// no direct access

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HTML_OSGh4uCrons {
	/**
	* Show Cron Lists
	*/	
	static function listCrons($rows, $pageNav) {
		global $mainframe;
		
		ToolbarHelper::title(Text::_('OS_LIST_KYERO_CRONS'));
		ToolbarHelper::addNew('crons_edit');
		ToolbarHelper::editList('crons_edit');
		ToolbarHelper::deleteList(Text::_('OS_ARE_YOU_SURE_YOU_WANT_TO_REMOVE_CRONS'),'crons_remove');
		?>
		<!--<div style="width:18%; float:left;">
			<?php //echo $sidebar; ?>
		</div>-->
		<div style="width:100%;">
			<form method="POST" action="index.php" id="adminForm" name="adminForm">
				<table class="table table-striped">
					<thead>
						<tr>
							<th width="2%" class="hidden-phone" style="text-align:center;">
								#
							</th>
							<th width="3%" class="hidden-phone" style="text-align:center;">
								<input type="checkbox" name="checkall-toggle" value="" title="<?php echo Text::_('JGLOBAL_CHECK_ALL'); ?>" onclick="Joomla.checkAll(this)" />
							</th>
							<th width="15%" style="text-align:center;">
								<?php echo Text::_('OS_CRON_TITLE'); ?>
							</th>
							<th width="30%" style="text-align:center;">
								<?php echo Text::_('OS_XML_FEED_URL'); ?>
							</th>
							<th width="15%" style="text-align:center;">
								<?php echo Text::_('OS_RENT_PROPERTY_TYPE');?>
							</th>
							<th width="15%" style="text-align:center;">
								<?php echo Text::_('OS_SALE_PROPERTY_TYPE');?>
							</th>
							<th width="15%" style="text-align:center;">
								<?php echo Text::_('OS_AGENT');?>
							</th>
							<th width="5%" style="text-align:center;">
								<?php echo Text::_('OS_ID');?>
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
						<tr class="<?php echo "row$k"; ?>">
							<td align="center" style="text-align:center;"><?php echo $pageNav->getRowOffset($i); ?></td>
							<td align="center" style="text-align:center;"><?php echo $checked; ?></td>
							<td align="center" style="text-align:center;"><a href="index.php?option=com_gh4uosimport&task=crons_edit&id=<?php echo $row->id; ?>"><?php echo $row->title; ?></a></td>
							<td align="center" style="text-align:center;"><?php echo $row->feed_url; ?></td>
							<td align="center" style="text-align:center;"><?php echo self::getNameFromId('#__osrs_types', 'type_name', $row->pro_type); ?></td>
							<td align="center" style="text-align:center;"><?php echo self::getNameFromId('#__osrs_types', 'type_name', $row->sale_property_type); ?></td>
							<td align="center" style="text-align:center;"><?php echo self::getNameFromId('#__osrs_agents', 'name', $row->agent_id); ?></td>
							<td align="center" style="text-align:center;"><?php echo $row->id; ?></td>
						</tr>
						<?php
								$k = 1 - $k;
							}
						?>
					</tbody>
				</table>
				<input type="hidden" name="option" value="com_gh4uosimport" />
				<input type="hidden" name="task" id="task" value="crons_default" />
				<input type="hidden" name="boxchecked" value="0" />
			</form>
		</div>
		<?php
	}
	
	/**
	* Show Config Params
	*/	
	static function listMaps($rows, $pageNav) {
		global $mainframe;
		
		ToolbarHelper::title(Text::_('OS_LIST_KYERO_MAPS'));
		ToolbarHelper::editList('crons_map');
		?>
		
		<div style="width:100%; float:right;">
			<form method="POST" action="index.php" id="adminForm" name="adminForm">
				<table class="table table-striped">
					<thead>
						<tr>
							<th width="2%" class="hidden-phone" style="text-align:center;">
								#
							</th>
							<th width="3%" class="hidden-phone" style="text-align:center;">
								<input type="checkbox" name="checkall-toggle" value="" title="<?php echo Text::_('JGLOBAL_CHECK_ALL'); ?>" onclick="Joomla.checkAll(this)" />
							</th>
							<th width="30%" style="text-align:center;">
								<?php echo Text::_('OS_CRON_TITLE'); ?>
							</th>
							<th width="30%" style="text-align:center;">
								<?php echo Text::_('OS_XML_FEED_URL'); ?>
							</th>
							<th width="30%" style="text-align:center;">
								<?php echo Text::_('OS_AGENT');?>
							</th>
							<th width="5%" style="text-align:center;">
								<?php echo Text::_('OS_ID');?>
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
						<tr class="<?php echo "row$k"; ?>">
							<td align="center" style="text-align:center;"><?php echo $pageNav->getRowOffset($i); ?></td>
							<td align="center" style="text-align:center;"><?php echo $checked; ?></td>
							<td align="center" style="text-align:center;"><a href="index.php?option=com_gh4uosimport&task=crons_map&id=<?php echo $row->id; ?>"><?php echo $row->title; ?></a></td>
							<td align="center" style="text-align:center;"><?php echo $row->feed_url; ?></td>
							<td align="center" style="text-align:center;"><?php echo self::getNameFromId('#__osrs_agents', 'name', $row->agent_id); ?></td>
							<td align="center" style="text-align:center;"><?php echo $row->id; ?></td>
						</tr>
						<?php
								$k = 1 - $k;
							}
						?>
					</tbody>
				</table>
				<input type="hidden" name="option" value="com_gh4uosimport" />
				<input type="hidden" name="task" id="task" value="crons_maps" />
				<input type="hidden" name="boxchecked" value="0" />
			</form>
		</div>
		<?php
	}
	
	static function listHistory($rows, $pageNav) {
		
		ToolbarHelper::title(Text::_('OS_LIST_HISTORY_CRONS'));
		ToolbarHelper::deleteList(Text::_('OS_ARE_YOU_SURE_YOU_WANT_TO_REMOVE_LOG'),'crons_logRemove');
		?>
		
		<div style="width:100%; float:right;">
			<form method="POST" action="index.php" id="adminForm" name="adminForm">
				<table class="table table-striped">
					<thead>
						<tr>
							<th width="2%" class="hidden-phone" style="text-align:center;">
								#
							</th>
							<th width="3%" class="hidden-phone" style="text-align:center;">
								<input type="checkbox" name="checkall-toggle" value="" title="<?php echo Text::_('JGLOBAL_CHECK_ALL'); ?>" onclick="Joomla.checkAll(this)" />
							</th>
							<th width="20%" style="text-align:center;">
								<?php echo Text::_('OS_FEED_NAME'); ?>
							</th>
							<th width="15%" style="text-align:center;">
								<?php echo Text::_('OS_ADDED'); ?>
							</th>
							<th width="15%" style="text-align:center;">
								<?php echo Text::_('OS_EDITED');?>
							</th>
							<th width="15%" style="text-align:center;">
								<?php echo Text::_('OS_DELETED');?>
							</th>
							<th width="15%" style="text-align:center;">
								<?php echo Text::_('OS_RUN_BY');?>
							</th>
							<th width="15%" style="text-align:center;">
								<?php echo Text::_('OS_RUN_TIME');?>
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
						<tr class="<?php echo "row$k"; ?>">
							<td align="center" style="text-align:center;"><?php echo $pageNav->getRowOffset($i); ?></td>
							<td align="center" style="text-align:center;"><?php echo $checked; ?></td>
							<td align="center" style="text-align:center;"><?php echo self::getNameFromId('#__gh4u_crons', 'title', $row->id_cron); ?></td>
							<td align="center" style="text-align:center;"><?php echo $row->log_added; ?></td>
							<td align="center" style="text-align:center;"><?php echo $row->log_edited; ?></td>
							<td align="center" style="text-align:center;"><?php echo $row->log_deleted; ?></td>
							<td align="center" style="text-align:center;"><?php echo $row->run_by ? 'System Cron' : 'Manual';  ?></td>
							<td align="center" style="text-align:center;"><?php echo $row->run_time; ?></td>							
						</tr>
						<?php
								$k = 1 - $k;
							}
						?>
					</tbody>
				</table>
				<input type="hidden" name="option" value="com_gh4uosimport" />
				<input type="hidden" name="task" id="task" value="crons_history" />
				<input type="hidden" name="boxchecked" value="0" />
			</form>
		</div>
		<?php
	}
	
	static function showCronAddForm($lists, $current) {
		global $mainframe;
		ToolbarHelper::title(Text::_('OS_KYERO_CRONS_ADDNEW'));
		ToolbarHelper::apply('crons_apply');
		ToolbarHelper::save('crons_save');
		ToolbarHelper::cancel('crons_cancel');
		?>
		<style>
			.osproperty-footer-modern{display:none;}
		</style>
		<form method="POST" action="index.php" name="adminForm" id="adminForm">
			<div class="row-fluid">
				<div class="span2" style="margin-left:0px;"></div>
				<div class="span9" style="text-align:center;margin-left:0px;">
					<h2>
						<?php echo Text::_('OS_CRON_INFORMATION');?>
					</h2>
					<i>
						<font color="gray">
							<?php echo Text::_('OS_CRON_INFORMATION_NOTE');?>
						</font>
					</i>
					<table width="100%" class="img img-polaroid" style="border:1px solid #CCC;padding:20px;">
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_SELECT_AGENT'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<?php
									echo OspropertyProperties::getUserInput($current->agent_id);
								?>
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_CRON_TITLE'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<input type="text" name="title" id="title" value="<?php echo $current->title; ?>" />
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_CRON_FEED_URL'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<input type="text" name="feed_url" id="feed_url" value="<?php echo $current->feed_url; ?>" />
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-right:1px solid #CCC;border-bottom:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_SALE_PROPERTY_PRICE'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								
								<?php 
									echo $lists['sale_property_type'];
								?>
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;border-bottom:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_RENT_PROPERTY_PRICE'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;border-bottom:1px solid #CCC;" width="70%">
								<?php 
									echo $lists['pro_type'];
								?>
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_COUNTRY'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<?php 
									echo $lists['country'];
								?>
							</td>
						</tr>
					</table>

					<BR /><BR />
				</div>
				<div class="span2" style="margin-left:0px;"></div>
			</div>
			<input type="hidden" name="option" value="com_gh4uosimport" />
			<input type="hidden" name="task" value="" />
			<input type="hidden" name="id" value="<?php echo $current->id; ?>" />
			<input type="hidden" name="cid[]" value="<?php echo $agentid; ?>" />
			<input type="hidden" name="boxchecked" value="0" id="boxchecked" />
		</form>
		<script>
			Joomla.submitbutton = function(pressbutton)
			{
				form = document.adminForm;
				if(pressbutton == "crons_apply" || pressbutton == "crons_save"){
				
					if(form.agent_id.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_ONE_AGENT');?>");
						return;
					}
					
					if(form.title.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_TITLE');?>");
						return;
					}
					
					if(form.feed_url.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_FEED_URL');?>");
						return;
					}
					
					if(form.pro_type.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_RENT_PROPERTY_TYPE');?>");
						return;
					}
					
					if(form.country_id.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_ONE_DEFAULT_COUNTRY');?>");
						return;
					}
					
					if(form.sale_property_type.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_SALE_PROPERTY_TYPE');?>");
						return;
					}
				}
				Joomla.submitform( pressbutton );
			}
		</script>
		<?php
	}
	
	static function showMappingForm($id, $categories, $optionCats) {
		global $mainframe;
		ToolbarHelper::title(Text::_('OS_KYERO_CRONS_MAP'));
		ToolbarHelper::apply('crons_mapply');
		ToolbarHelper::save('crons_msave');
		ToolbarHelper::cancel('crons_mcancel');
		?>
		<form method="POST" action="index.php" name="adminForm" id="adminForm">
			<div class="row-fluid">
				<div class="span2" style="margin-left:0px;"></div>
				<div class="span9" style="text-align:center;margin-left:0px;">
					<h2>
						<?php echo Text::_('OS_CRON_MAP_INFORMATION');?>
					</h2>
					
					<table width="100%" class="img img-polaroid" style="border:1px solid #CCC;padding:20px;">
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-right:1px solid #CCC;border-bottom:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_FEED_TYPES'); ?></strong>
							</td>
							<td style="text-align:center;padding:10px;background-color:#efefef;border-right:1px solid #CCC;border-bottom:1px solid #CCC;" width="70%">
								<strong><?php echo Text::_('OS_CORE_CATEGORIES'); ?></strong>
							</td>
							<?php
								$i = 0;
								foreach($categories as $category) {
									// Check if exist at record
									$db = Factory::getDbo();
									$db->setQuery('SELECT osrs_map FROM #__gh4u_maps WHERE id_cron = ' . $id . ' AND feed_cat = "' . $category . '" LIMIT 1');
									$db->execute();
									$count = $db->getNumRows();
									if($count) {
										$osrs_map = $db->loadResult();
										$default = $osrs_map . '__' . $category;
									} else {
										$db->setQuery('SELECT id FROM #__osrs_categories WHERE category_name = "' . $category . '" LIMIT 1');
										$db->execute();
										$count = $db->getNumRows();
										
										if($count) {
											$osrs_map = $db->loadResult();
											$default = $osrs_map . '__' . $category;
										} else {
											$default = '0__' . $category;
										}
									}
									
									// make the value for save function
									$temps = array();
									foreach($optionCats as $optionCat) {
										$temp = new stdClass();
										$temp->value = $optionCat->value . '__' . $category;
										$temp->text = $optionCat->text;
										$temps[] = $temp;
									}
									
									// Create dropdown
									$options   = array();
									$options   = array_merge($options, $temps);
									$SelectOption = HTMLHelper::_('select.genericlist',$options,'maps[]','class="input-large"','value','text', $default);
									unset($temps);
							?>
							<tr>
								<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="30%">
									<?php
										echo $category;
									?>
								</td>
								<td style="text-align:center;padding:10px;border-bottom:1px solid #CCC;" width="70%">
									<?php
										echo $SelectOption;
										echo '<br><br/><strong>' . Text::_('OSRS_OR') . '</strong><br/>';
										echo '<input type="checkbox" id="check-' . $i . '" name="new[]" style="margin: 0 7px 0 0;" onClick="blockSel(' . $i++ . ')" value="'. $category .'">' . Text::_('OSRS_ADD_AS_NEW');
										echo '<input type="hidden" name="cats[]" value="' . $category . '" />';
										echo '<br/><br/><strong>' . Text::_('OSRS_OR') . '</strong><br/>';
										echo '<input type="text" name="typenew[]" style="width:200px;" placeholder="' . Text::_('OSRS_TYPE_NEW_CAT') . '" />';
									?>
								</td>
							</tr>
							<?php } ?>
						</tr>
					</table>
					
					<BR /><BR />
				</div>
				<div class="span2" style="margin-left:0px;"></div>
			</div>
			<input type="hidden" name="option" value="com_gh4uosimport" />
			<input type="hidden" name="task" value="" />
			<input type="hidden" name="id" value="<?php echo $id; ?>" />
			<input type="hidden" name="boxchecked" value="0" id="boxchecked" />
		</form>
		<script>
			jQuery(document).ready(function(){
				jQuery('input:checkbox').removeAttr('checked');
			})
			
			function blockSel(index)
			{
				if (jQuery('input#check-'+index).is(':checked'))
				{
					jQuery('input#check-'+index).siblings('select').attr("disabled", true);
				}
				else
				{
					jQuery('input#check-'+index).siblings('select').attr("disabled", false);
				}
			}
			
			Joomla.submitbutton = function(pressbutton)
			{
				form = document.adminForm;
				Joomla.submitform( pressbutton );
			}
		</script>
		<?php
	}
	
	static function showFeedRunForm($lists) {
		global $mainframe;
		
		ToolbarHelper::title(Text::_('OS_KYERO_MANUAL_FEED_RUN'));
		ToolbarHelper::apply('crons_manual', Text::_('OS_IMPORT'));
		?>
		
		<div style="width:100%; float:right;">
			<form method="POST" action="index.php" name="adminForm" id="adminForm">
				<div class="row-fluid">
					<div class="span9" style="text-align:center;margin-left:0px;">
						<h2>
							<?php echo Text::_('OS_CRON_MANUAL');?>
						</h2>
						<i>
							<font color="gray">
								<?php echo Text::_('OS_FEED_INFORMATION_NOTE');?>
							</font>
						</i>
						<table width="100%" class="img img-polaroid" style="border:1px solid #CCC;padding:20px;">
							<tr>
								<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
									<strong><?php echo Text::_('OS_CRON_FEED_URL'); ?></strong>
								</td>
								<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<?php 
									echo $lists['xml_feed'];
								?>
							</td>
							</tr>
						</table>
						
						<BR /><BR />
					</div>
					<div class="span2" style="margin-left:0px;"></div>
				</div>
				<input type="hidden" name="option" value="com_gh4uosimport" />
				<input type="hidden" name="task" value="" />
				<input type="hidden" name="cid[]" value="<?php echo $agentid; ?>" />
			</form>
			<script>
				Joomla.submitbutton = function(pressbutton)
				{
					form = document.adminForm;
					if(pressbutton == "crons_manual"){
						
						if(form.xml_feed.value == ""){
							alert("<?php echo Text::_('OS_PLEASE_SELECT_FEED_URL');?>");
							return;
						}
					}
					Joomla.submitform( pressbutton );
				}
			</script>
		</div>
		<?php
	}
	
	static function listImport() {
		global $mainframe, $jinput;
		
		$id_cron = $jinput->getInt('id_cron', 0);
		if(!$id_cron)
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_run", Text::_('OS_CRONS_IMPORT_PROBLEM'));
		
		ToolbarHelper::title(Text::_('OS_IMPORT_MANUAL'));
		ToolbarHelper::cancel();
		?>
		<form method="POST" action="index.php" name="adminForm" id="adminForm">
		<div class="row-fluid">
			<div class="span2" style="margin-left:0px;"></div>
			<div class="span9" style="text-align:center;margin-left:0px;">
				<h2>
					<?php echo Text::_('OS_XML_FILE_INFORMATION');?>
				</h2>
				<i>
					<font color="gray">
						<?php echo Text::_('OS_PLEASE_READ_THIS_BELLOW_STATISTIC_AND_CLICK_ON_IMPORT_BUTTON');?>
					</font>
				</i>
				<table width="100%" class="img img-polaroid" style="border:1px solid #CCC;padding:20px;">
					<tr>
						<td class="key" style="text-align:center;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" colspan="2">
							<font color="Red">
								<?php echo Text::_('OS_IMPORT_NOTICE');?>
							</font>
							<BR />
							<a class="btn btn-info" href="index.php?option=com_gh4uosimport&task=crons_processing&id=<?php echo $id_cron; ?>"/><i class="icon-download"></i>&nbsp;<?php echo Text::_('OS_START_IMPORT');?></a>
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
	
	static public function getNameFromId($table, $name, $id) {
		$db = Factory::getDbo();
		$query = 'SELECT ' . $name . ' FROM ' . $table . ' WHERE id = ' . $id;
		$db->setQuery($query);
		return $db->loadResult();
	}
}
?>