<?php
/*
# author    Nasim Kajal
# copyright Copyright (C) 2016 Nasim Kajal. All Rights Reserved.
# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
# Technical Support:  nasimkajal@gmail.com
*/

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Path;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Pagination\Pagination;
use Joomla\Archive\Archive;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Version;

class OSGh4uCrons {
	/**
	* Default function
	* @param $option
	*/	
	public static function display($option, $task) {
		global $mainframe, $jinput;
		
		$cid = $jinput->get('cid', array(), 'ARRAY');
		$id = $jinput->get('id', 0, 'INT');;

		switch ($task){
			case "crons_default":
				OSGh4uCrons::showCrons();
				break;
				
			case "crons_history":
				OSGh4uCrons::historyCrons();
				break;
				
			case "crons_edit":
				OSGh4uCrons::addNewCron($cid[0]);
				break;
			
			case "crons_cancel":
				$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_default");
				break;
				
			case "crons_mcancel":
				$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_maps");
				break;
				
			case "crons_apply":
			case "crons_save":
				OSGh4uCrons::saveCrons($task, $id);
				break;
				
			case "crons_mapply":
			case "crons_msave":
				OSGh4uCrons::saveMaps($task, $id);
				break;
				
			case "crons_remove":
				OSGh4uCrons::removeCrons($cid);
				break;
				
			case "crons_logRemove":
				OSGh4uCrons::logRemove($cid);
				break;
				
			case "crons_run":
				OSGh4uCrons::runCrons();
				break;
				
			case "crons_complete":
				HTML_OSGh4uCrons::listImport();
				break;
				
			case "crons_processing":
				OSGh4uCrons::processingImport();
				break;
			
			case "crons_manual":
				OSGh4uCrons::preProcessingXml();
				break;
			
			case "crons_delay":
				OSGh4uCrons::delayFunc();
				break;
				
			case "crons_predelay":
				OSGh4uCrons::delayXML();
				break;
				
			case "crons_xmlitnr":
				OSGh4uCrons::itnrProcess();
				break;
				
			case "crons_maps":
				OSGh4uCrons::showMaps();
				break;
				
			case "crons_map":
				OSGh4uCrons::addEditMap();
				break;

			default:
				OSGh4uCrons::showCrons();
				break;
		}
	}
	
	/*
	* The Cron list
	* @$sidebar - the sidebar menu
	*/
	static function showCrons() {
		global $mainframe, $jinput;

		$limit = $jinput->getInt('limit',20);
		$limitstart = $jinput->getInt('limitstart',0);

		$db = Factory::getDbo();
		$query = "SELECT * FROM #__gh4u_crons ORDER BY id";
		$db->setQuery($query);
		$rows = $db->loadObjectList();

		$total = count($rows);
		$pageNav = new Pagination($total,$limitstart,$limit);

		$db->setQuery($query,$pageNav->limitstart,$pageNav->limit);
		$rows = $db->loadObjectList();

		HTML_OSGh4uCrons::listCrons($rows, $pageNav);
	}
	
	/*
	* The Cron list for mapping
	* @$sidebar - the sidebar menu
	*/
	static function showMaps() {
		global $mainframe, $jinput;

		$limit = $jinput->getInt('limit',20);
		$limitstart = $jinput->getInt('limitstart',0);

		$db = Factory::getDbo();
		$query = "SELECT * FROM #__gh4u_crons ORDER BY id";
		$db->setQuery($query);
		$rows = $db->loadObjectList();

		$total = count($rows);
		$pageNav = new Pagination($total,$limitstart,$limit);

		$db->setQuery($query,$pageNav->limitstart,$pageNav->limit);
		$rows = $db->loadObjectList();

		HTML_OSGh4uCrons::listMaps($rows, $pageNav);
	}
	
	/**
	* Cron History
	*/
	static function historyCrons() {
		global $mainframe, $jinput;
		$limit = $jinput->getInt('limit',10);
		$limitstart = $jinput->getInt('limitstart',0);

		$db = Factory::getDbo();
		$query = "SELECT * FROM #__gh4u_feeds_log ORDER BY id DESC";
		$db->setQuery($query);
		$rows = $db->loadObjectList();

		$total = count($rows);
		jimport('joomla.html.pagination');
		$pageNav = new Pagination($total,$limitstart,$limit);

		$db->setQuery($query,$pageNav->limitstart,$pageNav->limit);
		$rows = $db->loadObjectList();

		HTML_OSGh4uCrons::listHistory($rows, $pageNav);
	}

	/**
	* Add New List
	* @$id - if 0, new; else, edit
	*/
	static function addNewCron($id = 0){
		global $mainframe, $configClass, $jinput;
		
		if(!$id)
			$id = $jinput->getInt('id', 0);
			
		$db = Factory::getDbo();		
		$db->setQuery("SELECT id AS value, type_name AS text FROM #__osrs_types WHERE type_name != '' ORDER BY type_name");
		$rows = $db->loadObjectList();
		
		if($id) {
			$db->setQuery("SELECT * FROM #__gh4u_crons WHERE id = ".$id);
			$current = $db->loadObject();
		}

		$options   = array();
		$options[] = HTMLHelper::_('select.option','',Text::_('OS_SELECT_PROPERTY_TYPE'));
		$options   = array_merge($options,$rows);
		$lists['pro_type'] = HTMLHelper::_('select.genericlist',$options,'pro_type','class="input-large"','value','text', $current->pro_type);
		$lists['sale_property_type'] = HTMLHelper::_('select.genericlist',$options,'sale_property_type','class="input-large"','value','text', $current->sale_property_type);

		$db->setQuery("SELECT id AS value, country_name AS text FROM #__osrs_countries WHERE country_name != '' ORDER BY country_name");
		$rows = $db->loadObjectList();
		
		$options   = array();
		$options[] = HTMLHelper::_('select.option','',Text::_('OS_SELECT_COUNTRY'));
		$options = array_merge($options,$rows);
		$lists['country'] = HTMLHelper::_('select.genericlist',$options,'country_id','class="input-large"','value','text', $current->country_id);

		HTML_OSGh4uCrons::showCronAddForm($lists, $current);
	}
	
