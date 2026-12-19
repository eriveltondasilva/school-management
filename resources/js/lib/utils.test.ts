import { describe, expect, it } from 'vite-plus/test';

import { tw, toUrl } from './utils';

describe('toUrl', () => {
  it('returns the string as is when href is a string', () => {
    expect(toUrl('/users?page=2#top')).toBe('/users?page=2#top');
  });

  it('returns the url property when href is a url/method object', () => {
    expect(toUrl({ url: '/users', method: 'get' })).toBe('/users');
  });
});

describe('tw', () => {
  it('returns a single-line class string unchanged', () => {
    expect(tw`flex items-center gap-2`).toBe('flex items-center gap-2');
  });

  it('collapses line breaks and indentation and trims the edges', () => {
    // prettier-ignore
    const result = tw`
      flex
      items-center
        justify-between    gap-2
    `;

    expect(result).toBe('flex items-center justify-between gap-2');
  });

  it('returns an empty string for empty or whitespace-only input', () => {
    expect(tw``).toBe('');
    // prettier-ignore
    expect(tw`   `).toBe('');
  });

  it('preserves escape sequences as written in the source', () => {
    expect(tw`before:content-['\u201C']`).toBe(String.raw`before:content-['\u201C']`);
  });
});
