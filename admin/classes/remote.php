<?php
// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Uri\Uri;

class OSGh4uRemote{
	/**
	 * Default function
	 *
	 * @param unknown_type $option
	 */
	public static function display($option,$task){
		global $mainframe;
	
		switch ($task){
			case "remote_settings":
				OSGh4uRemote::rightmoveSettings();
			break;
			
			case "remote_save":
				OSGh4uRemote::saveRightmove();
				break;
			
			case "remote_rightmove":
				OSGh4uRemote::rightmoveActions();
			break;
			
			case "remote_rmexport":
				OSGh4uRemote::rightmoveExport();
			break;
			
			case "remote_start":
				HTML_OSGh4uRemote::rightmoveStart();
			break;
			
			case "remote_processing":
				OSGh4uRemote::processingExport();
				break;
				
			case "remote_delay":
				OSGh4uRemote::delayFunc();
				break;
				
			case "remote_rmremove":
				OSGh4uRemote::rightmoveRemove();
			break;
			
			case "remote_dstart":
				HTML_OSGh4uRemote::rightmoveDStart();
			break;
			
			case "remote_dprocessing":
				OSGh4uRemote::processingRemove();
				break;
				
			case "remote_shore":
				OSGh4uRemote::delayDFunc();
				break;
			
			case "remote_getprops":
				OSGh4uRemote::getPropByCat();
			break;
			
			case "remote_rmpremove":
				OSGh4uRemote::rightmovePropertyRemove();
			break;
			
			case "remote_temp":
				OSGh4uRemote::rightmoveTemp();
			break;
		}
	}
	
	/**
	* Show rightmove settings form
	*/
	static function rightmoveSettings() {
		global $mainframe;
		$db = Factory::getDbo();
			
		$db->setQuery("SELECT * FROM #__gh4u_rightmove_setting LIMIT 1");
		$current = self::getRMConfig();
		
		// Export mode
		$options   = array();
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_TEST'));
		$options[] = HTMLHelper::_('select.option','1',Text::_('OS_SELECT_LIVE'));
		$lists['mode'] = HTMLHelper::_('select.genericlist',$options,'mode','class="input-large"','value','text', $current->mode);
	
		HTML_OSGh4uRemote::showRMSettingsForm($lists, $current);
	}
	
	/*
	* Save Config
	*/
	
	static function saveRightmove() {
		global $mainframe, $jinput;
		$db = Factory::getDbo();
		$message = '';
		
		if ($_FILES["pem"]["size"]) {
			$target = JPATH_COMPONENT_ADMINISTRATOR.'/asset/rightmove.pem';
			$done = move_uploaded_file($_FILES["pem"]["tmp_name"], $target);
			$message .= $done ? Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_FILESAVED') : Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_FILENOTSAVED');
		}
	
		$config = new stdClass();
		$config->id = $jinput->getVar('id', '');
		$config->mode = $jinput->getInt('mode', 0);
		$config->network_id = $jinput->getVar('network_id', '');
		$config->branch_id = $jinput->getVar('branch_id', '');
		$config->key_pass = $jinput->getVar('key_pass', '');
		$result = $db->updateObject('#__gh4u_rightmove_setting', $config, 'id');
		
		$message .= $result ? Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_SAVED') : Text::_('COM_GH4UOSIMPORT_RIGHTMOVE_NOTSAVED');
		$mainframe->enqueueMessage($message);
		
