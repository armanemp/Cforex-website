# Direct USDT payment operations

## Supported networks

- TRON — Tether USD, TRC20, 6 decimals.
- Ethereum — Tether USD, ERC20, 6 decimals.
- BNB Smart Chain — Binance-Peg BSC-USD, BEP20, 18 decimals.

The BNB Smart Chain asset is Binance-Peg BSC-USD, not a native Tether-issued deployment. Its exact contract and precision are fixed in the plugin.

## Merchant setup

1. Install and activate Easy Digital Downloads 3.3.9 or later, set the store currency to USD and confirm the store uses a public HTTPS domain. Turn off EDD test mode for live settlement.
2. Activate Direct USDT Gateway. Its address and transaction tables are installed automatically.
3. Open Settings → Direct USDT Gateway and review the built-in readiness checklist: EDD API compatibility, HTTPS, database tables, USD currency, live mode, Checkout page, Confirmation page and WP-Cron.
4. Configure up to three independent HTTPS RPC/API endpoints per network, one per line. Use providers with adequate rate limits and uptime.
5. Add a reserve of unused public receiving addresses for each network, one per line. Enable each required network and save. Used addresses are never reused.
6. Open Downloads → Settings → Payments and enable the newly available gateway methods. For CFOREX, enable all three methods.
7. In CFOREX → Sales & Payments, finish the product setup (published product, fixed USD price and exactly one final ZIP), confirm the EDD Checkout and Confirmation/Receipt pages are published, resolve the displayed readiness blocker and enable storefront sales.
8. Keep WP-Cron operational. On low-traffic shared hosting, schedule wp-cron.php?doing_wp_cron once per minute with cPanel if needed.
9. Test a real low-value transaction and server-side verification on each chain before opening checkout to customers.

Create receiving addresses in a wallet you control. Keep signing keys offline. The plugin never asks for wallet private keys or seed phrases.

## Per-order address allocation

Each pending EDD order atomically consumes one unused address from the selected network's pool. An assigned address is never reused, including after invoice expiry, because a late transfer can still arrive. Maintain a healthy address reserve and add more addresses before a pool is exhausted.

## Verification and settlement

- The invoice is valid for 30 minutes. The exact amount, network, token contract and order-specific receiving address must match.
- Customers submit the transaction hash after sending funds.
- The server checks successful execution, the canonical token contract, recipient, exact integer amount, EVM chain ID, token precision and required confirmations.
- TRON transfers are checked against the solidified chain.
- A database uniqueness constraint prevents a transaction hash from completing more than one order.
- A browser redirect or customer-submitted status is never proof of payment.
- Expired, wrong-network, wrong-token, underpaid, overpaid, failed, unconfirmed or duplicate transfers are not auto-credited. Their submitted transaction hashes and reasons are stored on the EDD order and shown in its admin details for manual review.

## Hosting

Use public HTTPS RPC endpoints with adequate rate limits and uptime. Shared hosting can run the request-based verification flow, but provider rate limits and outbound HTTPS restrictions must be tested on the actual host. The plugin does not require Docker, a permanent node process or a hosted payment processor.

## Security

Never paste private keys or seed phrases into WordPress. Keep wallet signing material offline. Only public receiving addresses and transaction metadata are stored.
