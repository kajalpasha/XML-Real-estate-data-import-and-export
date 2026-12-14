<?php
// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Filesystem\Folder;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Language\Multilanguage;

class OSGh4uXml{
	/**
	 * Default function
	 *
	 * @param unknown_type $option
	 */
	public static function display($option,$task){
		global $mainframe, $jinput;
	
		$cid = $jinput->getVar('cid');
		$id = $jinput->getInt('id', 0);
	
		switch ($task){
			case "import_default":
			default:
				//OSGh4uXml::importXMLForm();
			break;
			
			case "import_processing":
				OSGh4uXml::processingImport();
			break;
			
			case "import_delay":
				OSGh4uXml::delayFunc();
			break;
			
			case "export_default":
				OSGh4uXml::showExports();
			break;
			
			case "export_edit":
				OSGh4uXml::addNewExport($cid[0]);
				break;
			
			case "export_cancel":
				$mainframe->redirect("index.php?option=com_gh4uosimport&task=export_default");
				break;
				
			case "export_apply":
			case "export_save":
				OSGh4uXml::saveExport($task, $id);
				break;
				
			case "export_remove":
				OSGh4uXml::removeExport($cid);
				break;
				
			case "export_run":
				OSGh4uXml::saveXml();
				break;
		}
	}
	
	/*
	* The Export setting list
	* @$sidebar - the sidebar menu
	*/
	static function showExports() {
		global $mainframe, $jinput;

		$limit = $jinput->getInt('limit',20);
		$limitstart = $jinput->getInt('limitstart',0);

		$db = Factory::getDbo();
		$query = "SELECT * FROM #__gh4u_config_export ORDER BY id";
		$db->setQuery($query);
		$rows = $db->loadObjectList();

		$total = count($rows);
		jimport('joomla.html.pagination');
		$pageNav = new Pagination($total,$limitstart,$limit);

		$db->setQuery($query,$pageNav->limitstart,$pageNav->limit);
		$rows = $db->loadObjectList();

		HTML_OSGh4uXml::listExports($rows, $pageNav);
	}
	
	/**
	* Show export add or edit form
	*/
	static function addNewExport($id = 0) {
		global $mainframe, $jinput;
		$db = Factory::getDbo();
		
		$current = array();
		
		if(!$id)
			$id = $jinput->getInt('id', 0);
		
		if($id) {
			$db->setQuery("SELECT * FROM #__gh4u_config_export WHERE id = ".$id);
			$current = $db->loadObject();
		}
		
		// Property type
		$db->setQuery('SELECT id AS value, type_name AS text FROM #__osrs_types WHERE type_alias NOT LIKE "sold" AND type_name != "" ORDER BY type_name');
		$rows = $db->loadObjectList();
		$options   = array();
		$options[] = HTMLHelper::_('select.option','',Text::_('OS_SELECT_PROP_ALL_TYPE'));
		$options   = array_merge($options,$rows);
		$lists['pro_type'] = HTMLHelper::_('select.genericlist',$options,'pro_type','class="input-large"','value','text', $current->pro_type);
		
		// Property Category Select Box AND Ignore Type From Category
		$db->setQuery('SELECT id AS value, category_name AS text FROM #__osrs_categories WHERE published = 1');
		$rows = $db->loadObjectList();
		$options   = array();
		$options[] = HTMLHelper::_('select.option','',Text::_('OS_EXPORT_SELECT_CATEGORY'));
		$options   = array_merge($options,$rows);
		$lists['categories'] = HTMLHelper::_('select.genericlist',$options,'categories[]','class="input-large" multiple="multiple"','value','text', explode(',', $current->categories));
		array_shift($options);
		$lists['ignored_c'] = HTMLHelper::_('select.genericlist',$options,'ignored_c[]','class="input-large" multiple="multiple"','value','text', explode(',', $current->ignored_c));
		
		// Agent
		$options   = array();
		$options[] = HTMLHelper::_('select.option','1',Text::_('OS_SELECT_AGENT_ALL'));
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_AGENT'));
		$lists['all_agents'] = HTMLHelper::_('select.genericlist',$options,'all_agents','class="input-large" onChange="javascript:showhideAgentList();"','value','text', $current->all_agents);
		
		//Agent List
		$db->setQuery('SELECT id, name FROM #__osrs_agents WHERE published = 1');
		$agents = $db->loadObjectList();
		
		// All or not sold
		$options   = array();
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_PROP_ALL'));
		$options[] = HTMLHelper::_('select.option','1',Text::_('OS_SELECT_PROP_WITHOUT_SOLD'));
		$lists['not_sold_or_all'] = HTMLHelper::_('select.genericlist',$options,'not_sold_or_all','class="input-large"','value','text', $current->not_sold_or_all);
		
		// Featured or All
		$options   = array();
		$options[] = HTMLHelper::_('select.option','1',Text::_('OS_SELECT_YES'));
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_NO'));
		$lists['featured'] = HTMLHelper::_('select.genericlist',$options,'featured','class="input-large"','value','text', $current->featured);
		
		// Published or All
		$options   = array();
		$options[] = HTMLHelper::_('select.option','1',Text::_('OS_SELECT_YES'));
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_NO'));
		$lists['published'] = HTMLHelper::_('select.genericlist',$options,'published','class="input-large"','value','text', $current->published);
		
		// Element Select Box
		$db->setQuery('SELECT id AS value, field_name AS text FROM #__osrs_extra_fields WHERE published = 1 AND group_id = 1');
		$rows = $db->loadObjectList();
		$options   = array();
		$options[] = HTMLHelper::_('select.option','',Text::_('OS_EXPORT_SELECT_ELEMENT'));
		$options[] = HTMLHelper::_('select.option','-1','Price');
		$options   = array_merge($options,$rows);
		$lists['element'] = HTMLHelper::_('select.genericlist',$options,'element','class="input-large" onChange="javascript:elementRule();"','value','text');
		
		// Element and rule array
		$rules = array('EQ'=>'equals', 'NEQ'=>'does not equal', 'GT'=>'greater than','GTE'=>'equal to or greater than','LT'=>'less than','LTE'=>'equal to or less than','C'=>'contains','NC'=>'does not contain','E'=>'is empty','NE'=>'is not empty');
		$elements = array();
		$elements['-1'] = 'Price';
		foreach($rows as $row)
			$elements[$row->value] = $row->text;
		
		// Rule(empty) Select Box
		$options   = array();
		$options[] = HTMLHelper::_('select.option','',Text::_('OS_EXPORT_SELECT_RULE'));
		$lists['erule'] = HTMLHelper::_('select.genericlist',$options,'erule','class="input-large"','value','text');
		
		// Rule Select Box
		$options   = array();
		$options[] = HTMLHelper::_('select.option','',Text::_('OS_EXPORT_SELECT_RULE'));
		$options[] = HTMLHelper::_('select.option','EQ','equals');
		$options[] = HTMLHelper::_('select.option','NEQ','doesn\'t equal');
		$options[] = HTMLHelper::_('select.option','GT','greater than');
		$options[] = HTMLHelper::_('select.option','GTE','equal to or greater than');
		$options[] = HTMLHelper::_('select.option','LT','less than');
		$options[] = HTMLHelper::_('select.option','LTE','equal to or less than');
		$options[] = HTMLHelper::_('select.option','C','contains');
		$options[] = HTMLHelper::_('select.option','NC','doesn\'t contain');
		$options[] = HTMLHelper::_('select.option','E','is empty');
		$options[] = HTMLHelper::_('select.option','NE','is not empty');
		$lists['rule'] = HTMLHelper::_('select.genericlist',$options,'rule','class="input-large"','value','text');
		
		// Existing Files
		$db->setQuery('SELECT file FROM #__gh4u_config_export WHERE id != '.$id);
		$files = $db->loadColumn();

		HTML_OSGh4uXml::showExEditForm($lists, $current, $agents, $rules, $elements, $files);
	}
	