	/**
	* Add Edit Type Map
	*/
	static function addEditMap(){
		global $mainframe, $configClass, $jinput;
		
		$cid = $jinput->get('cid', array(), 'ARRAY');
		$id = $jinput->getInt('id', 0);
		$id = $id ? $id : $cid['0'];
		
		if(!$id)
		{
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_maps");
		}
		
		// Load all of this cron
		$db = Factory::getDbo();
		$db->setQuery('SELECT * FROM #__gh4u_crons WHERE id = '.$id);
		$feedObj = $db->loadObject();
		
		// Collect all categories		
		$db->setQuery("SELECT id AS value, category_name AS text FROM #__osrs_categories WHERE category_name <> '' ORDER BY category_name");
		$optionCats = $db->loadObjectList();

		// Read the xml data from url
		$xml_url = (strpos($feedObj->feed_url, 'http') !== false) ? $feedObj->feed_url : 'http://' . $feedObj->feed_url;

		$contents = self::get_url($xml_url);
		
		//$contents = file_get_contents($xml_url);
		////$xml = new SimpleXmlElement($contents);
		////$array = json_decode(json_encode($xml), TRUE);		
		$array = json_decode(json_encode((array) simplexml_load_string($contents, 'SimpleXMLElement', LIBXML_NOCDATA)), 1);
		
		$key = key($array);
		$rso = $key == 'resalesonline' ? true : false;

		if(isset($array['kyero']))
			$feed_version = $array['kyero']['feed_version'];
		else
			$feed_version = $array[$key]['feed_version'];
			
		$version  = self::checkKyeroFeedVersion($feed_version);
		
		if (!$rso)
		{
			$version  = self::checkKyeroFeedVersion($feed_version);

			if($version < 2){
				$mainframe->enqueueMessage(Text::_('OS_KYERO_XML_VERSON_NOT_SUPPORTING'));
				$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_run");
				return false;
			}
		}
		
		// Check if single property
		$properties = array();
		if (isset($array['property']['id'])) {
			$properties[] = $array['property'];
		} else {
			$properties = $array['property'];
		}
		
		// Finally, in loop
		$categories = array();
		foreach($properties as $property)
		{
			if (!$rso) // Non resale type
			{
				if (gettype($property['type']) == "array")
				{
					$categories = array_unique(array_merge($categories, $property['type']));
				}
				else
				{
					$category = $version == 3 ? $property['type'] : $property['type'][self::getPrefixDefaultLanguage()];
					$category = trim($category);
					
					if(!in_array($category, $categories)) $categories[] = $category;
				}
			}
			else // Resale type
			{
				$category = $property['type']['uk'];
				$category .= isset($property['subtype']['uk']) ? ' ' . $property['subtype']['uk'] : '';
				
				if(!in_array($category, $categories)) $categories[] = $category;
			}
		}		

		HTML_OSGh4uCrons::showMappingForm($id, $categories, $optionCats);
	}
	
	/*
	* Save Crons
	*/	
	static function saveCrons($task, $id = 0) {
		global $mainframe, $jinput;
		
		$db = Factory::getDbo();
		$crons = new stdClass();
		$crons->id = $id;
		$crons->title = $jinput->getVar('title', '');
		$crons->feed_url = $jinput->getVar('feed_url', '');
		$crons->agent_id = $jinput->getInt('agent_id', 0);
		$crons->pro_type = $jinput->getInt('pro_type', 0);
		$crons->sale_property_type = $jinput->getInt('sale_property_type', 0);
		$crons->country_id = $jinput->getInt('country_id', 0);
		
		if(!$id) {
			$result = $db->insertObject('#__gh4u_crons', $crons);
			$id = $db->insertID();
		}
		else
			$result = $db->updateObject('#__gh4u_crons', $crons, 'id');
			
		$message = $id ? Text::_('ITEM_EDITED_SUCCESSFULY') : Text::_('ITEM_ADDED_SUCCESSFULY');
		$mainframe->enqueueMessage($message);
			
		if($task == 'crons_apply')
		{
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_edit&id=".$id);
		}
		else
		{
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_default");
		}
	}
	
	/*
	* Save Maps
	*/	
	static function saveMaps($task, $id = 0) {
		global $mainframe, $jinput;
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/category.php');
		$db = Factory::getDbo();
		
		$maps = $jinput->getVar('maps', array(), 'ARRAY');
		$new = $jinput->getVar('new', array(), 'ARRAY');
		$cats = $jinput->getVar('cats', array(), 'ARRAY');
		$typenew = $jinput->getVar('typenew', array(), 'ARRAY');
		
		// Mapping
		foreach($maps as $key=>$value) {
			if(trim($typenew[$key]) != '')
				continue;
			
			$arr = explode('__', $value);
			$osrs_map = (int)$arr['0'];
			$feed_cat = $arr['1'];
			
			// Check edit or new
			$db->setQuery('SELECT id FROM #__gh4u_maps WHERE id_cron = ' . $id . ' AND feed_cat = "' . $feed_cat . '" ORDER BY id DESC LIMIT 1');
			$db->execute();
			$count = $db->getNumRows();
			if($count) {
				$id_map = $db->loadResult();
			} else {
				$id_map = 0;
			}
			// Save it
			$data = new stdClass();
			$data->id = $id_map;
			$data->id_cron = $id;
			$data->feed_cat = $feed_cat;
			$data->osrs_map = $osrs_map;
			
			if(!$id_map)
				$result = $db->insertObject('#__gh4u_maps', $data);
			else
				$result = $db->updateObject('#__gh4u_maps', $data, 'id');
		}
		
		// Add as New
		foreach($new as $n) {
			$n = trim($n);
		
			$row = Table::getInstance('Category','OspropertyTable');
			$row->id = 0;
			$row->parent_id = 0;
			$row->ordering = 1;
			$row->category_name =  $n;
			$row->store();
			$category_id = $db->insertID();
			
			// Now map it
			// Save it
			$data = new stdClass();
			$data->id = 0;
			$data->id_cron = $id;
			$data->feed_cat = $n;
			$data->osrs_map = $category_id;
			$result = $db->insertObject('#__gh4u_maps', $data);
		}
		
		// Type new
		if(count($typenew)) {		
			foreach($typenew as $key=>$value) {
				$value = trim($value);
				
				if($value == '')
					continue;
					
				// Check edit or new
				$db->setQuery('SELECT id FROM #__gh4u_maps WHERE id_cron = ' . $id . ' AND feed_cat = "' . $value . '" ORDER BY id DESC LIMIT 1');
				$db->execute();
				$count = $db->getNumRows();
				if($count) {
					$id_map = $db->loadResult();
				} else {
					$id_map = 0;
				}
				
				// Before create new, first check existance
				$db->setQuery('SELECT id FROM #__osrs_categories WHERE category_name = "' . $value . '" ORDER BY id DESC LIMIT 1');
				$db->execute();
				$count = $db->getNumRows();
				if($count) {
					$category_id = $db->loadResult();
				} else {
					$category_id = 0;
				}
				
				if(!$category_id) {
					$row = Table::getInstance('Category','OspropertyTable');
					$row->id = 0;
					$row->parent_id = 0;
					$row->ordering = 1;
					$row->category_name =  $value;
					$row->store();
					$category_id = $db->insertID();
				}
				
				// Now map it
				// Save it
				$data = new stdClass();
				$data->id = $id_map;
				$data->id_cron = $id;
				$data->feed_cat = $cats[$key];
				$data->osrs_map = $category_id;
				$result = !$id_map ? $db->insertObject('#__gh4u_maps', $data) : $db->updateObject('#__gh4u_maps', $data, 'id');
			}
		}
			
		$message = $id ? Text::_('OSRS_MAPPED_SUCCESSFULLY_MODIFIED') : Text::_('OSRS_MAPPED_SUCCESSFULLY_ADDED');
		$mainframe->enqueueMessage($message);
			
		if($task == 'crons_mapply')
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_map&id=".$id);
		else
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_maps");
	}
	
