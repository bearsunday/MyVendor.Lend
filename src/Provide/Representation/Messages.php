<?php

declare(strict_types=1);

namespace MyVendor\Lend\Provide\Representation;

/**
 * The words of the pages, in English. A term of the ALPS profile reads as its title there.
 *
 * @SuppressWarnings("PHPMD.TooManyFields")
 */
class Messages
{
    public protected(set) string $language = 'en';
    public protected(set) string $appName = 'Lending Log';
    public protected(set) string $list = 'List';
    public protected(set) string $viewList = 'View the list';
    public protected(set) string $backToList = 'Back to the list';
    public protected(set) string $previousPage = 'Previous page';
    public protected(set) string $nextPage = 'Next page';
    public protected(set) string $loanList = 'Things I lent';
    public protected(set) string $noLoan = 'No loans yet.';
    public protected(set) string $itemName = 'Item';
    public protected(set) string $borrowerName = 'Borrower';
    public protected(set) string $borrower = 'Borrower';
    public protected(set) string $lentOn = 'Lent on';
    public protected(set) string $lentOnOrToday = 'Lent on (today if empty)';
    public protected(set) string $whetherReturned = 'Returned?';
    public protected(set) string $returnedOn = 'Returned on';
    public protected(set) string $returned = 'Returned';
    public protected(set) string $notReturned = 'Not yet';
    public protected(set) string $createLoan = 'Record a loan';
    public protected(set) string $openLoan = 'Open the loan';
    public protected(set) string $returnLoan = 'Mark as returned';
    public protected(set) string $undoReturn = 'Remove the mark';
    public protected(set) string $updateLoan = 'Edit the loan';
    public protected(set) string $deleteLoan = 'Delete the loan';
    public protected(set) string $badInput = 'Write the item and the borrower in up to 50 characters each, and choose today or an earlier date for the day you lent it.';
    public protected(set) string $loanNotFound = 'That loan was not found.';
    public protected(set) string $pageNotFound = 'There is no such page.';
    public protected(set) string $forbidden = 'The request was not accepted. Open the page again and retry.';
    public protected(set) string $serverError = 'Something went wrong. Please try again in a while.';
}
