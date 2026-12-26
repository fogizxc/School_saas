import type { TextStyle } from 'react-native';

export const LUMORA_COLORS = {
  navy: '#14243A',
  navyDark: '#0D1826',
  navyLight: '#1E3553',
  navyBrand: '#10223D',
  burgundy: '#762E42',
  burgundyDark: '#4E0D1B',
  burgundyLight: '#8E3750',
  cream: '#F5F0E6',
  creamLight: '#FAF7F2',
  creamSurface: '#FFFDF9',
  white: '#FFFFFF',
  champagne: '#C6A879',
  champagneLight: '#E5C378',
  border: '#D8DCE2',
  borderSubtle: '#E6E9EE',
  fillSoft: '#F0F3F7',
  textHeading: '#10223D',
  textBody: '#2D3748',
  textMuted: '#64748B',
  success: '#15803D',
  successBg: '#F0FDF4',
  warning: '#B45309',
  warningBg: '#FFFBEB',
  danger: '#B91C1C',
  dangerBg: '#FEF2F2',
} as const;

export const LUMORA_RADIUS = {
  sm: 6,
  md: 8,
  lg: 10,
  pill: 999,
} as const;

export const LUMORA_TYPO: { tabular: TextStyle } = {
  tabular: {
    fontVariant: ['tabular-nums'],
  },
};
