import React from 'react';
import {
  ActivityIndicator,
  Platform,
  Pressable,
  StyleSheet,
  Text,
  TextInput,
  View,
  type TextInputProps,
  type ViewStyle,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { LUMORA_COLORS, LUMORA_RADIUS, LUMORA_TYPO } from '../config/theme';

export const IS_IOS = Platform.OS === 'ios';

export function ScreenHeader({
  title,
  subtitle,
  rightText,
}: {
  title: string;
  subtitle?: string;
  rightText?: string;
}) {
  return (
    <View style={[styles.header, IS_IOS ? styles.headerIos : styles.headerAndroid]}>
      <View style={{ flex: 1 }}>
        <Text
          style={[styles.headerTitle, IS_IOS ? styles.headerTitleIos : styles.headerTitleAndroid]}
          numberOfLines={1}
        >
          {title}
        </Text>
        {subtitle ? (
          <Text
            style={[styles.headerSub, IS_IOS ? styles.headerSubIos : styles.headerSubAndroid]}
            numberOfLines={1}
          >
            {subtitle}
          </Text>
        ) : null}
      </View>
      {rightText ? (
        <View style={[styles.headerBadge, IS_IOS ? styles.headerBadgeIos : styles.headerBadgeAndroid]}>
          <Text
            style={[
              styles.headerBadgeText,
              LUMORA_TYPO.tabular,
              IS_IOS ? styles.headerBadgeTextIos : styles.headerBadgeTextAndroid,
            ]}
          >
            {rightText}
          </Text>
        </View>
      ) : null}
    </View>
  );
}

/**
 * Platform-native switcher:
 * - iOS renders a refined Apple HIG segmented control track
 * - Android renders clean Material 3 filter chips
 */
export function PlatformSegmentBar<T extends string>({
  items,
  selected,
  onSelect,
}: {
  items: Array<{ key: T; label: string }>;
  selected: T;
  onSelect: (key: T) => void;
}) {
  if (IS_IOS) {
    return (
      <View style={styles.iosTrackWrap}>
        <View style={styles.iosTrack}>
          {items.map((item) => {
            const active = item.key === selected;
            return (
              <Pressable
                key={item.key}
                onPress={() => onSelect(item.key)}
                style={[styles.iosThumb, active && styles.iosThumbActive]}
              >
                <Text
                  numberOfLines={1}
                  style={[styles.iosThumbText, active && styles.iosThumbTextActive]}
                >
                  {item.label}
                </Text>
              </Pressable>
            );
          })}
        </View>
      </View>
    );
  }

  return (
    <View style={styles.androidChipRow}>
      {items.map((item) => {
        const active = item.key === selected;
        return (
          <Pressable
            key={item.key}
            android_ripple={{ color: 'rgba(16,34,61,0.10)' }}
            onPress={() => onSelect(item.key)}
            style={[styles.androidChip, active && styles.androidChipActive]}
          >
            <View style={styles.androidChipInner}>
              {active ? <Ionicons name="checkmark" size={13} color={LUMORA_COLORS.burgundyDark} /> : null}
              <Text
                numberOfLines={1}
                style={[styles.androidChipText, active && styles.androidChipTextActive]}
              >
                {item.label}
              </Text>
            </View>
          </Pressable>
        );
      })}
    </View>
  );
}

export function EnterpriseCard({
  title,
  rightSlot,
  children,
  style,
}: {
  title?: string;
  rightSlot?: React.ReactNode;
  children: React.ReactNode;
  style?: ViewStyle;
}) {
  return (
    <View style={[styles.card, style]}>
      {title || rightSlot ? (
        <View style={styles.cardHeader}>
          {title ? <Text style={styles.cardTitle}>{title}</Text> : <View />}
          {rightSlot}
        </View>
      ) : null}
      {children}
    </View>
  );
}

export function KeyValueRow({
  label,
  value,
  highlightColor,
  isFirst = false,
}: {
  label: string;
  value: string | number;
  highlightColor?: string;
  isFirst?: boolean;
}) {
  return (
    <View style={[styles.kvRow, isFirst && { borderTopWidth: 0, paddingTop: 0 }]}>
      <Text style={styles.kvLabel}>{label}</Text>
      <Text
        style={[
          styles.kvValue,
          LUMORA_TYPO.tabular,
          highlightColor ? { color: highlightColor } : null,
        ]}
      >
        {value}
      </Text>
    </View>
  );
}

export function MetricStrip({
  items,
}: {
  items: Array<{ label: string; value: string | number; sub?: string; color?: string }>;
}) {
  return (
    <View style={styles.metricStrip}>
      {items.map((item, idx) => (
        <View
          key={item.label}
          style={[
            styles.metricCell,
            idx > 0 && { borderLeftWidth: 1, borderLeftColor: LUMORA_COLORS.border },
          ]}
        >
          <Text style={styles.metricLabel} numberOfLines={1}>
            {item.label}
          </Text>
          <Text
            style={[
              styles.metricValue,
              LUMORA_TYPO.tabular,
              item.color ? { color: item.color } : null,
            ]}
            numberOfLines={1}
          >
            {item.value}
          </Text>
          {item.sub ? (
            <Text style={[styles.metricSub, LUMORA_TYPO.tabular]} numberOfLines={1}>
              {item.sub}
            </Text>
          ) : null}
        </View>
      ))}
    </View>
  );
}

export function ActionButton({
  label,
  onPress,
  variant = 'primary',
  loading = false,
  disabled = false,
  icon,
  style,
}: {
  label: string;
  onPress: () => void;
  variant?: 'primary' | 'navy' | 'outline' | 'danger';
  loading?: boolean;
  disabled?: boolean;
  icon?: keyof typeof Ionicons.glyphMap;
  style?: ViewStyle;
}) {
  const bg =
    variant === 'primary'
      ? LUMORA_COLORS.burgundyDark
      : variant === 'navy'
        ? LUMORA_COLORS.navyBrand
        : variant === 'danger'
          ? LUMORA_COLORS.danger
          : LUMORA_COLORS.white;
  const fg = variant === 'outline' ? LUMORA_COLORS.navyBrand : LUMORA_COLORS.white;

  return (
    <Pressable
      onPress={onPress}
      disabled={disabled || loading}
      android_ripple={{ color: variant === 'outline' ? 'rgba(16,34,61,0.08)' : 'rgba(255,255,255,0.18)' }}
      style={({ pressed }) => [
        styles.btn,
        {
          backgroundColor: bg,
          borderColor: variant === 'outline' ? LUMORA_COLORS.border : bg,
          opacity: disabled ? 0.55 : pressed && IS_IOS ? 0.85 : 1,
        },
        style,
      ]}
    >
      {loading ? (
        <ActivityIndicator size="small" color={fg} />
      ) : (
        <View style={styles.btnInner}>
          {icon ? <Ionicons name={icon} size={15} color={fg} /> : null}
          <Text style={[styles.btnText, { color: fg }]}>{label}</Text>
        </View>
      )}
    </Pressable>
  );
}

export function LabeledInput({
  label,
  ...props
}: TextInputProps & { label: string }) {
  return (
    <View style={styles.inputGroup}>
      <Text style={styles.inputLabel}>{label}</Text>
      <TextInput
        {...props}
        placeholderTextColor={LUMORA_COLORS.textMuted}
        style={[styles.input, props.multiline && styles.inputMultiline, props.style]}
      />
    </View>
  );
}

export function StatusNotice({
  message,
  tone = 'info',
}: {
  message: string | null;
  tone?: 'info' | 'success' | 'danger';
}) {
  if (!message) return null;
  const border =
    tone === 'success' ? '#BBF7D0' : tone === 'danger' ? '#FECACA' : LUMORA_COLORS.champagne;
  const bg =
    tone === 'success'
      ? LUMORA_COLORS.successBg
      : tone === 'danger'
        ? LUMORA_COLORS.dangerBg
        : LUMORA_COLORS.cream;
  const color =
    tone === 'success'
      ? LUMORA_COLORS.success
      : tone === 'danger'
        ? LUMORA_COLORS.danger
        : LUMORA_COLORS.textHeading;

  return (
    <View style={[styles.notice, { borderColor: border, backgroundColor: bg }]}>
      <Text style={[styles.noticeText, { color }]}>{message}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  header: {
    paddingHorizontal: 16,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 10,
    borderBottomWidth: 1,
  },
  headerIos: {
    backgroundColor: LUMORA_COLORS.creamLight,
    paddingTop: 10,
    paddingBottom: 12,
    borderBottomColor: LUMORA_COLORS.borderSubtle,
  },
  headerAndroid: {
    backgroundColor: LUMORA_COLORS.navyBrand,
    minHeight: 64,
    paddingTop: 12,
    paddingBottom: 12,
    borderBottomColor: LUMORA_COLORS.navyDark,
  },
  headerTitle: { fontSize: IS_IOS ? 18.5 : 17.5, fontWeight: '700', letterSpacing: IS_IOS ? -0.2 : 0 },
  headerTitleIos: { color: LUMORA_COLORS.navyBrand },
  headerTitleAndroid: { color: LUMORA_COLORS.white },
  headerSub: { fontSize: 12, marginTop: 2 },
  headerSubIos: { color: LUMORA_COLORS.textMuted },
  headerSubAndroid: { color: LUMORA_COLORS.champagneLight },
  headerBadge: {
    borderWidth: 1,
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: IS_IOS ? LUMORA_RADIUS.pill : LUMORA_RADIUS.sm,
  },
  headerBadgeIos: {
    backgroundColor: LUMORA_COLORS.navyBrand,
    borderColor: LUMORA_COLORS.navyBrand,
  },
  headerBadgeAndroid: {
    backgroundColor: LUMORA_COLORS.navyDark,
    borderColor: LUMORA_COLORS.navyLight,
  },
  headerBadgeText: { fontSize: 11, fontWeight: '600' },
  headerBadgeTextIos: { color: LUMORA_COLORS.white },
  headerBadgeTextAndroid: { color: LUMORA_COLORS.creamLight },

  iosTrackWrap: { paddingHorizontal: 14 },
  iosTrack: {
    flexDirection: 'row',
    backgroundColor: '#E8ECF2',
    borderRadius: LUMORA_RADIUS.md,
    padding: 3,
    gap: 3,
  },
  iosThumb: {
    flex: 1,
    minHeight: 32,
    borderRadius: 6,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 6,
  },
  iosThumbActive: {
    backgroundColor: LUMORA_COLORS.white,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.borderSubtle,
  },
  iosThumbText: { fontSize: 12, fontWeight: '600', color: LUMORA_COLORS.textMuted },
  iosThumbTextActive: { color: LUMORA_COLORS.navyBrand, fontWeight: '700' },

  androidChipRow: { flexDirection: 'row', paddingHorizontal: 14, gap: 8, flexWrap: 'wrap' },
  androidChip: {
    flex: 1,
    minWidth: 74,
    minHeight: 38,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.white,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 8,
  },
  androidChipActive: { backgroundColor: LUMORA_COLORS.cream, borderColor: LUMORA_COLORS.champagne },
  androidChipInner: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 4 },
  androidChipText: { fontSize: 12, fontWeight: '600', color: LUMORA_COLORS.textHeading },
  androidChipTextActive: { color: LUMORA_COLORS.navyBrand, fontWeight: '700' },

  card: {
    marginHorizontal: IS_IOS ? 16 : 14,
    backgroundColor: LUMORA_COLORS.white,
    borderRadius: IS_IOS ? 12 : 8,
    borderWidth: 1,
    borderColor: IS_IOS ? LUMORA_COLORS.borderSubtle : LUMORA_COLORS.border,
    padding: 14,
    gap: 10,
  },
  cardHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 8 },
  cardTitle: { fontSize: 14.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },

  kvRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 10,
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
  },
  kvLabel: { flex: 1, fontSize: 12.5, color: LUMORA_COLORS.textMuted },
  kvValue: { fontSize: 13, fontWeight: '700', color: LUMORA_COLORS.textHeading },

  metricStrip: {
    marginHorizontal: 14,
    backgroundColor: LUMORA_COLORS.white,
    borderRadius: IS_IOS ? 10 : 8,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    flexDirection: 'row',
  },
  metricCell: { flex: 1, padding: 12, gap: 3 },
  metricLabel: { fontSize: 11, fontWeight: '600', color: LUMORA_COLORS.textMuted },
  metricValue: { fontSize: 16.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  metricSub: { fontSize: 11, color: LUMORA_COLORS.textMuted },

  btn: {
    minHeight: IS_IOS ? 42 : 48,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 12,
  },
  btnInner: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6 },
  btnText: { fontSize: 13, fontWeight: '700' },

  inputGroup: { gap: 4 },
  inputLabel: { fontSize: 12, fontWeight: '600', color: LUMORA_COLORS.textHeading },
  input: {
    minHeight: 42,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    borderRadius: LUMORA_RADIUS.md,
    backgroundColor: LUMORA_COLORS.creamSurface,
    paddingHorizontal: 11,
    fontSize: 13.5,
    color: LUMORA_COLORS.textHeading,
  },
  inputMultiline: { minHeight: 74, textAlignVertical: 'top', paddingTop: 10 },

  notice: {
    marginHorizontal: 14,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    padding: 10,
  },
  noticeText: { fontSize: 12.5, fontWeight: '600' },
});
