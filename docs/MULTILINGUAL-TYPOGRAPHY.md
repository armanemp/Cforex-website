# CFOREX multilingual typography

The storefront keeps the English design system, spacing, font sizes and component metrics consistent. Only the script family changes by Polylang language; Inter remains the Latin UI and technical-text fallback.

| Polylang language | Main typeface | Numeric style for localized copy |
|---|---|---|
| Persian (fa) | Estedad | Persian digits: ۰۱۲۳۴۵۶۷۸۹ |
| English (en) | Inter | Latin digits: 0123456789 |
| German (de) | Inter | Latin digits |
| Spanish (es) | Inter | Latin digits |
| French (fr) | Inter | Latin digits |
| Portuguese (pt) | Inter | Latin digits |
| Arabic (ar) | Noto Sans Arabic | Arabic-Indic digits: ٠١٢٣٤٥٦٧٨٩ |
| Russian (ru) | Noto Sans | Latin digits |
| Ukrainian (uk) | Noto Sans | Latin digits |
| Simplified Chinese (zh) | Noto Sans + Noto Sans SC | Latin digits |
| Japanese (ja) | Noto Sans + Noto Sans JP | Latin digits |
| Turkish (tr) | Inter | Latin digits |
| Italian (it) | Inter | Latin digits |
| Hindi (hi) | Noto Sans Devanagari | Devanagari digits: ०१२३४५६७८९ |
| Indonesian (id) | Inter | Latin digits |
| Dutch (nl) | Inter | Latin digits |
| Polish (pl) | Inter | Latin digits |
| Korean (ko) | Noto Sans + Noto Sans KR | Latin digits |
| Vietnamese (vi) | Be Vietnam Pro | Latin digits |
| Thai (th) | Noto Sans Thai | Thai digits: ๐๑๒๓๔๕๖๗๘๙ |
| Malay (ms) | Inter | Latin digits |

## Loading and behavior

- The public site loads Inter plus only the regional font family/families needed by the active language.
- The block editor and Site Editor expose the same script-specific font choices.
- Persian, Arabic, Hindi and Thai localized text nodes use their corresponding native digit glyphs. Other languages retain the Latin digits normally used in contemporary web and technical interfaces.
- The live sample chart, technical identifiers, source code, form controls and editable content are excluded from digit rewriting so prices, symbols, and user-entered values remain intact.
- The shared English visual baseline controls layout and type scale; the active font choice is applied independently through the language class and document language.
