const nf = new Intl.NumberFormat('cs-CZ', { maximumFractionDigits: 2 });

export function kg(grams: number | null | undefined): string {
    return grams == null ? '—' : `${nf.format(grams / 1000)} kg`;
}

export function deltaKg(grams: number | null | undefined): string {
    if (grams == null) return '—';
    const sign = grams > 0 ? '+' : '';
    return `${sign}${nf.format(grams / 1000)} kg`;
}

export function dateTime(iso: string | null | undefined): string {
    return iso
        ? new Date(iso).toLocaleString('cs-CZ', {
              dateStyle: 'short',
              timeStyle: 'short',
          })
        : '—';
}
