import {describe, it, expect} from 'vitest';
import {charterDefaultTableState, charterSortOptions} from '@/components/Charter/CharterSearchSort';

const t = (key: string) => key;

describe('charter search order', () => {
    it('sorts by date, oldest first, by default', () => {
        expect(charterDefaultTableState).toMatchObject({orderBy: 'date_sort', orderAsc: true});
    });

    it('offers date, oldest first, as the first order without a search query', () => {
        expect(charterSortOptions(t, false)[0]).toEqual(
            {label: 'charters.search.sort.dateAsc', orderBy: 'date_sort', orderAsc: true},
        );
    });

    it('offers relevance first while the search box is used, then date, oldest first', () => {
        const labels = charterSortOptions(t, true).map((option) => option.label);
        expect(labels.slice(0, 2)).toEqual(['charters.search.sort.relevance', 'charters.search.sort.dateAsc']);
    });

    it('keeps the other orders', () => {
        const labels = charterSortOptions(t, false).map((option) => option.label);
        expect(labels).toEqual([
            'charters.search.sort.dateAsc',
            'charters.search.sort.dateDesc',
            'charters.search.sort.idAsc',
            'charters.search.sort.idDesc',
        ]);
    });
});
