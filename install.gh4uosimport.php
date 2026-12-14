<?php
// no direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\Filesystem\File;
use Joomla\Registry\Registry;
use Joomla\CMS\Factory;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\Path;

error_reporting(E_ERROR | E_PARSE);

class com_gh4uosimportInstallerScript {
	public static $languageFiles = array('en-GB');
	
	/**
	 * Method to run before installing the component	 
	 */
	public function preflight($type, $parent)
	{
		//Backup the old language file
		foreach (self::$languageFiles as $languageFile)
		{
			$filename = $languageFile.'.com_gh4uosimport.ini';
			if (is_file(Path::clean(JPATH_ROOT . '/language/'.$languageFile.'/' . $filename)))
			{
				File::copy(JPATH_ROOT . '/language/'.$languageFile.'/' . $filename, JPATH_ROOT . '/language/'.$languageFile.'/bak.' . $filename);
			}

			if (is_file(Path::clean(JPATH_ROOT . '/administrator/language/'.$languageFile.'/' . $filename)))
			{
				File::copy(JPATH_ROOT . '/administrator/language/'.$languageFile.'/' . $filename, JPATH_ROOT . '/administrator/language/'.$languageFile.'/bak.' . $filename);
			}
		}
	}
	
	public function install($parent) {
		$this->com_install() ;
	}
	
	public function update($parent) {
		$this->com_update();
	}

	/**
	 * Method to run after installing the component	 
	 */
	public function postflight($type, $parent)
	{			
		$db = Factory::getDbo();
		
		$config = new JConfig();
		$dbname = $config->db;
		$prefix = $config->dbprefix;
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '".$dbname."' AND table_name = '".$prefix."gh4u_maps'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_maps` (
							  `id` int(11) NOT NULL AUTO_INCREMENT,
							  `id_cron` int(11) DEFAULT NULL,
							  `feed_cat` varchar(255) DEFAULT NULL,
							  `osrs_map` int(11) DEFAULT NULL,
							  PRIMARY KEY (`id`)
							) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;");
			$db->query();
		}
		
		$db->setQuery("SHOW COLUMNS FROM `#__gh4u_cron_properties` LIKE 'new_build'");
		$db->execute();
		$exist = $db->getNumRows();
		
		if (!$exist)
		{
			$db->setQuery("ALTER TABLE `#__gh4u_cron_properties` ADD `new_build` INT(1) NOT NULL AFTER `category`");
			$db->execute();
		}
		
		$db->setQuery("SHOW COLUMNS FROM `#__gh4u_cron_properties` LIKE 'built'");
		$db->execute();
		$exist = $db->getNumRows();
		
		if (!$exist)
		{
			$db->setQuery("ALTER TABLE `#__gh4u_cron_properties` ADD `built` VARCHAR(10) NOT NULL AFTER `plot`");
			$db->execute();
		}
		
		$db->setQuery("ALTER TABLE `#__gh4u_cron_properties` MODIFY `features` LONGTEXT DEFAULT NULL");
		$db->execute();
		
		// Custom field: Pool
		$db->setQuery('SELECT id FROM #__osrs_extra_fields WHERE field_name LIKE "pool%" AND published = 1 LIMIT 1');
		$db->execute();
		if($db->getNumRows()) {
			$pfid = $db->loadResult();
			
			// if option field not exist
			$db->setQuery('SELECT id FROM #__osrs_extra_field_options WHERE field_id = '.$pfid.' AND LOWER(field_option) LIKE "yes"');
			$db->execute();
			if(!$db->getNumRows()) {
				$q = 'INSERT INTO #__osrs_extra_field_options (id, field_id, field_option, ordering) VALUES (null, '.$pfid.', "Yes", 1)';
				$db->setQuery($q);
				$db->execute();
			}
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
			
			$q = 'INSERT INTO #__osrs_extra_field_options (id, field_id, field_option, ordering) VALUES (null, '.$pfid.', "Yes", 1)';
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
			$q = 'INSERT INTO #__osrs_extra_field_types (id, fid, type_id) VALUES '.implode(',', $tVals);
			$db->setQuery($q);
			$db->execute();
		}	
	}
	
