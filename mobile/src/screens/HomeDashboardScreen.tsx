import React, { useState } from 'react';
import { Platform, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { LUMORA_COLORS, LUMORA_RADIUS, LUMORA_TYPO } from '../config/theme';
import { useErp } from '../context/ErpContext';

interface Props {
  onNavigateTab: (tab: 'home' | 'workspace' | 'fees' | 'alerts') => void;
}

const IS_IOS = Platform.OS === 'ios';

function getRoleSummary(role: string, dashboardData: any, syncData: any, activeChild: any) {
  const attendanceRate = syncData?.attendance_summary?.rate;
  const feesDue =
    dashboardData?.total_balance ??
    dashboardData?.fees_due ??
    dashboardData?.stats?.outstanding_fees ??
    syncData?.fee_summary?.total_due ??
    0;

  switch (role) {
    case 'teacher':
      return {
        metrics: [
          { label: 'Students', value: String(dashboardData?.students_count ?? dashboardData?.stats?.students_count ?? '—'), sub: 'Assigned' },
          { label: 'Classes', value: String(dashboardData?.classes_count ?? dashboardData?.classes?.length ?? '—'), sub: 'Schedule' },
          { label: 'PTM Queue', value: String(syncData?.ptm_messages?.length ?? 0), sub: 'Threads' },
        ],
        workspaceTitle: 'Attendance & Marks',
        workspaceSub: 'Daily roll & gradebook',
        feesTitle: 'Campus Ledger',
        feesSub: 'Session status',
      };
    case 'accountant':
      return {
        metrics: [
          { label: 'Open Dues', value: `₹${Number(feesDue || 0).toLocaleString('en-IN')}`, sub: 'Institutional' },
          { label: 'Pending UTR', value: String(dashboardData?.pending_verifications ?? dashboardData?.stats?.pending_receipts ?? '—'), sub: 'Verification' },
          { label: 'Collected', value: `₹${Number(dashboardData?.collected_today ?? dashboardData?.stats?.collected_total ?? 0).toLocaleString('en-IN')}`, sub: 'Verified' },
        ],
        workspaceTitle: 'Bursar Desk',
        workspaceSub: 'Verify UTRs & counter',
        feesTitle: 'Fee Records',
        feesSub: 'Receipts & arrears',
      };
    case 'librarian':
      return {
        metrics: [
          { label: 'Catalog Titles', value: String(dashboardData?.total_books ?? dashboardData?.stats?.books_count ?? '—'), sub: 'Indexed' },
          { label: 'Active Loans', value: String(dashboardData?.issued_count ?? dashboardData?.stats?.issued_books ?? '—'), sub: 'Checked out' },
          { label: 'Available', value: String(dashboardData?.available_copies ?? '—'), sub: 'On shelf' },
        ],
        workspaceTitle: 'Library Circulation',
        workspaceSub: 'Issue & return catalog',
        feesTitle: 'Fee Invoices',
        feesSub: 'School billing',
      };
    case 'principal':
      return {
        metrics: [
          { label: 'Enrolled', value: String(dashboardData?.students_count ?? dashboardData?.stats?.students_count ?? '—'), sub: 'Active roll' },
          { label: 'Faculty', value: String(dashboardData?.teachers_count ?? dashboardData?.stats?.teachers_count ?? '—'), sub: 'On roster' },
          { label: 'Directives', value: String(syncData?.urgent_directives?.length ?? 0), sub: 'Broadcasts' },
        ],
        workspaceTitle: 'Principal Desk',
        workspaceSub: 'Moderation & promotion',
        feesTitle: 'Fee Overview',
        feesSub: 'Campus collections',
      };
    case 'school_owner': {
      const tel = dashboardData?.telemetry ?? dashboardData ?? {};
      const payoutReady = Boolean(tel?.payment_payout_enabled || dashboardData?.payment_payout_enabled);
      return {
        metrics: [
          { label: '99/1 Route', value: payoutReady ? 'Active' : 'Setup', sub: 'Razorpay KYC' },
          { label: 'Enrolled', value: String(tel?.enrolled_students ?? '—'), sub: String(tel?.current_plan ?? 'Growth') },
          { label: 'Health Index', value: tel?.governance_health_score != null ? `${tel.governance_health_score}%` : '—', sub: 'Compliance' },
        ],
        workspaceTitle: 'Chancellor Controls',
        workspaceSub: 'Bank, WhatsApp & 1%',
        feesTitle: '1% Settlement',
        feesSub: 'Subscription & accruals',
      };
    }
    case 'account_manager':
      return {
        metrics: [
          { label: 'Students', value: String(dashboardData?.students_count ?? dashboardData?.stats?.students_count ?? '—'), sub: 'Admitted' },
          { label: 'Staff Roster', value: String(dashboardData?.staff_count ?? dashboardData?.stats?.staff_count ?? '—'), sub: 'Accounts' },
          { label: 'Sync Rev', value: `#${syncData?.revision ?? 0}`, sub: 'Live state' },
        ],
        workspaceTitle: 'Admissions & Staff',
        workspaceSub: 'Admit & credential reset',
        feesTitle: 'Student Invoices',
        feesSub: 'Fee balances',
      };
    case 'software_owner':
    case 'super_admin': {
      const active = dashboardData?.schools?.active ?? 0;
      const total = dashboardData?.schools?.total ?? 0;
      const mrr = dashboardData?.financials?.mrr ?? 0;
      const hasCofounder = Boolean(dashboardData?.platform_split?.has_cofounder);
      return {
        metrics: [
          { label: 'Active Fleet', value: `${active}/${total}`, sub: 'Campuses' },
          { label: 'Platform MRR', value: `₹${Number(mrr).toLocaleString('en-IN')}`, sub: 'Recurring' },
          { label: 'Route Split', value: hasCofounder ? '50/50' : '100%', sub: '1% Commission' },
        ],
        workspaceTitle: 'Fleet Command',
        workspaceSub: 'Schools, onboard & split',
        feesTitle: 'SaaS & 1% Revenue',
        feesSub: 'All-campus invoices',
      };
    }
    default:
      return {
        metrics: [
          {
            label: 'Attendance',
            value: attendanceRate !== null && attendanceRate !== undefined ? `${attendanceRate}%` : '—',
            sub: `${syncData?.attendance_summary?.present ?? 0} present`,
          },
          {
            label: 'Marks',
            value: String(syncData?.recent_marks?.length ?? 0),
            sub: activeChild ? activeChild.adm_no ?? 'Enrolled' : 'Published',
          },
          {
            label: 'Fees Due',
            value: `₹${Number(feesDue || 0).toLocaleString('en-IN')}`,
            sub: `${syncData?.fee_summary?.unpaid_count ?? 0} open`,
          },
        ],
        workspaceTitle: 'Academics & Pass',
        workspaceSub: 'Marks, timetable & QR',
        feesTitle: 'Fees & Receipts',
        feesSub: `₹${Number(feesDue || 0).toLocaleString('en-IN')} pending`,
      };
  }
}

export function HomeDashboardScreen({ onNavigateTab }: Props) {
  const { user, dashboardData, syncData, connectionState, lastEvent, refreshAll } = useErp();
  const [selectedChildIndex, setSelectedChildIndex] = useState(0);
  const [refreshing, setRefreshing] = useState(false);

  const role = String(user?.user_type ?? 'member');
  const childrenList = Array.isArray(dashboardData?.children) ? dashboardData.children : [];
  const activeChild = childrenList[selectedChildIndex] ?? null;
  const roleSummary = getRoleSummary(role, dashboardData, syncData, activeChild);
  const canUsePtm = ['parent', 'student', 'teacher', 'principal', 'school_owner'].includes(role);

  const statusColor =
    connectionState === 'connected'
      ? LUMORA_COLORS.success
      : connectionState === 'connecting'
        ? LUMORA_COLORS.champagne
        : LUMORA_COLORS.warning;

  const statusLabel =
    connectionState === 'connected'
      ? `Synced v${syncData?.revision ?? 0}`
      : connectionState === 'polling'
        ? `Auto v${syncData?.revision ?? 0}`
        : 'Connecting';

  async function onPullRefresh() {
    setRefreshing(true);
    try {
      await refreshAll(true);
    } finally {
      setRefreshing(false);
    }
  }

  return (
    <ScrollView
      style={styles.page}
      contentContainerStyle={styles.content}
      refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onPullRefresh} />}
    >
      <View style={[styles.heroHeader, IS_IOS ? styles.heroHeaderIos : styles.heroHeaderAndroid]}>
        <View style={styles.topRow}>
          <View style={{ flex: 1 }}>
            <Text style={[styles.greetingName, IS_IOS ? styles.greetingNameIos : styles.greetingNameAndroid]} numberOfLines={1}>
              {user?.name ?? 'Campus Account'}
            </Text>
            <Text style={[styles.roleMeta, IS_IOS ? styles.roleMetaIos : styles.roleMetaAndroid]}>
              {role.replace(/_/g, ' ').replace(/\b\w/g, (m) => m.toUpperCase())} • Session{' '}
              {syncData?.current_session ?? '2026-2027'}
            </Text>
          </View>
          <View style={[styles.livePill, IS_IOS ? styles.livePillIos : styles.livePillAndroid]}>
            <View style={[styles.liveDot, { backgroundColor: statusColor }]} />
            <Text style={[styles.liveText, LUMORA_TYPO.tabular]}>{statusLabel}</Text>
          </View>
        </View>

        {childrenList.length > 0 ? (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginTop: 12 }}>
            {childrenList.map((ch: any, idx: number) => {
              const active = idx === selectedChildIndex;
              return (
                <Pressable
                  key={ch.id ?? idx}
                  onPress={() => setSelectedChildIndex(idx)}
                  style={[
                    styles.childPill,
                    active
                      ? styles.childPillActive
                      : IS_IOS
                        ? styles.childPillInactiveIos
                        : styles.childPillInactiveAndroid,
                  ]}
                >
                  <Text
                    style={[
                      styles.childPillText,
                      active
                        ? { color: LUMORA_COLORS.white }
                        : IS_IOS
                          ? { color: LUMORA_COLORS.navyBrand }
                          : { color: LUMORA_COLORS.creamLight },
                    ]}
                  >
                    {ch.user?.name ?? 'Ward'} • {ch.my_class?.name ?? ''} {ch.section?.name ?? ''}
                  </Text>
                </Pressable>
              );
            })}
          </ScrollView>
        ) : null}
      </View>

      {lastEvent ? (
        <View style={styles.liveEventStrip}>
          <Ionicons name="sync-circle" size={16} color={LUMORA_COLORS.success} />
          <Text style={styles.liveEventText}>
            Live update synced: {lastEvent.domain} ({lastEvent.action})
          </Text>
        </View>
      ) : null}

      <View style={styles.metricStrip}>
        {roleSummary.metrics.map((m, idx) => (
          <View key={m.label} style={[styles.metricCell, idx > 0 && styles.metricDivider]}>
            <Text style={styles.metricLabel} numberOfLines={1}>
              {m.label}
            </Text>
            <Text style={[styles.metricValue, LUMORA_TYPO.tabular]} numberOfLines={1}>
              {m.value}
            </Text>
            <Text style={[styles.metricSub, LUMORA_TYPO.tabular]} numberOfLines={1}>
              {m.sub}
            </Text>
          </View>
        ))}
      </View>

      {(syncData?.urgent_directives ?? []).slice(0, 1).map((dir) => (
        <View key={dir.id} style={styles.directiveCard}>
          <View style={styles.directiveHead}>
            <Ionicons name="megaphone-outline" size={15} color={LUMORA_COLORS.burgundyDark} />
            <Text style={styles.directiveEyebrow}>Principal Notice</Text>
          </View>
          <Text style={styles.directiveTitle}>{dir.title}</Text>
          <Text style={styles.directiveBody}>{dir.message}</Text>
        </View>
      ))}

      <View style={styles.sectionBlock}>
        <Text style={styles.sectionTitle}>Role Modules</Text>
        <View style={styles.gridRow}>
          <Pressable
            onPress={() => onNavigateTab('workspace')}
            android_ripple={{ color: 'rgba(255,255,255,0.16)' }}
            style={[styles.actionCard, { backgroundColor: LUMORA_COLORS.navyBrand, borderColor: LUMORA_COLORS.navyBrand }]}
          >
            <Ionicons name="grid-outline" size={18} color={LUMORA_COLORS.champagneLight} />
            <Text style={[styles.actionTitle, { color: LUMORA_COLORS.white }]}>{roleSummary.workspaceTitle}</Text>
            <Text style={[styles.actionSub, { color: LUMORA_COLORS.cream }]}>{roleSummary.workspaceSub}</Text>
          </Pressable>

          <Pressable
            onPress={() => onNavigateTab('fees')}
            android_ripple={{ color: 'rgba(255,255,255,0.16)' }}
            style={[styles.actionCard, { backgroundColor: LUMORA_COLORS.burgundyDark, borderColor: LUMORA_COLORS.burgundyDark }]}
          >
            <Ionicons name="wallet-outline" size={18} color={LUMORA_COLORS.champagneLight} />
            <Text style={[styles.actionTitle, { color: LUMORA_COLORS.white }]}>{roleSummary.feesTitle}</Text>
            <Text style={[styles.actionSub, LUMORA_TYPO.tabular, { color: LUMORA_COLORS.cream }]}>{roleSummary.feesSub}</Text>
          </Pressable>

          <Pressable
            onPress={() => onNavigateTab('alerts')}
            android_ripple={{ color: 'rgba(16,34,61,0.08)' }}
            style={styles.actionCard}
          >
            <Ionicons name={canUsePtm ? 'chatbubbles-outline' : 'notifications-outline'} size={18} color={LUMORA_COLORS.navyBrand} />
            <Text style={styles.actionTitle}>{canUsePtm ? 'PTM & Notices' : 'Notices & Sync'}</Text>
            <Text style={[styles.actionSub, LUMORA_TYPO.tabular]}>
              {canUsePtm ? `${syncData?.ptm_messages?.length ?? 0} threads` : `${syncData?.recent_broadcasts?.length ?? 0} alerts`}
            </Text>
          </Pressable>

          <Pressable
            onPress={onPullRefresh}
            android_ripple={{ color: 'rgba(16,34,61,0.08)' }}
            style={styles.actionCard}
          >
            <Ionicons name="sync-outline" size={18} color={LUMORA_COLORS.navyBrand} />
            <Text style={styles.actionTitle}>Refresh Ledger</Text>
            <Text style={[styles.actionSub, LUMORA_TYPO.tabular]}>Revision #{syncData?.revision ?? 0}</Text>
          </Pressable>
        </View>
      </View>

      <View style={styles.feedCard}>
        <Text style={styles.sectionTitle}>Recent Activity</Text>
        {(syncData?.recent_broadcasts ?? []).length === 0 && (syncData?.recent_marks ?? []).length === 0 ? (
          <Text style={styles.emptyFeed}>All records synchronized with server.</Text>
        ) : (
          <>
            {(syncData?.recent_broadcasts ?? []).slice(0, 4).map((n) => (
              <View key={`n_${n.id}`} style={styles.feedRow}>
                <Text style={styles.feedItemTitle}>{n.title}</Text>
                <Text style={styles.feedItemBody} numberOfLines={2}>
                  {n.content}
                </Text>
              </View>
            ))}
            {(syncData?.recent_marks ?? []).slice(0, 4).map((m) => (
              <View key={`m_${m.id}`} style={styles.feedRow}>
                <Text style={styles.feedItemTitle}>
                  {m.subject?.name ?? 'Subject'} • {m.exam?.name ?? 'Exam'}
                </Text>
                <Text style={[styles.feedItemBody, LUMORA_TYPO.tabular]}>
                  Score: {m.tex1 ?? m.exm ?? '—'} {m.grade?.name ? `(${m.grade.name})` : ''}
                </Text>
              </View>
            ))}
          </>
        )}
      </View>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  content: { paddingBottom: 24, gap: 12 },
  heroHeader: { paddingHorizontal: 16, paddingBottom: 14 },
  heroHeaderIos: {
    backgroundColor: LUMORA_COLORS.creamLight,
    paddingTop: 10,
    borderBottomWidth: 1,
    borderBottomColor: LUMORA_COLORS.borderSubtle,
  },
  heroHeaderAndroid: {
    backgroundColor: LUMORA_COLORS.navyBrand,
    paddingTop: 14,
    borderBottomWidth: 1,
    borderBottomColor: LUMORA_COLORS.navyDark,
  },
  topRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 10 },
  greetingName: { fontSize: IS_IOS ? 19 : 17.5, fontWeight: '700', letterSpacing: IS_IOS ? -0.2 : 0 },
  greetingNameIos: { color: LUMORA_COLORS.navyBrand },
  greetingNameAndroid: { color: LUMORA_COLORS.white },
  roleMeta: { fontSize: 12, fontWeight: '600', marginTop: 2 },
  roleMetaIos: { color: LUMORA_COLORS.textMuted },
  roleMetaAndroid: { color: LUMORA_COLORS.champagneLight },
  livePill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    borderWidth: 1,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: LUMORA_RADIUS.pill,
  },
  livePillIos: { backgroundColor: LUMORA_COLORS.navyBrand, borderColor: LUMORA_COLORS.navyBrand },
  livePillAndroid: { backgroundColor: LUMORA_COLORS.navyDark, borderColor: LUMORA_COLORS.navyLight },
  liveDot: { width: 7, height: 7, borderRadius: 99 },
  liveText: { color: LUMORA_COLORS.white, fontSize: 11, fontWeight: '600' },
  childPill: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: LUMORA_RADIUS.md,
    marginRight: 8,
    borderWidth: 1,
  },
  childPillActive: { backgroundColor: LUMORA_COLORS.burgundyDark, borderColor: LUMORA_COLORS.champagne },
  childPillInactiveIos: { backgroundColor: LUMORA_COLORS.white, borderColor: LUMORA_COLORS.border },
  childPillInactiveAndroid: { backgroundColor: LUMORA_COLORS.navyLight, borderColor: LUMORA_COLORS.navyLight },
  childPillText: { fontSize: 12, fontWeight: '600' },
  liveEventStrip: {
    marginHorizontal: 14,
    backgroundColor: LUMORA_COLORS.successBg,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: '#BBF7D0',
    paddingVertical: 8,
    paddingHorizontal: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  liveEventText: { color: LUMORA_COLORS.success, fontSize: 12, fontWeight: '600' },
  metricStrip: {
    marginHorizontal: IS_IOS ? 16 : 14,
    backgroundColor: LUMORA_COLORS.white,
    borderRadius: IS_IOS ? 12 : LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: IS_IOS ? LUMORA_COLORS.borderSubtle : LUMORA_COLORS.border,
    flexDirection: 'row',
  },
  metricCell: { flex: 1, padding: 12, gap: 3 },
  metricDivider: { borderLeftWidth: 1, borderLeftColor: LUMORA_COLORS.border },
  metricLabel: { fontSize: 11, fontWeight: '600', color: LUMORA_COLORS.textMuted },
  metricValue: { fontSize: 16.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  metricSub: { fontSize: 11, color: LUMORA_COLORS.textMuted },
  directiveCard: {
    marginHorizontal: IS_IOS ? 16 : 14,
    backgroundColor: LUMORA_COLORS.cream,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.champagne,
    borderLeftWidth: 4,
    borderLeftColor: LUMORA_COLORS.burgundyDark,
    borderRadius: LUMORA_RADIUS.md,
    padding: 13,
    gap: 4,
  },
  directiveHead: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  directiveEyebrow: { fontSize: 11.5, fontWeight: '700', color: LUMORA_COLORS.burgundyDark },
  directiveTitle: { fontSize: 14, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  directiveBody: { fontSize: 12.5, color: LUMORA_COLORS.textBody, lineHeight: 18 },
  sectionBlock: { paddingHorizontal: IS_IOS ? 16 : 14, gap: 8 },
  sectionTitle: { fontSize: 14.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  gridRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  actionCard: {
    width: '48%',
    backgroundColor: LUMORA_COLORS.white,
    borderWidth: 1,
    borderColor: IS_IOS ? LUMORA_COLORS.borderSubtle : LUMORA_COLORS.border,
    borderRadius: IS_IOS ? 10 : LUMORA_RADIUS.md,
    padding: 13,
    gap: 4,
  },
  actionTitle: { fontSize: 13, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  actionSub: { fontSize: 11.5, color: LUMORA_COLORS.textMuted },
  feedCard: {
    marginHorizontal: IS_IOS ? 16 : 14,
    backgroundColor: LUMORA_COLORS.white,
    borderWidth: 1,
    borderColor: IS_IOS ? LUMORA_COLORS.borderSubtle : LUMORA_COLORS.border,
    borderRadius: IS_IOS ? 12 : LUMORA_RADIUS.md,
    padding: 14,
    gap: 10,
  },
  feedRow: { paddingTop: 9, borderTopWidth: 1, borderTopColor: LUMORA_COLORS.borderSubtle, gap: 3 },
  feedItemTitle: { fontSize: 13, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  feedItemBody: { fontSize: 12, color: LUMORA_COLORS.textMuted, lineHeight: 17 },
  emptyFeed: { fontSize: 12.5, color: LUMORA_COLORS.textMuted },
});
