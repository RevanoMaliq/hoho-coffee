/* Menyamakan ejaan supaya "strawberry" menemukan "stroberi". Aturannya sama dengan App\Support\SearchText. */
const SAME: [RegExp, string][] = [
    [/\b(cokelat|chocolate|choco|coklat)\w*/g, 'coklat'], [/\b(strawberry|strawberi|stroberi)\w*/g, 'stroberi'], [/\b(lychee|leci|lecy)\w*/g, 'leci'],
    [/\bice cream\b/g, 'es krim'], [/\b(coffee|coffe|cofee|kopi)\b/g, 'kopi'], [/\b(milk|susu)\b/g, 'susu'], [/\b(tea|teh)\b/g, 'teh'],
    [/\b(banana|pisang)\b/g, 'pisang'], [/\b(orange|jeruk)\b/g, 'jeruk'], [/\b(ice|iced|es)\b/g, 'es'], [/\b(macha|maca|matcha)\b/g, 'matcha'],
];

export function normalize(text: string): string {
    let result = text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    for (const [pattern, word] of SAME) result = result.replace(pattern, word);

    return result.replace(/[^a-z0-9]+/g, ' ').trim();
}

/** Semua kata harus ada, urutannya bebas. */
export function matches(haystack: string, query: string): boolean {
    return normalize(query).split(' ').filter(Boolean).every((word) => haystack.includes(word));
}
