export default function assetUrl(path: string): string {
    const baseUrl = document
        .querySelector<HTMLMetaElement>('meta[name="asset-base-url"]')
        ?.content.replace(/\/$/, '') ?? '';

    return `${baseUrl}/${path.replace(/^\//, '')}`;
}