		$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_settings");
	}
	
	/**
	* Show rightmove action
	*/
	static function rightmoveActions() {
		global $mainframe;
		$db = Factory::getDbo();
		
		$db->setQuery('SELECT id AS value, title AS text FROM #__gh4u_config_export ORDER BY title');
		$rows = $db->loadObjectList();
		
		// xml export setting list
		$options   = array();
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_EXPORT_SCHEMA'));
		$options   = array_merge($options, $rows);
		$lists['schema'] = HTMLHelper::_('select.genericlist',$options,'schema','class="input-large"','value','text');
		
		// xml remove setting list
		$options   = array();
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_REMOVE_SCHEMA'));
		$options   = array_merge($options, $rows);
		$lists['remove'] = HTMLHelper::_('select.genericlist',$options,'remove','class="input-large"','value','text');
		
		// OS Category List
		$db->setQuery('SELECT id AS value, category_name AS text FROM #__osrs_categories WHERE published = 1 ORDER BY category_name');
		$rows = $db->loadObjectList();
		$options   = array();
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_CATEGORY'));
		$options   = array_merge($options, $rows);
		$lists['cats'] = HTMLHelper::_('select.genericlist',$options,'catid','class="input-large"','value','text');
		
		// Property
		$options   = array();
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_PROPERTY'));
		$lists['prop'] = HTMLHelper::_('select.genericlist',$options,'pro_id','class="input-large"','value','text');
		
		// Removal reason
		$options   = array();
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_REASON'));
		$options[] = HTMLHelper::_('select.option','7','Sold by Us');
		$options[] = HTMLHelper::_('select.option','8','Sold by Another Agent');
		$options[] = HTMLHelper::_('select.option','9','Withdrawn from Market');
		$options[] = HTMLHelper::_('select.option','10','Lost Instruction');
		$options[] = HTMLHelper::_('select.option','11','Removed');
		$options[] = HTMLHelper::_('select.option','12','Let by Us');
		$lists['reason'] = HTMLHelper::_('select.genericlist',$options,'reason','class="input-large"','value','text');
	
		HTML_OSGh4uRemote::showRMActions($lists);
	}
	
	/**
	 * rightmove export
	*/
	static function rightmoveExport() {
		global $mainframe, $jinput;		
		$db = Factory::getDbo();
		
		$path = Uri::root() . 'images/osproperty/properties/';
		$pemPath = JPATH_COMPONENT_ADMINISTRATOR . '/asset/rightmove.pem';
		$eid = $jinput->getInt('eid', 0);
		
		if (!file_exists($pemPath)) {
			$mainframe->enqueueMessage(Text::_('OS_CRONS_RMEXPORT_NO_LICENSE_FILE'), "error");
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_settings");
		}
		
		if (!$eid) {
			$mainframe->enqueueMessage(Text::_('OS_CRONS_RMEXPORT_NO_EXPORT_SCHEMA'), "error");
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove");
		}
		
		$propIds = self::GetPropertyIds($eid);
		
		if (!count($propIds)) {
			$mainframe->enqueueMessage(Text::_('OS_CRONS_RMEXPORT_NO_OSPROPERTIES'), "error");
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove");
		}
		
		// prepare temp data
		$db->setQuery('DELETE FROM #__gh4u_rmexport_track WHERE etype = 1 AND ide = '.$eid);
		$db->execute();
		
		// Load table
		include_once(JPATH_COMPONENT_ADMINISTRATOR.'/tables/gh4urmetrack.php');
		
		foreach ($propIds as $idp) {
			$row = Table::getInstance('Rmetrack','OsGh4uTable');
			$row->id = 0;
			$row->ide = $eid;
			$row->idp = $idp;
			$row->checked = 1;
			$row->etype = 1;
			$row->store();
		}
		
		// Redirect to start page
		$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_start&eid=".$eid);
	}
	
	/*
	 * Export to RM main controll
	*/
	static function processingExport() {
		global $mainframe, $jinput;
		$db = Factory::getDbo();
	
		$eid = $jinput->getInt('eid', 0);
		if(!$eid)
		{
			$mainframe->enqueueMessage(Text::_('OS_CRONS_RMEXPORT_NO_EXPORT_SCHEMA'), "error");
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove");
		}
			
		$db->setQuery('SELECT idp FROM #__gh4u_rmexport_track WHERE checked = 1 AND etype = 1 AND ide = '.$eid.' LIMIT 1');
		$pid = $db->loadResult();
		
		if ($pid) {
			$property = self::getPropByID($pid);
			
			if ($property) {
				$result = self::processingExportOneProperty($eid, $property);
			} else {
				$db->setQuery('UPDATE #__gh4u_rmexport_track SET checked = 2 WHERE idp = '.$pid.' AND ide = '.$eid.' AND etype = 1');
				$db->execute();
			}

			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_delay&eid=".$eid);
		} else {
			$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE etype = 1 AND ide = '.$eid);
			$total = $db->loadResult();
			$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 0 AND etype = 1 AND ide = '.$eid);
			$exported = $db->loadResult();
			$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 9 AND etype = 1 AND ide = '.$eid);
			$warned = $db->loadResult();
			$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 2 AND etype = 1 AND ide = '.$eid);
			$error = $db->loadResult();
			$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 3 AND etype = 1 AND ide = '.$eid);
			$remote_error = $db->loadResult();
			
			$mainframe->enqueueMessage(Text::sprintf('OS_CRONS_RMEXPORT_EXPORTED_STAT', $total, $exported, $warned, $remote_error, $error));
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove");
		}
	}
	
	/*
	 * Export single property
	*/
	static function processingExportOneProperty($eid, $property) {
		global $mainframe;		
		$db = Factory::getDbo();		
		$rightmove = self::getRMConfig();
		$path = Uri::root() . 'images/osproperty/properties/';
		$pemPath = JPATH_COMPONENT_ADMINISTRATOR . '/asset/rightmove.pem';
		$error = false;
		$failed = array();
		
		// RM OSP Object
		$rosp = new stdClass();
		$rosp->network->network_id = $rightmove->network_id;
		$rosp->branch->branch_id = $rightmove->branch_id;

		// check photo count
		$db->setQuery('SELECT image, image_desc, ordering FROM #__osrs_photos WHERE pro_id = '.$property->id.' ORDER BY ordering ASC');
		$photos = $db->loadObjectList();
		if (count($photos) < 8) {
			$error = true;
			$failed[] = '- Total image below 8.';
		}
		
		// check feature count
		$db->setQuery('SELECT p.amen_id, a.amenities FROM #__osrs_property_amenities AS p INNER JOIN #__osrs_amenities AS a ON a.id = p.amen_id WHERE pro_id = '.$property->id);
		$amens= $db->loadObjectList();
		if (count($amens) < 8) {
			$error = true;
			$failed[] = '- Total features below 8.';
		}
		
		// Check summary char count
		if (strlen($property->pro_small_desc) < 1 || strlen($property->pro_small_desc) > 1000) {
			$error = true;
			$failed[] = '- Summary length below 1 char or over 1000 chars.';
		}
		
		// Check description char count
		if (strlen($property->pro_full_desc) < 1 || strlen($property->pro_full_desc) > 32000) {
			$error = true;
			$failed[] = '- Description length below 1 char or over 32000 chars.';
		}
		
		if ($error) {
			$db->setQuery('UPDATE #__gh4u_rmexport_track SET checked = 2 WHERE idp = '.$property->id.' AND ide = '.$eid.' AND etype = 1');
			$db->execute();
			
			$q = 'SELECT email FROM #__osrs_agents WHERE id = ' . $property->agent_id;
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
			
			$mailer->setSubject('Property ID:'.$property->id.' does not meet RM export');
			$body = '<br/><br/><br/>Hi,<br/><br/>The Property ID: '.$property->id.', Title: <strong>'.$property->pro_name.'</strong> does not meet the below requirements for RightMove export:<br/><br/>'.implode('<br/>', $failed).'<br/><br/>'.$config->get('fromname');
			$mailer->isHtml(true);
			$mailer->Encoding = 'base64';
			$mailer->setBody($body);
			$mailer->Send();
			
			return false;
		}
		
		// property REF
		$pRef = $property->ref;
		if (strpos($pRef, '/') !== false || strpos($pRef, '-') !== false) {
			$pRef = str_replace('/', '_', $pRef);
			$pRef = str_replace('-', '_', $pRef);
		}
		
		// agent ref char count
		$agent_ref = $rightmove->branch_id . '_' . $pRef;
		if (strlen($agent_ref) > 20) {
			$agent_ref = substr($agent_ref, 0, 20);
		}
		
		$rmProp = new stdClass();
		$rmProp->agent_ref = $agent_ref;
		$rmProp->published = $property->published ? true : false;
		
		// Type
		$cat_title = self::getCategoryTitle($property->id, $property->category_id);
		$types = self::getTypesArr();
		$property_type = array_search($cat_title, $types);
		$rmProp->property_type = $property_type ? $property_type : 0;
		
		// os_status, FMO
		$rmProp->os_status = 1; 
		
		// Address object
			$address = new stdClass();
			$address->country_code = $property->country_code;
			$address->region = $property->state_name;
			$address->town_city = $property->pcity;
			$address->latitude = $property->lat_add;
			$address->longitude = $property->long_add;
		$rmProp->address = $address;
		
		// Price information object, FMO = os_price_qualifier
			$price_information = new stdClass();
			$price_information->price = $property->price;
			$price_information->os_price_qualifier = 0;
		$rmProp->price_information = $price_information;
		
		// details object
			$details = new stdClass();
			$details->summary = $property->pro_small_desc;
			$details->description = $property->pro_full_desc;
		
			// features array
			$features = array();
			foreach ($amens as $f=>$amen) {
				$features[] = $amen->amenities;
				if ($f == 9) break;
			}
			$details->features = $features;
			
			$details->bedrooms = $property->bed_room;
			$details->bathrooms = (int)$property->bath_room;
			if (!empty($property->built_on)) $details->year_built = $property->built_on;
			if (!empty($property->floor_area_total)) {
				$details->internal_area = $property->floor_area_total;
				$details->internal_area_unit = 2;
			}
			if ($property->lot_size > 0) {
				$details->land_area = $property->lot_size;
				$details->land_area_unit = 2;
			}
			if (!empty($property->number_of_floors)) $details->floors = $property->number_of_floors;
			$details->private_pool = !empty($property->foid) ? true : false;
			
		$rmProp->details = $details;
		
		// new_home
		$rmProp->new_home = !empty($property->fobid) ? true : false;
		
		// Create, modify
		$rmProp->create_date = date('d-m-Y H:i:s', strtotime($property->created)+36000);
		$rmProp->update_date = date('d-m-Y H:i:s', strtotime($property->modified)+39600);
		
		// media
		$media = array();
		foreach ($photos as $photo) {
			$m = new stdClass();
			$m->media_type = 1;
			$m->media_url = $path . $property->id . '/' . $photo->image;
			if (!empty($photo->image_desc)) $m->caption = $photo->image_desc;
			$m->sort_order = $photo->ordering;
			
			$media[] = $m;
		}
		$rmProp->media = $media;

		// prepare for export
		if ((int)$rightmove->mode)
			$url = "https://adfapi.rightmove.co.uk/v1/property/overseassendpropertydetails/";
		else
			$url = "https://adfapi.adftest.rightmove.com/v1/property/overseassendpropertydetails/";
		
		$rosp->property = $rmProp;
		$json_data = json_encode($rosp);
		
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_SSLCERTTYPE, "PEM");
		curl_setopt($ch, CURLOPT_SSLCERT, $pemPath);
		curl_setopt($ch, CURLOPT_SSLCERTPASSWD, $rightmove->key_pass);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, True);
		curl_setopt($ch, CURLOPT_POST, True);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
		curl_setopt($ch, CURLOPT_VERBOSE, true);
		$str = curl_exec($ch);
		
		curl_close($ch);
		
		$res = json_decode($str);
		
		if ($res->success) {
			$checked = count($res->warnings) ? 9 : 0;
			
			$db->setQuery('UPDATE #__gh4u_rmexport_track SET checked = '.$checked.' WHERE idp = '.$property->id.' AND ide = '.$eid.' AND etype = 1');
			$db->execute();
			
			return true;
		} else {
			$db->setQuery('UPDATE #__gh4u_rmexport_track SET checked = 3 WHERE idp = '.$property->id.' AND ide = '.$eid.' AND etype = 1');
			$db->execute();
			
			return false;
		}
		
		return true;
	}
	
	/*
	 * Delay before continue
	*/
	static function delayFunc() {
		global $mainframe, $jinput;
    	$eid = $jinput->getInt('eid');
		
		$db = Factory::getDbo();
		$query = $db->getQuery(true);
		$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE etype = 1 AND ide = '.$eid);
		$total = $db->loadResult();
		$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 0 AND etype = 1 AND ide = '.$eid);
		$exported = $db->loadResult();
		$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 9 AND etype = 1 AND ide = '.$eid);
		$warned = $db->loadResult();
		$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 2 AND etype = 1 AND ide = '.$eid);
		$error = $db->loadResult();
		$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 3 AND etype = 1 AND ide = '.$eid);
		$remote_error = $db->loadResult();
		?>
    	<div class="row-fluid">
    		<div class="span12">
    			<center>
    				<h2 style="color:red;">
    					<?php echo Text::_('OS_CRONS_RMEXPORT_EXPORT_NOTICE');?>...
    				</h2>
					<h3 style="color:green;">
						<?php echo 'Total properties '.$total.',<br/> Successfully Exported: '.$exported.',<br/> Exported but has Warning: '.$warned.',<br/> Failed on Export: '.$remote_error.',<br/> Disqualified: '.$error; ?>
					</h3>
    			</center>
    		</div>
    	</div>
    	<meta http-equiv="refresh" content="0;URL=<?php echo Uri::base()."index.php?option=com_gh4uosimport&task=remote_processing&eid=".$eid; ?>" />
    	<?php
	}
	
	/**
	* rightmove types
	*/
	private static function getTypesArr()
	{
		$types = array();
		$types["0"] = "Not Specified";
		$types["1"] = "Terraced House";
		$types["2"] = "End of terrace house";
		$types["3"] = "Semi-detached house";
		$types["4"] = "Detached house";
		$types["5"] = "Mews house";
		$types["6"] = "Cluster house";
		$types["7"] = "Ground floor flat";
		$types["8"] = "Flat";
		$types["9"] = "Studio flat";
		$types["10"] = "Ground floor maisonette";
		$types["11"] = "Maisonette";
		$types["12"] = "Bungalow";
		$types["13"] = "Terraced bungalow";
		$types["14"] = "Semi-detached bungalow";
		$types["15"] = "Detached bungalow";
		$types["16"] = "Mobile home";
		$types["20"] = "Land (Residential)";
		$types["21"] = "Link detached house";
		$types["22"] = "Town house";
		$types["23"] = "Cottage";
		$types["24"] = "Chalet";
		$types["25"] = "Character Property";
		$types["26"] = "House (unspecified)";
		$types["27"] = "Villa";
		$types["28"] = "Apartment";
		$types["29"] = "Penthouse";
		$types["30"] = "Finca";
		$types["43"] = "Barn Conversion";
		$types["44"] = "Serviced apartment";
		$types["45"] = "Parking";
		$types["46"] = "Sheltered Housing";
		$types["47"] = "Reteirment property";
		$types["48"] = "House share";
		$types["49"] = "Flat share";
		$types["50"] = "Park home";
		$types["51"] = "Garages";
		$types["52"] = "Farm House";
		$types["53"] = "Equestrian facility";
		$types["56"] = "Duplex";
		$types["59"] = "Triplex";
		$types["62"] = "Longere";
		$types["65"] = "Gite";
		$types["68"] = "Barn";
		$types["71"] = "Trulli";
		$types["74"] = "Mill";
		$types["77"] = "Ruins";
		$types["80"] = "Restaurant";
		$types["83"] = "Cafe";
		$types["86"] = "Mill";
		$types["92"] = "Castle";
		$types["95"] = "Village House";
		$types["101"] = "Cave House";
		$types["104"] = "Cortijo";
		$types["107"] = "Farm Land";
		$types["110"] = "Plot";
		$types["113"] = "Country House";
		$types["116"] = "Stone House";
		$types["117"] = "Caravan";
		$types["118"] = "Lodge";
		$types["119"] = "Log Cabin";
		$types["120"] = "Manor House";
		$types["121"] = "Stately Home";
		$types["125"] = "Off-Plan";
		$types["128"] = "Semi-detached Villa";
		$types["131"] = "Detached Villa";
		$types["134"] = "Bar/Nightclub";
		$types["137"] = "Shop";
		$types["140"] = "Riad";
		$types["141"] = "House Boat";
		$types["142"] = "Hotel Room";
		$types["143"] = "Block of Apartments";
		$types["144"] = "Private Halls";
		$types["178"] = "Office";
		$types["181"] = "Business Park";
		$types["184"] = "Serviced Office";
		$types["187"] = "Retail Property (High Street)";
		$types["190"] = "Retail Property (Out of Town)";
		$types["193"] = "Convenience Store";
		$types["196"] = "Garages";
		$types["199"] = "Hairdresser/Barber Shop";
		$types["202"] = "Hotel";
		$types["205"] = "Petrol Station";
		$types["208"] = "Post Office";
		$types["211"] = "Pub";
		$types["214"] = "Workshop & Retail Space";
		$types["217"] = "Distribution Warehouse";
		$types["220"] = "Factory";
		$types["223"] = "Heavy Industrial";
		$types["226"] = "Industrial Park";
		$types["229"] = "Light Industrial";
		$types["232"] = "Storage";
		$types["235"] = "Showroom";
		$types["238"] = "Warehouse";
		$types["241"] = "Land (Commercial)";
		$types["244"] = "Commercial Development";
		$types["247"] = "Industrial Development";
		$types["250"] = "Residential Development";
		$types["253"] = "Commercial Property";
		$types["256"] = "Data Centre";
		$types["259"] = "Farm";
		$types["262"] = "Healthcare Facility";
		$types["265"] = "Marine Property";
		$types["268"] = "Mixed Use";
		$types["271"] = "Research & Development Facility";
		$types["274"] = "Science Park";
		$types["277"] = "Guest House";
		$types["280"] = "Hospitality";
		$types["283"] = "Leisure Facility";
		$types["298"] = "Takeaway";
		$types["301"] = "Childcare Facility";
		$types["304"] = "Smallholding";
		$types["307"] = "Place of Worship";
		$types["310"] = "Trade Counter";
		$types["511"] = "Coach House";
		$types["512"] = "House of Multiple Occupation";
		$types["535"] = "Sports facilities";
		$types["538"] = "Spa";
		$types["541"] = "Campsite & Holiday Village";
		
		return $types;
	}
	
	/**
	* Get property category title
	*/
	private static function getCategoryTitle($id, $category_id)
	{
		$db = Factory::getDbo();
		
		if (!isset($category_id)) {
			$db->setQuery('SELECT category_id FROM #__osrs_property_categories WHERE pid = '.$id.' LIMIT 1');
			$category_id = $db->loadResult();
		}

		$db->setQuery('SELECT category_name FROM #__osrs_categories WHERE id = '.$category_id);
		return $db->loadResult();
	}
	
	/**
	* ajax rightmove remove
	*/
	static function rightmovePropertyRemove() {
		global $mainframe, $jinput;
		$db = Factory::getDbo();
		$rightmove = self::getRMConfig();
		$path = Uri::root() . 'images/osproperty/properties/';
		$pemPath = JPATH_COMPONENT_ADMINISTRATOR . '/asset/rightmove.pem';
		
		$pro_id = $jinput->getInt('pro_id', 0);
		$reason = $jinput->getInt('reason', 0);
		
		if (!file_exists($pemPath)) {
			$return = array('status'=>0,'msg'=>Text::_('OS_CRONS_RMEXPORT_NO_LICENSE_FILE'));

			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
		
		if (!$reason) {
			$return = array('status'=>0,'msg'=>Text::_('OS_CRONS_RMEXPORT_NO_DELETE_REASON'));

			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
		
		if (!$pro_id) {
			$return = array('status'=>0,'msg'=>Text::_('OS_CRONS_RMEXPORT_NO_OSPROPERTY'));

			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
		
		// Common
		if ((int)$rightmove->mode)
			$url = "https://adfapi.rightmove.co.uk/v1/property/removeproperty/";
		else
			$url = "https://adfapi.adftest.rightmove.com/v1/property/removeproperty/";
		
		// RM OSP Object
		$rosp = new stdClass();
		$rosp->network->network_id = $rightmove->network_id;
		$rosp->branch->branch_id = $rightmove->branch_id;
		$rosp->property->agent_ref = $rightmove->branch_id . '_' . $pro_id;
		$rosp->property->removal_reason = $reason;
		$rosp->property->transaction_date = date("Y-m-d H:i:s");

		$json_data = json_encode($rosp);
		
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url); 
		curl_setopt($ch, CURLOPT_SSLCERTTYPE,"PEM");
		curl_setopt($ch, CURLOPT_SSLCERT, $pemPath);
		curl_setopt($ch, CURLOPT_SSLCERTPASSWD, $rightmove->key_pass);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, True);
		curl_setopt($ch, CURLOPT_POST, True);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
		curl_setopt($ch, CURLOPT_VERBOSE, true);

		$result = curl_exec($ch);
		curl_close($ch);
			
		$msg = json_decode($result);
		if(!$msg->success) {
			$return = array('status'=>0,'msg'=>Text::_('OS_CRONS_RMEXPORT_PROPERTY_RM_NOT_LISTED'));

			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		} else {
			$return = array('status'=>1,'msg'=>Text::_('OS_CRONS_RMEXPORT_PROPERTY_RM_REMOVED'));
				
			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
	}
	
	/**
	* Get Properties
	*/
	private static function GetProperties($eid) {
		global $mainframe;
		$db = Factory::getDbo();		
		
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
		
		// Prepare New Build
		$nb = 0;
		$db->setQuery('SELECT id FROM #__osrs_extra_fields WHERE LOWER(field_name) LIKE "newbuild" OR LOWER(field_name) LIKE "new build" OR LOWER(field_name) LIKE "newb_uild" AND published = 1 LIMIT 1');
		$db->execute();
		if ($db->getNumRows()) {
			$pfid = $db->loadResult();					
			$db->setQuery('SELECT id FROM #__osrs_extra_field_options WHERE field_id = '.$pfid.' AND LOWER(field_option) = "yes" LIMIT 1');
			$db->execute();
			
			if ($db->getNumRows()) {
				$nb = $db->loadResult();
			}
		}
	
		// Initial rule map
		$numerics = array('GT', 'GTE', 'LT', 'LTE');
		$strings = array('C', 'NC', 'E', 'NE');
		$commons = array('EQ', 'NEQ');
		
		// Operator and rule
		$conditions = array('EQ'=>'=', 'NEQ'=>'!=', 'GT'=>'>', 'GTE'=>'>=', 'LT'=>'<', 'LTE'=>'<=', 'C'=>'LIKE', 'NC'=>'NOT LIKE', 'E'=>'IS NULL', ''=>'NOT NULL');
		
		$db->setQuery('SELECT * FROM #__gh4u_config_export WHERE id = '.$eid);
		$config = $db->loadObject();
		
		// Sold Type
		$db->setQuery('SELECT id FROM #__osrs_types WHERE type_name LIKE "Sold" OR type_name LIKE "sold"');
		$db->execute();
		$sold_type_found = $db->getNumRows();
		$sold_type = $sold_type_found ? $db->loadResult() : 0;
		
		// Main query
		$query = 'SELECT p.id, p.pro_name, p.agent_id, p.category_id, p.price, p.pro_small_desc, p.pro_full_desc, ';
		$query .= 'p.pro_type, p.lat_add, p.long_add, p.address, p.province, p.created, p.modified, p.bed_room, ';
		$query .= 'p.bath_room, p.lot_size, p.floor_area_total, p.built_on, p.floor_area_total, p.number_of_floors, ';
		if ($pop) $query .= 'fo.id AS foid, ';
		if ($nb) $query .= 'fob.id AS fobid, ';
		$query .= 'p.published, c.country_code, ct.city AS pcity, s.state_name ';
		$query .= 'FROM #__osrs_properties AS p ';
		$query .= 'INNER JOIN #__osrs_countries AS c ON c.id = p.country ';
		$query .= 'INNER JOIN #__osrs_cities AS ct ON ct.id = p.city ';
		$query .= 'INNER JOIN #__osrs_states AS s ON s.id = ct.state_id ';
		if ($pop) $query .= 'LEFT JOIN #__osrs_property_field_opt_value AS fo ON fo.pid = p.id AND fo.oid = '.$pop.' ';
		if ($pop) $query .= 'LEFT JOIN #__osrs_property_field_opt_value AS fob ON fob.pid = p.id AND fob.oid = '.$nb.' ';
		
		$where = array();
		if($config->pre_ref)
			$where[] = 'p.ref LIKE "'.$config->pre_ref.'%"';
		if(!$config->all_agents)
			$where[] = 'p.agent_id IN('.$config->agent_ids.')';
		if(!$config->pro_type && $config->not_sold_or_all)
			$where[] = $sold_type ? 'p.pro_type != ' . $sold_type : 'p.isSold != 1';
		if($config->pro_type)
			$where[] = 'p.pro_type = ' . $config->pro_type;
		if($config->published)
			$where[] = 'p.published = 1';
		if($config->featured)
			$where[] = 'p.isFeatured = 1';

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
						$where[] = 'p.price '.$conditions[$f_rule].' '.$f_val;
				} else { // All other custom fields
					$f_val = $data['2'];
					$typo = OSGh4uXml::getFieldType($f_id);
					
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
										$where[] = 'p.id IN('.implode(',', $prop_id_arr).')';
									else
										$where[] = 'p.id IN(0)';
								} else {
									$where[] = 'p.id IN(0)';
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
										$where[] = 'p.id IN('.implode(',', $prop_id_arr).')';
									else
										$where[] = 'p.id IN(0)';
							}
							break;
						default:
							$t2_column = OSGh4uXml::getColumnEx($f_id);
							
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
										$where[] = 'p.id IN('.implode(',', $prop_id_arr).')';
									else
										$where[] = 'p.id IN(0)';
							} 
					}
				} // else
			} // custom rull foreach
		}
		
		if($config->categories) {
			$db->setQuery('SELECT pid FROM #__osrs_property_categories WHERE category_id IN('.$config->categories.')');
			$prop_id_arr = $db->loadColumn();
			
			if(count($prop_id_arr))
				$where[] = 'p.id IN('.implode(',', $prop_id_arr).')';
		}				
		
		if(count($where))
			$query .= ' WHERE ' . implode(' AND ', $where);

		$db->setQuery($query);
		return $db->loadObjectList();
	}
	
	/**
	 * Get Single Property Object
	*/
	private static function getPropByID($pid) {
		global $mainframe;
		$db = Factory::getDbo();		
		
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
		
		// Prepare New Build
		$nb = 0;
		$db->setQuery('SELECT id FROM #__osrs_extra_fields WHERE field_name LIKE "newbuild" AND published = 1 LIMIT 1');
		$db->execute();
		if ($db->getNumRows()) {
			$pfid = $db->loadResult();					
			$db->setQuery('SELECT id FROM #__osrs_extra_field_options WHERE field_id = '.$pfid.' AND LOWER(field_option) = "yes" LIMIT 1');
			$db->execute();
			
			if ($db->getNumRows()) {
				$nb = $db->loadResult();
			}
		}
		
		// Main query
		$query = 'SELECT p.*, ';
		if ($pop) $query .= 'fo.id AS foid, ';
		if ($nb) $query .= 'fob.id AS fobid, ';
		$query .= 'c.country_code, ct.city AS pcity, s.state_name ';
		$query .= 'FROM #__osrs_properties AS p ';
		$query .= 'INNER JOIN #__osrs_countries AS c ON c.id = p.country ';
		$query .= 'INNER JOIN #__osrs_cities AS ct ON ct.id = p.city ';
		$query .= 'INNER JOIN #__osrs_states AS s ON s.id = ct.state_id ';
		if ($pop) $query .= 'LEFT JOIN #__osrs_property_field_opt_value AS fo ON fo.pid = p.id AND fo.oid = '.$pop.' ';
		if ($nb) $query .= 'LEFT JOIN #__osrs_property_field_opt_value AS fob ON fob.pid = p.id AND fob.oid = '.$nb.' ';
		$query .= ' WHERE p.id = ' . $pid;

		$db->setQuery($query);
		return $db->loadObject();
	}
	
	/**
	 * Get Properties
	*/
	private static function GetPropertyIds($eid) {
		global $mainframe;
		$db = Factory::getDbo();		
		
		// Initial rule map
		$numerics = array('GT', 'GTE', 'LT', 'LTE');
		$strings = array('C', 'NC', 'E', 'NE');
		$commons = array('EQ', 'NEQ');
		
		// Operator and rule
		$conditions = array('EQ'=>'=', 'NEQ'=>'!=', 'GT'=>'>', 'GTE'=>'>=', 'LT'=>'<', 'LTE'=>'<=', 'C'=>'LIKE', 'NC'=>'NOT LIKE', 'E'=>'IS NULL', ''=>'NOT NULL');
		
		$db->setQuery('SELECT * FROM #__gh4u_config_export WHERE id = '.$eid);
		$config = $db->loadObject();
		
		// Sold Type
		$db->setQuery('SELECT id FROM #__osrs_types WHERE type_name LIKE "Sold" OR type_name LIKE "sold"');
		$db->execute();
		$sold_type_found = $db->getNumRows();
		$sold_type = $sold_type_found ? $db->loadResult() : 0;
		
		// Main query
		$query = 'SELECT p.id FROM #__osrs_properties AS p ';
		
		$where = array();
		if($config->pre_ref)
			$where[] = 'p.ref LIKE "'.$config->pre_ref.'%"';
		if(!$config->all_agents)
			$where[] = 'p.agent_id IN('.$config->agent_ids.')';
		if(!$config->pro_type && $config->not_sold_or_all)
			$where[] = $sold_type ? 'p.pro_type != ' . $sold_type : 'p.isSold != 1';
		if($config->pro_type)
			$where[] = 'p.pro_type = ' . $config->pro_type;
		if($config->published)
			$where[] = 'p.published = 1';
		if($config->featured)
			$where[] = 'p.isFeatured = 1';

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
						$where[] = 'p.price '.$conditions[$f_rule].' '.$f_val;
				} else { // All other custom fields
					$f_val = $data['2'];
					$typo = OSGh4uXml::getFieldType($f_id);
					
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
										$where[] = 'p.id IN('.implode(',', $prop_id_arr).')';
									else
										$where[] = 'p.id IN(0)';
								} else {
									$where[] = 'p.id IN(0)';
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
										$where[] = 'p.id IN('.implode(',', $prop_id_arr).')';
									else
										$where[] = 'p.id IN(0)';
							}
							break;
						default:
							$t2_column = OSGh4uXml::getColumnEx($f_id);
							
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
										$where[] = 'p.id IN('.implode(',', $prop_id_arr).')';
									else
										$where[] = 'p.id IN(0)';
							} 
					}
				} // else
			} // custom rull foreach
		}
		
		if($config->categories) {
			$db->setQuery('SELECT pid FROM #__osrs_property_categories WHERE category_id IN('.$config->categories.')');
			$prop_id_arr = $db->loadColumn();
			
			if(count($prop_id_arr))
				$where[] = 'p.id IN('.implode(',', $prop_id_arr).')';
		}				
		
		if(count($where))
			$query .= ' WHERE ' . implode(' AND ', $where);

		$db->setQuery($query);
		return $db->loadColumn();
	}
	
	/*
	 * Rightmove settings
	*/
	private static function getRMConfig()
	{
		$db = Factory::getDbo();
		$db->setQuery("SELECT * FROM #__gh4u_rightmove_setting LIMIT 1");
		
		return $db->loadObject();
	}
	
	/**
	 * ajax rightmove remove
	*/
	static function getPropByCat() {
		global $mainframe, $jinput;
		$db = Factory::getDbo();
		
		$catid = $jinput->getInt('catid', 0);
		
		if (!$catid) {
			$return = array('status'=>0,'msg'=>'No category selected');

			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
		
		// properties
		$q = "SELECT p.id AS pid, p.ref AS pro_ref, p.pro_name AS p_name FROM #__osrs_properties AS p ";
		$q .= "INNER JOIN #__osrs_property_categories AS c ON c.pid = p.id AND c.category_id = " . $catid;
		$db->setQuery($q);
		$properties = $db->loadObjectList();
		
		if (!count($properties)) {
			$return = array('status'=>0,'msg'=>'No property found');

			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		} else {
			$options = '';
			foreach ($properties as $p) {
				$options .= '<option value="'.$p->pid.'">'.$p->pro_ref.' - '.$p->p_name.'</option>';
			}
			
			$return = array('status'=>1,'msg'=>$options);

			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
	}
	
	/**
	* rightmove bulk delete
	*/
	static function rightmoveRemove() {
		global $mainframe, $jinput;		
		$db = Factory::getDbo();
		
		$pemPath	= JPATH_COMPONENT_ADMINISTRATOR . '/asset/rightmove.pem';
		$eid 		= $jinput->getInt('eid', 0);
		$reason 	= $jinput->getInt('reason', 0);
		
		if (!file_exists($pemPath)) {
			$mainframe->enqueueMessage(Text::_('OS_CRONS_RMEXPORT_NO_LICENSE_FILE'), "error");
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_settings");
		}
		
		if (!$eid) {
			$mainframe->enqueueMessage(Text::_('OS_CRONS_RMEXPORT_NO_DELETE_SCHEMA'), "error");
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove");
		}
		
		if (!$reason) {
			$mainframe->enqueueMessage(Text::_('OS_CRONS_RMEXPORT_NO_DELETE_REASON'), "error");
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove");
		}
		
		$propIds = self::GetPropertyIds($eid);
		
		if (!count($propIds)) {
			$mainframe->enqueueMessage(Text::_('OS_CRONS_RMEXPORT_NO_OSPROPERTIES'), "error");
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove");
		}

		// prepare temp data
		$db->setQuery('DELETE FROM #__gh4u_rmexport_track WHERE etype = 0 AND ide = '.$eid);
		$db->execute();
		
		// Load table
		include_once(JPATH_COMPONENT_ADMINISTRATOR.'/tables/gh4urmetrack.php');
		
		foreach ($propIds as $idp) {
			$row = Table::getInstance('Rmetrack','OsGh4uTable');
			$row->id = 0;
			$row->ide = $eid;
			$row->idp = $idp;
			$row->checked = 1;
			$row->etype = 0;
			$row->store();
		}
		
		// Redirect to delete start page
		$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_dstart&reason=".$reason."&eid=".$eid);
	}
	
	/*
	* Delete to RM main controll
	*/
	static function processingRemove() {
		global $mainframe, $jinput;
		$db 	= Factory::getDbo();	
		$eid 	= $jinput->getInt('eid', 0);
		$reason = $jinput->getInt('reason', 0);
		
		if(!$eid)
		{
			$mainframe->enqueueMessage(Text::_('OS_CRONS_RMEXPORT_NO_DELETE_SCHEMA'), "error");
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove");
		}
			
		if(!$reason)
		{
			$mainframe->enqueueMessage(Text::_('OS_CRONS_RMEXPORT_NO_DELETE_REASON'), "error");
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove");
		}
			
		$db->setQuery('SELECT idp FROM #__gh4u_rmexport_track WHERE checked = 1 AND etype = 0 AND ide = '.$eid.' LIMIT 1');
		$pid = $db->loadResult();
		
		if ($pid) {
			$property = self::getPropByID($pid);
			
			if ($property) {
				$result = self::processingRemoveOneProperty($eid, $property, $reason);
			} else {
				$db->setQuery('UPDATE #__gh4u_rmexport_track SET checked = 2 WHERE idp = '.$pid.' AND ide = '.$eid.' AND etype = 0');
				$db->execute();
			}

			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_shore&reason=".$reason."&eid=".$eid);
		} else {
			$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 0 AND etype = 0 AND ide = '.$eid);
			$deleted = $db->loadResult();
			/*$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 3 AND etype = 0 AND ide = '.$eid);
			$remote_error = $db->loadResult();*/
			$total = $deleted + $remote_error;
			
			$mainframe->enqueueMessage(Text::sprintf('OS_CRONS_RMEXPORT_REMOVED_STAT', $deleted));
			$mainframe->redirect("index.php?option=com_gh4uosimport&task=remote_rightmove");
		}
	}
	
	/*
	* Export single property
	*/
	static function processingRemoveOneProperty($eid, $property, $reason) {
		global $mainframe;		
		$db = Factory::getDbo();		
		$rightmove = self::getRMConfig();
		$path = Uri::root() . 'images/osproperty/properties/';
		$pemPath = JPATH_COMPONENT_ADMINISTRATOR . '/asset/rightmove.pem';
		
		// RM OSP Object
		$rosp = new stdClass();
		$rosp->network->network_id = $rightmove->network_id;
		$rosp->branch->branch_id = $rightmove->branch_id;
		
		// property REF		
		$pRef = $property->ref;
		if (strpos($pRef, '/') !== false || strpos($pRef, '-') !== false) {
			$pRef = str_replace('/', '_', $pRef);
			$pRef = str_replace('-', '_', $pRef);
		}
		
		// agent ref char count
		$agent_ref = $rightmove->branch_id . '_' . $pRef;
		if (strlen($agent_ref) > 20) {
			$agent_ref = substr($agent_ref, 0, 20);
		}
		
		$rmProp = new stdClass();
		$rmProp->agent_ref = $agent_ref;
		$rmProp->removal_reason = $reason;
		$rmProp->transaction_date = date("Y-m-d H:i:s");

		// Commin
		if ((int)$rightmove->mode)
			$url = "https://adfapi.rightmove.co.uk/v1/property/removeproperty/";
		else
			$url = "https://adfapi.adftest.rightmove.com/v1/property/removeproperty/";
		
		$rosp->property = $rmProp;
		$json_data = json_encode($rosp);
		
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_SSLCERTTYPE, "PEM");
		curl_setopt($ch, CURLOPT_SSLCERT, $pemPath);
		curl_setopt($ch, CURLOPT_SSLCERTPASSWD, $rightmove->key_pass);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, True);
		curl_setopt($ch, CURLOPT_POST, True);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
		curl_setopt($ch, CURLOPT_VERBOSE, true);
		$str = curl_exec($ch);
		
		curl_close($ch);
		
		$res = json_decode($str);
		
		$checked = $res->success ? 0 : 3;
		
		$db->setQuery('UPDATE #__gh4u_rmexport_track SET checked = '.$checked.' WHERE idp = '.$property->id.' AND ide = '.$eid.' AND etype = 0');
		$db->execute();
		
		return $res->success;
	}
	
	/*
	* Shore before continue
	*/
	static function delayDFunc() {
		global $mainframe, $jinput;
    	$eid 	= $jinput->getInt('eid');
    	$reason = $jinput->getInt('reason');
		
		$db = Factory::getDbo();
		$query = $db->getQuery(true);
		$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 0 AND etype = 0 AND ide = '.$eid);
		$deleted = $db->loadResult();
		/*$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE etype = 0 AND ide = '.$eid);
		$total = $db->loadResult();
		$db->setQuery('SELECT count(id) FROM #__gh4u_rmexport_track WHERE checked = 3 AND etype = 0 AND ide = '.$eid);
		$remote_error = $db->loadResult();*/
		?>
    	<div class="row-fluid">
    		<div class="span12">
    			<center>
    				<h2 style="color:red;">
    					<?php echo Text::_('OS_CRONS_RMEXPORT_REMOVE_NOTICE');?>...
    				</h2>
					<h3 style="color:green;">
						<?php echo 'Total Deleted: '.$deleted; ?>
					</h3>
    			</center>
    		</div>
    	</div>
    	<meta http-equiv="refresh" content="0;URL=<?php echo Uri::base()."index.php?option=com_gh4uosimport&task=remote_dprocessing&reason=".$reason."&eid=".$eid; ?>" />
    	<?php
	}
	
	static function rightmoveTemp() {
		global $mainframe;		
		$db = Factory::getDbo();		
		$rightmove = self::getRMConfig();
		$path = Uri::root() . 'images/osproperty/properties/';
		$pemPath = JPATH_COMPONENT_ADMINISTRATOR . '/asset/rightmove.pem';
		
		// RM OSP Object
		$rosp = new stdClass();
		$rosp->network->network_id = $rightmove->network_id;
		$rosp->branch->branch_id = $rightmove->branch_id;
		
		$rmProp = new stdClass();
		$rmProp->agent_ref = '252590_21_479704_288';
		$rmProp->removal_reason = 7;
		$rmProp->transaction_date = date("Y-m-d H:i:s");

		// Commin -> removeproperty .. getbranchpropertylist
		if ((int)$rightmove->mode)
			$url = "https://adfapi.rightmove.co.uk/v1/property/removeproperty/";
		else
			$url = "https://adfapi.adftest.rightmove.com/v1/property/removeproperty/";
		
		$rosp->property = $rmProp;
		$json_data = json_encode($rosp);
		
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_SSLCERTTYPE, "PEM");
		curl_setopt($ch, CURLOPT_SSLCERT, $pemPath);
		curl_setopt($ch, CURLOPT_SSLCERTPASSWD, $rightmove->key_pass);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, True);
		curl_setopt($ch, CURLOPT_POST, True);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
		curl_setopt($ch, CURLOPT_VERBOSE, true);
		$str = curl_exec($ch);
		
		curl_close($ch);
		
		$res = json_decode($str);
		
		echo '<pre>';print_r($res);echo '</pre>';die();
	}
}
?>