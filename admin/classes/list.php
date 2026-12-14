<?php
/*------------------------------------------------------------------------
# list.php - Import Kyero XML to OS Property
# ------------------------------------------------------------------------
# author    Ossolution team
# copyright Copyright (C) 2012 joomdonation.com. All Rights Reserved.
# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
# Websites: http://www.joomdonation.com
# Technical Support:  Forum - http://www.joomdonation.com/forum.html
*/
// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Version;

class OSGh4uList{
	/**
	 * Default function
	 *
	 * @param unknown_type $option
	 */
	public static function display($option,$task){
		global $mainframe, $jinput;
		self::setupMultilingual();
		$cid = $jinput->getVar('cid', array(), 'ARRAY');

		switch ($task){
			case "list_default":
			default:
				OSGh4uList::listLogs();
			break;
			case "list_new":
				OSGh4uList::addNewList();
			break;
			case "list_importxml":
				OSGh4uList::importXML();
			break;
			case "list_result":
				OSGh4uList::listResult();
			break;
			case "list_remove":
				OSGh4uList::removeLists($cid);
			break;
			case "list_preimportxml":
				OSGh4uList::preImportXML($cid[0]);
			break;
			case "list_gotolist":
				$mainframe->redirect("index.php?option=com_gh4uosimport&task=list_default");
			break;
		}
	}
	
	/**
	 * List Logs
	 *
	 */
	static function listLogs(){
		global $mainframe, $jinput;
		$limit = $jinput->getInt('limit',20);
		$limitstart = $jinput->getInt('limitstart',0);
		$db = Factory::getDbo();
		$query = "Select * from #__gh4u_import order by import_time desc";
		$db->setQuery($query);
		$rows = $db->loadObjectList();
		$total = count($rows);
		jimport('joomla.html.pagination');
		$pageNav = new Pagination($total,$limitstart,$limit);
		$db->setQuery($query,$pageNav->limitstart,$pageNav->limit);
		$rows = $db->loadObjectList();
		HTML_OSGh4uList::listLogs($rows,$pageNav);
	}
	
	/**
	 * Add New List
	 *
	 */
	static function addNewList(){
		global $mainframe,$configClass;
		$db = Factory::getDbo();
		$db->setQuery("Select id as value, type_name as text from #__osrs_types order by type_name");
		$rows = $db->loadObjectList();
		$options   = array();
		$options[] = HTMLHelper::_('select.option','',Text::_('OS_SELECT_PROPERTY_TYPE'));
		$options   = array_merge($options,$rows);
		$lists['pro_type'] = HTMLHelper::_('select.genericlist',$options,'pro_type','class="input-large"','value','text');
		$lists['sale_property_type'] = HTMLHelper::_('select.genericlist',$options,'sale_property_type','class="input-large"','value','text');
		$options   = array();
		$options[] = HTMLHelper::_('select.option','',Text::_('OS_SELECT_COUNTRY'));
		$db->setQuery("Select id as value, country_name as text from #__osrs_countries order by country_name");
		$rows = $db->loadObjectList();
		$options = array_merge($options,$rows);
		$lists['country'] = HTMLHelper::_('select.genericlist',$options,'country_id','class="input-large"','value','text');
		
		$options   = array();
		$options[] = HTMLHelper::_('select.option','0',Text::_('From URL in XML Feed'));
		$options[] = HTMLHelper::_('select.option','1',Text::_('From TMP directory'));
		$lists['image_type'] = HTMLHelper::_('select.genericlist',$options,'use_image','class="input-large" onChange="javascript:showhideImgDirectory();"','value','text');
		HTML_OSGh4uList::showKyeroXmlImportForm($lists);
	}
	
