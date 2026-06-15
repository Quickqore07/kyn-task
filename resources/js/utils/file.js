export const ACCEPTED_ATTACHMENT_TYPES =
    '.jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip'

export const isImageFile = (fileOrUrl) => {
    if (!fileOrUrl) {
        return false
    }

    if (typeof fileOrUrl !== 'string') {
        return fileOrUrl.type?.startsWith('image/') ?? false
    }

    return /\.(jpe?g|png|gif|webp)(\?|$)/i.test(fileOrUrl)
}

export const fileNameFromUrl = (url) => {
    if (!url) {
        return ''
    }

    const segment = url.split('/').pop() || ''
    const name = segment.split('?')[0]

    return decodeURIComponent(name.replace(/^\d+_/, ''))
}
