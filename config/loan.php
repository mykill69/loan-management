<?php

/*
| Lender details and the terms printed on the Loan Acknowledgement form.
| These are a starting template: have the lender (and ideally their counsel)
| review the wording before use. Placeholders in :braces are filled per loan.
*/

return [
    'lender' => [
        'name' => env('LENDER_NAME', env('APP_NAME', 'LoanDesk')),
        'address' => env('LENDER_ADDRESS', ''),
        'contact' => env('LENDER_CONTACT', ''),
    ],

    'terms' => [
        'The Borrower acknowledges receipt of the principal amount of :principal on :release_date.',
        'The Borrower agrees to repay the loan in :term equal monthly installments of :amortization each, beginning :first_due and ending :last_due, as shown in the attached Amortization Schedule (Annex A).',
        'Interest is computed at :rate on the diminishing (outstanding) principal balance. Total interest over the full term is :interest, for a total amount payable of :total.',
        'Each payment is applied first to overdue installments and then to the current installment, oldest first and interest before principal. Any amount paid in excess is applied to the principal balance: interest on the remaining installments is recomputed on the reduced balance and the loan is paid off sooner, while the monthly amortization stays the same. The Borrower may pay the loan in full at any time by paying the installments due plus the remaining principal balance.',
        'A payment smaller than the amount due is accepted as a partial payment. The unpaid portion remains due and, if not paid by the due date, the installment is considered overdue. Overdue amounts remain due and demandable and are collected first from the next payment.',
        'An official receipt will be issued for every payment. The Borrower should keep all receipts as proof of payment; payments made without an official receipt are not recognized.',
        'The Borrower shall promptly inform the Lender of any change in address, contact number or other information given for this loan.',
        'The Borrower consents to the collection and processing of their personal information for the purpose of evaluating, servicing and collecting this loan, in accordance with the Data Privacy Act of 2012 (RA 10173).',
        'The Borrower confirms that the loan terms, the finance charge and the repayment schedule were disclosed and explained before signing, as required by the Truth in Lending Act (RA 3765).',
    ],
];
