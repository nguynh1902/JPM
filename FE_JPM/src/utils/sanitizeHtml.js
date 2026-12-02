const BLOCKED_TAGS = new Set([
  'script', 'style', 'iframe', 'object', 'embed', 'applet', 'base', 'link',
  'meta', 'form', 'input', 'button', 'textarea', 'select', 'option', 'svg', 'math',
]);

const SAFE_URL_ATTRS = new Set(['href', 'src', 'poster']);

function isSafeUrl(raw) {
  const value = String(raw || '').trim();
  if (!value) return false;
  // Strip control characters and whitespace before scheme check
  const normalized = value.replace(/[\u0000-\u0020]+/g, '').toLowerCase();
  if (
    normalized.startsWith('http://') ||
    normalized.startsWith('https://') ||
    normalized.startsWith('mailto:') ||
    normalized.startsWith('tel:') ||
    normalized.startsWith('/') ||
    normalized.startsWith('#')
  ) {
    return true;
  }
  // Relative paths without explicit protocol colon
  if (!normalized.includes(':')) {
    return true;
  }
  return false;
}

/**
 * Escape chuỗi thuần trước khi nội suy vào HTML (VD: Swal.fire({ html: ... })).
 */
export function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

/**
 * Làm sạch HTML bằng DOMParser thật (chống Stored XSS qua script, svg, event handlers và javascript:).
 */
export function sanitizeHtml(dirty) {
  if (!dirty) return '';
  const input = String(dirty);

  if (typeof DOMParser === 'undefined') {
    return escapeHtml(input);
  }

  const doc = new DOMParser().parseFromString(input, 'text/html');
  const walk = (node) => {
    const children = Array.from(node.childNodes);
    for (const child of children) {
      if (child.nodeType === 1) {
        const tag = child.tagName.toLowerCase();
        if (BLOCKED_TAGS.has(tag)) {
          child.remove();
          continue;
        }
        const attrs = Array.from(child.attributes);
        for (const attr of attrs) {
          const name = attr.name.toLowerCase();
          if (name.startsWith('on') || name === 'srcdoc' || name === 'formaction') {
            child.removeAttribute(attr.name);
            continue;
          }
          if (SAFE_URL_ATTRS.has(name) && !isSafeUrl(attr.value)) {
            child.removeAttribute(attr.name);
            continue;
          }
          if (name === 'style') {
            const lowerStyle = attr.value.toLowerCase();
            if (lowerStyle.includes('expression') || lowerStyle.includes('javascript:') || lowerStyle.includes('url(')) {
              child.removeAttribute(attr.name);
            }
          }
        }
        if (tag === 'a' && child.getAttribute('target') === '_blank') {
          child.setAttribute('rel', 'noopener noreferrer');
        }
        walk(child);
      } else if (child.nodeType === 8) {
        child.remove();
      }
    }
  };

  walk(doc.body);
  return doc.body.innerHTML;
}

/**
 * Chỉ cho phép nhúng URL video YouTube / Vimeo hợp lệ qua HTTPS (chống iframe injection).
 */
export function sanitizeEmbedUrl(rawUrl) {
  if (!rawUrl) return '';
  const trimmed = String(rawUrl).trim();
  if (!trimmed) return '';

  try {
    const parsed = new URL(trimmed);
    if (parsed.protocol !== 'https:' && parsed.protocol !== 'http:') {
      return '';
    }
    const host = parsed.hostname.toLowerCase().replace(/^www\./, '');

    if (host === 'youtube.com' || host === 'm.youtube.com' || host === 'youtube-nocookie.com') {
      let videoId = parsed.searchParams.get('v');
      if (!videoId) {
        const match = parsed.pathname.match(/^\/(?:embed|shorts|v)\/([a-zA-Z0-9_-]{11})/);
        if (match) videoId = match[1];
      }
      if (videoId && /^[a-zA-Z0-9_-]{11}$/.test(videoId)) {
        return `https://www.youtube.com/embed/${videoId}`;
      }
      return '';
    }

    if (host === 'youtu.be') {
      const match = parsed.pathname.match(/^\/([a-zA-Z0-9_-]{11})/);
      return match ? `https://www.youtube.com/embed/${match[1]}` : '';
    }

    if (host === 'vimeo.com' || host === 'player.vimeo.com') {
      const match = parsed.pathname.match(/(?:\/video)?\/(\d{6,12})/);
      return match ? `https://player.vimeo.com/video/${match[1]}` : '';
    }
  } catch (_) {
    return '';
  }

  return '';
}