	/*
	* Delete crons
	* @$cid - cron list array
	*/	
	static function removeCrons($cid) {
		global $mainframe;
		$db = Factory::getDbo();
		
		if(count($cid) > 0) {
			for($i=0; $i<count($cid); $i++){
				$id = $cid[$i];
				$db->setQuery('DELETE FROM #__gh4u_crons WHERE id = '.$id);
				$db->execute();
			}
		}
		$mainframe->enqueueMessage(Text::_('OS_ITEMS_HAVE_BEEN_REMOVED'));
		$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_default");
	}
	
	/*
	* Delete Log
	*/
	static function logRemove($cid) {
		global $mainframe;

		$db = Factory::getDbo();
		
		if(count($cid) > 0) {
			for($i=0; $i<count($cid); $i++){
				$id = $cid[$i];
				$db->setQuery('DELETE FROM #__gh4u_feeds_log WHERE id = '.$id);
				$db->execute();
			}
		}
		$mainframe->enqueueMessage(Text::_('OS_ITEMS_HAVE_BEEN_REMOVED'));
		$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_history");
	}
	
	/*
	* Manual run
	*/
	static function runCrons() {
		global $mainframe, $configClass;
			
		$db = Factory::getDbo();		
		$db->setQuery("SELECT id AS value, title AS text FROM #__gh4u_crons ORDER BY id");
		$rows = $db->loadObjectList();
		
		$options   = array();
		$options[] = HTMLHelper::_('select.option','',Text::_('OS_SELECT_FEED'));
		$options = array_merge($options,$rows);
		$lists['xml_feed'] = HTMLHelper::_('select.genericlist',$options,'xml_feed','class="input-large"','value','text');

		HTML_OSGh4uCrons::showFeedRunForm($lists);	
	}
	
	/*
	* Preprocessing Import
	*/
	static function preProcessingXml() {
		global $mainframe, $jinput;
		
		// Collect feed id and get default values
		$xml_feed = $jinput->getInt('xml_feed', 0);
		if(!$xml_feed)
		{
			$mainframe->enqueueMessage(Text::_('OS_CRONS_IMPORT_PROBLEM'), 'error');
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_run");
		}
			
		$db = Factory::getDBO();
		$db->setQuery('SELECT * FROM #__gh4u_crons WHERE id = '.$xml_feed);
		$feedObj = $db->loadObject();		
		if($feedObj) {
			$query = 'DELETE FROM #__gh4u_cron_properties WHERE id_cron = '.$xml_feed;
			$db->setQuery($query);
			$db->execute();
			$query = 'DELETE FROM #__gh4u_cron_photos WHERE id_cron = '.$xml_feed;
			$db->setQuery($query);
			$db->execute();
			self::processFeed($feedObj, 0);
		} else {
			$mainframe->enqueueMessage(Text::_('OS_CRONS_IMPORT_PROBLEM'), 'error');
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_run");
		}
	}
	
	/*
	* Delay for xml Preprocessing
	*/
	static function delayXML() {
		global $mainframe, $jinput;
    	$id	  = $jinput->getInt('id');
    	$itnr = $jinput->getInt('itnr');
		?>
    	<div class="row-fluid">
    		<div class="span12">
    			<center>
    				<h2 style="color:red;">
    					<?php echo Text::_('COM_GH4UOSIMPORT_XML_IMPORT_DELAY');?>...
    				</h2>
					<h3 style="color:green;">
						<?php echo Text::_('COM_GH4UOSIMPORT_XML_IMPORT_DATA'); ?>
					</h3>
    			</center>
    		</div>
    	</div>
    	<meta http-equiv="refresh" content="0;URL=<?php echo Uri::base()."index.php?option=com_gh4uosimport&task=crons_xmlitnr&id=".$id."&itnr=".$itnr; ?>" />
    	<?php
	}
	
	/*
	* Process Feed Data intermediate function
	*/
	static function itnrProcess()
	{
		global $jinput;
		$db   = Factory::getDbo();
		$itnr = $jinput->getInt('itnr', 0);
		$id   = $jinput->getInt('id', 0);
		
		$db->setQuery('SELECT * FROM #__gh4u_crons WHERE id = '.$id);
		$feedObj = $db->loadObject();
		
		self::processFeed($feedObj, $itnr);
	}
	
