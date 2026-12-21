# Direct USDT Gateway

Standalone, self-hosted WordPress plugin for direct USDT checkout and on-chain verification.

## Components

- DUSDT_Settings: network configuration and merchant UI.
- DUSDT_Address_Pool: atomic per-order receiving address allocation.
- DUSDT_Chain_Verifier: read-only TRON and EVM transaction verification.
- DUSDT_EDD_Gateway: EDD gateway descriptors, pending orders and invoice flow.
- DUSDT_Installer: database schema and uniqueness constraints.

## Supported assets

| Network | Asset | Contract | Decimals | Chain ID |
|---|---|---|---:|---:|
| TRON / TRC20 | Tether USD | TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t | 6 | — |
| Ethereum / ERC20 | Tether USD | 0xdAC17F958D2ee523a2206206994597C13D831ec7 | 6 | 1 |
| BNB Smart Chain / BEP20 | Binance-Peg BSC-USD | 0x55d398326f99059fF775485246999027B3197955 | 18 | 56 |

The BSC asset is Binance-Peg BSC-USD, not a native Tether-issued deployment. EVM chain IDs and token decimals are checked against the configured RPC endpoints.

## Payment flow

1. EDD creates a pending payment.
2. The plugin atomically allocates a unique network-specific receiving address.
3. The invoice displays the exact amount, network and address for 30 minutes.
4. The customer submits the transaction hash.
5. The server verifies successful execution, the canonical token contract, recipient, exact amount and confirmations.
6. A database unique key claims the transaction hash before EDD is marked complete.
7. Failed, duplicate and late transaction submissions are recorded on the EDD order and displayed in its admin details for manual review.

Assigned addresses are never recycled, even after expiry, because late transfers can still arrive. The merchant must replenish each address pool. A shared wallet address is deliberately not used because it cannot reliably distinguish simultaneous orders of the same amount.

No private keys, seed phrases, signing operations or wallet connections are used.

## Configuration

Settings are under Settings > Direct USDT Gateway. Add up to three HTTPS RPC/API endpoints per network, one per line. EVM requests verify chain ID and try the next endpoint when a provider is unavailable or on the wrong chain; TRON requests also fall back between configured endpoints. Use independent providers and monitor rate limits.

## Release status

WordPress 6.4+, PHP 8.0+ and EDD 3.3.9+ are targeted. This build requires complete end-to-end testing on the target store before production or WordPress.org submission.