	public function com_install() {
		jimport('joomla.filesystem.file') ;
		jimport('joomla.filesystem.folder') ;
		define('DS',DIRECTORY_SEPARATOR);
		$db = & Factory::getDBO();
		
		$config = new JConfig();
		$dbname = $config->db;
		$prefix = $config->dbprefix;
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_import'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_import` (
						  `id` int(11) NOT NULL AUTO_INCREMENT,
						  `version` varchar(5) NOT NULL,
						  `import_time` datetime DEFAULT NULL,
						  `nproperties` int(6) DEFAULT '0',
						  `completed` tinyint(1) unsigned DEFAULT '0',
						  `nproperties_imported` int(6) DEFAULT '0',
						  `nproperties_error` int(6) DEFAULT '0',
						  `agent_id` int(11) DEFAULT NULL,
						  `pro_type` int(11) DEFAULT NULL,
						  `sale_property_type` int(11) NOT NULL DEFAULT '0',
						  `country_id` int(3) NOT NULL DEFAULT '0',
						  `use_image` tinyint(1) NOT NULL DEFAULT '0',
						  `image_path` varchar(255) NOT NULL,
						  PRIMARY KEY (`id`)
						) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;");
			$db->query();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_agent'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_agent` (
						  `id` int(11) NOT NULL AUTO_INCREMENT,
						  `kid` int(11) DEFAULT NULL,
						  `agent_id` int(11) DEFAULT NULL,
						  `name` varchar(255) DEFAULT NULL,
						  `email` varchar(255) DEFAULT NULL,
						  `phone` varchar(50) DEFAULT NULL,
						  `mobile` varchar(50) DEFAULT NULL,
						  `fax` varchar(50) DEFAULT NULL,
						  `address` varchar(255) DEFAULT NULL,
						  `city` varchar(255) DEFAULT NULL,
						  `state` varchar(255) DEFAULT NULL,
						  `postcode` varchar(20) DEFAULT NULL,
						  `country` varchar(50) DEFAULT NULL,
						  PRIMARY KEY (`id`)
						) ENGINE=MyISAM DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;");
			$db->query();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_photos'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_photos` (
						  `id` int(11) NOT NULL AUTO_INCREMENT,
						  `pkid` int(11) DEFAULT NULL,
						  `image` varchar(255) DEFAULT NULL,
						  `ordering` int(11) DEFAULT NULL,
						  PRIMARY KEY (`id`)
						) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;");
			$db->query();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_properties'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_properties` (
						  `id` int(11) NOT NULL AUTO_INCREMENT,
						  `kid` int(11) DEFAULT '0',
						  `pid` int(11) DEFAULT '0',
						  `pkid` int(11) DEFAULT '0',
						  `created_date` datetime DEFAULT NULL,
						  `ref` varchar(255) DEFAULT NULL,
						  `price` decimal(15,2) DEFAULT NULL,
						  `curr` varchar(10) DEFAULT NULL,
						  `price_freq` varchar(255) DEFAULT NULL,
						  `category` varchar(255) DEFAULT NULL,
						  `location_detail` varchar(255) DEFAULT NULL,
						  `city` varchar(50) DEFAULT NULL,
						  `state` varchar(50) DEFAULT NULL,
						  `postcode` varchar(20) DEFAULT NULL,
						  `lat_add` varchar(20) DEFAULT NULL,
						  `long_add` varchar(20) DEFAULT NULL,
						  `beds` tinyint(2) unsigned DEFAULT '0',
						  `baths` tinyint(2) unsigned DEFAULT '0',
						  `pool` tinyint(2) unsigned DEFAULT '0',
						  `plot` varchar(10) NOT NULL,
						  `consumption` varchar(2) DEFAULT NULL,
						  `emission` varchar(2) DEFAULT NULL,
						  `description` text,
						  `notes` text,
						  `features` varchar(255) DEFAULT NULL,
						  `checked` tinyint(1) NOT NULL DEFAULT '0',
						  `imported` tinyint(1) NOT NULL DEFAULT '0',
						  `description_es` text,
						  PRIMARY KEY (`id`)
						) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;");
			$db->query();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_cron_photos'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_cron_photos` (
						  `id` int(11) NOT NULL AUTO_INCREMENT,
						  `pcid` int(11) DEFAULT NULL,
						  `id_cron` int(11) DEFAULT NULL,
						  `image` varchar(255) DEFAULT NULL,
						  `ordering` int(11) DEFAULT NULL,
						  PRIMARY KEY (`id`)
						) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;");
			$db->query();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_cron_properties'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_cron_properties` (
						  `id` int(11) NOT NULL AUTO_INCREMENT,
						  `id_cron` int(11) DEFAULT '0',
						  `created_date` datetime DEFAULT NULL,
						  `ref` varchar(255) DEFAULT NULL,
						  `price` decimal(15,2) DEFAULT NULL,
						  `curr` varchar(10) DEFAULT NULL,
						  `price_freq` varchar(255) DEFAULT NULL,
						  `category` varchar(255) DEFAULT NULL,
						  `location_detail` varchar(255) DEFAULT NULL,
						  `city` varchar(50) DEFAULT NULL,
						  `state` varchar(50) DEFAULT NULL,
						  `postcode` varchar(20) DEFAULT NULL,
						  `lat_add` varchar(20) DEFAULT NULL,
						  `long_add` varchar(20) DEFAULT NULL,
						  `beds` tinyint(2) unsigned DEFAULT '0',
						  `baths` tinyint(2) unsigned DEFAULT '0',
						  `pool` tinyint(2) unsigned DEFAULT '0',
						  `plot` varchar(10) NOT NULL,
						  `consumption` varchar(2) DEFAULT NULL,
						  `emission` varchar(2) DEFAULT NULL,
						  `description` text,
						  `notes` text,
						  `features` varchar(255) DEFAULT NULL,
						  `checked` tinyint(1) NOT NULL DEFAULT '0',
						  `imported` tinyint(1) NOT NULL DEFAULT '0',
						  `description_es` text,
						  PRIMARY KEY (`id`)
						) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;");
			$db->query();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_crons'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_crons` (
							`id` int(11) NOT NULL AUTO_INCREMENT,
							`title` varchar(100) DEFAULT NULL,
							`feed_url` varchar(255) DEFAULT NULL,
							`agent_id` int(11) DEFAULT NULL,
							`pro_type` int(11) DEFAULT NULL,
							`sale_property_type` int(11) NOT NULL DEFAULT '0',
							`country_id` int(3) NOT NULL DEFAULT '0',
							PRIMARY KEY (`id`)
						) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;");
			$db->query();
		}		
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_feeds_log'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_feeds_log` (
							`id` int(11) NOT NULL AUTO_INCREMENT,
							`id_cron` int(11) DEFAULT NULL,
							`log_added` int(11) DEFAULT NULL,
							`log_edited` int(11) DEFAULT NULL,
							`log_deleted` int(11) DEFAULT NULL,
							`run_by` tinyint(1) DEFAULT NULL,
							`run_time` varchar(30) NOT NULL,
							PRIMARY KEY (`id`)
						) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;");
			$db->query();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_config_export'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_config_export` (
							  `id` int(11) NOT NULL AUTO_INCREMENT,
							  `title` varchar(50) NOT NULL,
							  `pre_ref` varchar(20) DEFAULT NULL,
							  `categories` varchar(255) DEFAULT NULL,
							  `ignored_c` varchar(255) DEFAULT '0',
							  `all_agents` tinyint(1) NOT NULL,
							  `agent_ids` varchar(255) DEFAULT NULL,
							  `not_sold_or_all` tinyint(1) NOT NULL,
							  `pro_type` int(3) NOT NULL,
							  `featured` tinyint(1) NOT NULL,
							  `published` tinyint(1) NOT NULL,
							  `custom` varchar(255) DEFAULT NULL,
							  `file` varchar(30) NOT NULL,
							  PRIMARY KEY (`id`)
							) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;");
			$db->query();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_rightmove_setting'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_rightmove_setting` (
							    `id` int(11) NOT NULL AUTO_INCREMENT,
								`mode` tinyint(4) NOT NULL,
								`network_id` int(11) NOT NULL,
								`branch_id` int(11) NOT NULL,
								`key_pass` varchar(50) NOT NULL,
								PRIMARY KEY (`id`)
							  ) ENGINE=MyISAM DEFAULT CHARSET=latin1;");
			$db->query();
			
			$db->setQuery("INSERT INTO `#__gh4u_rightmove_setting` (`id`, `mode`, `network_id`, `branch_id`, `key_pass`) VALUES(1, 0, 0, 0, '');");
			$db->query();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_scmaps'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_scmaps` (
							  `id` int(11) NOT NULL AUTO_INCREMENT,
							  `id_cron` int(11) NOT NULL,
							  `rstate` varchar(100) NOT NULL,
							  `rcity` varchar(100) NOT NULL,
							  `lstate` int(11) DEFAULT '0',
							  `lcity` int(11) DEFAULT '0',
							  `mapped` tinyint(4) NOT NULL DEFAULT '0',
							  PRIMARY KEY (`id`)
							) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1;");
			$db->query();
		}
	}

	public function com_update() {
		jimport('joomla.filesystem.file') ;
		jimport('joomla.filesystem.folder') ;
		define('DS',DIRECTORY_SEPARATOR);
		$db = & Factory::getDBO();
		
		$config = new JConfig();
		$dbname = $config->db;
		$prefix = $config->dbprefix;
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_maps'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_maps` (
							  `id` int(11) NOT NULL AUTO_INCREMENT,
							  `id_cron` int(11) DEFAULT NULL,
							  `feed_cat` varchar(255) DEFAULT NULL,
							  `osrs_map` int(11) DEFAULT NULL,
							  PRIMARY KEY (`id`)
							) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;");
			$db->query();
		}
		
		$db->setQuery("SHOW COLUMNS FROM `#__gh4u_cron_properties` LIKE 'new_build'");
		$db->execute();
		$exist = $db->getNumRows();
		
		if (!$exist)
		{
			$db->setQuery("ALTER TABLE `#__gh4u_cron_properties` ADD `new_build` INT(1) NOT NULL AFTER `category`");
			$db->execute();
		}
		
		$db->setQuery("SHOW COLUMNS FROM `#__gh4u_cron_properties` LIKE 'built'");
		$db->execute();
		$exist = $db->getNumRows();
		
		if (!$exist)
		{
			$db->setQuery("ALTER TABLE `#__gh4u_cron_properties` ADD `built` VARCHAR(10) NOT NULL AFTER `plot`");
			$db->execute();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_rightmove_setting'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_rightmove_setting` (
							    `id` int(11) NOT NULL AUTO_INCREMENT,
								`mode` tinyint(4) NOT NULL,
								`network_id` int(11) NOT NULL,
								`branch_id` int(11) NOT NULL,
								`key_pass` varchar(50) NOT NULL,
								PRIMARY KEY (`id`)
							  ) ENGINE=MyISAM DEFAULT CHARSET=latin1;");
			$db->query();
			
			$db->setQuery("INSERT INTO `#__gh4u_rightmove_setting` (`id`, `mode`, `network_id`, `branch_id`, `key_pass`) VALUES(1, 0, 0, 0, '');");
			$db->query();
		}
		
		$db->setQuery("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$dbname' AND table_name = '".$prefix."gh4u_scmaps'");
		$count = $db->loadResult();
		if($count == 0){
			$db->setQuery("CREATE TABLE IF NOT EXISTS `#__gh4u_scmaps` (
							  `id` int(11) NOT NULL AUTO_INCREMENT,
							  `id_cron` int(11) NOT NULL,
							  `rstate` varchar(100) NOT NULL,
							  `rcity` varchar(100) NOT NULL,
							  `lstate` int(11) DEFAULT '0',
							  `lcity` int(11) DEFAULT '0',
							  `mapped` tinyint(4) NOT NULL DEFAULT '0',
							  PRIMARY KEY (`id`)
							) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1;");
			$db->query();
		}
	}
}
?>