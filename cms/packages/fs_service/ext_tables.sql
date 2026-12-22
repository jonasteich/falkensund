CREATE TABLE tx_fsservice_outage (
    KEY current_outages (state, starts_at)
);
CREATE TABLE tx_fsservice_outage_update (
    KEY outage (outage)
);
CREATE TABLE tx_fsservice_subscription (
    email varchar(180) DEFAULT '' NOT NULL,
    nonce varchar(32) DEFAULT '' NOT NULL,
    UNIQUE KEY site_email (site, email)
);
CREATE TABLE tx_fsservice_meter (
    owner int(11) unsigned DEFAULT '0' NOT NULL,
    KEY owner (owner)
);
CREATE TABLE tx_fsservice_reading (
    meter int(11) unsigned DEFAULT '0' NOT NULL,
    UNIQUE KEY one_per_day (meter, read_on)
);
