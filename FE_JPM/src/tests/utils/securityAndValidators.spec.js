import { describe, it, expect } from 'vitest';
import { sanitizeHtml, escapeHtml, sanitizeEmbedUrl } from '@/utils/sanitizeHtml';
import { isValidPhone, isValidEmail, isValidHttpUrl, validateImageFile } from '@/utils/validators';

describe('sanitizeHtml & escapeHtml', () => {
  it('strips script tags, event handlers, svg/onload, and javascript: URIs while keeping safe markup', () => {
    const dirty = [
      '<p>Thông số <strong>OEM</strong></p>',
      '<script>alert("xss")</script>',
      '<img src="/uploads/part.webp" onerror="alert(1)" />',
      '<svg onload="alert(2)"><circle /></svg>',
      '<a href="javascript:alert(3)">Click</a>',
      '<a href="https://jpm.vn/part">Valid</a>',
      '<iframe src="https://evil.com/phish"></iframe>',
    ].join('');

    const clean = sanitizeHtml(dirty);
    expect(clean).toContain('<p>Thông số <strong>OEM</strong></p>');
    expect(clean).toContain('https://jpm.vn/part');
    expect(clean).not.toMatch(/<script/i);
    expect(clean).not.toMatch(/onerror/i);
    expect(clean).not.toMatch(/onload/i);
    expect(clean).not.toMatch(/<svg/i);
    expect(clean).not.toMatch(/<iframe/i);
    expect(clean).not.toMatch(/javascript:/i);
  });

  it('escapes HTML special characters in escapeHtml', () => {
    expect(escapeHtml(`<b onmouseover="x">A & 'B'</b>`)).toBe(
      '&lt;b onmouseover=&quot;x&quot;&gt;A &amp; &#39;B&#39;&lt;/b&gt;'
    );
  });
});

describe('sanitizeEmbedUrl', () => {
  it('converts YouTube watch and short URLs to HTTPS embed URLs', () => {
    expect(sanitizeEmbedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ')).toBe(
      'https://www.youtube.com/embed/dQw4w9WgXcQ'
    );
    expect(sanitizeEmbedUrl('https://youtu.be/dQw4w9WgXcQ')).toBe(
      'https://www.youtube.com/embed/dQw4w9WgXcQ'
    );
  });

  it('blocks javascript:, data:, and arbitrary third-party hosts', () => {
    expect(sanitizeEmbedUrl('javascript:alert(1)')).toBe('');
    expect(sanitizeEmbedUrl('data:text/html,<script>alert(1)</script>')).toBe('');
    expect(sanitizeEmbedUrl('https://evil.example.com/embed/123')).toBe('');
  });
});

describe('validators', () => {
  it('validates Vietnamese phone numbers', () => {
    expect(isValidPhone('0912345678')).toBe(true);
    expect(isValidPhone('+84 912 345 678')).toBe(true);
    expect(isValidPhone('0357-993-134')).toBe(true);
    expect(isValidPhone('12345')).toBe(false);
    expect(isValidPhone('abc0912345')).toBe(false);
  });

  it('validates email and http(s) URLs', () => {
    expect(isValidEmail('sales@jpm.vn')).toBe(true);
    expect(isValidEmail('bad-email')).toBe(false);
    expect(isValidHttpUrl('https://facebook.com/jpm')).toBe(true);
    expect(isValidHttpUrl('javascript:alert(1)')).toBe(false);
    expect(isValidHttpUrl('ftp://example.com')).toBe(false);
  });

  it('validates uploaded image files and blocks SVG, PDF, and oversized files', () => {
    const validPng = new File(['abc'], 'receipt.png', { type: 'image/png' });
    const svgFile = new File(['<svg></svg>'], 'xss.svg', { type: 'image/svg+xml' });
    const pdfFile = new File(['%PDF'], 'doc.pdf', { type: 'application/pdf' });
    const bigFile = new File([new Uint8Array(6 * 1024 * 1024)], 'huge.jpg', { type: 'image/jpeg' });

    expect(validateImageFile(validPng, { maxSizeMB: 5 }).valid).toBe(true);
    expect(validateImageFile(svgFile, { maxSizeMB: 5 }).valid).toBe(false);
    expect(validateImageFile(pdfFile, { maxSizeMB: 5 }).valid).toBe(false);
    expect(validateImageFile(bigFile, { maxSizeMB: 5 }).valid).toBe(false);
  });
});
