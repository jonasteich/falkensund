# TYPO3 creates single "group" relations as text columns. Both are joined on, so they need to be integers.
CREATE TABLE tx_fsevents_registration (
    event int(11) unsigned DEFAULT '0' NOT NULL,
    KEY event_status (event, status(20)),
    KEY event_email (event, email(80))
);
CREATE TABLE tx_fsevents_event (
    location int(11) unsigned DEFAULT '0' NOT NULL,
    KEY starts (starts_at)
);
