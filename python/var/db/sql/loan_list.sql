SELECT id, item_name, borrower_name, lent_on, returned_on
  FROM loans
 ORDER BY returned_on IS NOT NULL,
          CASE WHEN returned_on IS NULL THEN lent_on END ASC,
          returned_on DESC,
          id
