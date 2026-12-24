CREATE TABLE IF NOT EXISTS loans (
  id            TEXT PRIMARY KEY,
  item_name     TEXT NOT NULL,
  borrower_name TEXT NOT NULL,
  lent_on       TEXT NOT NULL,
  returned_on   TEXT
);
CREATE INDEX IF NOT EXISTS loans_order ON loans (returned_on, lent_on);
