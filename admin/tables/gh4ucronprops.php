<?php
// no direct access
defined('_JEXEC') or die;
use Joomla\CMS\Table\Table;

class OsGh4uTableCronprops extends Table {
	function __construct(&$_db) {
		parent::__construct('#__gh4u_cron_properties', 'id', $_db);	
	}
}