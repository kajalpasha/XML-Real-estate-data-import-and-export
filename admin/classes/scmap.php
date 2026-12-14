<?php
// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;

class OSGh4uScmap{
	/**
	 * Default function
	 *
	 * @param unknown_type $option
	 */
	public static function display($option,$task){
		global $mainframe;
	
		switch ($task){
			case "scmap_list":
				OSGh4uScmap::scmapLists();
			break;
			
			case "scmap_map":
				OSGh4uScmap::scmapMap();
				break;
			
			case "scmap_osadd":
				OSGh4uScmap::scmapOsadd();
			break;
			
			case "scmap_remove":
				OSGh4uScmap::scmapRemove();
			break;
			
			case "scmap_cities":
				OSGh4uScmap::getCitiesOpt();
			break;
			
			case "scmap_states":
				OSGh4uScmap::getStatesOpt();
			break;
		}
	}
	
	/*
	* The Cron list
	* @$sidebar - the sidebar menu
	*/
	static function scmapLists() {
		global $mainframe, $jinput;

		$limit = $jinput->getInt('limit',20);
		$limitstart = $jinput->getInt('limitstart',0);

		$db = Factory::getDbo();
		$query = "SELECT m.*, c.title, os.state_name, oc.city FROM #__gh4u_scmaps AS m ";
		$query .= "INNER JOIN #__gh4u_crons AS c ON c.id = m.id_cron ";
		$query .= "LEFT JOIN #__osrs_states AS os ON os.id = m.lstate ";
		$query .= "LEFT JOIN #__osrs_cities AS oc ON oc.id = m.lcity ";
		$query .= "ORDER BY m.mapped ASC, m.rcity ASC";
		$db->setQuery($query);
		$rows = $db->loadObjectList();

		$total = count($rows);
		$pageNav = new Pagination($total,$limitstart,$limit);

		$db->setQuery($query,$pageNav->limitstart,$pageNav->limit);
		$rows = $db->loadObjectList();
		
		$list = array();
		
		$options   = array();
		$options[] = HTMLHelper::_('select.option','0',Text::_('OS_SELECT_STATE'));
		$list['states'] = HTMLHelper::_('select.genericlist',$options,'state_id','class="input-large"','value','text');
		
		$options   = array();
		$list['cities'] = HTMLHelper::_('select.genericlist',$options,'city_id','class="input-large"','value','text');		
		////$list['cities'] = OSPHelper::getChoicesJsSelect(HTMLHelper::_('select.genericlist',$options,'city_id','class="input-min"','value','text',$city_id));
		
		HTML_OSGh4uScmap::listScmaps($rows, $pageNav, $list);
	}
	
	/**
	 * ajax scmap get states
	*/
	static function getStatesOpt() {
		global $mainframe;
		$db = Factory::getDbo();
		
		// states
		$q = "SELECT id, state_name FROM #__osrs_states WHERE published = 1 AND country_id = 169 ORDER BY state_name";
		$db->setQuery($q);
		$states = $db->loadObjectList();
		
		$options = '<option value="0">' . Text::_('OS_SELECT_STATE') . '</option>';
		foreach ($states as $s) {
			$options .= '<option value="' . $s->id . '">' . $s->state_name.'</option>';
		}
		
		$return = array('status'=>1,'msg'=>$options);

		header('Content-Type: application/json');
		echo json_encode($return);
		die();
	}
	
