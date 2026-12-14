<?php
// no direct access
defined('_JEXEC') or die;
use Joomla\CMS\Table\Table;

/**
 * Crons Table
 * @package		Joomla.Administrator
 * @subpackage	com_gh4uosimport
 * @since		1.0
 */

class OsGh4uTableAgent extends JTable
{
	function __construct(&$_db)
	{
		parent::__construct('#__gh4u_agent', 'id', $_db);
	}
}