CREATE TABLE IF NOT EXISTS `#__gh4u_import` (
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
) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;

CREATE TABLE IF NOT EXISTS `#__gh4u_agent` (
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
) ENGINE=MyISAM DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;

CREATE TABLE IF NOT EXISTS `#__gh4u_photos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pkid` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `ordering` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;

CREATE TABLE IF NOT EXISTS `#__gh4u_properties` (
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
  `features` longtext DEFAULT NULL,
  `checked` tinyint(1) NOT NULL DEFAULT '0',
  `imported` tinyint(1) NOT NULL DEFAULT '0',
  `description_es` text,
  PRIMARY KEY (`id`)) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;
  
  CREATE TABLE IF NOT EXISTS `#__gh4u_crons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) DEFAULT NULL,
  `feed_url` varchar(255) DEFAULT NULL,
  `agent_id` int(11) DEFAULT NULL,
  `pro_type` int(11) DEFAULT NULL,
  `sale_property_type` int(11) NOT NULL DEFAULT '0',
  `country_id` int(3) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
  ) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;
  
CREATE TABLE IF NOT EXISTS `#__gh4u_cron_properties` (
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
) ENGINE=MyISAM  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;


CREATE TABLE IF NOT EXISTS `#__gh4u_cron_photos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pcid` int(11) NOT NULL,
  `id_cron` int(11) DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `ordering` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;
  
  CREATE TABLE IF NOT EXISTS `#__gh4u_feeds_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_cron` int(11) DEFAULT NULL,
  `log_added` int(11) DEFAULT NULL,
  `log_edited` int(11) DEFAULT NULL,
  `log_deleted` int(11) DEFAULT NULL,
  `run_by` tinyint(1) DEFAULT NULL,
  `run_time` varchar(30) NOT NULL,
  PRIMARY KEY (`id`)
  ) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;
  

CREATE TABLE IF NOT EXISTS `#__gh4u_config_export` (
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
) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

CREATE TABLE IF NOT EXISTS `#__gh4u_maps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_cron` int(11) DEFAULT NULL,
  `feed_cat` varchar(255) DEFAULT NULL,
  `osrs_map` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1 ;

CREATE TABLE IF NOT EXISTS `#__gh4u_rightmove_setting` (
  `id` int(11) NOT NULL,
  `mode` tinyint(4) NOT NULL,
  `network_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `key_pass` varchar(50) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

INSERT INTO `#__gh4u_rightmove_setting` (`id`, `mode`, `network_id`, `branch_id`, `key_pass`) VALUES
(1, 0, 0, 0, '');

CREATE TABLE IF NOT EXISTS `#__gh4u_scmaps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_cron` int(11) NOT NULL,
  `rstate` varchar(100) NOT NULL,
  `rcity` varchar(100) NOT NULL,
  `lstate` int(11) DEFAULT '0',
  `lcity` int(11) DEFAULT '0',
  `mapped` tinyint(4) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1;