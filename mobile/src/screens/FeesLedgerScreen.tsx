import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Linking,
  Modal,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { EnterpriseCard, IS_IOS, KeyValueRow, MetricStrip, ScreenHeader, StatusNotice } from '../components/EnterpriseUi';
import { LUMORA_COLORS, LUMORA_RADIUS, LUMORA_TYPO } from '../config/theme';
import { useErp } from '../context/ErpContext';
import { erpApi } from '../services/api';

type OfflineMethod = 'upi' | 'bank_transfer' | 'cash';

export function FeesLedgerScreen() {
  const { user, dashboardData, syncData, refreshAll } = useErp();
  const role = String(user?.user_type ?? 'student');
  const isSoftwareOwner = role === 'software_owner' || role === 'super_admin';
  const isSchoolOwner = role === 'school_owner';

  const [instalments, setInstalments] = useState<any[]>([]);
  const [ownerCommission, setOwnerCommission] = useState<any | null>(null);
  const [ownerSub, setOwnerSub] = useState<any | null>(null);
  const [platformRev, setPlatformRev] = useState<any | null>(null);
  const [platformInvoices, setPlatformInvoices] = useState<any[]>([]);
  const [loading, setLoading] = useState(false);
  const [orderNotice, setOrderNotice] = useState<string | null>(null);

  const [offlineTarget, setOfflineTarget] = useState<{ prId: number; amount: number; title: string } | null>(null);
  const [offlineMethod, setOfflineMethod] = useState<OfflineMethod>('upi');
  const [offlineAmt, setOfflineAmt] = useState('');
  const [offlineUtr, setOfflineUtr] = useState('');
  const [offlineNotes, setOfflineNotes] = useState('');
  const [submittingOffline, setSubmittingOffline] = useState(false);

  const [receiptData, setReceiptData] = useState<any | null>(null);

  useEffect(() => {
    let mounted = true;
    setLoading(true);
    const load = async () => {
      try {
        if (role === 'parent') {
          const children = Array.isArray(dashboardData?.children) ? dashboardData.children : [];
          const firstChildUserId = children[0]?.user_id;
          if (firstChildUserId) {
            const res = await erpApi.parentChildInstalments(Number(firstChildUserId));
            const list = Array.isArray(res?.data?.instalments) ? res.data.instalments : [];
            if (mounted) setInstalments(list);
          }
        } else if (role === 'student') {
          const res = await erpApi.studentFees();
          const list = Array.isArray(res?.data) ? res.data : [];
          if (mounted) setInstalments(list);
        } else if (isSoftwareOwner) {
          const [revRes, comRes] = await Promise.all([
            erpApi.platformRevenue().catch(() => null),
            erpApi.platformOfflineCommissions().catch(() => null),
          ]);
          if (mounted) {
            setPlatformRev(revRes?.data ?? revRes ?? null);
            const rawInvoices = comRes?.data?.invoices;
            setPlatformInvoices(
              Array.isArray(rawInvoices?.data)
                ? rawInvoices.data
                : Array.isArray(rawInvoices)
                  ? rawInvoices
                  : []
            );
          }
        } else if (isSchoolOwner) {
          const [comRes, subRes, payRes] = await Promise.all([
            erpApi.schoolOwnerOfflineCommission().catch(() => null),
            erpApi.schoolOwnerSubscription().catch(() => null),
            erpApi.accountantPayments().catch(() => null),
          ]);
          if (mounted) {
            setOwnerCommission(comRes?.data ?? null);
            setOwnerSub(subRes?.data ?? subRes ?? null);
            const list = Array.isArray(payRes?.data?.data) ? payRes.data.data : Array.isArray(payRes?.data) ? payRes.data : [];
            setInstalments(list);
          }
        } else if (['accountant', 'account_manager', 'principal', 'librarian'].includes(role)) {
          const res = await erpApi.accountantPayments().catch(() => null);
          const list = Array.isArray(res?.data?.data) ? res.data.data : Array.isArray(res?.data) ? res.data : [];
          if (mounted) setInstalments(list);
        }
      } catch {
        // Fallback totals remain in syncData
      } finally {
        if (mounted) setLoading(false);
      }
    };
    void load();
    return () => {
      mounted = false;
    };
  }, [role, dashboardData, syncData?.revision]);

  async function handleCheckout(recordId?: number) {
    if (!recordId) {
      await Linking.openURL(`${erpApi.getWebOrigin()}/parent/fees`);
      return;
    }
    try {
      const res = await erpApi.createPaymentOrder(recordId);
      setOrderNotice(`Gateway Order ${res?.data?.order_id ?? 'Initialized'} (₹${res?.data?.amount ?? ''}) ready.`);
      await Linking.openURL(`${erpApi.getWebOrigin()}/payments/checkout/${recordId}`);
    } catch (err: any) {
      setOrderNotice(err?.message || 'Unable to initialize checkout order.');
    }
  }

  async function handleSubmitOffline() {
    if (!offlineTarget) return;
    const amt = Number(offlineAmt);
    if (!amt || amt <= 0 || offlineUtr.trim().length < 3) {
      setOrderNotice('Enter a valid amount and bank/UPI transaction reference.');
      return;
    }
    setSubmittingOffline(true);
    try {
      const res = await erpApi.submitOfflinePayment({
        payment_record_id: offlineTarget.prId,
        amt_paid: amt,
        payment_method: offlineMethod,
        transaction_reference: offlineUtr.trim(),
        notes: offlineNotes.trim() || undefined,
      });
      setOrderNotice(res?.message || 'Offline payment reference queued for bursar verification.');
      setOfflineTarget(null);
      setOfflineUtr('');
      setOfflineNotes('');
      await refreshAll(true);
    } catch (err: any) {
      setOrderNotice(err?.message || 'Unable to submit offline payment proof.');
    } finally {
      setSubmittingOffline(false);
    }
  }

  async function handleViewReceipt(recordId: number) {
    try {
      const res = await erpApi.downloadReceipt(recordId);
      setReceiptData(res?.data ?? null);
    } catch (err: any) {
      setOrderNotice(err?.message || 'Unable to load official receipt.');
    }
  }

  const totalDue = syncData?.fee_summary?.total_due ?? dashboardData?.total_balance ?? 0;
  const totalPaid = syncData?.fee_summary?.total_paid ?? 0;

  return (
    <ScrollView style={styles.page} contentContainerStyle={styles.content}>
      <ScreenHeader
        title={isSoftwareOwner ? 'SaaS & 1% Revenue' : isSchoolOwner ? 'Subscription & 1%' : 'Fee Ledger'}
        subtitle={user?.name || 'Financial Registry'}
        rightText={isSoftwareOwner || isSchoolOwner ? 'INR Split' : `${syncData?.fee_summary?.unpaid_count ?? 0} Open`}
      />

      {isSoftwareOwner ? (
        <>
          <MetricStrip
            items={[
              { label: 'Monthly MRR', value: `₹${Number(platformRev?.metrics?.mrr ?? platformRev?.mrr ?? dashboardData?.financials?.mrr ?? 0).toLocaleString('en-IN')}` },
              { label: 'Annual ARR', value: `₹${Number(platformRev?.metrics?.arr ?? platformRev?.arr ?? 0).toLocaleString('en-IN')}` },
              { label: 'Open Invoices', value: platformInvoices.filter((i) => i.status !== 'paid').length },
            ]}
          />
          <EnterpriseCard title={`All-Campus 1% Commission Invoices (${platformInvoices.length})`}>
            {platformInvoices.length === 0 ? (
              <Text style={styles.emptyBody}>No monthly 1% commission invoices accrued yet. Manage split & reconciliation inside Fleet SaaS &gt; Revenue &amp; 1%.</Text>
            ) : (
              platformInvoices.slice(0, 12).map((inv) => (
                <View key={inv.id} style={styles.rowBordered}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.itemTitle}>{inv.invoice_number}</Text>
                    <Text style={styles.emptyBody}>{inv.school?.name || `School #${inv.school_id}`} · {inv.billing_period_start || ''}</Text>
                  </View>
                  <View style={{ alignItems: 'flex-end' }}>
                    <Text style={[styles.itemAmountSm, LUMORA_TYPO.tabular]}>₹{Number(inv.amount || 0).toLocaleString('en-IN')}</Text>
                    <Text style={[styles.statusText, { color: inv.status === 'paid' ? LUMORA_COLORS.success : LUMORA_COLORS.warning }]}>
                      {String(inv.status).toUpperCase()}
                    </Text>
                  </View>
                </View>
              ))
            )}
          </EnterpriseCard>
        </>
      ) : null}

      {isSchoolOwner ? (
        <>
          <MetricStrip
            items={[
              { label: 'Plan Tier', value: String(ownerSub?.plan ?? 'Growth').toUpperCase() },
              {
                label: 'Offline 1% Due',
                value: `₹${Number(ownerCommission?.accrual?.commission_due ?? 0).toLocaleString('en-IN')}`,
                color: LUMORA_COLORS.burgundyDark,
              },
              {
                label: 'Runway',
                value: ownerSub?.days_left != null ? `${ownerSub.days_left}d` : '--',
              },
            ]}
          />
          <EnterpriseCard title="1% Platform Commission Summary">
            <KeyValueRow
              label="Offline Collected (Month)"
              value={`₹${Number(ownerCommission?.accrual?.offline_collected ?? 0).toLocaleString('en-IN')}`}
              isFirst
            />
            <KeyValueRow
              label="Total 1% Platform Accrued"
              value={`₹${Number(ownerCommission?.accrual?.commission_total ?? 0).toLocaleString('en-IN')}`}
            />
            <KeyValueRow
              label="Subscription Status"
              value={String(ownerSub?.subscription_status ?? 'active').toUpperCase()}
            />
          </EnterpriseCard>
        </>
      ) : null}

      {!isSoftwareOwner && !isSchoolOwner ? (
        <MetricStrip
          items={[
            { label: 'Balance Due', value: `₹${Number(totalDue || 0).toLocaleString('en-IN')}`, color: LUMORA_COLORS.burgundyDark },
            { label: 'Total Paid', value: `₹${Number(totalPaid || 0).toLocaleString('en-IN')}`, color: LUMORA_COLORS.success },
            { label: 'Invoices Open', value: String(syncData?.fee_summary?.unpaid_count ?? 0) },
          ]}
        />
      ) : null}

      <StatusNotice message={orderNotice} tone="info" />

      {loading ? <ActivityIndicator style={{ marginTop: 14 }} color={LUMORA_COLORS.navyBrand} /> : null}

      {!isSoftwareOwner && (
        instalments.length === 0 ? (
          <EnterpriseCard title={isSchoolOwner ? 'Institutional Fee Feed' : 'No Pending Fee Invoices'}>
            <Text style={styles.emptyBody}>
              All fee balances and commission accruals sync live between Bursar Desk, Web Portal, iOS, and Android.
            </Text>
          </EnterpriseCard>
        ) : (
          instalments.slice(0, 20).map((item, idx) => {
            const isPaid = Boolean(item.paid) || item.status === 'paid';
            const amt = Number(item.balance_due ?? item.balance ?? item.total_amount ?? item.amount ?? 0);
            const prId = item.payment_record_id ?? item.id;
            const title = item.title ?? item.payment?.title ?? `Fee Term #${idx + 1}`;

            return (
              <View key={item.id ?? item.instalment_id ?? idx} style={styles.itemCard}>
                <View style={styles.itemTop}>
                  <Text style={styles.itemTitle}>{title}</Text>
                  <View
                    style={[
                      styles.statusPill,
                      { backgroundColor: isPaid ? LUMORA_COLORS.successBg : LUMORA_COLORS.warningBg },
                    ]}
                  >
                    <Text style={[styles.statusText, { color: isPaid ? LUMORA_COLORS.success : LUMORA_COLORS.warning }]}>
                      {isPaid ? 'Paid' : 'Due'}
                    </Text>
                  </View>
                </View>
                <Text style={[styles.itemAmount, LUMORA_TYPO.tabular]}>₹{amt.toLocaleString('en-IN')}</Text>

                {!isPaid && prId && ['parent', 'student'].includes(role) ? (
                  <View style={styles.btnRow}>
                    <Pressable onPress={() => void handleCheckout(prId)} style={[styles.payBtn, { flex: 1 }]}>
                      <Text style={styles.payBtnText}>Pay Online</Text>
                    </Pressable>
                    <Pressable
                      onPress={() => {
                        setOfflineTarget({ prId: Number(prId), amount: amt, title });
                        setOfflineAmt(String(amt > 0 ? amt : ''));
                      }}
                      style={[styles.secondaryBtn, { flex: 1 }]}
                    >
                      <Text style={styles.secondaryBtnText}>Submit UTR</Text>
                    </Pressable>
                  </View>
                ) : prId ? (
                  <Pressable onPress={() => void handleViewReceipt(Number(prId))} style={styles.secondaryBtn}>
                    <Ionicons name="document-text-outline" size={15} color={LUMORA_COLORS.navyBrand} />
                    <Text style={styles.secondaryBtnText}>View Official Receipt</Text>
                  </Pressable>
                ) : null}
              </View>
            );
          })
        )
      )}

      <Modal visible={Boolean(offlineTarget)} transparent animationType="slide" onRequestClose={() => setOfflineTarget(null)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Submit Offline Payment Proof</Text>
            <Text style={styles.emptyBody}>{offlineTarget?.title}</Text>

            <View style={styles.methodRow}>
              {(['upi', 'bank_transfer', 'cash'] as OfflineMethod[]).map((m) => (
                <Pressable
                  key={m}
                  onPress={() => setOfflineMethod(m)}
                  style={[styles.methodPill, offlineMethod === m && styles.methodPillActive]}
                >
                  <Text style={[styles.methodText, offlineMethod === m && { color: LUMORA_COLORS.white }]}>
                    {m === 'upi' ? 'UPI' : m === 'bank_transfer' ? 'Bank / NEFT' : 'Cash Desk'}
                  </Text>
                </Pressable>
              ))}
            </View>

            <TextInput
              style={[styles.input, LUMORA_TYPO.tabular]}
              keyboardType="numeric"
              value={offlineAmt}
              onChangeText={setOfflineAmt}
              placeholder="Amount Paid (₹)"
              placeholderTextColor={LUMORA_COLORS.textMuted}
            />
            <TextInput
              style={styles.input}
              value={offlineUtr}
              onChangeText={setOfflineUtr}
              placeholder="UTR / Transaction Reference *"
              placeholderTextColor={LUMORA_COLORS.textMuted}
            />
            <TextInput
              style={styles.input}
              value={offlineNotes}
              onChangeText={setOfflineNotes}
              placeholder="Optional note for school accountant"
              placeholderTextColor={LUMORA_COLORS.textMuted}
            />

            <View style={styles.btnRow}>
              <Pressable onPress={() => setOfflineTarget(null)} style={[styles.secondaryBtn, { flex: 1 }]}>
                <Text style={styles.secondaryBtnText}>Cancel</Text>
              </Pressable>
              <Pressable onPress={() => void handleSubmitOffline()} disabled={submittingOffline} style={[styles.payBtn, { flex: 1 }]}>
                {submittingOffline ? <ActivityIndicator color={LUMORA_COLORS.white} /> : <Text style={styles.payBtnText}>Submit Proof</Text>}
              </Pressable>
            </View>
          </View>
        </View>
      </Modal>

      <Modal visible={Boolean(receiptData)} transparent animationType="fade" onRequestClose={() => setReceiptData(null)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Digital Fee Receipt</Text>
            <KeyValueRow label="Fee Head" value={receiptData?.payment ?? '—'} isFirst />
            <KeyValueRow label="Student" value={receiptData?.student ?? '—'} />
            <KeyValueRow label="Reference" value={receiptData?.reference ?? `#${receiptData?.receipt_id ?? '—'}`} />
            <KeyValueRow label="Amount Paid" value={`₹${Number(receiptData?.amount_paid ?? 0).toLocaleString('en-IN')}`} />
            <Pressable onPress={() => setReceiptData(null)} style={[styles.payBtn, { marginTop: 6 }]}>
              <Text style={styles.payBtnText}>Close Receipt</Text>
            </Pressable>
          </View>
        </View>
      </Modal>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  content: { paddingBottom: 24, gap: 12 },
  emptyBody: { fontSize: 12.5, color: LUMORA_COLORS.textMuted },
  rowBordered: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
    gap: 8,
  },
  itemCard: {
    marginHorizontal: IS_IOS ? 16 : 14,
    backgroundColor: LUMORA_COLORS.white,
    borderRadius: IS_IOS ? 12 : LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: IS_IOS ? LUMORA_COLORS.borderSubtle : LUMORA_COLORS.border,
    padding: 14,
    gap: 8,
  },
  itemTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 8 },
  itemTitle: { flex: 1, fontSize: 14, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  statusPill: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: LUMORA_RADIUS.sm },
  statusText: { fontSize: 11, fontWeight: '700' },
  itemAmount: { fontSize: 19, fontWeight: '700', color: LUMORA_COLORS.navyBrand },
  itemAmountSm: { fontSize: 14, fontWeight: '700', color: LUMORA_COLORS.navyBrand },
  btnRow: { flexDirection: 'row', gap: 8, marginTop: 2 },
  payBtn: {
    minHeight: IS_IOS ? 42 : 46,
    backgroundColor: LUMORA_COLORS.burgundyDark,
    borderRadius: LUMORA_RADIUS.md,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 12,
  },
  payBtnText: { color: LUMORA_COLORS.white, fontSize: 12.5, fontWeight: '700' },
  secondaryBtn: {
    minHeight: IS_IOS ? 42 : 46,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.white,
    flexDirection: 'row',
    gap: 6,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 12,
  },
  secondaryBtnText: { color: LUMORA_COLORS.navyBrand, fontSize: 12.5, fontWeight: '700' },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(16, 34, 61, 0.55)',
    justifyContent: 'center',
    padding: 18,
  },
  modalCard: {
    backgroundColor: LUMORA_COLORS.white,
    borderRadius: LUMORA_RADIUS.lg,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    padding: 16,
    gap: 10,
  },
  modalTitle: { fontSize: 16, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  methodRow: { flexDirection: 'row', gap: 6 },
  methodPill: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: LUMORA_RADIUS.sm,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    alignItems: 'center',
    backgroundColor: LUMORA_COLORS.creamSurface,
  },
  methodPillActive: { backgroundColor: LUMORA_COLORS.navyBrand, borderColor: LUMORA_COLORS.navyBrand },
  methodText: { fontSize: 12, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  input: {
    minHeight: 42,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    borderRadius: LUMORA_RADIUS.md,
    backgroundColor: LUMORA_COLORS.creamSurface,
    paddingHorizontal: 12,
    fontSize: 13.5,
    color: LUMORA_COLORS.textHeading,
  },
});
