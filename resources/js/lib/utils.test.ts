import { describe, expect, it } from 'vite-plus/test';
import { tw } from './utils';

describe('tw', () => {
  it('returns a single-line class string unchanged', () => {
    expect(tw`flex items-center gap-2`).toBe('flex items-center gap-2');
  });

  it('collapses line breaks and indentation and trims the edges', () => {
    const result = tw`
      flex
      items-center
        justify-between    gap-2
    `;

    expect(result).toBe('flex items-center justify-between gap-2');
  });

  it('returns an empty string for empty or whitespace-only input', () => {
    expect(tw``).toBe('');
    expect(tw`   `).toBe('');
  });

  it('preserves escape sequences as written in the source', () => {
    expect(tw`before:content-['\u201C']`).toBe(String.raw`before:content-['\u201C']`);
  });
});
