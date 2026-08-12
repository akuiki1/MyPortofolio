/**
 * Client-side mirror of App\Support\MediaEmbed.
 *
 * Only used to preview an embed while the admin is still typing — the value that
 * ends up on the public page is always the one the server resolved. Keep the two
 * in step when adding a provider.
 */
export function resolveEmbed(embed) {
    const url = String(embed?.url ?? '').trim();

    if (!url) {
        return null;
    }

    let parsed;

    try {
        parsed = new URL(url);
    } catch {
        return null;
    }

    const host = parsed.host.replace(/^www\./, '').toLowerCase();
    const title = embed?.title?.trim() || null;

    const youtube = url.match(
        /(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/))([\w-]{11})/i,
    );
    if (youtube) {
        return build('youtube', url, `https://www.youtube-nocookie.com/embed/${youtube[1]}`, title);
    }

    const vimeo = url.match(/vimeo\.com\/(?:video\/)?(\d+)/i);
    if (vimeo) {
        return build('vimeo', url, `https://player.vimeo.com/video/${vimeo[1]}`, title);
    }

    if (host === 'figma.com') {
        return build(
            'figma',
            url,
            `https://www.figma.com/embed?embed_host=share&url=${encodeURIComponent(url)}`,
            title,
            '4/3',
        );
    }

    const codepen = url.match(/codepen\.io\/(.+?)\/(?:pen|full|details|debug)\/([\w-]+)/i);
    if (codepen) {
        return build(
            'codepen',
            url,
            `https://codepen.io/${codepen[1]}/embed/${codepen[2]}?default-tab=result`,
            title,
            '4/3',
        );
    }

    return build('link', url, null, title);
}

function build(provider, url, embedUrl, title, aspect = '16/9') {
    return { provider, url, embed_url: embedUrl, title, aspect };
}
