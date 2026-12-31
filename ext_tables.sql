# The records are not translated: TCA has no language field. Queries skip translations from older versions by this column.
CREATE TABLE tx_genealogy_domain_model_furtherrelation (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
	sorting_rself int(11) NOT NULL DEFAULT '0',
	sorting_relation int(11) NOT NULL DEFAULT '0',
);

CREATE TABLE tx_genealogy_domain_model_marriage (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
	sorting_self int(11) NOT NULL DEFAULT '0',
	sorting_spouse int(11) NOT NULL DEFAULT '0',
);

CREATE TABLE tx_genealogy_domain_model_location (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
	label_name varchar(255) NOT NULL DEFAULT '',
	sorting_child int(11) NOT NULL DEFAULT '0',
);

CREATE TABLE tx_genealogy_domain_model_event (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
	person int(11) unsigned NOT NULL DEFAULT 0,
	marriage int(11) unsigned NOT NULL DEFAULT 0,
	sorting int(11) NOT NULL DEFAULT 0,

	KEY person (person),
	KEY marriage (marriage)
);

CREATE TABLE tx_genealogy_domain_model_furthername (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
	person int(11) unsigned NOT NULL DEFAULT 0,

	KEY person (person)
);

# Every record belongs to a person or a marriage, and it can belong to one of their events or further names, see SourceDetails.
CREATE TABLE tx_genealogy_domain_model_sourcedetail (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
	person int(11) unsigned NOT NULL DEFAULT 0,
	marriage int(11) unsigned NOT NULL DEFAULT 0,
	event int(11) unsigned NOT NULL DEFAULT 0,
	furthername int(11) unsigned NOT NULL DEFAULT 0,
	source int(11) unsigned NOT NULL DEFAULT 0,

	KEY person (person),
	KEY marriage (marriage),
	KEY event (event),
	KEY furthername (furthername),
	KEY source (source)
);

CREATE TABLE pages (
	tx_genealogy_data_folder int(11) unsigned NOT NULL DEFAULT 0,
);

# Proposals and log of the edits on the website, see ChangeRequestRepository. There is no TCA for this table on purpose.
CREATE TABLE tx_genealogy_changerequest (
	uid int(11) unsigned NOT NULL auto_increment,
	pid int(11) unsigned NOT NULL DEFAULT 0,
	crdate int(11) unsigned NOT NULL DEFAULT 0,
	person int(11) unsigned NOT NULL DEFAULT 0,
	is_new smallint(5) unsigned NOT NULL DEFAULT 0,
	fe_user int(11) unsigned NOT NULL DEFAULT 0,
	fe_username varchar(255) NOT NULL DEFAULT '',
	status smallint(5) unsigned NOT NULL DEFAULT 0,
	direct smallint(5) unsigned NOT NULL DEFAULT 0,
	changes mediumtext,
	message text,
	reviewer int(11) unsigned NOT NULL DEFAULT 0,
	reviewer_name varchar(255) NOT NULL DEFAULT '',
	reviewed_at int(11) unsigned NOT NULL DEFAULT 0,
	review_comment text,

	PRIMARY KEY (uid),
	KEY status (status),
	KEY person_user (person, fe_user),
	KEY fe_user (fe_user)
);

CREATE TABLE tx_genealogy_domain_model_denomination (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
);

CREATE TABLE tx_genealogy_domain_model_givennames (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
);

CREATE TABLE tx_genealogy_domain_model_namesuffixes (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
);

CREATE TABLE tx_genealogy_domain_model_person (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
);

CREATE TABLE tx_genealogy_domain_model_profession (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
);

CREATE TABLE tx_genealogy_domain_model_source (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
);

CREATE TABLE tx_genealogy_domain_model_surnames (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
);

CREATE TABLE tx_genealogy_domain_model_titles (
	sys_language_uid int(11) NOT NULL DEFAULT 0,
);
