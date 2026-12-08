import {describe, it, expect} from 'vitest';
import {formatSeparateCopies} from '@/components/Charter/Formatters';

const url = (type: string, id: string) => `/en/tradition/${type}/${id}`;
const repository = {location: "Louvain-la-Neuve", name: "Archives de l'Etat [AE]"};

describe('formatSeparateCopies', () => {
    it('leaves out copies inside a manuscript (they are the charter in that manuscript)', () => {
        // charter 3648: two copies in codex 82, no loose copy
        const copies = [
            {id: 3554, loose: false, codex_id: 82, codex_pof: 'f°9 r° - 10 r°.', repository},
            {id: 3555, loose: false, codex_id: 82, codex_pof: 'f°394 r°.', repository},
        ];
        expect(formatSeparateCopies(copies, url)).toEqual([]);
    });

    it('lists loose copies, linked to their tradition page', () => {
        const copies = [
            {id: 1016, loose: true, repository: {location: 'S.Hubert', name: "Archives de l'Etat [AE]"}},
            {id: 3554, loose: false, repository},
        ];
        expect(formatSeparateCopies(copies, url)).toEqual([
            {text: "S.Hubert, Archives de l'Etat [AE]", link: '/en/tradition/copy/1016', links: []},
        ]);
    });

    it('handles a charter without copies', () => {
        expect(formatSeparateCopies(undefined, url)).toEqual([]);
    });
});
