<?php
/*
# author    Nasim Kajal
# copyright Copyright (C) 2016 Nasim Kajal. All Rights Reserved.
# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
# Technical Support:  nasimkajal@gmail.com
*/

// no direct access
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Path;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Multilanguage;

class OSGh4uCrons {
	/*
	* Create an xml of properties
	*/
	public static function saveXml() {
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
	
		// Sold Type
		$db->setQuery('SELECT id FROM #__osrs_types WHERE type_name LIKE "Sold" OR type_name LIKE "sold"');
		$db->execute();
		$sold_type_found = $db->getNumRows();
		$sold_type = $sold_type_found ? $db->loadResult() : 0;
		
		foreach($configs as $config) {
			// Main query
			$query = 'SELECT * FROM #__osrs_properties';
			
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
									$CWhere = 'TRIM(LOWER(field_option)) '.$conditions[$f_rule].' "'.$f_val.'"';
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
				
				// Check Type(category) before adding anything in XML
				$ignored_c_arr = explode(',', $config->ignored_c);
				
				$q = 'SELECT category_id FROM #__osrs_property_categories WHERE pid = '.$item->id;
				if($config->ignored_c)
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
					
					if(count(!$thisPropCatIds) && !isset($item->category_id)) {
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
					$pool = ($pop && $db->getNumRows()) ? 1 : 0;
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
						
						foreach($languages as $language) {							
							if($item->{'pro_small_desc_'.$language->sef} || $item->{'pro_full_desc_'.$language->sef}) {
								$description = $item->{'pro_small_desc_'.$language->sef} . ' ' . $item->{'pro_full_desc_'.$language->sef};
								$desc->addChild($language->sef, htmlspecialchars($description));
							}
						}
					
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
		}die();
	}
	
	/*
	* Import from Feed
	*/
	private static function encoding_xml($text) {
		return preg_replace ('/[^\x{0009}\x{000a}\x{000d}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', ' ', $text);
	}
	
	/*
	* Import from Feed
	*/
	public static function importFeed($id) {
		global $mainframe, $languages, $configClass;
		$translatable = Multilanguage::isEnabled() && count($languages);
		$db = Factory::getDbo();
		
		ini_set('memory_limit', -1);
		ini_set('max_execution_time', 0);
		
		// Collect feed id and get default values
		$db->setQuery('SELECT * FROM #__gh4u_crons WHERE id = '.$id);
		$feedObj = $db->loadObject();
		
		if(!$feedObj)
			return false;
		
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
			
		$version  = self::checkKyeroFeedVersion($feed_version);
		
		if (!$rso)
		{
			if($version < 2) return false;
		}
		
		// Load libraries and Table classes of OS
		include_once(JPATH_ROOT.'/components/com_osproperty/helpers/googlemap.lib.php');
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/amenities.php');
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/photo.php');
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/property.php');
		include_once(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/category.php');
		
		// Check if single property
		$properties = array();
		if (isset($array['property']['id'])) {
			$properties[] = $array['property'];
		} else {
			$properties = $array['property'];
		}

		// Check running log
		$db->setQuery('SELECT id, run_time FROM #__gh4u_feeds_log WHERE run_by = 1 AND id_cron = '.$feedObj->id.' ORDER BY id DESC LIMIT 1');
		$db->execute();
		$num_rows = $db->getNumRows();
		if($num_rows > 0) {
			$feedLog = $db->loadObject();
			if((time() - strtotime($feedLog->run_time)) > 3600) {
				$db->setQuery('INSERT INTO #__gh4u_feeds_log(id, id_cron, log_added, log_edited, log_deleted, run_by, run_time) VALUES(NULL, '.$feedObj->id.', 0, 0, 0, 1, "'.date('Y-m-d H:i:s').'")');
				$db->execute();
				$log_id = $db->insertID();
			} else {
				$log_id = $feedLog->id;
			}
		} else {
			$db->setQuery('INSERT INTO #__gh4u_feeds_log(id, id_cron, log_added, log_edited, log_deleted, run_by, run_time) VALUES(NULL, '.$feedObj->id.', 0, 0, 0, 1, "'.date('Y-m-d H:i:s').'")');
			$db->execute();
			$log_id = $db->insertID();
		}
		
		// Prepare Pool Field
		$db->setQuery('SELECT id FROM #__osrs_extra_fields WHERE field_name LIKE "pool%" AND published = 1 LIMIT 1');
		$db->execute();
		if($db->getNumRows()) {
			$pfid = $db->loadResult();
		} else {
			// Get the group name or create it
			$db->setQuery('SELECT id FROM #__osrs_fieldgroups WHERE (LOWER(group_name) = "additional information" OR LOWER(group_name) = "other information") AND published = 1 LIMIT 1');
			$db->execute();
			if($db->getNumRows()) {
				$fgid = $db->loadResult();
			} else {
				$fieldgroups = new stdClass();
				$fieldgroups->id = null;
				$fieldgroups->group_name = 'Additional Information';
				$fieldgroups->access = 1;
				$fieldgroups->ordering = 1;
				$fieldgroups->published = 1;
				$ret = $db->insertObject('#__osrs_fieldgroups', $fieldgroups);
				
				$fgid = $db->insertID();
			}
			
			// Extra field and options
			$extra_fields = new stdClass();
			$extra_fields->id = null;
			$extra_fields->group_id = $fgid;
			$extra_fields->field_type = 'checkbox';
			$extra_fields->field_name = 'pool';
			$extra_fields->field_label = 'Pool';
			$extra_fields->ordering = 1;
			$extra_fields->required = 0;
			$extra_fields->show_description = 1;
			$extra_fields->default_value = '';
			$extra_fields->clickable = 0;
			$extra_fields->maxlength = 0;
			$extra_fields->value_type = 0;
			$extra_fields->readonly = 0;
			$extra_fields->searchable = 1;
			$extra_fields->displaytitle = 1;
			$extra_fields->show_on_list = 1;
			$extra_fields->access = 1;
			$extra_fields->published = 1;
			$ret = $db->insertObject('#__osrs_extra_fields', $extra_fields);
			
			$pfid = $db->insertID();
			
			$q = 'INSERT INTO #__osrs_extra_field_options VALUES (null, '.$pfid.', "Yes", 1)';
			$db->setQuery($q);
			$db->execute();
			
			// Assign types
			$q = 'SELECT id FROM #__osrs_types WHERE published = 1';
			$db->setQuery($q);
			$aTypes = $db->loadColumn();
			
			$tVals = array();
			foreach ($aTypes as $t) {
				$tVals[] = '(null, '.$pfid.', '.$t.')';
			}
			$q = 'INSERT INTO #__osrs_extra_field_types VALUES '.implode(',', $tVals);
			$db->setQuery($q);
			$db->execute();
		}
		
		// Get opt value
		$pop = 0;
		$db->setQuery('SELECT id FROM #__osrs_extra_field_options WHERE field_id = '.$pfid.' AND LOWER(field_option) = "yes" LIMIT 1');
		$pop = $db->loadResult();
	
		// Perform Import
		$refColumn = array();
		foreach($properties as $property) {
			// If this property exist
			$pkid = $property['id'];
			$myRef = $feedObj->id . '-' . $pkid . '/'; // Identifying Key
			$refColumn[] = $myRef;
			$db->setQuery('SELECT * FROM #__osrs_properties WHERE ref LIKE "'.$myRef.'%" LIMIT 1');
			$db->execute();
			$num_rows = $db->getNumRows();
			
			$feed_date = !$rso ? $property['date'] : $property['last_updated'];
			
			$datetime = explode(' ', trim($feed_date));
			$date = $datetime['0'];
			
			$editProp = 0;
			if($num_rows > 0) {
				$editProp = 1;
				$curr_prop = $db->loadObject();
				if($date == $curr_prop->created) {
					$db->setQuery('UPDATE #__osrs_properties SET modified = "'.date('Y-m-d').'" WHERE id = '.$curr_prop->id);
					$db->execute();
					continue;
				} else {
					$editProp = 1;
				}
			}
			
			// Handle state
			$feed_state = gettype($property['province']) == "array" ? "" : trim($property['province']);
			if ($feed_state)
			{
				$db->setQuery('SELECT id FROM #__osrs_states WHERE country_id = '.$feedObj->country_id.' AND state_name LIKE '.$db->quote(trim($feed_state)).' LIMIT 1');
				$db->execute();
				$state_id = $db->getNumRows() ? $db->loadResult() : 0;
			}
			else
			{
				$state_id = 0;
			}
			
			// Handle city
			$feed_city = gettype($property['town']) == "array" ? "" : trim($property['town']);
			if ($feed_city)
			{
			$db->setQuery('SELECT id FROM #__osrs_cities WHERE country_id = '.$feedObj->country_id.' AND city LIKE '.$db->quote(trim($feed_city)).' AND state_id = '.$state_id.' LIMIT 1');
			$db->execute();
			$city_id = $db->getNumRows() ? $db->loadResult() : 0;
			}
			else
			{
				$city_id = 0;
			}
			
			// Check existance of state/city
			if($city_id == 0 || $state_id == 0) {
				$stateCity = self::getScmap($feed_state, $feed_city, 1);
				
				if ($stateCity) { // mapped
					$state_id = $stateCity->lstate;
					$city_id = $stateCity->lcity;
				} else { // not mapped
					$stateCity = self::getScmap($feed_state, $feed_city, 0);
					
					if (!$stateCity) {
						$db->setQuery("INSERT INTO #__gh4u_scmaps VALUES (NULL, ".$id.", ".$db->quote(trim($feed_state)).", ".$db->quote(trim($feed_city)).", ".$state_id.", ".$city_id.", 0)");
						$db->execute();
					}
					
					continue;
				}
			}
			
			// Check if Type(category exist)
			
			// Handle category
			$f_categories = array();
			$f_cateIDs		= array();
			if (!$rso)
			{
				if (gettype($property['type']) == "array")
				{
					$f_categories = $property['type'];
				}
				else
				{
					if($version == 3)
					{
						$f_categories[] = $property['type'];
					}
					else
					{
						$f_categories[] = $property['type'][self::getPrefixDefaultLanguage()];
					}
				}
			}
			else
			{
				$category = $property['type']['uk'];
				$category .= isset($property['subtype']['uk']) ? ' ' . $property['subtype']['uk'] : '';
				
				$f_categories[] = $category;
			}
			
			foreach ($f_categories as $f_category)
			{
				$db->setQuery('SELECT osrs_map FROM #__gh4u_maps WHERE id_cron = ' . $feedObj->id . ' AND feed_cat = "' . $f_category . '" LIMIT 1');
				$db->execute();
				$num = $db->getNumRows();				
				
				if($num) { // If Mapped
					$f_cateIDs[] = $db->loadResult();
				} else {
					$db->setQuery('SELECT id FROM #__osrs_categories WHERE category_name LIKE "' . $f_category . '" LIMIT 1');
					$db->execute();
					$count = $db->getNumRows();
					
					if(!$count) { // Category not exist
						$slc_cat = Table::getInstance('Category','OspropertyTable');
						$slc_cat->id = 0;
						$slc_cat->parent_id = 0;
						$slc_cat->ordering = 1;
						$slc_cat->category_name = $f_category;
						if($translatable){
							foreach($languages as $language){
								if($language->sef == self::getPrefixDefaultLanguage())
									continue;
									
								$db->setQuery('SHOW columns FROM #__osrs_categories WHERE Field = "category_name_'.$language->sef.'"');
								$db->execute();
								if(!$db->getNumRows()) {
									$db->setQuery('ALTER TABLE #__osrs_categories ADD category_name_'.$language->sef.' varchar(255)');
									$db->execute();
								}
							
								if($f_category[$language->sef] != "") {
									$slc_cat->{'category_name_'.$language->sef} = $f_category[$language->sef];
								} else {
									$slc_cat->{'category_name_'.$language->sef} = $f_category;
								}
							}
						}
						$slc_cat->store();
						$f_cateIDs[] = $db->insertID();
					} else {
						$f_cateIDs[] = $db->loadResult();
					}
				}				
			}
			
			// Handle basic
			if(isset($property['beds']))
				$beds = intval($property['beds']);
			elseif(isset($property['bed']))
				$beds = intval($property['beds']);
			if(isset($property['baths']))
				$baths = intval($property['baths']);
			elseif(isset($property['bath']))
				$baths = intval($property['bath']);
			
			// Features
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
				$features = array();
				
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
			
			if(count($features) > 0){
				$features = implode("|",$features);
			}
			// feature end
			
			// Handle currency
			if($property['currency'] != '') {
				$db->setQuery('SELECT id FROM #__osrs_currencies WHERE currency_code like "'.$property['currency'].'" LIMIT 1');
				$curr = $db->loadResult();
			} else {
				$curr = $configClass['general_currency_default'];
			}
			
			// Handle agent
			$db->setQuery('SELECT user_id FROM #__osrs_agents WHERE id = '.$feedObj->agent_id.' LIMIT 1');
			$user_id = $db->loadResult();
			
			// Main table - property			
			$row = Table::getInstance('Property','OspropertyTable');
			$row->id = $editProp ? $curr_prop->id : 0;
			$row->ref = $feedObj->id . '-' . $property['id'] . '/' . $row->id;
			
			// Create Title/Name
			$new_name = '';
			if($beds != 0)
				$new_name .= $beds . ' Bedroom ';
			if($baths != 0)
				$new_name .= $baths . ' Bathroom ';
			$new_name .= $category . ' in ' . $property['town'];				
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
			
			$row->created = $date;
			$row->modified = date('Y-m-d');
			$row->agent_id = $feedObj->agent_id;
			$row->price = trim($property['price']);
			$row->curr = $curr;
			$row->isSold = 2;
			$row->publish_down = '0000-00-00';
			if (!$editProp) $row->publish_up = date('Y-m-d');
			
			$descIndex = !$rso ? 'desc' : 'description';
			$langIndex = !$rso ? 'en' : 'uk';
		
			$row->pro_full_desc = isset($property[$descIndex][$langIndex]) ? $property[$descIndex][$langIndex] : $property[$descIndex];
			// END MVB addition
			
			if($translatable) {
				foreach($languages as $language) {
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
							
					$row->{'pro_full_desc_'.$language->sef} = $property[$descIndex][$language->sef];
				}
			}

			$row->note = !$rso ? $property['notes'] . ' ' : '';
			$row->note .= "Originating agent reference: " . $property['ref'];
			
			if(($property['location']['latitude'] == '') or ($property['location']['longitude'] == '')) {
				// find the lat long coordinates 
				$address = $property['postcode'].', '.$property['town'].', '.$property['province'];
				$db->setQuery('SELECT country_name FROM #__osrs_countries WHERE id = '.$feedObj->country_id. ' LIMIT 1');					
				$country_name = $db->loadResult();
				$address .= ', '.$country_name;
				$coordinates = HelperOspropertyGoogleMap::getLatlongAdd($address);
				$property['location']['latitude'] = $coordinates[0]->lat;
				$property['location']['longitude'] = $coordinates[0]->long;
			}
			$row->lat_add = str_replace(',', '.', $property['location']['latitude']);
			$row->long_add = str_replace(',', '.', $property['location']['longitude']);
			
			$row->price_call = 0;
			$row->address = $property['location_detail'] == null ? $address : $property['location_detail'];
			$row->state = $state_id;
			$row->city = $city_id;
			$row->country = $feedObj->country_id;
			$row->postcode = !$rso ? $property['postcode'] : $property['cp'];
			$row->show_address = 1;
			$row->metadesc = $row->pro_small_desc;
			$row->created_by = $user_id;
			$row->modified_by = $user_id;
			$row->access = 0;
			$row->published = $property['price_freq'] == "sold" ? 0 : 1;
			$row->approved = 1;
			$row->bed_room = $beds;
			$row->bath_room = $baths;
			
			//$row->lot_size = $version == 3 ? $property['surface_area']['plot'] : $property['surface_area']['plot'];
			//$row->floor_area_total = $version == 3 ? $property['surface_area']['built'] : $property['surface_area']['built'];
			$row->lot_size = $property['surface_area']['plot'];
			$row->floor_area_total = $property['surface_area']['built'];
			
			if($property['price_freq'] == "week") {
				$row->rent_time = "OS_PER_WEEK";
				$row->pro_type = $feedObj->pro_type;
			} elseif ($property['price_freq'] == "month"){
				$row->rent_time = "OS_PER_MONTH";
				$row->pro_type = $feedObj->pro_type;
			} else {
				$row->pro_type = $property['price_freq'] == "sold" ? 5 : $feedObj->sale_property_type;	
			}
			
			$db->setQuery('SELECT fieldvalue FROM #__osrs_configuration WHERE fieldname LIKE "running_costs_'.strtoupper($property['energy_rating']['consumption']).'" LIMIT 1');
			$energy = $db->loadResult();
			$row->energy = $energy;
			
			$db->setQuery('SELECT fieldvalue FROM #__osrs_configuration WHERE fieldname LIKE "co2_emissions_'.strtoupper($property['energy_rating']['emissions']).'" LIMIT 1');
			$climate = $db->loadResult();
			$row->climate = $climate;
			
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
			
			if($row->store(true)){
				$pid = $editProp ? $curr_prop->id : $db->insertID();
				
				$new_ref = $feedObj->id . '-' . $property['id'] . '/' . $pid;
				$db->setQuery('UPDATE #__osrs_properties SET ref = "'.$new_ref.'" WHERE id = '.$pid);
				$db->execute();
				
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
				
				// Update sef
				$pro_alias = OSPHelper::generateAlias('property', $pid, $row->pro_alias);
				$db->setQuery('UPDATE #__osrs_properties SET pro_alias  = "'.$pro_alias.'" WHERE id ='.$pid);
				$db->execute();
				if($translatable){
					foreach($languages as $language){
						if($language->sef == self::getPrefixDefaultLanguage())
							continue;
						
						$pro_alias = OSPHelper::generateAlias('property', $pid, $row->{'pro_alias_'.$language->sef});
						$db->setQuery('UPDATE #__osrs_properties SET pro_alias_'.$language->sef.' = "'.$pro_alias.'" WHERE id = '.$pid);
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
						
							$row->{'category_name_'.$language->sef} = 'New Build';
							$row->{'category_name_'.$language->sef} = 'New Build';
						}
					}
					$row->store();
					$nb_cat_id = $db->insertID();
				}
				
				// Handle custom field New Build
				$new_build = intval($property['new_build']);
				if($new_build) {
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
						$ospfov->id  = $ospfov_id ? $ospfov_id : 0;
						$ospfov->pid = $pid;
						$ospfov->fid = $fid;
						$ospfov->oid = $oid;
						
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
				
				// Add Features
				if($features) {
					$featureArr = explode("|",$features);
					foreach ($featureArr as $feature) {
						if($feature != "") {
							$feature = preg_replace('/^(\'(.*)\'|"(.*)")$/', '$2$3', $feature);
							$db->setQuery('SELECT count(id) FROM #__osrs_amenities WHERE amenities LIKE "'.$feature.'"');
							$count = $db->loadResult();
							if($count == 0) {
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
								$db->setQuery('SELECT id FROM #__osrs_amenities WHERE amenities LIKE "'.$feature.'" LIMIT 1');
								$amen_id = $db->loadResult();
							}
							
							if($editProp) {
								$db->setQuery('DELETE FROM #__osrs_property_amenities WHERE pro_id = '.$pid);
								$result = $db->execute();
							}
							$db->setQuery("INSERT INTO #__osrs_property_amenities (id, pro_id, amen_id) values (NULL,'".$pid."','".$amen_id."')");
							$db->execute();
						}
					}
				} // End Feature
				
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
						if(intval($property['pool']) || intval($property['has_pool'])) {
							$db->setQuery('SELECT id FROM #__osrs_property_field_opt_value WHERE pid = '.$pid.' AND fid = '.$pfid.' LIMIT 1');
							$db->execute();
								
							$ospfop = new stdClass();
							$ospfop->id = $db->getNumRows() ? $db->loadResult() : 0;
							$ospfop->pid = $pid;
							$ospfop->fid = $pfid;
							$ospfop->oid = $pop;
								
							$ret = $db->getNumRows() ? $db->updateObject('#__osrs_property_field_opt_value', $ospfop, 'id') : $db->insertObject('#__osrs_property_field_opt_value', $ospfop);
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
				
				//if (isset($property['images']['image']['url'])) { // Check if single image
				if (array_key_exists('url', $property['images']['image'])) {
					if (gettype($property['images']['image']['url']) == "array") continue;
					
					$photo = array();
					$photo['url'] = trim($property['images']['image']['url']);
					$photo['ordering'] = 1;
					$photos[] = array($photo);
				} else if (isset($property['images']['image'])) {
					$photoArrs = $property['images']['image'];
					$photos = array();
					$i = 0;
					foreach ($photoArrs as $photoArr){ 
						$i++;
						$photo['url'] = trim($photoArr['url']);
						$photo['ordering'] = $i;
						$photos[] = $photo;
					}						
				}
				
				$image_exts = array('jpg', 'jpeg', 'png', 'bmp', 'gif', 'svg');
				
				$i = 0;
				foreach ($photos as $i=>$photo) {
					$i++;
					$url = $photo['url'];
					/*if(strpos($url,"?") !== false) {
						$urlArr = explode("?", $url);
						$url = $urlArr[0];
					}*/
					
					$photo_name = trim(pathinfo($url, PATHINFO_BASENAME));
					$photo_name = urldecode($photo_name);
					
					if(strpos($photo_name, '?') !== false)
					{
						$thisExt = 'jpg';
						foreach ($image_exts as $imx)
						{
							if(strpos(strtolower($photo['url']), $imx) !== false)
							{
								$thisExt = $imx;
								break;
							}
						}
						
						$photo_name = $pid . '_' . md5($i . time()) . '_' . '.' . $thisExt;
					}

					////copy($url, $real_path_picture.$photo_name);
					
					@$rawImage = file_get_contents($photo['url']);
					if($rawImage)
					{
						file_put_contents($real_path_picture . $photo_name, $rawImage);

						$image_available = 1;
					}
					else
					{
						$image_available = 0;
					}
					
					// Finally Copy and DB record
					if ($image_available)
					{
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
					}
					
					$photorecord = Table::getInstance('Photo','OspropertyTable');
					$photorecord->id = 0;
					$photorecord->pro_id = $pid;
					$photorecord->image = $photo_name;
					$photorecord->ordering = $i;
					$photorecord->store();
				}
				OSPHelper::generateWaterMark($pid);
				
				$tKey = $editProp ? 'log_edited' : 'log_added';
				$db->setQuery('UPDATE #__gh4u_feeds_log SET '.$tKey.' = '.$tKey.'+1 WHERE id = '.$log_id);
				$db->execute();
			} // End Store
		} // main foreach loop
		// Issue delete
		$db->setQuery('SELECT id, ref FROM #__osrs_properties WHERE ref LIKE "'.$feedObj->id.'-%" AND isSold != 1');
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
		
		$db->setQuery('UPDATE #__gh4u_feeds_log SET log_deleted = '.$log_deleted.' WHERE id = '.$log_id);
		$db->execute();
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