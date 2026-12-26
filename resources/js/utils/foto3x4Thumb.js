/**
 * Data URL e cache do browser deixam a miniatura complete antes do @load.
 * O CSS esconde a foto ate o ready; este helper cobre esse caso.
 */
export function foto3x4ThumbJaCarregada(img) {
    return Boolean(img && img.complete && Number(img.naturalWidth) > 0)
}

export function marcarFoto3x4ThumbSeCompleta(img, item, chaveReady = '_foto3x4Ready') {
    if (!item || !foto3x4ThumbJaCarregada(img)) {
        return false
    }

    if (item[chaveReady] !== true) {
        item[chaveReady] = true
    }

    return true
}
