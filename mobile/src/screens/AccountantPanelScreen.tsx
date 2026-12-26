import React, { useEffect, useState } from 'react';
import { ActivityIndicator, Modal, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import {
  ActionButton,
  EnterpriseCard,
  KeyValueRow,
  LabeledInput,
  MetricStrip,
  PlatformSegmentBar,
  ScreenHeader,
  StatusNotice,
} from '../components/EnterpriseUi';
import { LUMORA_COLORS, LUMORA_RADIUS, LUMORA_TYPO } from '../config/theme';
import { useErp } from '../context/ErpContext';
import { erpApi } from '../services/api';

type BursarTab = 'verify' | 'collect' | 'defaulters';
type VerifyStatus = 'pending_verification' | 'issued' | 'rejected';

export function AccountantPanelScreen() {
  const { dashboardData, refreshAll } = useErp();
  const [tab, setTab] = useState<BursarTab>('verify');
  const [queueFilter, setQueueFilter] = useState<VerifyStatus>('pending_verification');

  const [receipts, setReceipts] = useState<any[]>([]);
  const [counts, setCounts] = useState({ pending: 0, verified: 0, rejected: 0 });
  const [studentRecords, setStudentRecords] = useState<any[]>([]);
  const [searchQ, setSearchQ] = useState('');
  const [selectedPr, setSelectedPr] = useState<any | null>(null);
  const [collectAmt, setCollectAmt] = useState('');
  const [collectMethod, setCollectMethod] = useState<'cash' | 'bank_transfer' | 'pos' | 'cheque'>('cash');
  const [collectRef, setCollectRef] = useState('');

  const [defaulters, setDefaulters] = useState<any[]>([]);
  const [structures, setStructures] = useState<any[]>([]);
  const [rejectModal, setRejectModal] = useState<{ id: number; student: string } | null>(null);
  const [rejectReason, setRejectReason] = useState('');

  const [loading, setLoading] = useState(false);
  const [notice, setNotice] = useState<{ msg: string; tone: 'info' | 'success' | 'danger' } | null>(null);

  async function loadQueue(status: VerifyStatus = queueFilter) {
    setLoading(true);
    try {
      const res = await erpApi.accountantVerifications(status);
      setReceipts(Array.isArray(res?.data?.receipts) ? res.data.receipts : []);
      if (res?.data?.counts) setCounts(res.data.counts);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Unable to load verification queue.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    if (tab === 'verify') {
      void loadQueue(queueFilter);
    } else if (tab === 'collect') {
      setLoading(true);
      erpApi
        .accountantStudentRecords(searchQ)
        .then((res) => setStudentRecords(Array.isArray(res?.data) ? res.data : []))
        .finally(() => setLoading(false));
    } else if (tab === 'defaulters') {
      setLoading(true);
      Promise.all([
        erpApi.accountantDefaulters().catch(() => null),
        erpApi.accountantFeeStructures().catch(() => null),
      ])
        .then(([defRes, strRes]) => {
          setDefaulters(Array.isArray(defRes?.data?.data) ? defRes.data.data : []);
          setStructures(Array.isArray(strRes?.data) ? strRes.data : []);
        })
        .finally(() => setLoading(false));
    }
  }, [tab, queueFilter]);

  async function handleApproveReceipt(id: number) {
    setLoading(true);
    try {
      const res = await erpApi.approveAccountantReceipt(id);
      setNotice({ msg: res?.message || 'Receipt approved and locked.', tone: 'success' });
      await loadQueue(queueFilter);
      await refreshAll(true);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Unable to verify receipt.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  async function handleRejectSubmit() {
    if (!rejectModal || rejectReason.trim().length < 3) {
      setNotice({ msg: 'Provide a clear rejection reason.', tone: 'danger' });
      return;
    }
    setLoading(true);
    try {
      const res = await erpApi.rejectAccountantReceipt(rejectModal.id, rejectReason.trim());
      setNotice({ msg: res?.message || 'Slip rejected.', tone: 'success' });
      setRejectModal(null);
      setRejectReason('');
      await loadQueue(queueFilter);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Rejection failed.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  async function handleRecordCounterPayment() {
    if (!selectedPr || !Number(collectAmt)) {
      setNotice({ msg: 'Select a student invoice and enter an amount.', tone: 'danger' });
      return;
    }
    setLoading(true);
    try {
      const res = await erpApi.accountantRecordPayment({
        payment_record_id: selectedPr.payment_record_id,
        amount: Number(collectAmt),
        method: collectMethod,
        reference: collectRef.trim() || undefined,
      });
      setNotice({ msg: res?.message || 'Counter receipt issued.', tone: 'success' });
      setSelectedPr(null);
      setCollectAmt('');
      setCollectRef('');
      const refreshed = await erpApi.accountantStudentRecords(searchQ);
      setStudentRecords(Array.isArray(refreshed?.data) ? refreshed.data : []);
      await refreshAll(true);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Payment collection failed.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  async function handlePublishTerm(instalmentId: number) {
    const due = new Date(Date.now() + 86400000 * 14).toISOString().slice(0, 10);
    setLoading(true);
    try {
      const res = await erpApi.publishAccountantInstalment(instalmentId, { due_date: due });
      setNotice({ msg: res?.message || 'Fee instalment published.', tone: 'success' });
      const strRes = await erpApi.accountantFeeStructures();
      setStructures(Array.isArray(strRes?.data) ? strRes.data : []);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Unable to publish fee term.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  return (
    <ScrollView style={styles.page} contentContainerStyle={styles.content}>
      <ScreenHeader
        title="Bursar & Accounts Desk"
        subtitle="Verification Queue, Counter Collection & Defaulters"
      />

      <MetricStrip
        items={[
          {
            label: 'Collected',
            value: `₹${Number(dashboardData?.total_collected ?? 0).toLocaleString('en-IN')}`,
            color: LUMORA_COLORS.success,
          },
          { label: 'Pending Slips', value: counts.pending, color: LUMORA_COLORS.warning },
          { label: 'Defaulters', value: dashboardData?.defaulters_count ?? defaulters.length, color: LUMORA_COLORS.burgundyDark },
        ]}
      />

      <PlatformSegmentBar
        items={[
          { key: 'verify', label: 'Verify Queue' },
          { key: 'collect', label: 'Counter Pay' },
          { key: 'defaulters', label: 'Defaulters' },
        ]}
        selected={tab}
        onSelect={setTab}
      />

      <StatusNotice message={notice?.msg ?? null} tone={notice?.tone ?? 'info'} />

      {tab === 'verify' ? (
        <>
          <View style={styles.chipRow}>
            {(
              [
                ['pending_verification', `Pending (${counts.pending})`],
                ['issued', `Verified (${counts.verified})`],
                ['rejected', `Rejected (${counts.rejected})`],
              ] as const
            ).map(([statusKey, label]) => (
              <Pressable
                key={statusKey}
                onPress={() => setQueueFilter(statusKey)}
                style={[styles.filterPill, queueFilter === statusKey && styles.filterPillActive]}
              >
                <Text style={[styles.filterText, LUMORA_TYPO.tabular, queueFilter === statusKey && { color: LUMORA_COLORS.white }]}>
                  {label}
                </Text>
              </Pressable>
            ))}
          </View>

          {loading ? (
            <ActivityIndicator style={{ marginTop: 18 }} color={LUMORA_COLORS.navyBrand} />
          ) : receipts.length === 0 ? (
            <EnterpriseCard>
              <Text style={styles.muted}>No submissions in this queue.</Text>
            </EnterpriseCard>
          ) : (
            receipts.map((r) => (
              <EnterpriseCard
                key={r.id}
                title={`${r.student_name || 'Student'} • ${r.class_name || 'Class'}`}
                rightSlot={<Text style={[styles.amtText, LUMORA_TYPO.tabular]}>₹{Number(r.amt_paid || 0).toLocaleString('en-IN')}</Text>}
              >
                <Text style={[styles.muted, LUMORA_TYPO.tabular]}>
                  Ref: {r.transaction_reference || r.receipt_no || `#${r.id}`} • {String(r.payment_method || '').toUpperCase()}
                </Text>
                {r.payment_title ? <Text style={styles.muted}>Fee Head: {r.payment_title}</Text> : null}
                {r.rejection_reason ? <Text style={{ fontSize: 12, color: LUMORA_COLORS.danger }}>{r.rejection_reason}</Text> : null}
                {r.status === 'pending_verification' ? (
                  <View style={styles.rowBtns}>
                    <ActionButton
                      label="Reject"
                      variant="outline"
                      style={{ flex: 1 }}
                      onPress={() => setRejectModal({ id: r.id, student: r.student_name || 'Student' })}
                    />
                    <ActionButton
                      label="Approve Receipt"
                      variant="navy"
                      style={{ flex: 1 }}
                      onPress={() => void handleApproveReceipt(r.id)}
                    />
                  </View>
                ) : null}
              </EnterpriseCard>
            ))
          )}
        </>
      ) : null}

      {tab === 'collect' ? (
        <>
          <EnterpriseCard title="Search Student Fee Record">
            <LabeledInput
              label="Student Name or Admission No."
              value={searchQ}
              onChangeText={setSearchQ}
              placeholder="e.g. Aarav or ADM/2026"
            />
            <ActionButton
              label="Search Open Balances"
              variant="navy"
              onPress={() => {
                setLoading(true);
                erpApi
                  .accountantStudentRecords(searchQ)
                  .then((res) => setStudentRecords(Array.isArray(res?.data) ? res.data : []))
                  .finally(() => setLoading(false));
              }}
            />
          </EnterpriseCard>

          {selectedPr ? (
            <EnterpriseCard title={`Collect Fee — ${selectedPr.student_name}`}>
              <Text style={[styles.muted, LUMORA_TYPO.tabular]}>
                {selectedPr.title} • Remaining ₹{Number(selectedPr.balance || 0).toLocaleString('en-IN')}
              </Text>
              <View style={styles.chipRow}>
                {(['cash', 'bank_transfer', 'pos', 'cheque'] as const).map((m) => (
                  <Pressable
                    key={m}
                    onPress={() => setCollectMethod(m)}
                    style={[styles.filterPill, collectMethod === m && styles.filterPillActive]}
                  >
                    <Text style={[styles.filterText, collectMethod === m && { color: LUMORA_COLORS.white }]}>
                      {m.replace('_', ' ').toUpperCase()}
                    </Text>
                  </Pressable>
                ))}
              </View>
              <LabeledInput label="Amount (₹)" keyboardType="numeric" value={collectAmt} onChangeText={setCollectAmt} />
              <LabeledInput label="Reference / Slip No (Optional)" value={collectRef} onChangeText={setCollectRef} />
              <View style={styles.rowBtns}>
                <ActionButton label="Cancel" variant="outline" style={{ flex: 1 }} onPress={() => setSelectedPr(null)} />
                <ActionButton label="Issue Receipt" style={{ flex: 1 }} onPress={() => void handleRecordCounterPayment()} />
              </View>
            </EnterpriseCard>
          ) : null}

          <EnterpriseCard title="Unpaid Invoices">
            {studentRecords.length === 0 ? (
              <Text style={styles.muted}>No matching open student fee invoices.</Text>
            ) : (
              studentRecords.map((pr, idx) => (
                <View key={pr.payment_record_id} style={[styles.listRow, idx === 0 && { borderTopWidth: 0, paddingTop: 0 }]}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.itemTitle}>{pr.student_name} ({pr.adm_no ?? '—'})</Text>
                    <Text style={[styles.muted, LUMORA_TYPO.tabular]}>
                      {pr.title} • Due ₹{Number(pr.balance || 0).toLocaleString('en-IN')}
                    </Text>
                  </View>
                  <ActionButton
                    label="Collect"
                    style={{ minHeight: 34, paddingHorizontal: 10 }}
                    onPress={() => {
                      setSelectedPr(pr);
                      setCollectAmt(String(pr.balance || ''));
                    }}
                  />
                </View>
              ))
            )}
          </EnterpriseCard>
        </>
      ) : null}

      {tab === 'defaulters' ? (
        <>
          <EnterpriseCard title={`Overdue Balances (${defaulters.length})`}>
            {defaulters.length === 0 ? (
              <Text style={styles.muted}>No pending fee defaulters.</Text>
            ) : (
              defaulters.slice(0, 15).map((d: any, i: number) => (
                <KeyValueRow
                  key={d.id ?? i}
                  isFirst={i === 0}
                  label={`${d.student?.name ?? 'Student'} • ${d.payment?.title ?? 'Fee'}`}
                  value={`₹${Number(d.balance || 0).toLocaleString('en-IN')}`}
                  highlightColor={LUMORA_COLORS.burgundyDark}
                />
              ))
            )}
          </EnterpriseCard>

          <EnterpriseCard title="Published Class Fee Terms">
            {structures.length === 0 ? (
              <Text style={styles.muted}>No published fee structures awaiting instalment activation.</Text>
            ) : (
              structures.map((st: any, idx: number) => (
                <View key={st.id ?? idx} style={[styles.listRow, { flexDirection: 'column', alignItems: 'stretch' }, idx === 0 && { borderTopWidth: 0, paddingTop: 0 }]}>
                  <Text style={styles.itemTitle}>{st.my_class?.name ?? 'Class'} ({st.year})</Text>
                  {(st.instalments ?? []).map((inst: any) => (
                    <View key={inst.id} style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: 6 }}>
                      <Text style={[styles.muted, LUMORA_TYPO.tabular]}>
                        {inst.title} • ₹{Number(inst.total_amount || 0).toLocaleString('en-IN')}
                      </Text>
                      {inst.published_at ? (
                        <Text style={{ fontSize: 11.5, fontWeight: '700', color: LUMORA_COLORS.success }}>Published</Text>
                      ) : (
                        <ActionButton label="Publish" variant="navy" style={{ minHeight: 32 }} onPress={() => void handlePublishTerm(inst.id)} />
                      )}
                    </View>
                  ))}
                </View>
              ))
            )}
          </EnterpriseCard>
        </>
      ) : null}

      <Modal visible={Boolean(rejectModal)} transparent animationType="fade" onRequestClose={() => setRejectModal(null)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Reject Payment Slip ({rejectModal?.student})</Text>
            <LabeledInput
              label="Mandatory Reason"
              multiline
              value={rejectReason}
              onChangeText={setRejectReason}
              placeholder="e.g. UTR not reflected in bank statement..."
            />
            <View style={styles.rowBtns}>
              <ActionButton label="Cancel" variant="outline" style={{ flex: 1 }} onPress={() => setRejectModal(null)} />
              <ActionButton label="Confirm Reject" variant="danger" style={{ flex: 1 }} onPress={() => void handleRejectSubmit()} />
            </View>
          </View>
        </View>
      </Modal>
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  content: { paddingBottom: 24, gap: 12 },
  chipRow: { flexDirection: 'row', paddingHorizontal: 14, gap: 8, flexWrap: 'wrap' },
  filterPill: {
    paddingHorizontal: 11,
    paddingVertical: 7,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.white,
  },
  filterPillActive: { backgroundColor: LUMORA_COLORS.navyBrand, borderColor: LUMORA_COLORS.navyBrand },
  filterText: { fontSize: 12, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  amtText: { fontSize: 15, fontWeight: '700', color: LUMORA_COLORS.navyBrand },
  muted: { fontSize: 12, color: LUMORA_COLORS.textMuted },
  itemTitle: { fontSize: 13.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  rowBtns: { flexDirection: 'row', gap: 8 },
  listRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
  },
  modalBackdrop: { flex: 1, backgroundColor: 'rgba(16, 34, 61, 0.55)', justifyContent: 'center', padding: 18 },
  modalCard: { backgroundColor: LUMORA_COLORS.white, borderRadius: 10, borderWidth: 1, borderColor: LUMORA_COLORS.border, padding: 16, gap: 10 },
  modalTitle: { fontSize: 15.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
});
