-- eSauti Queue Table
CREATE TABLE IF NOT EXISTS `PREFIX_esauti_queue` (
  `id_queue` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` varchar(64) NOT NULL,
  `event_type` varchar(64) NOT NULL,
  `payload` longtext NOT NULL,
  `status` enum('pending','processing','delivered','failed','dead') NOT NULL DEFAULT 'pending',
  `attempts` int(11) NOT NULL DEFAULT 0,
  `next_attempt_at` datetime DEFAULT NULL,
  `last_error` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id_queue`),
  UNIQUE KEY `event_id` (`event_id`),
  KEY `status` (`status`),
  KEY `next_attempt_at` (`next_attempt_at`),
  KEY `event_type` (`event_type`)
) ENGINE=ENGINE_TYPE DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- eSauti Contact Link Table
CREATE TABLE IF NOT EXISTS `PREFIX_esauti_contact_link` (
  `id_link` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_customer` bigint(20) unsigned DEFAULT NULL,
  `email` varchar(190) NOT NULL,
  `esauti_contact_id` varchar(64) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id_link`),
  KEY `id_customer` (`id_customer`),
  KEY `email` (`email`),
  KEY `esauti_contact_id` (`esauti_contact_id`)
) ENGINE=ENGINE_TYPE DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- eSauti Logs Table
CREATE TABLE IF NOT EXISTS `PREFIX_esauti_logs` (
  `id_log` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `level` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `context` longtext DEFAULT NULL,
  `event_id` varchar(64) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id_log`),
  KEY `level` (`level`),
  KEY `event_id` (`event_id`),
  KEY `created_at` (`created_at`)
) ENGINE=ENGINE_TYPE DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

