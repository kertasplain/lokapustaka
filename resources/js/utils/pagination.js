export function formatPaginationLabel(label) {
    const text = String(label ?? '')
        .replace(/<[^>]*>/g, '')
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»')
        .replace(/&amp;/g, '&')
        .trim();

    if (text.includes('Previous') || text === '«') {
        return '« Sebelumnya';
    }

    if (text.includes('Next') || text === '»') {
        return 'Berikutnya »';
    }

    return text;
}
