import { describe, it, expect } from 'vitest';
import { normalizeSearchCode, matchesSearchQuery } from '@/utils/searchMatch';

describe('searchMatch helper', () => {
  it('strips dashes, spaces, dots, underscores, and slashes uniformly', () => {
    expect(normalizeSearchCode('010-02550-01')).toBe('0100255001');
    expect(normalizeSearchCode('010 02550 01')).toBe('0100255001');
    expect(normalizeSearchCode('010.02550_01/A')).toBe('0100255001a');
  });

  it('matches codes interchangeably regardless of dashes or spaces', () => {
    expect(matchesSearchQuery('010-02550-01', '010 02550 01', 'Phớt')).toBe(true);
    expect(matchesSearchQuery('010 02550 01', '010-02550-01', 'Phớt')).toBe(true);
    expect(matchesSearchQuery('0100255001', '010-02550-01', 'Phớt')).toBe(true);
    expect(matchesSearchQuery('300hp-v8', '300HP V8 2B529482', '')).toBe(true);
    expect(matchesSearchQuery('999-888', '010-02550-01', 'Phớt')).toBe(false);
  });
});