	/**
	 * Import XML
	 *
	 */
	static function importXML(){
		global $mainframe,$languages,$jinput;
		$translatable = Multilanguage::isEnabled() && count($languages);
		$db = Factory::getDbo();
		if($_FILES['file_xml']['tmp_name']){
			$filename = time().".xml";
			move_uploaded_file($_FILES['file_xml']['tmp_name'],JPATH_ROOT.'/tmp/'.$filename);
			//import XML file to temporarily database
			$pro_type = $jinput->getInt('pro_type',0);
			$sale_property_type = $jinput->getInt('sale_property_type',0);
			$agent_id = $jinput->getInt('agent_id',0);
			$country_id = $jinput->getInt('country_id',0);
			$use_image = $jinput->getInt('use_image',0);
			$image_path = $jinput->getVar('image_path','');
			self::importXMLToDatabase(JPATH_ROOT.'/tmp/'.$filename,$agent_id,$pro_type,$sale_property_type,$country_id,$translatable,$use_image,$image_path);
		} else {
			$mainframe->enqueueMessage(Text::_('OS_PLEASE_SELECT_XML_FILE'));
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=list_new");
		}		
	}
	
	/**
	 * Check Kyero Feed Version
	 *
	 * @param unknown_type $version
	 * @return unknown
	 */
	public static function checkKyeroFeedVersion($version){
		switch ($version){
			case "2":
				return 2.0;
			break;
			case "2_1":
				return 2.1;
			break;
			case "2_2":
				return 2.2;
			break;
			case "2_3":
				return 2.3;
			break;
			case "2_4":
				return 2.4;
			break;
			case "3":
				return 3;
			break;
		}
	}
	/**
	 * Import XML to Database
	 *
	 * @param unknown_type $xml_file
	 * @param unknown_type $agent_id
	 * @param unknown_type $pro_type
	 * @param unknown_type $sale_property_type
	 * @param unknown_type $country_id
	 */
	public static function importXMLToDatabase($xml_file,$agent_id,$pro_type,$sale_property_type,$country_id,$translatable,$use_image,$image_path){
		global $mainframe,$languages;
		include_once(JPATH_COMPONENT_ADMINISTRATOR.'/tables/gh4uproperties.php');
		include_once(JPATH_COMPONENT_ADMINISTRATOR.'/tables/gh4uagent.php');
		include_once(JPATH_COMPONENT_ADMINISTRATOR.'/tables/gh4uphotos.php');
		$db = Factory::getDbo();
		$xml = simplexml_load_file($xml_file,null,LIBXML_NOCDATA);
		$array = json_decode(json_encode($xml), TRUE);
		
		$feed_version = $array['kyero']['feed_version'];
		$version  = self::checkKyeroFeedVersion($feed_version);
		
		if($array['kyero']['feed_version'] < 2) {
			$mainframe->enqueueMessage(Text::_('OS_PLEASE_SELECT_CORRECT_KYERO_XML_VERSON'));
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=list_new");
		}
		
		$db->setQuery("Insert into #__gh4u_import (id,version, import_time,agent_id,pro_type,sale_property_type,country_id,use_image,image_path) values (NULL,'".$version."','".date("Y-m-d H:i:s",time())."','$agent_id','$pro_type','$sale_property_type','$country_id','$use_image','$image_path')");
		$db->query();
		
		$kid = $db->insertID();
		
		$category = "";
		$latitude = "";
		$longitude = "";
		$consumption = "";
		$plot = "";
		$built = "";
		$postcode = "";
		$emissions = "";
		$currency = "";
		
		$properties = $array['property'];
		if (isset($array['property']['id'])){
			$property = $array['property'];
			$pkid = $property['id'];
			if($version == 3){
				$category = $property['type'];
				$latitude = $property['location']['latitude'];
				$longitude = $property['location']['longitude'];
				$consumption = $property['energy_rating']['consumption'];
				$emissions = $property['energy_rating']['emissions'];
				$plot = $property['surface_area']['plot'];
				$built = $property['surface_area']['built'];
				$currency = $property['currency'];
			}elseif($version > 2){
				$plot = $property['surface_area']['plot'];
				$built = $property['surface_area']['built'];
				$currency = $property['currency'];
			}
			
			$date = $property['date'];
			$ref  = $property['ref'];
			$price = $property['price'];
			$price_freq = $property['price_freq'];
			$town = $property['town'];
			$province = $property['province'];
			$location_detail = $property['location_detail'];
			$beds = $property['beds'];
			$baths = $property['baths'];
			$notes = $property['notes'];
			$features = $property['features']['feature'];
			if(count($features) > 0){
				$features = implode("|",$features);
			}
			
			$db->setQuery("Select count(id) from #__gh4u_properties where kid = '$kid' and `ref` like '$ref' and pkid = '$pkid'");
			$count = $db->loadResult();
			
			if($count == 0){
				$row = Table::getInstance('Properties','OsGh4uTable');
				$row->id = 0;
				$row->kid = $kid;
				$row->pkid = $pkid;
				$row->created_date = $date;
				$row->ref = $ref;
				if($version == 3){
					$row->category = $category;	
				}else{
					$row->category = $property['type'][self::getPrefixDefaultLanguage()];
					if($translatable){
						foreach ($languages as $language) {
							if (isset($property['type'][$language->sef])){
								$row->{'category_'.$language->sef} = $property['type'][$language->sef];
							}
						}
					}
				}
				
				$row->price = $price;
				$row->curr = $currency;
				$row->price_freq = $price_freq;
				$row->city = $town;
				$row->state = $province;
				$row->postcode = $postcode;
				$row->lat_add = $latitude;
				$row->long_add = $longitude;
				$row->beds = $beds;
				$row->baths = $baths;
				$row->plot = $plot;
				$row->built = $built;
				$row->consumption = $consumption;
				$row->emission = $emissions;
				$row->notes = $notes;
				$row->features = $features;
				$row->location_detail = $location_detail;
				$row->description = $property['desc'][self::getPrefixDefaultLanguage()];
				if($translatable){
					foreach ($languages as $language) {
						if (isset($property['desc'][$language->sef])){
							$row->{'description_'.$language->sef} = $property['desc'][$language->sef];
						}
					}
				}
				$row->store();
				$pkid = $db->insertID();
				
				if (isset($property['images']['image']['url'])){
					$photo = $property['images']['image'];
					$photoObj = Table::getInstance('Photos','OsGh4uTable');
					$photoObj->id = 0;
					$photoObj->pkid = $pkid;
					$url = $photo['url'];
					if(strpos($url,"?") !== false){
						$url = explode("?",$url);
						$url = $url[0];
					}
					$photoObj->image = $url;
					$photoObj->ordering = 1;
					$photoObj->store();
				}elseif (isset($property['images']['image'])){
					$photos = $property['images']['image'];
					$i = 0;
					foreach ($photos as $photo){ 
						$i++;
						$photoObj = Table::getInstance('Photos','OsGh4uTable');
						$photoObj->id = 0;
						$photoObj->pkid = $pkid;
						$url = $photo['url'];
						if(strpos($url,"?") !== false){
							$url = explode("?",$url);
							$url = $url[0];
						}
						$photoObj->image = $url;
						$photoObj->ordering = $i;
						$photoObj->store();
					}
				}
			}
		}else{ //properties
			$properties 	= $array['property'];
			foreach ($properties as $property){
				$pkid = $property['id'];
				$category = "";
				$latitude = "";
				$longitude = "";
				$consumption = "";
				$plot = "";
				$built = "";
				$postcode = "";
				$emissions = "";
				$currency = "";
				
				if($array['kyero']['feed_version'] == 3){
					$category = $property['type'];
					$latitude = $property['location']['latitude'];
					$longitude = $property['location']['longitude'];
					$consumption = $property['energy_rating']['consumption'];
					$emissions = $property['energy_rating']['emissions'];
					$plot = $property['surface_area']['plot'];
					$built = $property['surface_area']['built'];
					$currency = $property['currency'];
				}elseif($version > 2){
					$plot = $property['surface_area']['plot'];
					$built = $property['surface_area']['built'];
					$currency = $property['currency'];
				}
				
				$date = $property['date'];
				$ref  = $property['ref'];
				$price = $property['price'];
				$price_freq = $property['price_freq'];
				$town = $property['town'];
				$province = $property['province'];
				$location_detail = $property['location_detail'];
				$beds = $property['beds'];
				$baths = $property['baths'];
				
				$notes = $property['notes'];
				$features = $property['features']['feature'];
				if(count($features) > 0){
					$features = implode("|",$features);
				}
				
				$db->setQuery("Select count(id) from #__gh4u_properties where kid = '$kid' and ref like '$ref' and pkid = '$pkid'");
				$count = $db->loadResult();
				
				if($count == 0){
				
					$row = Table::getInstance('Properties','OsGh4uTable');
					$row->id = 0;
					$row->kid = $kid;
					$row->pkid = $pkid;
					$row->created_date = $date;
					$row->ref = $ref;
					if($array['kyero']['feed_version'] == 3){
						$row->category = $category;	
					}else{
						$row->category = $property['type'][self::getPrefixDefaultLanguage()];
						if($translatable){
							foreach ($languages as $language) {
								if (isset($property['type'][$language->sef])){
									$row->{'category_'.$language->sef} = $property['type'][$language->sef];
								}
							}
						}
					}
					$row->price = $price;
					$row->curr = $currency;
					$row->price_freq = $price_freq;
					$row->city = $town;
					$row->state = $province;
					$row->postcode = $postcode;
					$row->lat_add = $latitude;
					$row->long_add = $longitude;
					$row->beds = $beds;
					$row->baths = $baths;
					$row->plot = $plot;
					$row->built = $built;
					$row->consumption = $consumption;
					$row->emission = $emissions;
					$row->notes = $notes;
					$row->features = $features;
					$row->location_detail = $location_detail;
					$row->description = $property['desc'][self::getPrefixDefaultLanguage()];
					if($translatable){
						foreach ($languages as $language) {
							if (isset($property['desc'][$language->sef])){
								$row->{'description_'.$language->sef} = $property['desc'][$language->sef];
							}
						}
					}
					$row->store();
					$pkid = $db->insertID();
					
					if (isset($property['images']['image']['url'])){
						$photo = $property['images']['image'];
						$photoObj = Table::getInstance('Photos','OsGh4uTable');
						$photoObj->id = 0;
						$photoObj->pkid = $pkid;
						$url = $photo['url'];
						if(strpos($url,"?") !== false){
							$url = explode("?",$url);
							$url = $url[0];
						}
						$photoObj->image = $url;
						$photoObj->ordering = 1;
						$photoObj->store();
					}elseif (isset($property['images']['image'])){
						$photos = $property['images']['image'];
						$i = 0;
						foreach ($photos as $photo){ 
							$i++;
							$photoObj = Table::getInstance('Photos','OsGh4uTable');
							$photoObj->id = 0;
							$photoObj->pkid = $pkid;
							$url = $photo['url'];
							if(strpos($url,"?") !== false){
								$url = explode("?",$url);
								$url = $url[0];
							}
							$photoObj->image = $url;
							$photoObj->ordering = $i;
							$photoObj->store();
						}
					}
				}
			}
		}
		
		$db->setQuery("Select count(id) from #__gh4u_properties where kid = '$kid'");
		$count = $db->loadResult();
		$db->setQuery("Update #__gh4u_import set nproperties = '$count' where id = '$kid'");
		$db->query();
		
		//set session 
		$session  = Factory::getSession();
		$session->set('kid',$kid);
		$mainframe->redirect("index.php?option=com_gh4uosimport&task=list_result");
	}
	