	/*
	* Save Config
	*/
	
	static function saveExport($task, $id = 0) {
		global $mainframe, $jinput;
		$db = Factory::getDbo();
		$isNew = $id ? 0 : 1;
		
		$cats = $jinput->getVar('categories', array());
		if($cats)
			$categories = implode(',', $cats);
		else
			$categories = '';
		
		$export = new stdClass();
		$export->id = $id;
		$export->title = $jinput->getVar('title', '');
		$export->pre_ref = trim($jinput->getVar('pre_ref', ''));
		$export->categories = $categories;
		$export->ignored_c = implode(',', $jinput->getVar('ignored_c', array()));
		$export->all_agents = $jinput->getInt('all_agents', 0);
		$export->agent_ids = $jinput->getInt('all_agents', 0) ? '' : implode(',', $jinput->getVar('agent_ids', ''));
		$export->not_sold_or_all = $jinput->getInt('not_sold_or_all', 0);
		$export->pro_type = $jinput->getInt('pro_type', 0);
		$export->featured = $jinput->getInt('featured', 0);
		$export->published = $jinput->getInt('published', 0);
		$export->custom = $jinput->getVar('custom', '');
		$export->file = $jinput->getVar('file', '');
		
		if(!$id) {
			$result = $db->insertObject('#__gh4u_config_export', $export);
			$id = $db->insertID();
		}
		else
			$result = $db->updateObject('#__gh4u_config_export', $export, 'id');
		
		$message = !$isNew ? Text::_('ITEM_EDITED_SUCCESSFULY') : Text::_('ITEM_ADDED_SUCCESSFULY');
		$mainframe->enqueueMessage($message);
		
		if($task == 'export_apply')
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=export_edit&id=".$id);
		else
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=export_default");
	}
	
	/*
	* Delete Export Settings
	* @$cid - export list array
	*/	
	static function removeExport($cid) {
		global $mainframe;
		$db = Factory::getDbo();
		
		if(count($cid) > 0) {
			for($i=0; $i<count($cid); $i++){
				$id = $cid[$i];
				$db->setQuery('SELECT file FROM #__gh4u_config_export WHERE id = '.$id);
				$file = $db->loadResult();
				
				$dFiles = glob(JPATH_ROOT.'/xml_feed/'.$file.'/*');
				foreach($dFiles as $dFile){
					if(is_file($dFile))
						unlink($dFile);
				}
				rmdir(JPATH_ROOT.'/xml_feed/'.$file);
				
				$db->setQuery('DELETE FROM #__gh4u_config_export WHERE id = '.$id);
				$db->execute();
			}
		}
		$mainframe->enqueueMessage(Text::_('OS_ITEMS_HAVE_BEEN_REMOVED'));
		$mainframe->redirect("index.php?option=com_gh4uosimport&task=export_default");
	}
	
