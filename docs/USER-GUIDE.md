# King Trader Surgical Supplier: daily use

## First-time setup (once)
1. **Business settings** (administrator): enter name, address, phone, tax number and invoice terms. They print on every document.
2. **Users**: create an account for each staff member and tick the modules they may open. Change the default admin password from **My account** (click your name in the sidebar).
3. **Categories** and **Products**: add what you sell. Set the *low-stock alert* level and tick "has an expiry date" for medicines.
4. **Suppliers** and **Customers**: add them with payment terms. Enter the **opening balance** for anyone you already owe or who already owes you.
5. **Opening stock**: add it on the product form, or use **Stock & batches > Add stock** for batches already on your shelves.

## Every day
| Task | Where |
|---|---|
| Receive goods from a supplier | **Purchases > New purchase**: enter batch number and expiry for every line, choose cash, credit or partial. |
| Sell to a customer | **Sales invoices > New invoice**: search the product, set quantity, price and discount. Stock is taken from the batch that expires first. Expired stock is never sold. Print with **Print invoice**. |
| Customer pays an old balance | **Receipts & payments > Receive from customer**. |
| You pay a supplier | **Receipts & payments > Pay supplier**. |
| Customer returns goods | Open the sales invoice > **Return items**. |
| Return goods to a supplier | Open the purchase > **Return items**. |
| Wrong entry | Administrator opens the invoice or voucher and cancels it with a reason. Stock and balances are reversed, and the record stays visible as *Cancelled*. |

## Rules to remember
- Posted invoices, payments and returns can never be deleted, only cancelled by an administrator.
- An invoice with returns cannot be cancelled. A purchase whose stock has partly been sold cannot be cancelled. Use a return instead.
- Stock can never go below zero. If the system refuses a sale, the message says how much is available.
- A customer over their credit limit is blocked at the invoice.
- Each customer's and supplier's page shows a **statement of account** whose last balance equals the balance shown at the top.

## Reports (Reports menu)
Sales, Profit, Purchases, Current inventory, Expired and near-expiry stock, Low stock, Customer dues, Supplier dues. Every report can be printed or exported to CSV for Excel.
*Profit* is gross profit: net sales (after discounts and returns) minus the cost of the batches sold. Business expenses are not included.

## Backups
Back up the `king_trader` database regularly (phpMyAdmin > Export), before every update, and keep a copy off the computer.
