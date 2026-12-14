<?php
/*
# Websites: http://www.joomdonation.com
# Technical Support:  Forum - http://www.joomdonation.com/forum.html
*/
// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Path;

//error_reporting(E_ALL);
//error_reporting(E_ERROR | E_PARSE | E_COMPILE_ERROR | E_CORE_ERROR);

if(!defined('DS')){
    define('DS',DIRECTORY_SEPARATOR);
}
Table::addIncludePath(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables/');
//Include child classes
require_once(JPATH_COMPONENT_SITE.DS."crons.php");

//Include OS Property classes
$dir = Folder::files(JPATH_ADMINISTRATOR.DS."components/com_osproperty/classes",'.php');
if(count($dir) > 0){
	for($i=0;$i<count($dir);$i++) {
		if($dir[$i] == 'email.php') continue;
		require_once(JPATH_ADMINISTRATOR.DS."components/com_osproperty/classes".DS.$dir[$i]);
	}
}

require_once(JPATH_ROOT.DS."components".DS."com_osproperty".DS."helpers".DS."common.php");
require_once(JPATH_ROOT.DS."components".DS."com_osproperty".DS."helpers".DS."helper.php");
require_once(JPATH_ROOT.DS."components".DS."com_osproperty".DS."helpers".DS."googlemap.lib.php");
require_once(JPATH_ADMINISTRATOR.DS."components".DS."com_osproperty".DS."helpers".DS."classimage.php");
require_once(JPATH_ADMINISTRATOR.DS."components".DS."com_osproperty".DS."helpers".DS."image.php");
require_once(JPATH_ADMINISTRATOR.DS."components".DS."com_osproperty".DS."classes".DS."property.php");
require_once(JPATH_ADMINISTRATOR.DS."components".DS."com_osproperty".DS."helpers".DS."images.php");

global $_jversion, $configs, $configClass, $cClass, $symbol, $mainframe, $languages, $jinput;
$languages = OSPHelper::getLanguages();
$mainframe = Factory::getApplication();
$db = Factory::getDBO();
$db->setQuery('SELECT * FROM #__osrs_configuration');
$configs = $db->loadObjectList();
$configClass = array();
foreach ($configs as $config) {
	$configClass[$config->fieldname] = $config->fieldvalue;
}
$general_currency_default = $configClass['general_currency_default'];
if($general_currency_default > 0) {
	$db->setQuery('SELECT currency_code FROM #__osrs_currencies WHERE id = '.$general_currency_default);
	$configClass['currency_format'] = $db->loadResult();
} else {
	$configClass['currency_format'] = "USD";
}


$db->setQuery('SELECT currency_symbol FROM #__osrs_currencies WHERE currency_code LIKE "'.$configClass['currency_format'].'"');
$configClass['currency_symbol'] = $db->loadResult();

if (version_compare(JVERSION, '3.0', 'lt')) {
	OSPHelper::loadBootstrap(true);	
}

$jinput = Factory::getApplication()->input;
$option = $jinput->getVar('option','com_gh4uosimport');
$task = $jinput->getVar('task','');
$id = $jinput->getInt('id', 0);
if($task == 'cronsimp')
	OSGh4uCrons::importFeed($id);
elseif($task == 'export_save')
	OSGh4uCrons::saveXml();	
?>