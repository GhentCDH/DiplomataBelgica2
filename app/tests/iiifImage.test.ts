import {describe, it, expect} from 'vitest';

import {iiifImageId, iiifThumbnailUrl} from '@/composables/iiifImage';

describe('iiifImageId', () => {
    it('turns a file one folder deep into an identifier', () => {
        expect(iiifImageId('images/88561.JPG')).toBe('dibe:images:88561');
    });

    it('replaces every folder separator, not only the first', () => {
        expect(iiifImageId('Gent_RA/Originaux/311_1.JPG')).toBe('dibe:Gent_RA:Originaux:311_1');
    });

    it('removes accents, as the image server did on import', () => {
        expect(iiifImageId('Liège_AEV/Originaux/14843_1.JPG')).toBe('dibe:Liege_AEV:Originaux:14843_1');
    });

    it('removes spaces, as the image server did on import', () => {
        expect(iiifImageId('Douai_AM/AMD AA 46v.JPG')).toBe('dibe:Douai_AM:AMDAA46v');
    });

    it('keeps a file name without extension', () => {
        expect(iiifImageId('images/16751')).toBe('dibe:images:16751');
    });
});

describe('iiifThumbnailUrl', () => {
    it('builds a 256 px wide thumbnail url', () => {
        expect(iiifThumbnailUrl('Gent_RA/Originaux/311_1.JPG'))
            .toBe('https://iiif.ghentcdh.ugent.be/iiif/images/dibe:Gent_RA:Originaux:311_1/full/256,/0/default.jpg');
    });
});
