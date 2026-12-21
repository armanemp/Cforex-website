# Direct USDT payment operations

## Supported networks

- TRON — Tether USD, TRC20, 6 decimals.
- Ethereum — Tether USD, ERC20, 6 decimals.
- BNB Smart Chain — Binance-Peg BSC-USD, BEP20, 18 decimals.

The BNB Smart Chain asset is Binance-Peg BSC-USD, not a native Tether-issued deployment. Its exact contract and precision are fixed in the plugin.

## Merchant setup

1. Install and activate Direct USDT Gateway and Easy Digital Downloads.
2. Open Settings → Direct USDT Gateway.
3. Configure up to three HTTPS RPC/API endpoints per network, one per line. Use independent providers so the plugin can fail over if an endpoint is unavailable or connected to the wrong EVM chain.
4. Add a pool of unused public receiving addresses for each enabled network, one per line.
5. Enable each network and save.
6. In Downloads → Settings → Payments, enable the Direct USDT Gateway methods.
7. In CFOREX Core, complete product and checkout checks, then explicitly enable payment.
8. Test a real low-value transaction on each chain before opening checkout to customers.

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
