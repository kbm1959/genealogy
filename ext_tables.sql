CREATE TABLE tx_genealogy_domain_model_furtherrelation (
	sorting_rself int(11) NOT NULL DEFAULT '0',
	sorting_relation int(11) NOT NULL DEFAULT '0',
);

CREATE TABLE tx_genealogy_domain_model_marriage (
	sorting_self int(11) NOT NULL DEFAULT '0',
	sorting_spouse int(11) NOT NULL DEFAULT '0',
);

CREATE TABLE tx_genealogy_domain_model_location (
	label_name varchar(255) NOT NULL DEFAULT '',
	sorting_child int(11) NOT NULL DEFAULT '0',
);

CREATE TABLE pages (
	tx_genealogy_data_folder int(11) unsigned NOT NULL DEFAULT 0,
);