	/**
	 * Remove lists
	 *
	 */
	static function removeLists($cid){
		global $mainframe;
		$db = Factory::getDbo();
		if(count($cid) > 0){
			for($i=0;$i<count($cid);$i++){
				$id = $cid[$i];
				$db->setQuery("Select id from #__gh4u_properties where kid = '$id'");
				$properties = $db->loadObjectList();
				if(count($properties) > 0){
					foreach ($properties as $property){
						$db->setQuery("Delete from #__gh4u_properties where id = '$property->id'");
						$db->query();
						$db->setQuery("Delete from #__gh4u_photos where pkid = '$property->id'");
						$db->query();
					}
				}
				$db->setQuery("Delete from #__gh4u_import where id = '$id'");
				$db->query();
			}
		}
		$mainframe->enqueueMessage(Text::_('OS_ITEMS_HAVE_BEEN_REMOVED'));
		$mainframe->redirect("index.php?option=com_gh4uosimport");
	}
	
	static function preImportXML($id){
		global $mainframe;
		if($id > 0){ 
			$session = Factory::getSession();
			$session->set('kid',$id);
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=list_result");
		}else{
			$mainframe->enqueueMessage(Text::_('OS_PLEASE_SELECT_ONE_ITEM'));
			$mainframe->redirect("index.php?option=com_gh4uosimport");
		}
	}
	