	/**
	 * ajax scmap get cities
	*/
	static function getCitiesOpt() {
		global $mainframe, $jinput;
		$db = Factory::getDbo();
		
		$state_id = $jinput->getInt('state_id', 0);
		
		// cities
		$q = "SELECT id, city FROM #__osrs_cities WHERE published = 1 AND state_id = " . $state_id . ' ORDER BY city';
		$db->setQuery($q);
		$cities = $db->loadObjectList();
		
		if (!count($cities)) {
			$return = array('status'=>0,'msg'=>'');

			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		} else {
			$options = '';
			foreach ($cities as $c) {
				$options .= '<option value="' . $c->id . '">' . $c->city.'</option>';
			}
			
			$return = array('status'=>1,'msg'=>$options);

			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
	}
	
	/**
	* ajax scmap to OSP
	*/
	static function scmapOsadd() {
		global $jinput;
		
		$db = Factory::getDbo();
		$id = $jinput->getInt('id', 0);
		
		if (!$id) {
			$return = array('status'=>0, 'msg'=>'No id found, please try again');
			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
		
		// objects
		$item = self::getItem($id);
		$cron = self::getCronObject($item->id_cron);
		
		// At first - state
		$db->setQuery("SELECT id FROM #__osrs_states WHERE country_id = '".$cron->country_id."' AND state_name LIKE ".$db->quote($item->rstate)." LIMIT 1");
		$db->execute();
		$state_id = $db->getNumRows() ? $db->loadResult() : 0;
		
		if (!$state_id) {
			$db->setQuery("INSERT INTO #__osrs_states (id, country_id, state_name, state_code, published) VALUES(0, '".$cron->country_id."', ".$db->quote($item->rstate).", ".$db->quote($item->rstate).", 1)");
			$db->execute();
			$state_id = $db->insertID();
		}
		
		if (!$state_id) {
			$return = array('status'=>0, 'msg'=>'State has not added, please try later');
			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
		
		// Now - city
		$db->setQuery("INSERT INTO #__osrs_cities (id, city, country_id, state_id, published) VALUES(0, ".$db->quote($item->rcity).", ".$cron->country_id.", ".$state_id.", 1)");
		$db->execute();
		$city_id = $db->insertID();
		
		if (!$city_id) {
			$return = array('status'=>0, 'msg'=>'City has not added, please try later');
			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
		
		// delete record
		$db->setQuery('DELETE FROM #__gh4u_scmaps WHERE id = '.$id);
		$db->execute();
		
		$return = array('status'=>1, 'msg'=>'The state and city have added to OSP successfully');
		header('Content-Type: application/json');
		echo json_encode($return);
		die();
	}
	
	/**
	* ajax scmap remove
	*/
	static function scmapRemove() {
		global $jinput;
		$db = Factory::getDbo();		
		$id = $jinput->getInt('id', 0);
		
		if (!$id) {
			$return = array('status'=>0, 'msg'=>'No id found, please try again');
			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
		
		// delete record
		$db->setQuery('DELETE FROM #__gh4u_scmaps WHERE id = '.$id);
		$db->execute();
		
		$return = array('status'=>1,'msg'=>'The state, city record has removed successfully');
		header('Content-Type: application/json');
		echo json_encode($return);
		die();
	}
	
	/**
	* ajax scmap map
	*/
	static function scmapMap() {
		global $jinput;
		
		$db = Factory::getDbo();
		
		$id 		= $jinput->getInt('id', 0);
		$state_id 	= $jinput->getInt('state_id', 0);
		$city_id 	= $jinput->getInt('city_id', 0);
		$msc_nstate	= $jinput->getVar('msc_nstate', '');
		$msc_ncity	= $jinput->getVar('msc_ncity', '');
	
		if (!$id || !$state_id || !$city_id) {
			$return = array('status'=>0, 'msg'=>'No data for map, please try again');
			header('Content-Type: application/json');
			echo json_encode($return);
			die();
		}
		
		// insert state
		if (!empty($msc_nstate)) {
			$db->setQuery("SELECT id FROM #__osrs_states WHERE country_id = '169' AND state_name LIKE ".$db->quote(trim($msc_nstate))." LIMIT 1");
			$db->execute();
			$state_id = $db->getNumRows() ? $db->loadResult() : 0;
			
			if (!$state_id) {
				$db->setQuery("INSERT INTO #__osrs_states (id, country_id, state_name, state_code, published) VALUES(0, '169', ".$db->quote(trim($msc_nstate)).", ".$db->quote(trim($msc_nstate)).", 1)");
				$db->execute();
				$state_id = $db->insertID();
			}
		}
		
		// insert city
		if (!empty($msc_ncity)) {
			$db->setQuery("SELECT id FROM #__osrs_cities WHERE state_id = ".$state_id." AND city LIKE ".$db->quote(trim($msc_ncity))." LIMIT 1");
			$db->execute();
			$city_id = $db->getNumRows() ? $db->loadResult() : 0;
			
			if (!$city_id) {
				$db->setQuery("INSERT INTO #__osrs_cities (id, city, country_id, state_id, published) VALUES(0, ".$db->quote(trim($msc_ncity)).", 169, ".$state_id.", 1)");
				$db->execute();
				$city_id = $db->insertID();
			}
		}
		
		// update record
		$db->setQuery('UPDATE #__gh4u_scmaps SET lstate = ' . $state_id . ', lcity = ' . $city_id . ', mapped = 1 WHERE id = '.$id);
		$db->execute();
		
		$db->setQuery('SELECT state_name FROM #__osrs_states WHERE id = ' . $state_id);
		$state_name = $db->loadResult();
		$db->setQuery('SELECT city FROM #__osrs_cities WHERE id = ' . $city_id);
		$city_name = $db->loadResult();
		
		$return = array('status'=>1,'lstate'=>$state_id,'sname'=>$state_name,'cname'=>$city_name,'msg'=>'The state and city has mapped successfully');
		header('Content-Type: application/json');
		echo json_encode($return);
		die();
	}
	
	/**
	* cron object
	*/
	private static function getCronObject($id) {
		$db = Factory::getDBO();
		$db->setQuery('SELECT * FROM #__gh4u_crons WHERE id = '.$id);
		return $db->loadObject();
	}
	
	/**
	* item object
	*/
	private static function getItem($id) {
		$db = Factory::getDBO();
		$db->setQuery('SELECT * FROM #__gh4u_scmaps WHERE id = '.$id);
		return $db->loadObject();
	}
}
?>