	/*
	* Process Feed Data to temp table
	*/
	static function processFeed($feedObj, $itnr = 0)
	{
		global $mainframe, $languages, $configClass, $jinput;
		$translatable = Multilanguage::isEnabled() && count($languages);
		$db = Factory::getDbo();
		
		// Load tables
		include_once(JPATH_COMPONENT_ADMINISTRATOR.'/tables/gh4ucronprops.php');
		include_once(JPATH_COMPONENT_ADMINISTRATOR.'/tables/gh4ucronpics.php');
		
		// Read the xml data from url
		$xml_url = (strpos($feedObj->feed_url, 'http') !== false) ? $feedObj->feed_url : 'http://' . $feedObj->feed_url;
		$contents = self::get_url($xml_url);
		
		$array = json_decode(json_encode((array) simplexml_load_string($contents, 'SimpleXMLElement', LIBXML_NOCDATA)), 1);

		$key = key($array);
		$rso = $key == 'resalesonline' ? true : false;
		
		if(isset($array['kyero']))
			$feed_version = $array['kyero']['feed_version'];
		else
			$feed_version = $array[$key]['feed_version'];
			
		if (!$rso)
		{
			$version  = self::checkKyeroFeedVersion($feed_version);

			if($version < 2){
				$mainframe->enqueueMessage(Text::_('OS_KYERO_XML_VERSON_NOT_SUPPORTING'), 'error');
				$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_run");
				return false;
			}
		}
		
		// Check if single property
		$properties = array();
		if (isset($array['property']['id'])) {
			$properties[] = $array['property'];
		} else {
			$properties = $array['property'];
		}

		// set start and end
		$lastK = count($properties);
		$start = $itnr * 300;
		$final = $start + 300 < $lastK ? $start + 300 : $lastK;
		$next  = $itnr + 1;
		
		// Perform
		//foreach($properties as $property) {
		for($k = $start; $k < $final; $k++)
		{
			// property index
			$property = $properties[$k];

			// If this property exist
			$pkid = $property['id'];
			
			// feature
			$features = array();
			
			if (!$rso && isset($property['features']['feature']))
			{
				if(gettype($property['features']['feature']) == "array")
					$features = $property['features']['feature'];
				else
					$features[] = $property['features']['feature'];
			}
			else
			{				
				// Check garage
				if ($property['has_garage'])
				{
					$features[] = 'Garage';
				}
				
				foreach ($property['characteristics'] as $chars)
				{
					foreach ($chars as $char)
					{						
						$FV = array();
						if (key($char['value']) != '0')
						{
							$FV[] = $char['value'];
						}
						else
						{
							$FV = $char['value'];
						}
						
						if ($char['name']['uk'] == 'Setting') // Setting
						{
							foreach ($FV as $v)
							{
								$sttng = ($v['uk'] == 'Town' || $v['uk'] == 'Country') ? ' Setting' : '';

								$features[] = $v['uk'] . $sttng;
							}
						}
						else if ($char['name']['uk'] == 'Features') // Features
						{
							foreach ($FV as $v)
							{
								$features[] = $v['uk'];
							}
						}
						else // Rest
						{
							foreach ($FV as $v)
							{
								$features[] = $v['uk'] . ' ' . strtolower($char['name']['uk']);
							}
						}
					} // inner					
				} // outer
			}

			if(!empty($features)) {
				$features = implode("|", $features);
			} else {
				$features = '';
			}
			// feature end
			
			if(isset($property['beds']))
				$beds = intval($property['beds']);
			elseif(isset($property['bed']))
				$beds = intval($property['beds']);
				
			if(isset($property['baths']))
				$baths = intval($property['baths']);
			elseif(isset($property['bath']))
				$baths = intval($property['bath']);
				
			if(isset($property['pool']))
				$pool = intval($property['pool']);
			elseif(isset($property['has_pool']))
				$pool = intval($property['has_pool']);
				
			$row = Table::getInstance('Cronprops','OsGh4uTable');
			$row->id = 0;
			$row->id_cron = $feedObj->id;
			$row->created_date = !$rso ? $property['date'] : $property['last_updated'];
			$row->ref = $feedObj->id . '-' . $pkid . '/';
			
			// category
			if (!$rso)
			{
				if (gettype($property['type']) == "array")
				{
					$row->category = implode(',', $property['type']);
				}
				else
				{
					if($version == 3)
					{
						$row->category = $property['type'];
					}
					else
					{
						$row->category = $property['type'][self::getPrefixDefaultLanguage()];
						if($translatable) {
							foreach ($languages as $language) {
								if($language->sef == self::getPrefixDefaultLanguage())
									continue;
									
								$db->setQuery('SHOW columns FROM #__gh4u_cron_properties WHERE Field = "category_'.$language->sef.'"');
								$db->execute();
								if(!$db->getNumRows()) {
									$db->setQuery('ALTER TABLE #__gh4u_cron_properties ADD category_'.$language->sef.' varchar(255)');
									$db->execute();
								}
								
								if (isset($property['type'][$language->sef])) {
									$row->{'category_'.$language->sef} = $property['type'][$language->sef];
								}
							}
						}
					}
				}
			}
			else
			{
				$ecat = $property['type']['uk'];
				$ecat .= isset($property['subtype']['uk']) ? ' ' . $property['subtype']['uk'] : '';
				
				$row->category = $ecat;
			} // category end
			
			$row->new_build = !$rso ? intval($property['new_build']) : 0;
			$row->price = $property['price'];
			$row->curr = $property['currency'];
			$row->price_freq = !$rso ? $property['price_freq'] : 'sale';
			$row->city = gettype($property['town']) == "array" ? "" : trim($property['town']);
			$row->state = gettype($property['province']) == "array" ? "" : trim($property['province']);
			$row->postcode = !$rso ? $property['postcode'] : $property['cp'];
			$row->lat_add = !$rso ? str_replace(',', '.', $property['location']['latitude']) : '';
			$row->long_add = !$rso ? str_replace(',', '.', $property['location']['longitude']) : '';
			$row->beds = $beds;
			$row->baths = $baths;
			$row->pool = $pool;
			//$row->plot = $version == 3 ? $property['surface_area']['plot'] : $property['surface_area']['plot'];
			//$row->built = $version == 3 ? $property['surface_area']['built'] : $property['surface_area']['built'];
			$row->plot = $property['surface_area']['plot'];
			$row->built = $property['surface_area']['built'];
			$row->consumption = !$rso ? $property['energy_rating']['consumption'] : '';
			$row->emission = !$rso ? $property['energy_rating']['emissions'] : '';
			$row->notes = !$rso ? $property['notes'] . ' ' : '';
			$row->notes .= "Originating agent reference: " . $property['ref'];
			$row->features = $features;
			$row->location_detail = !$rso ? $property['location_detail'] : '';
			
			if (!$rso)
			{
				$row->description = $property['desc'][self::getPrefixDefaultLanguage()];
				if($translatable){
					foreach ($languages as $language) {
						if($language->sef == self::getPrefixDefaultLanguage())
							continue;
						
						$db->setQuery('SHOW columns FROM #__gh4u_cron_properties WHERE Field = "description_'.$language->sef.'"');
						$db->execute();
						if(!$db->getNumRows()) {
							$db->setQuery('ALTER TABLE #__gh4u_cron_properties ADD description_'.$language->sef.' text');
							$db->execute();
						}
						
						if (isset($property['desc'][$language->sef])) {
							$row->{'description_'.$language->sef} = $property['desc'][$language->sef];
						}
					}
				}
			}
			else
			{
				$row->description = $property['description']['uk'];
			}
			
			$row->store();
			$pcid = $db->insertID();
			
			////if(isset($property['images']['image']['url'])) {
			if (array_key_exists('url', $property['images']['image'])) {
				$photo = $property['images']['image'];
				$photoObj = Table::getInstance('Cronpics','OsGh4uTable');
				$photoObj->id = 0;
				$photoObj->pcid = $pcid;
				$photoObj->id_cron = $feedObj->id;
				
				if (gettype($photo['url']) == "array") continue;
				
				$url = trim($photo['url']);
				/*if(strpos($url,"?") !== false){
					$url = explode("?",$url);
					$url = $url[0];
				}*/
				$photoObj->image = urldecode($url);
				$photoObj->ordering = 1;
				$photoObj->store();
			} elseif(isset($property['images']['image'])) {
				$photos = $property['images']['image'];
				$i = 0;
				foreach ($photos as $photo){
					$i++;
					$photoObj = Table::getInstance('Cronpics','OsGh4uTable');
					$photoObj->id = 0;
					$photoObj->pcid = $pcid;
					$photoObj->id_cron = $feedObj->id;
					$url = trim($photo['url']);
					/*if(strpos($url,"?") !== false){
						$url = explode("?",$url);
						$url = $url[0];
					}*/
					$photoObj->image = urldecode($url);
					$photoObj->ordering = $i;
					$photoObj->store();
				}
			}

		} // main foreach loop

		// where to go
		if ($final == $lastK)
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_complete&id_cron=".$feedObj->id);
		else
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_predelay&id=".$feedObj->id.'&itnr='.$next);
	}
	
