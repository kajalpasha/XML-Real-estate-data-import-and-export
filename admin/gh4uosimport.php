<?php
/*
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
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\File;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Version;
use Joomla\CMS\Language\Multilanguage;

// Timeout
ini_set('max_execution_time', 300);

//error_reporting(E_ALL);
error_reporting(E_ERROR | E_PARSE | E_COMPILE_ERROR | E_CORE_ERROR);
define('DS', DIRECTORY_SEPARATOR);
Table::addIncludePath(JPATH_ADMINISTRATOR.'/components/com_osproperty/tables');

//Include files from classes folder
$dir = Folder::files(JPATH_COMPONENT_ADMINISTRATOR.DS."classes",'.php');
if(count($dir) > 0){
	for($i=0;$i<count($dir);$i++){
		require_once(JPATH_COMPONENT_ADMINISTRATOR.DS."classes".DS.$dir[$i]);
	}
}

//Include files from classes folder
$dir = Folder::files(JPATH_ADMINISTRATOR.DS."components/com_osproperty/classes",'.php');
if(count($dir) > 0){
	for($i=0;$i<count($dir);$i++){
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

$document = Factory::getDocument();

global $_jversion,$configs,$configClass,$cClass,$symbol,$mainframe,$languages,$jinput;

$languages = OSPHelper::getLanguages();
$mainframe = Factory::getApplication();
$db = Factory::getDBO();
$db->setQuery("Select * from #__osrs_configuration");
$configs = $db->loadObjectList();
$configClass = array();
foreach ($configs as $config) {
	$configClass[$config->fieldname] = $config->fieldvalue;
}
$general_currency_default = $configClass['general_currency_default'];
if($general_currency_default > 0){
	$db->setQuery("Select currency_code from #__osrs_currencies where id = '$general_currency_default'");
	$configClass['currency_format'] = $db->loadResult();
}else{
	$configClass['currency_format'] = "USD";
}

$db->setQuery("Select currency_symbol from #__osrs_currencies where currency_code like '".$configClass['currency_format']."'");
$currency_symbol = $db->loadResult();

$configClass['currency_symbol'] = $currency_symbol;

if (version_compare(JVERSION, '3.0', 'lt')) {
	OSPHelper::loadBootstrap(true);	
}

$jinput = Factory::getApplication()->input;
$option = $jinput->getString('option','com_gh4uosimport');
$task = $jinput->getString('task','');
if($task != ""){
	$taskArr = explode("_",$task);
	$maintask = $taskArr[0];
}else{
	//cpanel
	$maintask = "";
}
//print_r($_POST);
switch ($maintask){
	default:
	case 'list':
		OSGh4uList::display($option,$task);
	break;
	case 'import':
	case 'export':
		OSGh4uXml::display($option,$task);
	break;
	case 'crons':
		OSGh4uCrons::display($option,$task);
	break;
	case 'remote':
		OSGh4uRemote::display($option,$task);
	break;
	case 'scmap':
		OSGh4uScmap::display($option,$task);
	break;
}
?>
