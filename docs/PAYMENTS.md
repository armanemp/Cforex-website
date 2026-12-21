# USDT payment operations

## Supported checkout methods

- Tether on Tron — `usdttrc20`.
- Tether on Ethereum — `usdterc20`.
- Tether on BNB Smart Chain — `usdtbsc`.

The three networks are separate EDD gateway choices so a customer cannot accidentally select one chain and receive an address on another. No BTC, ETH, BNB, card, bank-transfer or other rail is added by CFOREX Core.

## Merchant setup

1. Create/verify the merchant account with NOWPayments.
2. Configure the receiving wallet for each of the three exact USDT networks in Payment Settings.
3. Create an API key and an IPN secret.
4. Set the public callback URL shown by the CFOREX admin dashboard.
5. Paste the API key and IPN secret in CFOREX → مرکز مدیریت. Keep them private.
6. Confirm the WordPress EDD store currency is USD unless the store has a deliberate reason to price in another currency.
7. Enable the gateway only after a real end-to-end verification on each network.

## Important constraints

- Provider callbacks cannot reach `localhost` or a private LAN XAMPP address. Use HTTPS on a public staging or production domain.
- The browser redirect back from an invoice is not proof of settlement.
- The IPN route validates the signature and queues canonical API verification so the provider can receive a fast acknowledgement (NOWPayments recommends that webhook endpoints respond within 3 seconds). Production should run WP-Cron from a real system scheduler so queued checks and retries execute reliably.
- Only a valid HMAC-SHA512 IPN followed by a successful server-side payment lookup and matching order, payment ID, invoice, network, currency and amount can change an EDD order.
- `finished` completes the order and releases its protected download. `failed` and `expired` close the order without granting downloads. A verified `refunded` event moves the EDD order to refunded. `partially_paid` is recorded for manual review and never releases files; in-progress states remain pending.
- A stale failure event must never downgrade a completed order. A refund is the only verified terminal event that can move a completed order out of complete status.
- Wrong-asset, wrong-network, partial and late payments require manual review. Do not manually mark these complete without checking the actual transaction on the relevant chain/provider dashboard.
- Provider pricing, fees, availability and account eligibility can change. Re-check the NOWPayments account and official API documentation before launch.