	/*
	* Import to Main DB
	*/
	static function processingImport() {
		global $mainframe, $jinput;
		$db = Factory::getDbo();
	
		$id_cron = $jinput->getInt('id', 0);
		if(!$id_cron)
		{
			$mainframe->enqueueMessage(Text::_('OS_CRONS_IMPORT_PROBLEM'), 'error');
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_run");
		}
			
		$log = $jinput->getInt('log', 0);
		if(!$log) {
			$db->setQuery('INSERT INTO #__gh4u_feeds_log(id, id_cron, log_added, log_edited, log_deleted, run_by, run_time) VALUES(NULL, '.$id_cron.', 0, 0, 0, 0, "'.date('Y-m-d H:i:s').'")');
			$db->execute();
			$log = $db->insertID();
		}
			
		$db->setQuery('SELECT * FROM #__gh4u_crons WHERE id = '.$id_cron);
		$item = $db->loadObject();
		
		$db->setQuery('SELECT * FROM #__gh4u_cron_properties WHERE checked = 0 AND imported = 0 AND id_cron = '.$item->id.' LIMIT 1');
		$properties = $db->loadObjectList();
		
		if(count($properties) > 0) {
			foreach($properties as $property) {
				$db->setQuery('SELECT * FROM #__gh4u_cron_photos WHERE pcid = '.$property->id);
				$photos = $db->loadObjectList();
				$result = self::processingImportOneProperty($item, $property, $photos, $log);
			}
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_delay&id=".$id_cron."&log=".$log);
		} else {
 			$db->setQuery('SELECT ref FROM #__gh4u_cron_properties WHERE id_cron = '.$id_cron);
			$refColumn = $db->loadColumn();
		
			$db->setQuery('SELECT id, ref FROM #__osrs_properties WHERE ref LIKE "'.$id_cron.'-%" AND isSold != 1');
			$thisCronProps = $db->loadObjectList();
			$id_props = array();
			foreach($thisCronProps as $thisCronProp) {
				$strings = explode('/', $thisCronProp->ref);
				$string = $strings['0'] . '/';
				if(!in_array($string, $refColumn))
					$id_props[] = $thisCronProp->id;
			}
			$log_deleted = count($id_props);			
			
			if($log_deleted) {
				$db->setQuery('SELECT id FROM #__osrs_types WHERE type_name LIKE "Sold" OR type_name LIKE "sold"');
				$db->execute();
				$type_found = $db->getNumRows();
				if($type_found)
					$type_id = $db->loadResult();
				else
					$type_id = 0;
				
				$db->setQuery('UPDATE #__osrs_properties SET pro_type = '.$type_id.', isSold = 1, soldOn = "'.date('Y-m-d').'" WHERE id IN( '.implode(',', $id_props).')');
				$db->execute();
			}
			
			$db->setQuery('UPDATE #__gh4u_feeds_log SET log_deleted = '.$log_deleted.' WHERE id = '.$log);
			$db->execute();
			
			$db->setQuery('SELECT * FROM #__gh4u_feeds_log WHERE id = '.$log);
			$feedLog = $db->loadObject();
			$messages = 'Added: ' . $feedLog->log_added . ', Edited: ' . $feedLog->log_edited . ', Changed to Sold: ' . $feedLog->log_deleted;
			$mainframe->enqueueMessage($messages);
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=crons_history");
		}
	}
	
	/*
	* Delay before continue
	*/
	static function delayFunc() {
		global $mainframe, $jinput;
    	$id = $jinput->getInt('id');
    	$log = $jinput->getInt('log');
		
		$db = Factory::getDbo();
		$query = $db->getQuery(true);
		$db->setQuery('SELECT count(id) FROM #__gh4u_cron_properties WHERE checked = 1 AND imported = 1 AND id_cron = '.$id);
		$imported = $db->loadResult();
		$db->setQuery('SELECT count(id) FROM #__gh4u_cron_properties WHERE checked = 1 AND imported = 0 AND id_cron = '.$id);
		$errors = $db->loadResult();
		$db->setQuery('SELECT count(id) FROM #__gh4u_cron_properties WHERE id_cron = '.$id);
		$total = $db->loadResult();
		?>
    	<div class="row-fluid">
    		<div class="span12">
    			<center>
    				<h2 style="color:red;">
    					<?php echo Text::_('OS_PROCESSING_PLEASE_DO_NOT_CLOSE_BROWSER_UNTIL_COMPLETE');?>...
    				</h2>
					<h3 style="color:green;">
						<?php echo 'Completed: '.$imported.', <span style="color:red;">Not Added: '.$errors.'</span>, Total property of '.$total; ?>
					</h3>
    			</center>
    		</div>
    	</div>
    	<meta http-equiv="refresh" content="0;URL=<?php echo Uri::base()."index.php?option=com_gh4uosimport&task=crons_processing&id=".$id."&log=".$log; ?>" />
    	<?php
	}
	
