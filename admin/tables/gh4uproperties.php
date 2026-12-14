<?php
// no direct access
defined('_JEXEC') or die;
use Joomla\CMS\Table\Table;

/**
 * Crons Table
 * @package		Joomla.Administrator
 * @subpackage	com_oskyeroimport
 * @since		1.0
 */

class OsGh4uTableProperties extends Table
{
	function __construct(&$_db)
	{
		parent::__construct('#__gh4u_properties', 'id', $_db);
	}
}