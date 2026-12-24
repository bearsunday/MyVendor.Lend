SELECT id, item_name, borrower_name, lent_on, returned_on
  FROM loans
 WHERE id = :loanId
