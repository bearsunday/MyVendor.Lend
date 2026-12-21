UPDATE loans
   SET item_name = :itemName, borrower_name = :borrowerName, lent_on = :lentOn
 WHERE id = :loanId
