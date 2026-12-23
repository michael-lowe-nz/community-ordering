export const titleCase = (s) => s.trim().replace(/\s+/g, ' ').replace(/(^|\s)\S/g, (c) => c.toUpperCase());
export const rnd = (n) => Math.round(n * 100) / 100;
export const half = (n) => {
    const w = Math.floor(n + 1e-9);
    return n - w > 0.01 ? (w || '') + '½' : String(w);
};
export const keyOf = (o) => o.name + '|' + (o.variant || '');
export const stepOf = (item) => (item && item.unit ? item.unit.step : 1);
export const startOf = (item) => (item && item.unit ? item.unit.start : 1);
export const plural = (n, word) => n + ' ' + word + (n === 1 ? '' : 's');

/**
 * Splits what was typed into a dish and how much of it: "2 mapo tofu",
 * "1/2m amore", "0.5kg char siu". The amount is null when none was given, or
 * when the whole entry is the name of a dish we know ("7 Spice Chicken").
 */
export const parseEntry = (text, isKnownDish = () => false) => {
    const name = text.trim().replace(/\s+/g, ' ');
    const match = name.match(/^(?:(\d+)\/(\d+)|(\d*\.?\d+))\s*(?:(?:m|kg|pcs|x|×)(?=\s))?\s+(\S.*)$/i);
    if (!match || isKnownDish(name)) return { name, amount: null };
    const amount = rnd(match[1] ? Number(match[1]) / Number(match[2]) : Number(match[3]));
    if (!(amount > 0 && amount <= 9999)) return { name, amount: null };
    return { name: match[4], amount };
};
