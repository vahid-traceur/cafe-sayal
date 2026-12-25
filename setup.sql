CREATE TABLE docs
(
    coll VARCHAR(255) NOT NULL,
    id   VARCHAR(255) NOT NULL,
    data JSON         NOT NULL,
    PRIMARY KEY (coll, id)
);