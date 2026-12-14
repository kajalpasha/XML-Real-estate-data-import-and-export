<?php
/*
# Export Template
*/
// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HTML_OSGh4uXml {
	/*
	* The Edit Export Page
	*/
	static function showExEditForm($lists, $current, $agents, $rules, $elements, $files) {
		global $mainframe;
		//$sidebar = OSGh4uCrons::addSubmenu();
		ToolbarHelper::title(Text::_('OS_EXPORT_XML_EDIT_TITLE'));
		ToolbarHelper::apply('export_apply');
		ToolbarHelper::save('export_save');
		ToolbarHelper::cancel('export_cancel');

		$adNone = ($current || $current->all_agents == 1) ? 'display:none;' : '';
		$customArr = explode('|', $current->custom);
		$it = $current->custom ? count($customArr) : 0;
		?>
		<form method="POST" action="index.php" name="adminForm" id="adminForm">
			<div class="row-fluid">
				<div class="span2" style="margin-left:0px;"></div>
				<div class="span9" style="text-align:center;margin-left:0px;">
					<h2>
						<?php echo Text::_('OS_EXPORT_EDIT_HEADING');?>
					</h2>
					<table width="100%" class="img img-polaroid" style="border:1px solid #CCC;padding:20px;">
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_EXPORT_TITLE'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<input type="text" name="title" id="title" value="<?php echo $current->title; ?>" />
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_EXPORT_REF'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<input type="text" name="pre_ref" id="pre_ref" value="<?php echo $current->pre_ref; ?>" />
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_SELECT_PROPERTY_CATEGORIES'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<?php echo $lists['categories']; ?>
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_SELECT_IGNORE_FROM_CAT'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<?php echo $lists['ignored_c']; ?>
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_SELECT_AGENT'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<?php echo $lists['all_agents']; ?>
								<div id="agent-list" style="<?php echo $adNone; ?>">
									<?php
										$idArr = explode(',', $current->agent_ids);
										foreach($agents as $agent) {
											$checked = in_array($agent->id, $idArr) ? 'checked' : '';
											echo '<input type="checkbox" name="agent_ids[]" value="'.$agent->id.'" '.$checked.'> '.$agent->name.'<br>';
										}
									?>
								</div>
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_ALL_OR_WITHOUT_SOLD'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<?php echo $lists['not_sold_or_all']; ?>
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_SELECT_PROPERTY_TYPE'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<?php echo $lists['pro_type']; ?>
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-right:1px solid #CCC;border-bottom:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_SELECT_FEATURED_ONLY'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<?php echo $lists['featured']; ?>
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-right:1px solid #CCC;border-bottom:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_SELECT_PUBLISHED_ONLY'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<?php echo $lists['published']; ?>
							</td>
						</tr>
						<tr>
							<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
								<strong><?php echo Text::_('OS_XML_FILE_NAME'); ?></strong>
							</td>
							<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
								<input type="text" name="file" id="file" value="<?php echo $current->file; ?>" />
								<div id="error-file" style="color:#ff0000;"></div>
							</td>
						</tr>
					</table>				
					<BR /><BR />
				</div>
				<div class="span2" style="margin-left:0px;"></div>
				<div class="span9" style="text-align:center;margin-left:0px;">
					<h2>
						<?php echo Text::_('OS_EXPORT_EDIT_CUSTOM_HEADING');?>
					</h2>
					<table width="100%" class="img img-polaroid" style="padding:20px;">
						<tr>
							<td><?php echo Text::_('OS_EXPORT_ELEMENT'); ?></td>
							<td><?php echo Text::_('OS_EXPORT_RULE'); ?></td>
							<td><?php echo Text::_('OS_EXPORT_VALUE'); ?></td>
							<td><?php echo '';?></td>
						</tr>
						<tr>
							<td><?php echo $lists['element']; ?></td>
							<td>
								<div id="eruleBox"><?php echo $lists['erule']; ?></div>
								<div id="ruleBox" style="display:none;"><?php echo $lists['rule']; ?></div>
							</td>
							<td><input type="text" name="evalue" id="evalue" /></td>
							<td><input type="button" value="Add Rule" class="btn btn-info" onClick="addRule();" /></td>
						</tr>
					</table>
				</div>
				<div class="span2" style="margin-left:0px;"></div>
				<div class="span9" id="list-rules" style="text-align:center;margin-left:0px;margin-top:30px">
				<?php
					$i = 1;
					if($current->custom) {
						foreach($customArr as $rule) {
							$raw = explode(':', $rule);
							$sp = array('E', 'NE');
				?>
							<table width="100%" id="rule-list-<?php echo $i; ?>" class="img img-polaroid" style="padding:20px;margin-top:15px;">
								<tr>
									<td width="25%"><?php echo $elements[$raw['0']]; ?></td>
									<td width="25%"><?php echo $rules[$raw['1']]; ?></td>
									<td width="25%">
									<?php 
										if(!in_array($raw['1'], $sp))
											echo '"';
										echo $raw['2'];
										if(!in_array($raw['1'], $sp))
											echo '"';
									?>
									</td>
									<td width="25%">
										<div onClick="ruleDelete(<?php echo $i.','.$raw['0'].',\''.$raw['1'].'\',\''.$raw['2'].'\''; ?>);" style="cursor:pointer;">
											<img src="components/com_gh4uosimport/asset/images/trash.png" />
										</div>
									</td>
								</tr>
							</table>
				<?php	$i++;	} } ?>
				
				</div>
				<div class="span2" style="margin-left:0px;"></div>
			</div>
			<input type="hidden" name="option" value="com_gh4uosimport" />
			<input type="hidden" name="task" value="" />
			<input type="hidden" name="custom" id="custom" value="<?php echo $current->custom; ?>" />
			<input type="hidden" name="id" value="<?php echo $current->id; ?>" />
			<input type="hidden" name="boxchecked" value="0" id="boxchecked" />
		</form>
		<script>
			var it = <?php echo $it; ?> + 1;
			var elementArr = <?php echo json_encode($elements); ?>;
			var ruleArr = <?php echo json_encode($rules); ?>;
			var fileArr = <?php echo json_encode($files); ?>;
			var eruleBox = document.getElementById('eruleBox');
			var ruleBox = document.getElementById('ruleBox');
		
			function showhideAgentList() {
				var all_agents = document.getElementById('all_agents');
		    	var agent_list		= document.getElementById('agent-list');
		    	if(all_agents.value == "1"){
		    		agent_list.style.display = "none";
		    	}else{
		    		agent_list.style.display = "block";
		    	}
			}
			
			function elementRule() {
				var element = document.getElementById('element').value;
				
				if(element) {
					eruleBox.style.display = "none";
					ruleBox.style.display = "block";
					document.getElementById('rule').value = '';
				} else {
					ruleBox.style.display = "none";
					eruleBox.style.display = "block";
				}
			}

			function addRule() {
				var element = document.getElementById('element').value;
				var rule = document.getElementById('rule').value;
				var evalue = document.getElementById('evalue').value;
				var evalues = '"'+evalue+'"';
				if(rule == 'E' || rule == 'NE')
					evalues = '';
				
				if(!element || !rule)
					return false;
					
				var dbVall = element + ':' + rule + ':' + evalue;
				var currCustom = document.getElementById('custom').value;
				if(currCustom.search(dbVall) >= 0) {
					alert("<?php echo Text::_('OS_EXPORT_RULE_EXIST'); ?>");
					return false;
				} else {
					if(currCustom.length > 1)
						document.getElementById('custom').value = currCustom + '|' + dbVall;
					else
						document.getElementById('custom').value = dbVall;
					
					var html = '';			
					html = '<table id="rule-list-'+it+'" width="100%" class="img img-polaroid" style="padding:20px;margin-top:15px;">';
					html += '<tr>';			
					html += '<td width="25%">'+elementArr[element]+'<td>';			
					html += '<td width="25%">'+ruleArr[rule]+'<td>';			
					html += '<td width="25%">'+evalues+'<td>';			
					html += '<td width="25%"><div onClick="ruleDelete('+it+','+element+',\''+rule+'\',\''+evalue+'\');" style="cursor:pointer;"><img src="components/com_gh4uosimport/asset/images/trash.png" /></div><td>';		
					html += '</tr>'; 			
					html += '</table>';
					
					var data = document.getElementById('list-rules').innerHTML;
					var ndata = data + html;
					document.getElementById('list-rules').innerHTML = ndata;
				}
				
				document.getElementById('element').value = '';
				document.getElementById('rule').value = '';
				document.getElementById('evalue').value = '';
				
				ruleBox.style.display = "none";
				eruleBox.style.display = "block";
				
				it++;
			}
			
			function ruleDelete(i, element, rule, evalue) {
				var main = document.getElementById('list-rules');
				var rem = document.getElementById('rule-list-'+i);
				main.removeChild(rem);
				
				var str = element + ':' + rule + ':' + evalue;
				var currCustom = document.getElementById('custom').value;
				currCustom = currCustom.replace(str+'|', '');
				currCustom = currCustom.replace('|'+str, '');
				currCustom = currCustom.replace(str, '');
				document.getElementById('custom').value = currCustom;
			}
			
			Joomla.submitbutton = function(pressbutton)
			{
				document.getElementById('error-file').innerHTML = '';
				form = document.adminForm;
				if(pressbutton == "export_apply" || pressbutton == "export_save"){

					var checkboxes = document.querySelectorAll('input[type="checkbox"]');
					var checkedOne = Array.prototype.slice.call(checkboxes).some(x => x.checked);
					if(form.all_agents.value == "0" && !checkedOne ){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_AT_LEAST_ONE_AGENT'); ?>");
						return;
					}
					
					if(form.title.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_TITLE'); ?>");
						return;
					}
					
					if(form.file.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_FILE_NAME'); ?>");
						return;
					}
					
					var re = /^\w+$/;
					if (!re.test(form.file.value)) {
						document.getElementById('error-file').innerHTML = '<?php echo Text::_('OS_EXPORT_FILE_INVALID_CHAR'); ?>';
						return;
					}
					
					if(fileArr.indexOf(form.file.value) != -1) {  
					   document.getElementById('error-file').innerHTML = '<?php echo Text::_('OS_EXPORT_FILE_EXIST'); ?>';
						return;
					}
				}
				Joomla.submitform( pressbutton );
			}
		</script>
		<?php
		$style = '#system-message-container{width:100%;}';
		$document = Factory::getDocument();
		$document->addStyleDeclaration($style);
	}
	
	/**
	* Show Config Params
	*/	
	static function listExports($rows, $pageNav) {
		global $mainframe;
		
		ToolbarHelper::title(Text::_('OS_LIST_EPORTS'));
		ToolbarHelper::addNew('export_edit');
		ToolbarHelper::editList('export_edit');
		ToolbarHelper::deleteList(Text::_('OS_ARE_YOU_SURE_WANT_TO_REMOVE_EPORT'),'export_remove');
		ToolbarHelper::apply('export_run', Text::_('OSRS_EXPORT_RUN'));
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
							<th width="25%" style="text-align:center;">
								<?php echo Text::_('OS_EXPORT_TITLE'); ?>
							</th>
							<th width="20%" style="text-align:center;">
								<?php echo Text::_('OS_ALL_OR_WITHOUT_SOLD');?>
							</th>
							<th width="25%" style="text-align:center;">
								<?php echo Text::_('OS_PROPERTY_TYPE');?>
							</th>
							<th width="20%" style="text-align:center;">
								<?php echo Text::_('OS_FILE_NAME');?>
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
							<td align="center" style="text-align:center;"><a href="index.php?option=com_gh4uosimport&task=export_edit&id=<?php echo $row->id; ?>"><?php echo $row->title; ?></a></td>
							<td align="center" style="text-align:center;"><?php echo $row->not_sold_or_all ? 'Without Sold' : 'All'; ?></td>
							<td align="center" style="text-align:center;"><?php echo self::getName('#__osrs_types', 'type_name', $row->pro_type); ?></td>
							<td align="center" style="text-align:center;"><?php echo $row->file; ?></td>
							<td align="center" style="text-align:center;"><?php echo $row->id; ?></td>
						</tr>
						<?php
								$k = 1 - $k;
							}
						?>
					</tbody>
				</table>
				<input type="hidden" name="option" value="com_gh4uosimport" />
				<input type="hidden" name="task" id="task" value="export_default" />
				<input type="hidden" name="boxchecked" value="0" />
			</form>
		</div>
		<?php
	}
	
	static function getName($table, $column, $pro_type) {
		$db = Factory::getDbo();
		$db->setQuery('SELECT '.$column.' FROM '.$table.' WHERE id = '.$pro_type);
		return $db->loadResult();
	}
}