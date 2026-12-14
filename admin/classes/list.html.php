<?php
/*------------------------------------------------------------------------
# list.html.php - Import Kyero XML to OS Property
# ------------------------------------------------------------------------
# author    Ossolution team
# copyright Copyright (C) 2012 joomdonation.com. All Rights Reserved.
# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
# Websites: http://www.joomdonation.com
# Technical Support:  Forum - http://www.joomdonation.com/forum.html
*/
// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;

class HTML_OSGh4uList{
	/**
	 * List all import logs
	 *
	 * @param unknown_type $rows
	 * @param unknown_type $pageNav
	 */
	public static function listLogs($rows,$pageNav){
		global $mainframe;
		//$sidebar = OSGh4uCrons::addSubmenu();
		$document = Factory::getDocument();
		$document->addStyleDeclaration("
		.icon-32-download {
		    background-image: url('".Uri::base()."templates/hathor/images/toolbar/icon-32-download.png');
		}
		");
		ToolbarHelper::title(Text::_('OS_LIST_KYERO_IMPORT_LOGS'));
		ToolbarHelper::addNew('list_new');
		ToolbarHelper::custom('list_preimportxml','download.png','download.png',Text::_('OS_IMPORT'));
		ToolbarHelper::deleteList(Text::_('OS_ARE_YOU_SURE_YOU_WANT_TO_REMOVE_LISTS'),'list_remove');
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
							<th width="5%" style="text-align:center;">
								<?php echo Text::_('Version');?>
							</th>
							<th width="10%" style="text-align:center;">
								<?php echo Text::_('OS_IMPORTED_DATE');?>
							</th>
							<th width="10%" style="text-align:center;">
								<?php echo Text::_('OS_NUMBER_PROPERTIES');?>
							</th>
							<th width="10%" style="text-align:center;">
								<?php echo Text::_('OS_IMPORTED');?>
							</th>
							<th width="10%" style="text-align:center;">
								<?php echo Text::_('OS_CANNOT_IMPORTED');?>
							</th>
							<th width="5%" style="text-align:center;">
								<?php echo Text::_('OS_COMPLETED');?>
							</th>
							<th width="10%" style="text-align:center;">
								<?php echo Text::_('OS_AGENT');?>
							</th>
							<th width="10%" style="text-align:center;">
								<?php echo Text::_('OS_RENT_PROPERTY_TYPE');?>
							</th>
							<th width="10%" style="text-align:center;">
								<?php echo Text::_('OS_SALE_PROPERTY_TYPE');?>
							</th>
						</tr>
					</thead>
					<tfoot>
						<tr>
							<td colspan="11" style="text-align:center;">
								<?php
									echo $pageNav->getListFooter();
								?>
							</td>
						</tr>
					</tfoot>
					<tbody>
						<?php
						$db = Factory::getDbo();
						$k = 0;
						for ($i=0, $n=count($rows); $i < $n; $i++) {
							$row 		= $rows[$i];
							$checked 	= HTMLHelper::_('grid.id', $i, $row->id);
							?>
							<tr class="<?php echo "row$k"; ?>">
								<td align="center" style="text-align:center;"><?php echo $pageNav->getRowOffset( $i ); ?></td>
								<td align="center" style="text-align:center;"><?php echo $checked; ?></td>
								<td align="center" style="text-align:center;"><?php echo $row->version; ?></td>
								<td align="center" style="text-align:center;"><?php echo $row->import_time;?></td>
								<td align="center" style="text-align:center;"><?php echo $row->nproperties;?></td>
								<td align="center" style="text-align:center;"><?php echo $row->nproperties_imported;?></td>
								<td align="center" style="text-align:center;"><?php echo $row->nproperties_error;?></td>
								<td align="center" style="text-align:center;"><?php echo ($row->completed ==  1) ? "<font color='green'>".Text::_('OS_COMPLETED')."</font>":"<font color='red'>".Text::_('OS_NOT_COMPLETED')."</font>";?></td>
								<td align="left">
									<?php 
									$db->setQuery("Select name from #__osrs_agents where id = '$row->agent_id'");
									echo $db->loadResult();
									?>
								</td>
								<td align="left">
									<?php 
									$db->setQuery("Select type_name from #__osrs_types where id = '$row->pro_type'");
									echo $db->loadResult();
									?>
								</td>
								<td align="left">
									<?php 
									$db->setQuery("Select type_name from #__osrs_types where id = '$row->sale_property_type'");
									echo $db->loadResult();
									?>
								</td>
							</tr>
						<?php
							$k = 1 - $k;	
						}
						?>
						</tbody>
					</tbody>
				</table>
				<input type="hidden" name="option" value="com_gh4uosimport" />
				<input type="hidden" name="task" id= "task" value="list_default" />
				<input type="hidden" name="boxchecked" value="0" />
			</form>
		</div>
		<?php
	}
	
	/**
	 * Show kyero XML import Form New
	 *
	 */
	public static function showKyeroXmlImportForm($lists){
		global $mainframe;
		$document = Factory::getDocument();
		$document->addStyleDeclaration("
		.icon-32-upload {
		    background-image: url('".Uri::base()."templates/hathor/images/toolbar/icon-32-upload.png');
		}
		");
		ToolbarHelper::title(Text::_('OS_KYERO_IMPORT_ADDNEW'));
		if (version_compare(JVERSION, '3.0', 'lt')) {
			ToolbarHelper::custom('list_importxml','upload.png','upload.png',Text::_('OS_UPLOAD_KYERO_XML_FILE'),false);		
		}else{
			ToolbarHelper::custom('list_importxml','upload.png','upload.png',Text::_('OS_UPLOAD_KYERO_XML_FILE'),false);
		}
		ToolbarHelper::cancel('list_gotolist');
		?>
		<form method="POST" action="index.php" name="adminForm" id="adminForm" enctype="multipart/form-data">
		<div class="row-fluid">
			<div class="span2" style="margin-left:0px;"></div>
			<div class="span9" style="text-align:center;margin-left:0px;">
				<h2>
					<?php echo Text::_('OS_DATA_INFORMATION');?>
				</h2>
				<i>
					<font color="gray">
						<?php echo Text::_('OS_INFORMATION_NOTE');?>
					</font>
				</i>
				<table width="100%" class="img img-polaroid" style="border:1px solid #CCC;padding:20px;">
					<tr>
						<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
							<strong><?php echo Text::_('OS_SELECT_AGENT'); ?></strong>
						</td>
						<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
							<?php
								echo OspropertyProperties::getUserInput(0);
							?>
						</td>
					</tr>
					<tr>
						<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
							<strong><?php echo Text::_('Please select Kyero XML file'); ?></strong>
						</td>
						<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
							<input type="file" name="file_xml" id="file_xml" value="" > <?php echo Text::_('OS_ONLY_ALLOW_XML_FILE');?>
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
					<tr>
						<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;border-bottom:1px solid #CCC;" width="30%">
							<strong><?php echo Text::_('Get Image From'); ?></strong>
						</td>
						<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;border-bottom:1px solid #CCC;" width="70%">
							<?php 
								echo $lists['image_type'];
							?>
							<div id="image_directory" style="display:none;">
								<strong>Image directory</strong> 
								<i>Please copy pictures into one folder in temporarily directory.</i>
								<BR />
								<?php echo JPATH_ROOT?>/tmp/<input type="text" class="input-large" name="image_path" id="image_path" value="" />
							</div>
						</td>
					</tr>
				</table>
				
				<BR /><BR />
				<h2>
					<?php echo Text::_('OS_PHP_INFORMATION');?>
				</h2>
				<i>
					<font color="gray">
						<?php echo Text::_('OS_SERVER_NOTE');?>
					</font>
				</i>
				<table width="100%" class="img img-polaroid" style="border:1px solid #CCC;padding:20px;">
					<tr>
						<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
							<strong><?php echo Text::_('OS_MEMORY_LIMIT'); ?></strong>
						</td>
						<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
							<?php
							$memory_limit = ini_get('memory_limit');
							if($memory_limit != ""){
								echo $memory_limit;
								$memory_limit1 = intval(trim(str_replace("M","",$memory_limit)));
								if($memory_limit1 <  50){
									if(ini_set('memory_limit','999M')){
										?>
										&nbsp;<font style="color:green;">OS Property can change this value when we run the function</font>
										<?php
									}else{
										?>
										&nbsp;<font style="color:red;">OS Property cannot change this value when we run the function</font>
										<?php
									}
								}
							}
							?>
						</td>
					</tr>
					<tr>
						<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
							<strong><?php echo Text::_('OS_MAX_EXECUTION_TIME'); ?></strong>
						</td>
						<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
							<?php
							$max_execution_time = ini_get('max_execution_time');
							if($max_execution_time != ""){
								echo $max_execution_time/60;
								echo " seconds";
								$max_execution_time1 = intval(trim(str_replace("M","",$max_execution_time)));
								if($max_execution_time1 <  1000){
									if(ini_set('max_execution_time','3000')){
										?>
										&nbsp;<font style="color:green;"><?php echo Text::_('OS_COMPONENT_CAN_CHANGE_THIS_VALUE');?></font>
										<?php
									}else{
										?>
										&nbsp;<font style="color:red;"><?php echo Text::_('OS_COMPONENT_CANNOT_CHANGE_THIS_VALUE');?></font>
										<?php
									}
								}
							}
							?>
						</td>
					</tr>
					
				</table>
			</div>
			<div class="span2" style="margin-left:0px;"></div>
		</div>
		<input type="hidden" name="option" value="com_gh4uosimport" />
		<input type="hidden" name="task" value="" />
		<input type="hidden" name="cid[]" value="<?php echo $agentid?>" />
		<input type="hidden" name="MAX_UPLOAD_FILESIZE" value="900000000" />
		<input type="hidden" name="boxchecked" value="0" id="boxchecked" />
		</form>
		<script>
			Joomla.submitbutton = function(pressbutton)
			{
				form = document.adminForm;
				if(pressbutton == "list_importxml"){
					if(checkFile(form.file_xml)) return;
					
					if(form.agent_id.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_ONE_AGENT');?>");
					}
					
					if(form.country_id.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_ONE_DEFAULT_COUNTRY');?>");
					}
					
					if(form.pro_type.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_RENT_PROPERTY_TYPE');?>");
					}
					
					if(form.sale_property_type.value == ""){
						alert("<?php echo Text::_('OS_PLEASE_SELECT_SALE_PROPERTY_TYPE');?>");
					}
				}
				Joomla.submitform( pressbutton );
			}

			function checkFile(fieldObj)
		    {
		        var FileName  = fieldObj.value;
		        var FileExt = FileName.substr(FileName.lastIndexOf('.')+1);
		        if (FileExt != "xml")
		        {
		            var error = "File type : "+ FileExt+"\n\n";
		            error += "<?php echo Text::_('OS_PLEASE_MAKE_SURE_YOUR_FILE_IS_KYERO_XML')?>";
		            alert(error);
		            return true;
		        }
		        return false;
		    }
		    
		    function showhideImgDirectory(){
		    	var image_directory = document.getElementById('image_directory');
		    	var use_image		= document.getElementById('use_image');
		    	if(use_image.value == "0"){
		    		image_directory.style.display = "none";
		    	}else{
		    		image_directory.style.display = "block";
		    	}
		    }
		</script>
		<?php
	}
	
	public static function showResult($log){
		ToolbarHelper::title(Text::_('OS_KYERO_XML_STATISTIC'));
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
						<td class="key" style="text-align:left;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" width="30%">
							<strong><?php echo Text::_('OS_NUMBER_PROPERTIES'); ?></strong>
						</td>
						<td style="text-align:left;padding:10px;border-bottom:1px solid #CCC;" width="70%">
							<?php
								echo $log->nproperties;
							?>
							&nbsp;&nbsp;(<?php echo Text::_('OS_IMPORTED')?>: <?php echo $log->nproperties_imported;?>&nbsp;<?php echo Text::_('OS_PROPERTIES');?>)
						</td>
					</tr>
					<tr>
						<td class="key" style="text-align:center;padding:10px;background-color:#efefef;border-bottom:1px solid #CCC;border-right:1px solid #CCC;" colspan="2">
							<font color="Red">
								<?php echo Text::_('OS_IMPORT_NOTICE');?>
							</font>
							<BR />
							<a class="btn btn-info" href="index.php?option=com_gh4uosimport&task=import_processing&id=<?php echo $log->id;?>"/><i class="icon-download"></i>&nbsp;<?php echo Text::_('OS_START_IMPORT');?></a>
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
?>