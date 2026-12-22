REPLACE INTO `#__mjtc_support_config` (`configname`, `configvalue`, `configfor`) VALUES ('versioncode','1.2.8','default');
REPLACE INTO `#__mjtc_support_config` (`configname`, `configvalue`, `configfor`) VALUES ('productversion','128','default');
UPDATE `#__mjtc_support_config` SET `configvalue` = TRIM(BOTH ',' FROM REPLACE(REPLACE(CONCAT(',', `configvalue`, ','), ',3gp,', ','), ',3g2,', ',')) WHERE `configname` = 'file_extension';
