CREATE TABLE tx_genealogy_domain_model_person (
	birth_day int(11) NOT NULL DEFAULT '0',
	birth_month int(11) NOT NULL DEFAULT '0',
	birth_year int(11) NOT NULL DEFAULT '0',
	birth_precision int(11) DEFAULT '0' NOT NULL,
	death_day int(11) NOT NULL DEFAULT '0',
	death_month int(11) NOT NULL DEFAULT '0',
	death_year int(11) NOT NULL DEFAULT '0',
	death_precision int(11) DEFAULT '0' NOT NULL,
	burial_day int(11) NOT NULL DEFAULT '0',
	burial_month int(11) NOT NULL DEFAULT '0',
	burial_year int(11) NOT NULL DEFAULT '0',
	burial_precision int(11) DEFAULT '0' NOT NULL,
	baptism_day int(11) NOT NULL DEFAULT '0',
	baptism_month int(11) NOT NULL DEFAULT '0',
	baptism_year int(11) NOT NULL DEFAULT '0',
	baptism_precision int(11) DEFAULT '0' NOT NULL,
	comment text NOT NULL DEFAULT '',
	address text NOT NULL DEFAULT '',
	phone text NOT NULL DEFAULT '',
	mobile text NOT NULL DEFAULT '',
	address_in_use smallint(1) unsigned NOT NULL DEFAULT '0',
	gender char(1) NOT NULL DEFAULT '',
	death_reason text NOT NULL DEFAULT '',
	education text NOT NULL DEFAULT '',
	source_general text NOT NULL DEFAULT '',
	media int(11) unsigned NOT NULL DEFAULT '0',
	media_title text NOT NULL DEFAULT '',
	media_poster int(11) unsigned NOT NULL DEFAULT '0',
	image int(11) unsigned NOT NULL DEFAULT '0',
	image_caption text NOT NULL DEFAULT '',
	image_titletext text NOT NULL DEFAULT '',
	image_alttext text NOT NULL DEFAULT '',
	email text NOT NULL DEFAULT '',
	label_name text NOT NULL DEFAULT '',
	birth_name int(11) unsigned DEFAULT '0',
	first_name int(11) unsigned NOT NULL DEFAULT '0',
	father int(11) unsigned DEFAULT '0',
	mother int(11) unsigned DEFAULT '0',
	birth_location int(11) unsigned DEFAULT '0',
	birth_source int(11) unsigned NOT NULL DEFAULT '0',
	profession int(11) unsigned NOT NULL DEFAULT '0',
	death_location int(11) unsigned DEFAULT '0',
	death_source int(11) unsigned NOT NULL DEFAULT '0',
	burial_location int(11) unsigned DEFAULT '0',
	burial_source int(11) unsigned NOT NULL DEFAULT '0',
	baptism_location int(11) unsigned DEFAULT '0',
	baptism_source int(11) unsigned NOT NULL DEFAULT '0',
	city int(11) unsigned DEFAULT '0',
	life_location int(11) unsigned DEFAULT '0',
	denomination int(11) unsigned DEFAULT '0',
	title int(11) unsigned NOT NULL DEFAULT '0',
	name_suffix int(11) unsigned NOT NULL DEFAULT '0',
	title_suffix int(11) unsigned NOT NULL DEFAULT '0',
	relation int(11) unsigned NOT NULL DEFAULT '0',
	partners int(11) unsigned NOT NULL DEFAULT '0'
);

CREATE TABLE tx_genealogy_domain_model_surnames (
	sn_name varchar(255) NOT NULL DEFAULT '',
	sn_comment varchar(255) NOT NULL DEFAULT ''
);

CREATE TABLE tx_genealogy_domain_model_givennames (
	gn_name varchar(255) NOT NULL DEFAULT '',
	gn_comment varchar(255) NOT NULL DEFAULT ''
);

