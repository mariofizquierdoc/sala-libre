/**
 * Readable text color (white or near-black) for a "#rrggbb" background, using WCAG relative luminance.
 */
export function contrastText(hex: string): string {
    const channel = (i: number) => {
        const c = parseInt(hex.slice(i, i + 2), 16) / 255;

        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    };

    const luminance =
        0.2126 * channel(1) + 0.7152 * channel(3) + 0.0722 * channel(5);

    // Contrast against white (luminance 1) vs. against #111827 (luminance ≈ 0.0118).
    const withWhite = 1.05 / (luminance + 0.05);
    const withDark = (luminance + 0.05) / (0.0118 + 0.05);

    return withWhite >= withDark ? '#ffffff' : '#111827';
}
