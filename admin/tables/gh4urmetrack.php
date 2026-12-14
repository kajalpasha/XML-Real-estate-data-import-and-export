<?php
// no direct access
defined('_JEXEC') or die;
use Joomla\CMS\Table\Table;

class OsGh4uTableRmetrack extends Table {
	function __construct(&$_db) {
		parent::__construct('#__gh4u_rmexport_track', 'id', $_db);	
	}
}