# Restoring King Trader

This folder holds only the King Trader code, not Laravel itself. Use setup-king-trader.ps1 (next to
king-trader-source.zip) to build a fresh Laravel 12 project and copy this code into it.

Your data lives in the MySQL database `king_trader`, not in the project folder. If that database still
exists in phpMyAdmin, the restore reuses it and all invoices, products and balances come back.

After restoring: push to a private GitHub repository, and schedule backup-king-trader.ps1.