	/*
	* Import single property
	*/
	static function processingImportOneProperty($item, $property, $photos, $log) {
		global $mainframe, $languages, $configClass;
		$translatable = Multilanguage::isEnabled() && count($languages);
		$db = Factory::getDbo();
		
		$datetime = explode(' ', trim($property->created_date));
		$date = $datetime['0'];
		$db->setQuery('SELECT * FROM #__osrs_properties WHERE ref LIKE "'.$property->ref.'%" LIMIT 1');
		$db->execute();
		$num_rows = $db->getNumRows();
		
		$editProp = 0;
		if($num_rows > 0) {
			$curr_prop = $db->loadObject();
			if($date == $curr_prop->created) {
				$db->setQuery('UPDATE #__osrs_properties SET modified = "'.date('Y-m-d').'" WHERE id = '.$curr_prop->id);
				$db->execute();
				$db->setQuery('UPDATE #__gh4u_cron_properties SET imported = 1, checked = 1 WHERE id = '.$property->id);
				$db->execute();
				return true;
			} else {
				$editProp = 1;
			}
		}

		include_once(JPATH_ROOT. '/components/com_osproperty/helpers/googlemap.lib.php');
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/amenities.php');
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/photo.php');
		
		//check state
		$db->setQuery("SELECT id FROM #__osrs_states WHERE country_id = '".$item->country_id."' AND state_name LIKE ".$db->quote(trim($property->state))." LIMIT 1");
		$db->execute();
		$state_id = $db->getNumRows() ? $db->loadResult() : 0;
		
		//check city
		$db->setQuery("SELECT id FROM #__osrs_cities WHERE country_id = ".$item->country_id." AND city LIKE ".$db->quote(trim($property->city))." AND state_id = ".$state_id." LIMIT 1");
		$db->execute();
		$city_id = $db->getNumRows() ? $db->loadResult() : 0;

		// Check existance of state/city
		if($city_id == 0 || $state_id == 0) {
			$stateCity = self::getScmap($property->state, $property->city, 1);
			
			if ($stateCity) { // mapped
				$state_id = $stateCity->lstate;
				$city_id = $stateCity->lcity;
			} else { // not mapped
				$stateCity = self::getScmap($property->state, $property->city, 0);
				
				if (!$stateCity) {
					$scdata = new stdClass();
					$scdata->id = 0;
					$scdata->id_cron = $item->id;
					$scdata->rstate = $property->state ? $property->state : "";
					$scdata->rcity = $property->city ? $property->city : "";
					$scdata->lstate = $state_id;
					$scdata->lcity = $city_id;
					$scdata->mapped = 0;
					$result = $db->insertObject('#__gh4u_scmaps', $scdata);
				}
				
				// checked
				$db->setQuery('UPDATE #__gh4u_cron_properties SET checked = 1, imported = 0 WHERE id = '.$property->id);
				$db->execute();
				
				return false;
			}
		}
		
		//check category
		$f_categories	= explode(',', trim($property->category));
		$f_cateIDs		= array();
		foreach ($f_categories as $f_category)
		{
			$db->setQuery('SELECT osrs_map FROM #__gh4u_maps WHERE id_cron = ' . $item->id . ' AND feed_cat = "' . $f_category . '" LIMIT 1');
			$db->execute();
			$num = $db->getNumRows();
			
			if($num) { // If Mapped
				$f_cateIDs[] = $db->loadResult();
			} else {
				$db->setQuery('SELECT id FROM #__osrs_categories WHERE category_name LIKE "' . $f_category . '" LIMIT 1');
				$db->execute();
				$count = $db->getNumRows();
				
				if(!$count) { // Category not exist
					include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/category.php');
					$row = Table::getInstance('Category','OspropertyTable');
					$row->id = 0;
					$row->parent_id = 0;
					$row->ordering = 1;
					$row->category_name =  $f_category;
					if($translatable){
						foreach($languages as $language){
							if($language->sef == self::getPrefixDefaultLanguage())
								continue;
						
							if($f_category.'_'.$language->sef != ""){
								$row->{'category_name_'.$language->sef} = $property->{'category_'.$language->sef};
							}else{
								$row->{'category_name_'.$language->sef} = $property->category;
							}
						}
					}
					$row->store();
					$f_cateIDs[] = $db->insertID();
				} else {
					$f_cateIDs[] = $db->loadResult();
				}
			}
		}
		
		//currency
		if($property->curr != "") {
			$db->setQuery("SELECT id FROM #__osrs_currencies WHERE currency_code LIKE '".$property->curr."'");
			$curr = $db->loadResult();
		} else {
			$curr = $configClass['general_currency_default'];
		}
		
		//agent
		$db->setQuery("SELECT user_id FROM #__osrs_agents WHERE id = '".$item->agent_id."'");
		$user_id = $db->loadResult();
		
		// Main table
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/property.php');
		$row = Table::getInstance('Property','OspropertyTable');
		$row->id = $editProp ? $curr_prop->id : 0;
		$row->created = $date;
		$row->modified = date('Y-m-d');
		$row->ref = $property->ref;
		
		// Create Title/Name
		$new_name = '';
		if($property->beds != 0)
			$new_name .= $property->beds . ' Bedroom ';
		if($property->baths != 0)
			$new_name .= $property->baths . ' Bathroom ';
		$new_name .= $property->category . ' in ' . $property->city;				
		$row->pro_name = $new_name;
		if($translatable){
			foreach($languages as $language){
				if($language->sef == self::getPrefixDefaultLanguage())
					continue;
					
				$db->setQuery('SHOW columns FROM #__gh4u_cron_properties WHERE Field = "pro_name_'.$language->sef.'"');
				$db->execute();
				if(!$db->getNumRows()) {
					$db->setQuery('ALTER TABLE #__gh4u_cron_properties ADD pro_name_'.$language->sef.' varchar(255)');
					$db->execute();
				}
			
				$row->{'pro_name_'.$language->sef} = $new_name;
			}
		}

		$row->agent_id = $item->agent_id;
		$row->price = trim($property->price);
		$row->curr = $curr;
		$row->isSold = 2;
		$row->publish_down = '0000-00-00';
		if (!$editProp) $row->publish_up = date('Y-m-d');
		
		// MVB added made changes in this section
		////$twosent = self::tease($property->description);
		////$row->pro_small_desc = $twosent;
		$row->pro_full_desc = $property->description;
		// END MVB addition
		
		if($translatable) {
			foreach($languages as $language){
				if($language->sef == self::getPrefixDefaultLanguage())
					continue;
					
				$db->setQuery('SHOW columns FROM #__osrs_properties WHERE Field = "pro_full_desc_'.$language->sef.'"');
				$db->execute();
				if(!$db->getNumRows()) {
					$db->setQuery('ALTER TABLE #__osrs_properties ADD pro_full_desc_'.$language->sef.' text');
					$db->execute();
				}
				
				$db->setQuery('SHOW columns FROM #__osrs_properties WHERE Field = "pro_small_desc_'.$language->sef.'"');
				$db->execute();
				if(!$db->getNumRows()) {
					$db->setQuery('ALTER TABLE #__osrs_properties ADD pro_small_desc_'.$language->sef.' text');
					$db->execute();
				}
				
				////$twosents = self::tease($property->{'description_'.$language->sef});
				////$row->{'pro_small_desc_'.$language->sef} = $twosents;			
				$row->{'pro_full_desc_'.$language->sef} = $property->{'description_'.$language->sef};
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
		$row->address = $property->location_detail == null ? $address : $property->location_detail.' ';
		$row->state = $state_id;
		$row->city = $city_id;
		$row->country = $item->country_id;
		$row->postcode = $property->postcode;
		$row->show_address = 1;
		$row->metadesc = substr($property->description, 0, 255);
		$row->created_by = $user_id;
		$row->modified_by = $user_id;
		$row->access = 0;
		$row->published = $property->price_freq == "sold" ? 0 : 1;
		$row->approved = 1;
		$row->bed_room = $property->beds;
		$row->bath_room = $property->baths;
		$row->floor_area_total = $property->built;
		$row->lot_size = $property->plot;
		if($property->price_freq == "week"){
			$row->rent_time = "OS_PER_WEEK";
			$row->pro_type = $item->pro_type;
		}elseif($property->price_freq == "month"){
			$row->rent_time = "OS_PER_MONTH";
			$row->pro_type = $item->pro_type;
		}else{
			$row->pro_type = $property->price_freq == "sold" ? 5 : $item->sale_property_type;
		}
		
		$consumption = $property->consumption;
		$emission = $property->emission;
		$db->setQuery("Select fieldvalue from #__osrs_configuration where fieldname like 'running_costs_".strtoupper($consumption)."'");
		$energy = $db->loadResult();
		$row->energy = $energy;
		$db->setQuery("Select fieldvalue from #__osrs_configuration where fieldname like 'co2_emissions_".strtoupper($emission)."'");
		$climate = $db->loadResult();
		$row->climate = $climate;
		
		$db->setQuery('UPDATE #__gh4u_cron_properties SET checked = 1 WHERE id = '.$property->id);
		$db->execute();
		
		// Set default values
		$row->square_feet = 0;
		$row->pro_pdf_file1 = "";
		$row->pro_pdf_file2 = "";
		$row->pro_pdf_file3 = "";
		$row->pro_pdf_file4 = "";
		$row->pro_pdf_file5 = "";
		$row->pro_pdf_file6 = "";
		$row->pro_pdf_file7 = "";
		$row->pro_pdf_file8 = "";
		$row->pro_pdf_file9 = "";
		
		if($row->store(true)) {
			$pid = $editProp ? $curr_prop->id : $db->insertID();

			$new_ref = $property->ref . $pid;
			$db->setQuery("Update #__osrs_properties set ref ='".$new_ref."' where id = ".$pid);
			$db->execute();

			$db->setQuery('UPDATE #__gh4u_cron_properties SET imported = 1 WHERE id = '.$property->id);
			$db->execute();
			
			// Main categories
			if($editProp)
			{
				if (count($f_cateIDs) == 1) // Single cat
				{
					$db->setQuery('UPDATE #__osrs_property_categories SET category_id = '.$f_cateIDs['0'].' WHERE pid = '.$pid);
					$db->execute();
				}
				else // Multiple cat
				{
					$query = $db->getQuery(true);
					$query
						->delete($db->quoteName('#__osrs_property_categories'))
						->where($db->quoteName('pid') . ' = ' . $pid);
						
					$db->setQuery($query);
					$db->execute();
					
					self::updateCategories($f_cateIDs, $pid);
				}
			}
			else // new prop insert only
			{
				self::updateCategories($f_cateIDs, $pid);
			}
			
			OspropertyProperties::setexpired($option, $pid);
			
			//update sef
			$pro_alias = OSPHelper::generateAlias('property', $pid, $row->pro_alias);
			$db->setQuery("Update #__osrs_properties set pro_alias  = ".$db->quote($pro_alias)." where id = '$pid'");
			$db->execute();
			if($translatable) {
				foreach($languages as $language) {
					if($language->sef == self::getPrefixDefaultLanguage())
						continue;
					
					$pro_alias = OSPHelper::generateAlias('property',$pid,$row->{'pro_alias_'.$language->sef});
					$db->setQuery("Update #__osrs_properties set pro_alias_".$language->sef."  = ".$db->quote($pro_alias)." where id = '$pid'");
					$db->execute();
				}
			}
			
			// Special cat id: New build
			$db->setQuery('SELECT id FROM #__osrs_categories WHERE LOWER(category_name) LIKE "new_build" OR LOWER(category_name) LIKE "new build" LIMIT 1');
			$db->execute();
			if($db->getNumRows()) {
				$nb_cat_id = $db->loadResult();
			} else {
				include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/category.php');
				$row = Table::getInstance('Category','OspropertyTable');
				$row->id = 0;
				$row->parent_id = 0;
				$row->ordering = 1;
				$row->category_name =  'New Build';
				if($translatable){
					foreach($languages as $language){
						if($language->sef == self::getPrefixDefaultLanguage())
							continue;
					
						if($property->{'category_'.$language->sef} != ""){
							$row->{'category_name_'.$language->sef} = 'New Build';
						}else{
							$row->{'category_name_'.$language->sef} = 'New Build';
						}
					}
				}
				$row->store();
				$nb_cat_id = $db->insertID();
			}
			
			// Add custom field new build
			if($property->new_build) {
				$db->setQuery('SELECT id FROM #__osrs_extra_fields WHERE LOWER(field_name) LIKE "newbuild" OR LOWER(field_name) LIKE "new_build" OR LOWER(field_name) LIKE "new build"');
				$db->execute();
				if($db->getNumRows()) {
					$fid = $db->loadResult();
					
					$db->setQuery('SELECT id FROM #__osrs_extra_field_options WHERE field_id = '.$fid.' AND (field_option = "Yes" OR field_option = "yes") LIMIT 1');
					$oid = $db->loadResult();
					
					$db->setQuery('SELECT id FROM #__osrs_property_field_opt_value WHERE pid = '.$pid.' AND fid = '.$fid.' LIMIT 1');
					$db->execute();
					$ospfov_id = $db->getNumRows();
					
					$ospfov = new stdClass();
					$ospfov->id = $ospfov_id ? $ospfov_id : 0;
					$ospfov->pid = $pid;
					$ospfov->fid = $fid;
					$ospfov->oid = $oid;print_r($ospfov);
					
					$ret = $ospfov_id ? $db->updateObject('#__osrs_property_field_opt_value', $ospfov, 'id') : $db->insertObject('#__osrs_property_field_opt_value', $ospfov);
				}
								
				// New Build: if exist as cat, new or edit
				$db->setQuery('SELECT id FROM #__osrs_property_categories WHERE pid = '.$pid.' AND category_id = '.$nb_cat_id);
				$db->execute();
				if (!$db->getNumRows()) {
					$db->setQuery('INSERT INTO #__osrs_property_categories(id, pid, category_id) VALUES(NULL, '.$pid.', '.$nb_cat_id.')');
					$db->execute();
				}
			} else {
				if ($editProp) {
					$db->setQuery('DELETE FROM #__osrs_property_categories WHERE pid = '.$pid.' AND category_id = '.$nb_cat_id);
					$db->execute();
				}
			}
			
			//add features
			if($property->features != "") {
				$featureArr = explode("|",$property->features);
				foreach($featureArr as $feature){
					if($feature != "") {
						$db->setQuery('Select count(id) from #__osrs_amenities where amenities like "'.$feature.'"');
						$count = $db->loadResult();
						if($count == 0){
							$amenity = Table::getInstance('Amenities','OspropertyTable');
							$amenity->id = 0;
							$amenity->amenities = $feature;
							$amenity->published = 1;
							if($translatable) {
								foreach ($languages as $language) {
									if($language->sef == self::getPrefixDefaultLanguage())
										continue;
										
									$db->setQuery('SHOW columns FROM #__osrs_amenities WHERE Field = "amenities_'.$language->sef.'"');
									$db->execute();
									if(!$db->getNumRows()) {
										$db->setQuery('ALTER TABLE #__osrs_amenities ADD amenities_'.$language->sef.' varchar(255)');
										$db->execute();
									}
								
									$amenity->{'amenities_'.$language->sef}	 = $feature;
								}
							}
							$amenity->store();
							$amen_id = $db->insertID();
						} else {
							$db->setQuery('Select id from #__osrs_amenities where amenities like "'.$feature.'"');
							$amen_id = $db->loadResult();
						}
						$db->setQuery("Insert into #__osrs_property_amenities (id,pro_id,amen_id) values (NULL,'$pid','$amen_id')");
						$db->execute();
					}
				}
			}
			
			// Pool field, if found
			$db->setQuery('SELECT id FROM #__osrs_extra_fields WHERE field_name LIKE "pool%" AND published = 1 LIMIT 1');
			$db->execute();
			if($db->getNumRows()) {
				$pfid = $db->loadResult();
				
				// Get opt value
				$db->setQuery('SELECT id FROM #__osrs_extra_field_options WHERE field_id = '.$pfid.' AND LOWER(field_option) = "yes" LIMIT 1');
				$db->execute();
				if($db->getNumRows()) {
					$pop = $db->loadResult();
					
					// Assign the value
					if($property->pool) {
						$db->setQuery('SELECT id FROM #__osrs_property_field_opt_value WHERE pid = '.$pid.' AND fid = '.$pfid.' LIMIT 1');
						$db->execute();
						$found = $db->getNumRows();
							
						$ospfop = new stdClass();
						$ospfop->id = $found ? $db->loadResult() : 0;
						$ospfop->pid = $pid;
						$ospfop->fid = $pfid;
						$ospfop->oid = $pop;
						
						if ($found)
							$db->updateObject('#__osrs_property_field_opt_value', $ospfop, 'id');
						else
							$db->insertObject('#__osrs_property_field_opt_value', $ospfop);
							
						//$ret = $db->getNumRows() ? $db->updateObject('#__osrs_property_field_opt_value', $ospfop, 'id') : $db->insertObject('#__osrs_property_field_opt_value', $ospfop);
					} else {
						if ($editProp) {
							$db->setQuery('DELETE FROM #__osrs_property_field_opt_value WHERE pid = '.$pid.' AND fid = '.$pfid.' LIMIT 1');
							$db->execute();
						}
					}
				}
			}
			
			// Removing Old images in case of edit
			if($editProp) {
				$db->setQuery('DELETE FROM #__osrs_photos WHERE pro_id = '.$pid);
				$result = $db->execute();
				
				$files = glob(JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid);
				foreach($files as $file) {
				  if(is_file($file))
					unlink($file);
				}
				$files = glob(JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS."thumb");
				foreach($files as $file) {
				  if(is_file($file))
					unlink($file);
				}
				$files = glob(JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS."medium");
				foreach($files as $file) {
				  if(is_file($file))
					unlink($file);
				}
			}
			
			// Now, Photo Importing
			if($editProp == 0) {
				Folder::create(JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid);
				Folder::create(JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS."thumb");
				Folder::create(JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS."medium");
			}
			
			File::copy(JPATH_COMPONENT_ADMINISTRATOR.'/index.html',JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS.'index.html');
			File::copy(JPATH_COMPONENT_ADMINISTRATOR.'/index.html',JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS."thumb".DS.'index.html');
			File::copy(JPATH_COMPONENT_ADMINISTRATOR.'/index.html',JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS."medium".DS.'index.html');
			$real_path_picture = JPATH_ROOT.DS."images".DS."osproperty".DS."properties".DS.$pid.DS;
			
			$image_exts = array('jpg', 'jpeg', 'png', 'bmp', 'gif', 'svg');
			
			//import photos
			foreach($photos as $i=>$photo) {
				//get file name
				$photo_name = trim(pathinfo($photo->image,PATHINFO_BASENAME));
				
				if(strpos($photo_name, '?') !== false)
				{
					$thisExt = 'jpg';
					foreach ($image_exts as $imx)
					{
						if(strpos(strtolower($photo->image), $imx) !== false)
						{
							$thisExt = $imx;
							break;
						}
					}
					
					$photo_name = $pid . '_' . md5($i . time()) . '_' . '.' . $thisExt;
				}
				
				if(substr_count($photo->image, 'http') > 1) {
					$photo->image = substr($photo->image, strrpos($photo->image, 'http'));
				}
				
				@$rawImage = file_get_contents($photo->image);
				if($rawImage)
				{
					file_put_contents($real_path_picture . $photo_name, $rawImage);

					$image_available = 1;
				}
				else
				{
					$image_available = 0;
				}
				
				////copy($photo->image, $real_path_picture.$photo_name);
				
				if($image_available == 1) {
					File::copy($real_path_picture . $photo_name, $real_path_picture.'/medium/'.$photo_name);
					File::copy($real_path_picture . $photo_name, $real_path_picture.'/thumb/'.$photo_name);
					//resize pictures
					$medium_width = $configClass['images_large_width'];
				    $medium_height = $configClass['images_large_height'];
				   // copy($original_image_link.DS.$photo['image'],$medium_image_link.DS.$photo['image']);
				    OSPHelper::resizePhoto($real_path_picture.'/medium/'.$photo_name, $medium_width, $medium_height);
					$thumb_width = $configClass['images_thumbnail_width'];
					$thumb_height = $configClass['images_thumbnail_height'];
					//copy($original_image_link.DS.$photo['image'],$thumb_image_link.DS.$photo['image']);
					OSPHelper::resizePhoto($real_path_picture.'/thumb/'.$photo_name, $thumb_width, $thumb_height);
					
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
		}
		$tKey = $editProp ? 'log_edited' : 'log_added';
		$db->setQuery('UPDATE #__gh4u_feeds_log SET '.$tKey.' = '.$tKey.'+1 WHERE id = '.$log);
		$db->execute();
		return true;
	}
	
	/**
	* Insert categories
	*/
	public static function updateCategories($f_cateIDs, $pid)
	{
		$db = Factory::getDbo();
				
		$values = array();
		foreach ($f_cateIDs as $f_cateID)
			$values[] = "(" . $db->quote($pid) . "," . $db->quote($f_cateID) . ")";

		$query  = "INSERT INTO " . $db->quoteName('#__osrs_property_categories');
		$query .= " (" . $db->quoteName('pid') . ", " . $db->quoteName('category_id') . ")";
		$query .= " VALUES " . implode(', ', $values);

		$db->setQuery($query);
		$db->execute();
		
		return true;
	}
	
	/*
	* Check xml version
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
			default:
			break;
		}
	}
	
	/**
	* Get Image from Url
	* @param $link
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
	 * Get front-end default language
	 * @return string
	 */
	public static function getDefaultLanguage() {
		$params = ComponentHelper::getParams('com_languages');
		return $params->get('site', 'en-GB');
	}
	
	public static function getPrefixDefaultLanguage() {
		$default_language = self::getDefaultLanguage();
		$lang = explode("-",$default_language);
		return $lang[0];
	}
	
	public static function getScmap($state, $city, $mapped) {
		$db = Factory::getDbo();
		$db->setQuery("SELECT lstate, lcity FROM #__gh4u_scmaps WHERE rstate LIKE ".$db->quote(trim($state))." AND rcity LIKE ".$db->quote(trim($city))." AND mapped = ".$mapped." LIMIT 1");
		return $db->loadObject();
	}
	
// MVB function added from online posting to trim description to two sentences for small description	
	public static function tease($body) {
		$sentencesToDisplay = 2;
		$nakedBody = preg_replace('/\s+/',' ',strip_tags($body));
		$sentences = preg_split('/(\.|\?|\!)(\s)/',$nakedBody);

		if (count($sentences) <= $sentencesToDisplay)
			return $nakedBody;

		$stopAt = 0;
		foreach ($sentences as $i => $sentence) {
			$stopAt += strlen($sentence);

			if ($i >= $sentencesToDisplay - 1)
				break;
		}

		$stopAt += ($sentencesToDisplay * 2);
		return trim(substr($nakedBody, 0, $stopAt));	
	}
	
	public static function get_url($request_url) {
		$curl_handle = curl_init();
		curl_setopt($curl_handle, CURLOPT_URL, $request_url);
		curl_setopt($curl_handle, CURLOPT_CONNECTTIMEOUT, 0);
		curl_setopt($curl_handle, CURLOPT_TIMEOUT, 0);
		curl_setopt($curl_handle, CURLOPT_SSL_VERIFYPEER, FALSE);
		curl_setopt($curl_handle, CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT']);
		curl_setopt($curl_handle, CURLOPT_FOLLOWLOCATION, 1);
		curl_setopt($curl_handle, CURLOPT_RETURNTRANSFER, TRUE);
		$JsonResponse = curl_exec($curl_handle);
		$http_code = curl_getinfo($curl_handle);
		return($JsonResponse);
	}
	// END MVB Addition
}
?>