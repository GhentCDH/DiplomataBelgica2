const IIIF_IMAGE_BASE = 'https://iiif.ghentcdh.ugent.be/iiif/images/'

/**
 * IIIF identifier of a DiBe image, from its `image.image_file` path.
 *
 * The image server stores each file as `dibe:<folder>:<folder>:<name>`, without the extension.
 * Accents and spaces were removed from the names when the images were imported
 * (`Liège_AEV/…` is `Liege_AEV`, `AMD AA 46v.JPG` is `AMDAA46v`).
 */
export function iiifImageId(imageFile: string): string {
    const withoutExtension = imageFile.replace(/\.[^./]*$/, '')
    const normalized = withoutExtension
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/\s+/g, '')
    return 'dibe:' + normalized.split('/').join(':')
}

/** 256 px wide thumbnail of a DiBe image. */
export function iiifThumbnailUrl(imageFile: string): string {
    return `${IIIF_IMAGE_BASE}${iiifImageId(imageFile)}/full/256,/0/default.jpg`
}
