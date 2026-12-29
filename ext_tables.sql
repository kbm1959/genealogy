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

CREATE TABLE tx_genealogy_domain_model_event (
	person int(11) unsigned NOT NULL DEFAULT 0,
	marriage int(11) unsigned NOT NULL DEFAULT 0,

	KEY person (person),
	KEY marriage (marriage)
);

CREATE TABLE tx_genealogy_domain_model_furthername (
	person int(11) unsigned NOT NULL DEFAULT 0,

	KEY person (person)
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