CREATE TABLE tx_genealogy_domain_model_location (
	city varchar(255) NOT NULL DEFAULT '',
	zip int(11) NOT NULL DEFAULT '0',
	label_name varchar(255) NOT NULL DEFAULT '',
	lo_comment varchar(255) NOT NULL DEFAULT '',
	longitude varchar(255) NOT NULL DEFAULT '',
	latitude varchar(255) NOT NULL DEFAULT '',
	location_link varchar(255) NOT NULL DEFAULT '',
	country text NOT NULL,
	region int(11) unsigned DEFAULT '0'
);

CREATE TABLE tx_genealogy_domain_model_source (
	source text NOT NULL DEFAULT '',
	s_comment varchar(255) NOT NULL DEFAULT '',
	source_link varchar(255) NOT NULL DEFAULT ''
);

CREATE TABLE tx_genealogy_domain_model_profession (
	profession varchar(255) NOT NULL DEFAULT '',
	p_comment text NOT NULL DEFAULT ''
);

CREATE TABLE tx_genealogy_domain_model_statictables (
	some_property varchar(255) NOT NULL DEFAULT ''
);

CREATE TABLE tx_genealogy_domain_model_denomination (
	short_title varchar(255) NOT NULL DEFAULT '',
	long_title varchar(255) NOT NULL DEFAULT '',
	d_comment text NOT NULL DEFAULT ''
);

CREATE TABLE tx_genealogy_domain_model_titles (
	title_long varchar(255) NOT NULL DEFAULT '',
	title_short varchar(255) NOT NULL DEFAULT '',
	title_comment text NOT NULL DEFAULT ''
);

CREATE TABLE tx_genealogy_domain_model_namesuffixes (
	name_suffix_short varchar(255) NOT NULL DEFAULT '',
	name_suffix_long varchar(255) NOT NULL DEFAULT '',
	name_suffix_comment text NOT NULL DEFAULT ''
);

CREATE TABLE tx_genealogy_domain_model_titlesuffixes (
	title_suffix_short varchar(255) NOT NULL DEFAULT '',
	title_suffix_long varchar(255) NOT NULL DEFAULT '',
	title_suffix_comment text NOT NULL DEFAULT ''
);

CREATE TABLE tx_genealogy_domain_model_furtherrelation (
	person int(11) unsigned DEFAULT '0' NOT NULL,
	sorting_person int(11) NOT NULL DEFAULT '0',
	sorting_relation int(11) NOT NULL DEFAULT '0',
	further_relation int(11) unsigned DEFAULT '0'
);

CREATE TABLE tx_genealogy_domain_model_marriage (
	person int(11) unsigned DEFAULT '0' NOT NULL,
	married smallint(1) unsigned NOT NULL DEFAULT '0',
	marriage_day int(11) NOT NULL DEFAULT '0',
	marriage_month int(11) NOT NULL DEFAULT '0',
	marriage_year int(11) NOT NULL DEFAULT '0',
	marriage_precision int(11) DEFAULT '0' NOT NULL,
	divorce_day int(11) NOT NULL DEFAULT '0',
	divorce_month int(11) NOT NULL DEFAULT '0',
	divorce_year int(11) NOT NULL DEFAULT '0',
	divorce_precision int(11) DEFAULT '0' NOT NULL,
	divorced smallint(1) unsigned NOT NULL DEFAULT '0',
	sorting_person int(11) NOT NULL DEFAULT '0',
	sorting_spouse int(11) NOT NULL DEFAULT '0',
	m_comment text NOT NULL DEFAULT '',
	spouse text NOT NULL,
	m_marriage_name int(11) unsigned DEFAULT '0',
	f_marriage_name int(11) unsigned DEFAULT '0',
	marriage_location int(11) unsigned DEFAULT '0',
	marriage_source int(11) unsigned NOT NULL DEFAULT '0',
	divorce_location int(11) unsigned DEFAULT '0',
	divorce_source int(11) unsigned NOT NULL DEFAULT '0'
);