	/**
	 * List Result
	 *
	 */
	static function listResult(){
		global $mainframe;
		$session = Factory::getSession();
		$kid = $session->get('kid');
		$db = Factory::getDbo();
		$db->setQuery("Select * from #__gh4u_import where id = '$kid'");
		$log = $db->loadObject();
		HTML_OSGh4uList::showResult($log);
	}
	/**
	 * Syncronize Membership Pro database to support multilingual
	 */
	public static function setupMultilingual()
	{
		$db = Factory::getDbo();
		$query = $db->getQuery(true);
		$languages = self::getLanguages();
		if (count($languages))
		{
			//emails table
			$db->setQuery("SHOW COLUMNS FROM #__gh4u_properties");
			$fields = $db->loadObjectList();
			if(count($fields) > 0){
				$fieldArr = array();
				for($i=0;$i<count($fields);$i++){
					$field = $fields[$i];
					$fieldname = $field->Field;
					$fieldArr[$i] = $fieldname;
				}
			}
			foreach ($languages as $language){
				$prefix = $language->sef;
				if (!in_array('description_' . $prefix, $fieldArr))
				{
					$fieldName = 'description_' . $prefix;
					$sql = "ALTER TABLE  `#__gh4u_properties` ADD  `$fieldName` TEXT;";
					$db->setQuery($sql);
					$db->query();
				}
				
				if (!in_array('category_' . $prefix, $fieldArr))
				{
					$fieldName = 'category_' . $prefix;
					$sql = "ALTER TABLE  `#__gh4u_properties` ADD  `$fieldName` VARCHAR (255) NOT NULL DEFAULT '';";
					$db->setQuery($sql);
					$db->query();
				}
			}
		}
	}
	
	/**
	 *
	 * Function to get all available languages except the default language
	 * @return languages object list
	 */
	public static function getLanguages()
	{
		$db = Factory::getDbo();
		$query = $db->getQuery(true);
		$default = self::getDefaultLanguage();
		$query->select('lang_id, lang_code, title, `sef`')
			->from('#__languages')
			->where('published = 1')
			->where('lang_code != "' . $default . '"')
			->order('ordering');
		$db->setQuery($query);
		$languages = $db->loadObjectList();
		return $languages;
	}
	
	/**
	 * Get front-end default language
	 * @return string
	 */
	public static function getDefaultLanguage()
	{
		$params = ComponentHelper::getParams('com_languages');
		return $params->get('site', 'en-GB');
	}
	
	public static function getPrefixDefaultLanguage(){
		$default_language = self::getDefaultLanguage();
		$lang = explode("-",$default_language);
		return $lang[0];
	}
}
?>