	/**
	 * Processcing Import
	 *
	 */
	static function processingImport() {
		global $mainframe, $jinput;
		$id = $jinput->getInt('id',0);
		$db = Factory::getDbo();
		$db->setQuery("Select * from #__gh4u_import where id = '$id'");
		$item = $db->loadObject();
		$db->setQuery("Select * from #__gh4u_properties where checked = '0' and kid = '$id' order by id limit 1");
		$properties = $db->loadObjectList();
		if(count($properties) > 0){
			foreach ($properties as $property){
				$db->setQuery("Select * from #__gh4u_photos where pkid = '$property->id'");
				$photos = $db->loadObjectList();
				OSGh4uXml::processingImportOneProperty($item,$property,$photos);
			}
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=import_delay&id=".$id);
		}else{
			$db->setQuery("Update #__gh4u_import set completed = '1' where id = '$id'");
			$db->query();
			$mainframe->enqueueMessage(Text::_('OS_IMPORT_COMPLETED'));
			$mainframe->redirect("index.php?option=com_gh4uosimport");
		}
	}
	
	/**
	 * Processing Import One Property
	 *
	 * @param unknown_type $kid
	 * @param unknown_type $property
	 * @param unknown_type $photos
	 */
	static function processingImportOneProperty($item,$property,$photos ) {
		global $mainframe,$languages,$configClass;
		$translatable = Multilanguage::isEnabled() && count($languages);
		//print_r($item);
		//die();

		include_once(JPATH_ROOT.'/components/com_osproperty/helpers/googlemap.lib.php');
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/amenities.php');
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/photo.php');
		$db = Factory::getDbo();
		//check category
		$property->category = trim($property->category);
		$db->setQuery("Select count(id) from #__osrs_categories where `category_name` like '$property->category'");
		$count = $db->loadResult();
		if($count == 0){
			include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/category.php');
			$row = Table::getInstance('Category','OspropertyTable');
			$row->id = 0;
			$row->parent_id = 0;
			$row->ordering = 1;
			$row->category_name =  $property->category;
			if($translatable){
				foreach($languages as $language){
					if($property->{'category_'.$language->sef} != ""){
						$row->{'category_name_'.$language->sef} = $property->{'category_'.$language->sef};
					}else{
						$row->{'category_name_'.$language->sef} = $property->category;
					}
				}
			}
			$row->store();
			$category_id = $db->insertID();
		}else{
			$db->setQuery("Select id from #__osrs_categories where `category_name` like '$property->category'");
			$category_id = $db->loadResult();
		}
		
		//currency
		if($property->curr != ""){
			$db->setQuery("Select id from #__osrs_currencies where currency_code like '$property->curr'");
			$curr = $db->loadResult();
		}else{
			$curr = $configClass['general_currency_default'];
		}
		
		//check state
		$db->setQuery("Select id from #__osrs_states where country_id = '$item->country_id' and state_name like '$property->state'");
		$state_id = $db->loadResult();
		if($state_id == 0){
			$db->setQuery("Insert into #__osrs_states (id,country_id,state_name,state_code,published) values (NULL,'$item->country_id',".$db->quote($property->state).",".$db->quote($property->state).",'1')");
			$db->query();
			$state_id = $db->insertID();
		}
		
		//check city
		$db->setQuery("Select id from #__osrs_cities where country_id = '$item->country_id' and `city` like '$property->city'");
		$city_id = $db->loadResult();
		if($city_id == 0){
			$db->setQuery("Insert into #__osrs_cities (id,city,country_id,state_id,published) values (NULL,".$db->quote($property->city).",'$item->country_id','$state_id','1')");
			$db->query();
			$city_id = $db->insertID();
		}
		
		//agent
		$db->setQuery("Select user_id from #__osrs_agents where id = '$item->agent_id'");
		$user_id = $db->loadResult();
		
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/property.php');
		$row = Table::getInstance('Property','OspropertyTable');
		$row->id = 0;
		$row->created = $property->created_date;
		$row->ref = $property->ref;
		$row->pro_name = $property->ref;
		if($translatable){
			foreach($languages as $language){
				$row->{'pro_name_'.$language->sef} = $property->ref;
			}
		}
		$row->agent_id = $item->agent_id;
		$row->category_id = $category_id;
		$row->price = trim($property->price);
		$row->curr = $curr;
		$row->pro_small_desc = $property->description;
		if($translatable){
			foreach($languages as $language){
				$row->{'pro_small_desc_'.$language->sef} = $property->{'description_'.$language->sef};
			}
		}
		$row->note = $property->notes;
		if(($property->lat_add == "") or ($property->long_add == "")){
			//find the lat long coordinates 
			$address = $property->postcode.", ".$property->city.", ".$property->state;
			$db->setQuery("Select country_name from #__osrs_countries where id = '$item->country_id'");
			$country_name = $db->loadResult();
			$address .= ", ".$country_name;
			$coordinates = HelperOspropertyGoogleMap::getLatlongAdd($address);
			$property->lat_add = $coordinates[0]->lat;
			$property->long_add = $coordinates[0]->long;
		}
		$row->lat_add = $property->lat_add;
		$row->long_add = $property->long_add;
		$row->price_call = 0;
		$row->address = $property->location_detail." ";
		$row->state = $state_id;
		$row->city = $city_id;
		$row->country = $item->country_id;
		$row->postcode = $property->postcode;
		$row->show_address = 1;
		$row->metadesc = $property->description;
		$row->created_by = $user_id;
		$row->access = 0;
		$row->published = 1;
		$row->approved = 1;
		$row->bed_room = $property->beds;
		$row->bath_room = $property->baths;
		$row->lot_size = $property->plot;
		$row->floor_area_total = $property->built;
		if($property->price_freq == "week"){
			$row->rent_time = "OS_PER_WEEK";
			$row->pro_type = $item->pro_type;
		}elseif($property->price_freq == "month"){
			$row->rent_time = "OS_PER_MONTH";
			$row->pro_type = $item->pro_type;
		}else{
			$row->pro_type = $item->sale_property_type;	
		}
		
		$consumption = $property->consumption;
		$emission = $property->emission;
		$db->setQuery("Select fieldvalue from #__osrs_configuration where fieldname like 'running_costs_".strtoupper($consumption)."'");
		$energy = $db->loadResult();
		$row->energy = $energy;
		$db->setQuery("Select fieldvalue from #__osrs_configuration where fieldname like 'co2_emissions_".strtoupper($emission)."'");
		$climate = $db->loadResult();
		$row->climate = $climate;
		
		$db->setQuery("Update #__gh4u_properties set checked = '1' where id = '$property->id'");
		$db->query();
		
		if($row->store()){
			$pid = $db->insertID();

			$new_ref = $pid."/".$property->ref;
			$db->setQuery("Update #__osrs_properties set ref ='".$new_ref."' where id = '$pid'");
			$db->query();

			$new_title = "";
			if($property->beds > 0){
				$new_title .= $property->beds." bedroom ";
			}
			if($property->baths > 0){
				$new_title .= $property->baths." bathroom";
			}
			$db->setQuery("Select type_name from #__osrs_types where id = '".$row->pro_type."'");
			$type_name = $db->loadResult();

			$new_title .= " ".$type_name;

			$db->setQuery("Select city from #__osrs_cities where id = '".$row->city."'");
			$city = $db->loadResult();

			$new_title .= " in ".$city;

			$db->setQuery("Update #__osrs_properties set pro_name ='".$new_title."' where id = '$pid'");
			$db->query();

			$db->setQuery("Update #__gh4u_properties set imported = '1' ,pid = '$pid' where id = '$property->id'");
			$db->query();
			
			$db->setQuery("Update #__gh4u_import set nproperties_imported = nproperties_imported + 1 where id = '$item->id'");
			$db->query();
			
			OspropertyProperties::setexpired($option,$pid);
			
			//update sef
			$pro_alias = OSPHelper::generateAlias('property',$pid,$row->pro_alias);
			$db->setQuery("Update #__osrs_properties set pro_alias  = ".$db->quote($pro_alias)." where id = '$pid'");
			$db->query();
			if($translatable){
				foreach($languages as $language){
					$pro_alias = OSPHelper::generateAlias('property',$pid,$row->{'pro_alias_'.$language->sef});
					$db->setQuery("Update #__osrs_properties set pro_alias_".$language->sef."  = ".$db->quote($pro_alias)." where id = '$pid'");
					$db->query();
				}
			}
			
			//add features
			if($property->features != ""){
				$featureArr = explode("|",$property->features);
				foreach ($featureArr as $feature){
					if($feature != ""){
						$db->setQuery("Select count(id) from #__osrs_amenities where amenities like '$feature'");
						$count = $db->loadResult();
						if($count == 0){
							$amenity = Table::getInstance('Amenities','OspropertyTable');
							$amenity->id = 0;
							$amenity->amenities = $feature;
							$amenity->published = 1;
							if($translatable){
								foreach ($languages as $language){
									$amenity->{'amenities_'.$language->sef}	 = $feature;
								}
							}
							$amenity->store();
							$amen_id = $db->insertID();
						}else{
							$db->setQuery("Select id from #__osrs_amenities where amenities like '$feature'");
							$amen_id = $db->loadResult();
						}
						$db->setQuery("Insert into #__osrs_property_amenities (id,pro_id,amen_id) values (NULL,'$pid','$amen_id')");
						$db->query();
					}
				}
			}
			
			Folder::create(JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid);
			Folder::create(JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS."thumb");
			Folder::create(JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS."medium");
			File::copy(JPATH_COMPONENT_ADMINISTRATOR.'/index.html',JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS.'index.html');
			File::copy(JPATH_COMPONENT_ADMINISTRATOR.'/index.html',JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS."thumb".DS.'index.html');
			File::copy(JPATH_COMPONENT_ADMINISTRATOR.'/index.html',JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS."medium".DS.'index.html');
			$real_path_picture = JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS;
			//import photos
			foreach ($photos as $photo){
				//get file 
				$photo_name = trim(pathinfo($photo->image,PATHINFO_BASENAME));
				if($item->use_image == 0){
					$image_available = 1;
					$lfile = fopen($real_path_picture . $photo_name, "x");
					if(is_callable('curl_init')){
						$picObj = self::getImageFromUrl($photo->image);
					    fwrite($lfile, $picObj);
					    fclose($lfile);
					}else{
						$content = file_get_contents($photo->image);
						$fp = fopen($lfile, "w");
						fwrite($fp, $content);
						fclose($fp);
					}
				}else{
					$image_available = 0;
					$image_path = htmlspecialchars($item->image_path);
					$image_url  = JPATH_ROOT.'/tmp/'.$image_path.'/'.$photo_name;
					if(file_exists($image_url)){
						$image_available = 1;
						File::copy($image_url,$real_path_picture . $photo_name);
					}
				}
				
				if($image_available == 1){
					File::copy($real_path_picture . $photo_name,$real_path_picture.'/medium/'.$photo_name);
					File::copy($real_path_picture . $photo_name,$real_path_picture.'/thumb/'.$photo_name);
					//resize pictures
					$medium_width = $configClass['images_large_width'];
				    $medium_height = $configClass['images_large_height'];
				   // copy($original_image_link.DS.$photo['image'],$medium_image_link.DS.$photo['image']);
				    OSPHelper::resizePhoto($real_path_picture.'/medium/'.$photo_name,$medium_width,$medium_height);
					$thumb_width = $configClass['images_thumbnail_width'];
					$thumb_height = $configClass['images_thumbnail_height'];
					//copy($original_image_link.DS.$photo['image'],$thumb_image_link.DS.$photo['image']);
					OSPHelper::resizePhoto($real_path_picture.'/thumb/'.$photo_name,$thumb_width,$thumb_height);
					
					$photorecord = Table::getInstance('Photo','OspropertyTable');
					$photorecord->id = 0;
					$photorecord->pro_id = $pid;
					$photorecord->image = $photo_name;
					$photorecord->ordering = $photo->ordering;
					$photorecord->store();
					$photo_id = $db->insertID();
				}
			}
			
			//Update watermark
			OSPHelper::generateWaterMark($pid);
		}else{
			$db->setQuery("Update #__gh4u_import set nproperties_error = nproperties_error + 1 where id = '$item->id'");
			$db->query();	
		}
	}
	
