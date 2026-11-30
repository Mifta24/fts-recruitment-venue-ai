/**
 * Prices arrive already in the guest's currency (the server converts and
 * rounds them), so this only formats: IDR 1.000.000 / ฿30,000 / NT$30,000.
 */
const SYMBOL = { THB: '฿', TWD: 'NT$' };
const PAGE_NUMBER_LOCALE = { ja: 'ja-JP', en: 'en-US', th: 'en-US', zh: 'en-US' };

export function formatMoney(value, currency, locale = 'id') {
    const number = new Intl.NumberFormat(PAGE_NUMBER_LOCALE[locale] ?? 'id-ID', { maximumFractionDigits: 0 }).format(Number(value) || 0);

    return SYMBOL[currency] ? `${SYMBOL[currency]}${number}` : `${currency} ${number}`;
}