	/**
	 * Get Image from Url
	 *
	 * @param unknown_type $link
	 * @return unknown
	 */
	public static function getImageFromUrl($link){
	    $ch = curl_init ($link);
	    curl_setopt($ch, CURLOPT_HEADER, 0);
	    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	    curl_setopt($ch, CURLOPT_BINARYTRANSFER,1);
	    $result=curl_exec($ch);
	    curl_close($ch);
	    return $result;
    }
	
    /**
     * Delay before continuing
     *
     */
    static function delayFunc(){
    	global $mainframe, $jinput;
    	$id = $jinput->getInt('id');
    	?>
    	<div class="row-fluid">
    		<div class="span12">
    			<center>
    				<h2>
    					<?php echo Text::_('OS_PROCESSING_PLEASE_DO_NOT_CLOSE_BROWSER_UNTIL_COMPLETE');?>...
    				</h2>
    			</center>
    		</div>
    	</div>
    	<meta http-equiv="refresh" content="0;URL=<?php echo Uri::base()."index.php?option=com_gh4uosimport&task=import_processing&id=".$id;?>" />
    	<?php
    }
	
	/*
	* Create an xml of properties
	*/
	static function saveXml() {
		global $mainframe, $languages, $configClass;
		$translatable = Multilanguage::isEnabled() && count($languages);
		$db = Factory::getDbo();
		
		ini_set('memory_limit', -1);
		ini_set('max_execution_time', 0);

		// Prepare Pool
		$pop = 0;
		$db->setQuery('SELECT id FROM #__osrs_extra_fields WHERE field_name LIKE "pool%" AND published = 1 LIMIT 1');
		$db->execute();
		if ($db->getNumRows()) {
			$pfid = $db->loadResult();					
			$db->setQuery('SELECT id FROM #__osrs_extra_field_options WHERE field_id = '.$pfid.' AND LOWER(field_option) = "yes" LIMIT 1');
			$db->execute();
			
			if ($db->getNumRows()) {
				$pop = $db->loadResult();
			}
		}
		
		// video url field id
		$video_url_fid = 0;
		$db->setQuery('SELECT id FROM #__osrs_extra_fields WHERE LOWER(field_name) LIKE "video_url" AND published = 1 LIMIT 1');
		$db->execute();
		if ($db->getNumRows()) {
			$video_url_fid = $db->loadResult();
		}
		
		// virtual tour url field id
		$tour_url_fid = 0;
		$db->setQuery('SELECT id FROM #__osrs_extra_fields WHERE LOWER(field_name) LIKE "virtual_tour_url" AND published = 1 LIMIT 1');
		$db->execute();
		if ($db->getNumRows()) {
			$tour_url_fid = $db->loadResult();
		}
	
		// Initial rule map
		$numerics = array('GT', 'GTE', 'LT', 'LTE');
		$strings = array('C', 'NC', 'E', 'NE');
		$commons = array('EQ', 'NEQ');
		
		// Operator and rule
		$conditions = array('EQ'=>'=', 'NEQ'=>'!=', 'GT'=>'>', 'GTE'=>'>=', 'LT'=>'<', 'LTE'=>'<=', 'C'=>'LIKE', 'NC'=>'NOT LIKE', 'E'=>'IS NULL', ''=>'NOT NULL');
		
		$db->setQuery('SELECT * FROM #__gh4u_config_export');
		$configs = $db->loadObjectList();
		
		if (!$configs)
		{
			$mainframe->enqueueMessage(Text::_('No xml export config exists'));
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=export_default");
		}
		
		// Sold Type
		$db->setQuery('SELECT id FROM #__osrs_types WHERE type_name LIKE "Sold" OR type_name LIKE "sold"');
		$db->execute();
		$sold_type_found = $db->getNumRows();
		$sold_type = $sold_type_found ? $db->loadResult() : 0;
		
		foreach($configs as $config) {
			// Main query
			$query = 'SELECT id, ref, agent_id, category_id, price, curr, pro_small_desc, pro_full_desc, pro_type, lat_add, long_add, address, city, state, country, postcode, created, modified, bed_room, bath_room, energy, climate, rent_time, square_feet, lot_size, floor_area_total FROM #__osrs_properties';
			
			$where = array();
			if($config->pre_ref)
				$where[] = 'ref LIKE "'.$config->pre_ref.'%"';
			if(!$config->all_agents)
				$where[] = 'agent_id IN('.$config->agent_ids.')';
			if(!$config->pro_type && $config->not_sold_or_all)
				$where[] = $sold_type ? 'pro_type != ' . $sold_type : 'isSold != 1';
			if($config->pro_type)
				$where[] = 'pro_type = ' . $config->pro_type;
			if($config->published)
				$where[] = 'published = 1';
			if($config->featured)
				$where[] = 'isFeatured = 1';

			// Custom fields and Price
			if($config->custom) {
				$customArr = explode('|', $config->custom);
				foreach($customArr as $datas) { // Run each rule
					$data = explode(':', $datas);
					$f_id = (int)$data['0'];
					$f_rule = $data['1'];
					
					if($f_id < 0) { // If Price field
						$f_val = (float)$data['2'];
						if((in_array($f_rule, $numerics) || in_array($f_rule, $commons)) && is_numeric($f_val))
							$where[] = 'price '.$conditions[$f_rule].' '.$f_val;
					} else { // All other custom fields
						$f_val = $data['2'];
						$typo = self::getFieldType($f_id);
						
						$CWhere = '';
						switch($typo) {
							case 1:
								if(in_array($f_rule, $commons)) {
									$CWhere = 'TRIM(LOWER(field_option)) '.$conditions[$f_rule].' "'.strtolower($f_val).'"';
								} else if(in_array($f_rule, $numerics)) {
									if(is_numeric($f_val))
										$CWhere = 'CAST(field_option AS SIGNED) '.$conditions[$f_rule].' "'.$f_val.'"';
								} else {
									$CWhere = 'TRIM(field_option) '.$conditions[$f_rule];
									$CWhere .= in_array($f_rule, array('C', 'NC')) ? ' "%'.$f_val.'%"' : '';
								}
								
								if($CWhere) {
									$db->setQuery('SELECT id FROM #__osrs_extra_field_options WHERE field_id = '.$f_id.' AND '.$CWhere);
									$optValIds = $db->loadColumn();
									
									if(count($optValIds)) {
										$db->setQuery('SELECT pid FROM #__osrs_property_field_opt_value WHERE fid = '.$f_id.' AND oid IN('.implode(',', $optValIds).')');
										$prop_id_arr = $db->loadColumn();
										
										if(count($prop_id_arr))
											$where[] = 'id IN('.implode(',', $prop_id_arr).')';
										else
											$where[] = 'id IN(0)';
									} else {
										$where[] = 'id IN(0)';
									}
								}
								break;
							case 3:
								if(in_array($f_rule, $commons)) {
									$CWhere = 'value_date '.$conditions[$f_rule].' "'.$f_val.'"';
								} else if(in_array($f_rule, $numerics)) {
									if(preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/', $f_val))
										$CWhere = 'value_date '.$conditions[$f_rule].' "'.$f_val.'"';
								} else {
									$CWhere = 'field_option '.$conditions[$f_rule];
									$CWhere .= in_array($f_rule, array('C', 'NC')) ? ' "%'.$f_val.'%"' : '';
								}
								
								if($CWhere) {
									$db->setQuery('SELECT pro_id FROM #__osrs_property_field_value WHERE field_id = '.$f_id.' AND '.$CWhere);
									$prop_id_arr = $db->loadColumn();
									
									if(count($prop_id_arr))
											$where[] = 'id IN('.implode(',', $prop_id_arr).')';
										else
											$where[] = 'id IN(0)';
								}
								break;
							default:
								$t2_column = self::getColumnEx($f_id);
								
								if(in_array($f_rule, $commons)) {
									$CWhere = 'TRIM('.$t2_column.') '.$conditions[$f_rule].' "'.$f_val.'"';
								} else if(in_array($f_rule, $numerics)) {
									$CWhere = 'CAST('.$t2_column.' AS SIGNED) '.$conditions[$f_rule].' "'.$f_val.'"';
								} else {
									$CWhere = 'TRIM('.$t2_column.') '.$conditions[$f_rule];
									$CWhere .= in_array($f_rule, array('C', 'NC')) ? ' "%'.$f_val.'%"' : '';
								}
								
								if($CWhere) {
									$db->setQuery('SELECT pro_id FROM #__osrs_property_field_value WHERE field_id = '.$f_id.' AND '.$CWhere);
									$prop_id_arr = $db->loadColumn();
									
									if(count($prop_id_arr))
											$where[] = 'id IN('.implode(',', $prop_id_arr).')';
										else
											$where[] = 'id IN(0)';
								} 
						}
					} // else
				} // custom rull foreach
			}
			
			if($config->categories) {
				$db->setQuery('SELECT pid FROM #__osrs_property_categories WHERE category_id IN('.$config->categories.')');
				$prop_id_arr = $db->loadColumn();
				
				if(count($prop_id_arr))
					$where[] = 'id IN('.implode(',', $prop_id_arr).')';
			}				
			
			if(count($where))
				$query .= ' WHERE ' . implode(' AND ', $where);

			$db->setQuery($query);
			$properties = $db->loadObjectList();

			$xml = new SimpleXMLElement('<?xml version="1.0" encoding="utf-8"?><root/>');
			$kyero = $xml->addChild('kyero');
				$kyero->addChild('feed_version', '3');
			foreach($properties as $item) {
				// Exclude New Build
				$db->setQuery('SELECT id FROM #__osrs_categories WHERE LOWER(category_name) LIKE "new_build" OR LOWER(category_name) LIKE "new build" LIMIT 1');
				$db->execute();
				$nb_cat_id = $db->getNumRows() ? $db->loadResult() : 0;

				// Check Type(categiry) before adding anything in XML
				$ignored_c_arr = explode(',', $config->ignored_c);
				
				$q = 'SELECT category_id FROM #__osrs_property_categories WHERE pid = '.$item->id;
				if ($config->ignored_c)
					$q .= ' AND category_id NOT IN('.$config->ignored_c.')';
				if ($nb_cat_id)
					$q .= ' AND category_id != '.$nb_cat_id;
					
				$db->setQuery($q);
				$thisTypeCatIds = $db->loadColumn();
				
				if(count($thisTypeCatIds)) {
					$db->setQuery('SELECT category_name FROM #__osrs_categories WHERE id IN('.implode(',', $thisTypeCatIds).')');
					$thisTypeCats = $db->loadColumn();
				} else if(isset($item->category_id) && !in_array($item->category_id, $ignored_c_arr)) {
					$db->setQuery('SELECT category_name FROM #__osrs_categories WHERE id = '.$item->category_id);
					$thisTypeCats = array($db->loadResult());
				} else {
					// Check if this is has any single category
					$q = 'SELECT category_id FROM #__osrs_property_categories WHERE pid = '.$item->id;
					$db->setQuery($q);
					$thisPropCatIds = $db->loadColumn();
					
					if(!count($thisPropCatIds) && !isset($item->category_id)) {
						// email to agent
						$q = 'SELECT email FROM #__osrs_agents WHERE id = ' . $item->agent_id;
						$db->setQuery($q);
						$aEmail = $db->loadResult();
						
						$mailer = Factory::getMailer();
						$config = Factory::getConfig();
						$sender = array( 
							$config->get('mailfrom'),
							$config->get('fromname')
						);
						$mailer->setSender($sender);
						$mailer->addRecipient($aEmail);
						
						$mailer->setSubject('One Of your property has no Category');
						$body   = 'Hi,<br/><br/>The Property ID: ' . $item->id . ' has no Category. Please add a category to this property.<br/><br/>Regards<br/>' . $config->get('fromname');
						$mailer->isHtml(true);
						$mailer->Encoding = 'base64';
						$mailer->setBody($body);
						$mailer->Send();
					}
					
					continue;
				}
				
				// Date
				$property_date = $item->created;
				if ($item->modified && $item->modified != '0000-00-00')
				{
					$property_date = $item->modified;
				}
				
				$property = $xml->addChild('property');
					$property->addChild('id', $item->id);
					$property->addChild('date', $property_date . ' 00:00:00');
					$property->addChild('ref', $item->ref);
					$property->addChild('price', (int)$item->price);

					$db->setQuery('SELECT currency_code FROM #__osrs_currencies WHERE id = '.$item->curr);
					$currency = $db->loadResult();
					$property->addChild('currency', $currency);
					
					if($item->rent_time == "OS_PER_WEEK")
						$price_freq = 'week';
					elseif($item->rent_time == "OS_PER_MONTH")
						$price_freq = 'month';
					else
						$price_freq = 'sale';
					$property->addChild('price_freq', $price_freq);
					
					$property->addChild('part_ownership', '0');
					$property->addChild('leasehold', '0');
					
					// New Build Start
					$db->setQuery('SELECT id FROM #__osrs_property_categories WHERE pid = '.$item->id.' AND category_id = '.$nb_cat_id);
					$db->execute();					
					$new_build_found = $db->getNumRows() ? 1 : 0;
					
					if (!$new_build_found) {
						$db->setQuery('SELECT id FROM #__osrs_extra_fields WHERE field_name = "Newbuild" OR field_name = "newbuild" OR field_name = "new_build" OR field_name = "new build" OR field_name = "New Build" OR field_name = "New build"');
						$db->execute();
						
						if($db->getNumRows()) {
							$fid = $db->loadResult();
						
							$db->setQuery('SELECT id FROM #__osrs_extra_field_options WHERE field_id = '.$fid.' AND (field_option = "Yes" OR field_option = "yes") LIMIT 1');
							$oid = $db->loadResult();
							
							$db->setQuery('SELECT id FROM #__osrs_property_field_opt_value WHERE pid = '.$item->id.' AND fid = '.$fid.' AND oid = '.$oid.' LIMIT 1');
							$db->execute();
							$new_build_found = $db->getNumRows() ? 1 : 0;
						}
					}
					
					$new_build = $new_build_found ? '1' : '0';
					$property->addChild('new_build', $new_build);
					// New Build End
					
					foreach($thisTypeCats as $thisTypeCat) {
						$property->addChild('type', htmlspecialchars($thisTypeCat));
					}
					
					$db->setQuery('SELECT city FROM #__osrs_cities WHERE id = '.$item->city);
					$town = $db->loadResult();
					if($town)
						$property->addChild('town', self::encoding_xml(htmlspecialchars($town)));
					else
						$property->addChild('town', 'town');
					
					$db->setQuery('SELECT state_name FROM #__osrs_states WHERE id = '.$item->state);
					$province = $db->loadResult();
					$property->addChild('province', self::encoding_xml(htmlspecialchars($province)));
					
					$db->setQuery('SELECT country_name FROM #__osrs_countries WHERE id = '.$item->country);
					$country = $db->loadResult();
					if($country)
						$property->addChild('country', self::encoding_xml(htmlspecialchars($country)));
					else
						$property->addChild('country', 'country');
					
					// Check lat and lon value
					$lat_add = strlen(trim($item->lat_add)) > 0 ? str_replace(',', '.', $item->lat_add) : '0';
					$long_add = strlen(trim($item->long_add)) > 0 ? str_replace(',', '.', $item->long_add) : '0';
					$location = $property->addChild('location');
						$location->addChild('latitude', $lat_add);
						$location->addChild('longitude', $long_add);
					
					$address = $item->address ? $item->address : $town . ' ' . $province;
					if($address)
						$property->addChild('location_detail', htmlspecialchars($address));
						
					$property->addChild('beds', $item->bed_room);
					$property->addChild('baths',(int)$item->bath_room);
					
					// Pool
					if ($pop) {
						$db->setQuery('SELECT id FROM #__osrs_property_field_opt_value WHERE pid = '.$item->id.' AND fid = '.$pfid.' AND oid = '.$pop.' LIMIT 1');
						$db->execute();
					}					
					$pool = $db->getNumRows() ? 1 : 0;
					$property->addChild('pool', $pool);
					
					// video url
					if ($video_url_fid) {
						$db->setQuery('SELECT value FROM #__osrs_property_field_value WHERE pro_id = '.$item->id.' AND field_id = '.$video_url_fid.' LIMIT 1');
						$db->execute();
						
						$video_url = $db->getNumRows() ? $db->loadResult() : '';
						if ($video_url) {
							$property->addChild('video_url', $video_url);
						}
					}
					
					// tour url
					if ($tour_url_fid) {
						$db->setQuery('SELECT value FROM #__osrs_property_field_value WHERE pro_id = '.$item->id.' AND field_id = '.$tour_url_fid.' LIMIT 1');
						$db->execute();
						
						$tour_url = $db->getNumRows() ? $db->loadResult() : '';
						if ($tour_url) {
							$property->addChild('virtual_tour_url', $tour_url);
						}
					}
					
					$surface_area = $property->addChild('surface_area');
						$surface_area->addChild('built', (int)$item->floor_area_total);
						$surface_area->addChild('plot', (int)$item->lot_size);
					
					$db->setQuery('SELECT fieldname FROM #__osrs_configuration WHERE fieldname LIKE "running_costs_%" AND fieldvalue LIKE "'.$item->energy.'"');
					$consumptions = $db->loadResult() ? substr($db->loadResult(), -1) : 'X';
					$db->setQuery('SELECT fieldname FROM #__osrs_configuration WHERE fieldname LIKE "co2_emissions_%" AND fieldvalue LIKE "'.$item->climate.'"');
					$emissions = $db->loadResult() ? substr($db->loadResult(), -1) : 'X';
					$energy_rating = $property->addChild('energy_rating');
						$energy_rating->addChild('consumption', $consumptions);
						$energy_rating->addChild('emissions', $emissions);
					
					$description = $item->pro_small_desc . ' ' . $item->pro_full_desc;
					$desc = $property->addChild('desc');
						$desc->addChild('en', self::encoding_xml(htmlspecialchars($description)));
					
					$features = $property->addChild('features');
					$db->setQuery('SELECT amen_id FROM #__osrs_property_amenities WHERE pro_id = '.$item->id);
					$amenIds= $db->loadColumn();
					if(count($amenIds)) {
						$db->setQuery('SELECT amenities FROM #__osrs_amenities WHERE id IN('.implode(',', $amenIds).')');
						$pro_amens = $db->loadColumn();
						for($i = 0;$i < count($pro_amens);$i++)
							$features->addChild('feature', $pro_amens[$i]);
					} else {
						$features->addChild('feature');
					}
					
					$images = $property->addChild('images');
					
					$db->setQuery('SELECT image, ordering FROM #__osrs_photos WHERE pro_id = '.$item->id.' ORDER BY ordering ASC');
					$photos = $db->loadObjectList();
					$image_path = Uri::root() . 'images/osproperty/properties/' . $item->id . '/';
					foreach($photos as $photo) {
						$image = $images->addChild('image');
						$image->addAttribute('id', $photo->ordering);
						$image->addChild('url', htmlspecialchars($image_path . $photo->image));
					}
			}

			$dom = new DOMDocument('1.0', 'utf-8');
			$dom->preserveWhiteSpace = false;
			$dom->formatOutput = true;
			$dom_xml = dom_import_simplexml($xml);
			$dom_xml = $dom->importNode($dom_xml, true);
			$dom_xml = $dom->appendChild($dom_xml);
			$formattedXML = $dom->saveXML();	
			$feed_root = JPATH_ROOT.DS.'xml_feed';
			if(!is_dir($feed_root))
				mkdir($feed_root);
			
			$feed_path = $feed_root.DS.$config->file;
			if(!is_dir($feed_path))
				mkdir($feed_path);
			if(!file_exists($feed_path.'/index.php')) {
				$myfile = fopen($feed_path . "/index.php", "w+");
				$txt = "<?php\n\$xml = simplexml_load_file('".$config->file.".xml');\nheader('Content-Type: application/xml; charset=utf-8');\necho \$xml->asXML();\n?>";
				fwrite($myfile, $txt);
				fclose($myfile);
			}
			$fp = fopen($feed_path.'/'.$config->file.'.xml','w+');
			fwrite($fp, $formattedXML);
			fclose($fp);
		}
		$mainframe->enqueueMessage(Text::_('OSRS_EXPORT_XML_SAVED_SUCCESS'));
		$mainframe->redirect("index.php?option=com_gh4uosimport&task=export_default");
	}

	private static function encoding_xml($text) {
		return preg_replace ('/[^\x{0009}\x{000a}\x{000d}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', ' ', $text);
	}
	
	public static function getFieldType($id) {
		$field_options = array('checkbox', 'singleselect', 'multipleselect', 'radio');
		$field_vals = array('text', 'textarea', 'date');
		
		$db = Factory::getDbo();
		$db->setQuery('SELECT field_type FROM #__osrs_extra_fields WHERE id = '.$id);
		$typo = $db->loadResult();
		
		switch ($typo) {
			case 'date':
				return 3;
				break;
			case 'text':
			case 'textarea':
				return 2;
				break;
			default:
				return 1;
		}
	}
	
	public static function getColumnEx($id) {
		$column = array('0'=>'value', '1'=>'value_integer', '2'=>'value_decimal');
		
		$db = Factory::getDbo();
		$db->setQuery('SELECT value_type FROM #__osrs_extra_fields WHERE id = '.$id);
		$c = $db->loadResult();
		
		return $column[$c];
	}
}
?>