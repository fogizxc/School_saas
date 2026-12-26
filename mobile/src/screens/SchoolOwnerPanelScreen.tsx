import React, { useEffect, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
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

type OwnerTab = 'bank' | 'whatsapp' | 'governance';
type SettleMethod = 'upi' | 'bank_transfer' | 'netbanking' | 'card';

export function SchoolOwnerPanelScreen() {
  const { user, dashboardData, refreshAll } = useErp();
  const [tab, setTab] = useState<OwnerTab>('bank');

  // Bank & Route state
  const [paymentCfg, setPaymentCfg] = useState<any | null>(null);
  const [bankName, setBankName] = useState('');
  const [bankAccNo, setBankAccNo] = useState('');
  const [bankIfsc, setBankIfsc] = useState('');
  const [bankHolder, setBankHolder] = useState('');
  const [rzpAccountId, setRzpAccountId] = useState('');

  // WhatsApp BYOK state
  const [waEnabled, setWaEnabled] = useState(true);
  const [waPhoneId, setWaPhoneId] = useState('');
  const [waWabaId, setWaWabaId] = useState('');
  const [waToken, setWaToken] = useState('');
  const [waSenderPhone, setWaSenderPhone] = useState('');
  const [lateFineEnabled, setLateFineEnabled] = useState(false);
  const [dailyFine, setDailyFine] = useState('100');
  const [maxFineCap, setMaxFineCap] = useState('1500');
  const [testPhone, setTestPhone] = useState('');
  const [waLiveConfigured, setWaLiveConfigured] = useState(false);

  // Governance & Fees & 1% state
  const [classTypes, setClassTypes] = useState<any[]>([]);
  const [newClassName, setNewClassName] = useState('');
  const [newClassTypeId, setNewClassTypeId] = useState<number | null>(null);
  const [feeStructures, setFeeStructures] = useState<any[]>([]);
  const [feeComponents, setFeeComponents] = useState<any[]>([]);
  const [subscription, setSubscription] = useState<any | null>(null);
  const [commissionData, setCommissionData] = useState<any | null>(null);
  const [auditLogs, setAuditLogs] = useState<any[]>([]);

  const [settleInvoiceId, setSettleInvoiceId] = useState<number | null>(null);
  const [settleMethod, setSettleMethod] = useState<SettleMethod>('upi');
  const [settleUtr, setSettleUtr] = useState('');

  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [notice, setNotice] = useState<{ msg: string; tone: 'info' | 'success' | 'danger' } | null>(null);

  async function loadBankAndSubscription() {
    setLoading(true);
    try {
      const [payRes, subRes] = await Promise.all([
        erpApi.schoolOwnerPaymentSettings().catch(() => null),
        erpApi.schoolOwnerSubscription().catch(() => null),
      ]);
      const p = payRes?.data ?? payRes ?? {};
      setPaymentCfg(p);
      setBankName(String(p.bank_name ?? ''));
      setBankAccNo(String(p.bank_account_number ?? ''));
      setBankIfsc(String(p.bank_ifsc_code ?? ''));
      setBankHolder(String(p.bank_account_name ?? ''));
      setRzpAccountId(String(p.razorpay_account_id ?? ''));
      setSubscription(subRes?.data ?? subRes ?? null);
    } finally {
      setLoading(false);
    }
  }

  async function loadWhatsappSettings() {
    setLoading(true);
    try {
      const res = await erpApi.schoolOwnerWhatsappSettings();
      const d = res?.data ?? res ?? {};
      setWaEnabled(Boolean(d.whatsapp_enabled));
      setWaPhoneId(String(d.whatsapp_phone_number_id ?? ''));
      setWaWabaId(String(d.whatsapp_waba_id ?? ''));
      setWaSenderPhone(String(d.whatsapp_sender_phone ?? ''));
      setLateFineEnabled(Boolean(d.late_fine_enabled));
      setDailyFine(String(d.daily_late_fine ?? '100'));
      setMaxFineCap(String(d.max_late_fine_cap ?? '1500'));
      setWaLiveConfigured(Boolean(d.is_configured || d.whatsapp_phone_number_id));
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Unable to load WhatsApp configuration.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  async function loadGovernance() {
    setLoading(true);
    try {
      const [ctRes, fsRes, fcRes, comRes, audRes, subRes] = await Promise.all([
        erpApi.academicClassTypes().catch(() => null),
        erpApi.schoolOwnerFeeStructures().catch(() => null),
        erpApi.schoolOwnerFeeComponents().catch(() => null),
        erpApi.schoolOwnerOfflineCommission().catch(() => null),
        erpApi.schoolOwnerAuditLedger().catch(() => null),
        erpApi.schoolOwnerSubscription().catch(() => null),
      ]);
      const types = Array.isArray(ctRes?.data) ? ctRes.data : [];
      setClassTypes(types);
      if (types.length > 0 && !newClassTypeId) setNewClassTypeId(types[0].id);

      const fsList = Array.isArray(fsRes?.data?.structures)
        ? fsRes.data.structures
        : Array.isArray(fsRes?.data)
          ? fsRes.data
          : [];
      setFeeStructures(fsList);

      const fcList = Array.isArray(fcRes?.data) ? fcRes.data : [];
      setFeeComponents(fcList);

      setCommissionData(comRes?.data ?? null);
      const pendingInv = Array.isArray(comRes?.data?.invoices)
        ? comRes.data.invoices.find((inv: any) => inv.status !== 'paid')
        : null;
      if (pendingInv) setSettleInvoiceId(pendingInv.id);

      const audList = Array.isArray(audRes?.data?.data)
        ? audRes.data.data
        : Array.isArray(audRes?.data)
          ? audRes.data
          : [];
      setAuditLogs(audList.slice(0, 8));
      if (subRes?.data || subRes) setSubscription(subRes?.data ?? subRes);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    if (tab === 'bank') void loadBankAndSubscription();
    else if (tab === 'whatsapp') void loadWhatsappSettings();
    else void loadGovernance();
  }, [tab]);

  async function runAction(fallbackError: string, action: () => Promise<string>) {
    setSaving(true);
    setNotice(null);
    try {
      const msg = await action();
      setNotice({ msg, tone: 'success' });
    } catch (err: any) {
      setNotice({ msg: err?.message || fallbackError, tone: 'danger' });
    } finally {
      setSaving(false);
    }
  }

  async function handleSaveBank() {
    if (!bankName.trim() || !bankAccNo.trim() || !bankIfsc.trim() || !bankHolder.trim()) {
      setNotice({ msg: 'All four beneficiary bank fields are required.', tone: 'danger' });
      return;
    }
    await runAction('Unable to update bank settlement settings.', async () => {
      const res = await erpApi.schoolOwnerUpdatePaymentSettings({
        bank_name: bankName.trim(),
        bank_account_number: bankAccNo.trim(),
        bank_ifsc_code: bankIfsc.trim().toUpperCase(),
        bank_account_name: bankHolder.trim(),
        razorpay_account_id: rzpAccountId.trim() || undefined,
      });
      await loadBankAndSubscription();
      await refreshAll(true);
      return res?.message || '99/1 bank settlement KYC synchronized.';
    });
  }

  async function handleSaveWhatsapp() {
    await runAction('Unable to save WhatsApp BYOK settings.', async () => {
      const payload: Record<string, any> = {
        whatsapp_enabled: waEnabled ? 1 : 0,
        whatsapp_phone_number_id: waPhoneId.trim(),
        whatsapp_waba_id: waWabaId.trim(),
        whatsapp_sender_phone: waSenderPhone.trim(),
        late_fine_enabled: lateFineEnabled ? 1 : 0,
        daily_late_fine: Number(dailyFine) || 0,
        max_late_fine_cap: Number(maxFineCap) || 0,
      };
      if (waToken.trim()) {
        payload.whatsapp_access_token = waToken.trim();
      }
      const res = await erpApi.schoolOwnerUpdateWhatsappSettings(payload);
      setWaToken('');
      await loadWhatsappSettings();
      return res?.message || 'WhatsApp BYOK & late fee rules saved.';
    });
  }

  async function handleTestWhatsappPing() {
    if (testPhone.trim().length < 10) {
      setNotice({ msg: 'Enter a 10+ digit recipient phone number for live Meta ping.', tone: 'danger' });
      return;
    }
    await runAction('Meta WhatsApp test ping failed.', async () => {
      const res = await erpApi.schoolOwnerTestWhatsapp(testPhone.trim());
      return res?.message || 'Test ping dispatched.';
    });
  }

  async function handleCreateClass() {
    if (!newClassName.trim() || !newClassTypeId) {
      setNotice({ msg: 'Class name and academic tier are required.', tone: 'danger' });
      return;
    }
    await runAction('Unable to create class tier.', async () => {
      const res = await erpApi.schoolOwnerStoreClass(newClassName.trim(), newClassTypeId);
      setNewClassName('');
      await loadGovernance();
      return res?.message || 'Class tier added to institution.';
    });
  }

  async function handleSettleCommission() {
    if (!settleInvoiceId) {
      setNotice({ msg: 'No pending monthly commission invoice selected.', tone: 'danger' });
      return;
    }
    if (settleUtr.trim().length < 6) {
      setNotice({ msg: 'Enter a valid payment reference / UTR (at least 6 characters).', tone: 'danger' });
      return;
    }
    await runAction('Unable to settle 1% commission invoice.', async () => {
      const res = await erpApi.schoolOwnerSettleCommission(settleInvoiceId, settleMethod, settleUtr.trim());
      setSettleUtr('');
      await loadGovernance();
      return res?.message || 'Commission settlement claim recorded.';
    });
  }

  const telemetry = dashboardData?.telemetry ?? dashboardData ?? {};
  const planName = String(subscription?.plan ?? telemetry?.current_plan ?? 'Growth').toUpperCase();
  const payoutReady = Boolean(paymentCfg?.payment_payout_enabled || paymentCfg?.razorpay_account_id);

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content} showsVerticalScrollIndicator={false}>
      <ScreenHeader
        title="Chancellor Controls"
        subtitle={user?.name || 'School Owner Governance'}
        rightText={planName}
      />

      <MetricStrip
        items={[
          {
            label: '99/1 Split',
            value: payoutReady ? 'Route Active' : 'Pending KYC',
            color: payoutReady ? LUMORA_COLORS.success : LUMORA_COLORS.warning,
          },
          {
            label: 'Meta WhatsApp',
            value: waLiveConfigured ? 'BYOK Ready' : 'Unconfigured',
            color: waLiveConfigured ? LUMORA_COLORS.success : LUMORA_COLORS.textMuted,
          },
          {
            label: 'Plan Runway',
            value: subscription?.days_left != null ? `${subscription.days_left}d` : telemetry?.days_left != null ? `${telemetry.days_left}d` : '--',
          },
        ]}
      />

      <PlatformSegmentBar
        selected={tab}
        onSelect={setTab}
        items={[
          { key: 'bank', label: 'Bank & 99/1' },
          { key: 'whatsapp', label: 'WhatsApp BYOK' },
          { key: 'governance', label: 'Classes & 1%' },
        ]}
      />

      <StatusNotice message={notice?.msg ?? null} tone={notice?.tone ?? 'info'} />

      {loading ? <ActivityIndicator color={LUMORA_COLORS.navyBrand} style={{ marginTop: 12 }} /> : null}

      {tab === 'bank' ? (
        <>
          <View style={styles.splitHeroCard}>
            <View style={styles.splitHeroTop}>
              <Text style={styles.splitHeroAcct} numberOfLines={1}>
                {bankName ? `${bankName} •••• ${bankAccNo.slice(-4) || '0000'}` : 'Beneficiary Settlement Pending'}
              </Text>
              <View style={[styles.badge, { backgroundColor: payoutReady ? LUMORA_COLORS.success : LUMORA_COLORS.warning }]}>
                <Text style={[styles.badgeText, { color: LUMORA_COLORS.white }]}>
                  {payoutReady ? 'Route Active' : 'Setup KYC'}
                </Text>
              </View>
            </View>
            <View style={styles.splitHeroMetrics}>
              <View style={{ flex: 1 }}>
                <Text style={styles.splitHeroLabel}>School Direct Split</Text>
                <Text style={[styles.splitHeroVal, LUMORA_TYPO.tabular]}>99.00%</Text>
              </View>
              <View style={{ flex: 1, alignItems: 'flex-end' }}>
                <Text style={styles.splitHeroLabel}>Platform Settlement Fee</Text>
                <Text style={[styles.splitHeroVal, LUMORA_TYPO.tabular]}>1.00%</Text>
              </View>
            </View>
          </View>

          <EnterpriseCard
            title="Razorpay Route Beneficiary KYC"
            rightSlot={
              <View style={[styles.badge, { backgroundColor: payoutReady ? LUMORA_COLORS.successBg : LUMORA_COLORS.warningBg }]}>
                <Text style={[styles.badgeText, { color: payoutReady ? LUMORA_COLORS.success : LUMORA_COLORS.warning }]}>
                  {payoutReady ? 'KYC Verified' : 'Needs Linked Account'}
                </Text>
              </View>
            }
          >
            <Text style={styles.mutedNote}>
              Online parent checkouts route 99.00% directly to the beneficiary account below and 1.00% platform fee automatically.
            </Text>
            <LabeledInput label="Bank Name" value={bankName} onChangeText={setBankName} placeholder="HDFC Bank" />
            <LabeledInput label="Account Holder Name" value={bankHolder} onChangeText={setBankHolder} placeholder="Institution Main Trust Account" />
            <LabeledInput label="Account Number" value={bankAccNo} onChangeText={setBankAccNo} keyboardType="number-pad" placeholder="12-16 digit account number" />
            <LabeledInput label="IFSC Code" value={bankIfsc} onChangeText={setBankIfsc} autoCapitalize="characters" placeholder="HDFC0001234" />
            <LabeledInput label="Razorpay Route Account ID (Optional Auto-Sync)" value={rzpAccountId} onChangeText={setRzpAccountId} autoCapitalize="none" placeholder="acc_..." />
            <ActionButton label="Save 99/1 Settlement KYC" icon="shield-checkmark-outline" onPress={handleSaveBank} loading={saving} />
          </EnterpriseCard>
        </>
      ) : null}

      {tab === 'whatsapp' ? (
        <>
          <EnterpriseCard
            title="Meta WhatsApp Cloud API (BYOK)"
            rightSlot={
              <Pressable onPress={() => setWaEnabled((v) => !v)} style={[styles.togglePill, waEnabled && styles.togglePillOn]}>
                <Text style={[styles.togglePillText, waEnabled && styles.togglePillTextOn]}>
                  {waEnabled ? 'Enabled' : 'Paused'}
                </Text>
              </Pressable>
            }
          >
            <LabeledInput label="Phone Number ID" value={waPhoneId} onChangeText={setWaPhoneId} placeholder="Meta Cloud Phone Number ID" />
            <LabeledInput label="WABA Business Account ID" value={waWabaId} onChangeText={setWaWabaId} placeholder="Meta WABA ID" />
            <LabeledInput
              label="Permanent Access Token"
              value={waToken}
              onChangeText={setWaToken}
              secureTextEntry
              placeholder="Leave blank to keep stored AES-256 token"
            />
            <LabeledInput label="Verified Sender Phone" value={waSenderPhone} onChangeText={setWaSenderPhone} placeholder="+91 98765 43210" />

            <View style={styles.ruleBox}>
              <View style={styles.ruleHeader}>
                <Text style={styles.subHead}>Automated 4-Stage Overdue Penalty Policy</Text>
                <Pressable onPress={() => setLateFineEnabled((v) => !v)} style={[styles.togglePill, lateFineEnabled && styles.togglePillOn]}>
                  <Text style={[styles.togglePillText, lateFineEnabled && styles.togglePillTextOn]}>
                    {lateFineEnabled ? 'Auto Fine On' : 'Fine Off'}
                  </Text>
                </Pressable>
              </View>
              <View style={styles.stageGrid}>
                {[
                  { day: 'Stage +1d', tag: 'Gentle' },
                  { day: 'Stage +5d', tag: `₹${Number(dailyFine) || 100}/d` },
                  { day: 'Stage +10d', tag: 'Principal' },
                  { day: 'Stage +15d', tag: `Cap ₹${Number(maxFineCap) || 1500}` },
                ].map((s) => (
                  <View key={s.day} style={styles.stagePill}>
                    <Text style={styles.stageDay}>{s.day}</Text>
                    <Text style={[styles.stageTag, LUMORA_TYPO.tabular]}>{s.tag}</Text>
                  </View>
                ))}
              </View>
            </View>

            <View style={styles.twoCol}>
              <View style={{ flex: 1 }}>
                <LabeledInput label="Daily Late Fine (₹/day)" value={dailyFine} onChangeText={setDailyFine} keyboardType="decimal-pad" />
              </View>
              <View style={{ flex: 1 }}>
                <LabeledInput label="Max Penalty Cap (₹)" value={maxFineCap} onChangeText={setMaxFineCap} keyboardType="decimal-pad" />
              </View>
            </View>

            <ActionButton label="Save WhatsApp BYOK & Rules" icon="logo-whatsapp" onPress={handleSaveWhatsapp} loading={saving} />
          </EnterpriseCard>

          <EnterpriseCard title="Live Production Test Ping">
            <LabeledInput
              label="Recipient Mobile Number"
              value={testPhone}
              onChangeText={setTestPhone}
              keyboardType="phone-pad"
              placeholder="+91 9876543210"
            />
            <ActionButton label="Dispatch Meta Ping" variant="navy" icon="paper-plane-outline" onPress={handleTestWhatsappPing} loading={saving} />
          </EnterpriseCard>
        </>
      ) : null}

      {tab === 'governance' ? (
        <>
          <EnterpriseCard title="Create Class & Tier">
            <LabeledInput label="Class Name" value={newClassName} onChangeText={setNewClassName} placeholder="e.g. Grade 11 Science" />
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipRow}>
              {classTypes.map((ct) => {
                const active = ct.id === newClassTypeId;
                return (
                  <Pressable key={ct.id} onPress={() => setNewClassTypeId(ct.id)} style={[styles.chip, active && styles.chipActive]}>
                    <Text style={[styles.chipText, active && styles.chipTextActive]}>{ct.name}</Text>
                  </Pressable>
                );
              })}
            </ScrollView>
            <ActionButton label="Add Class to Institution" variant="navy" icon="add-circle-outline" onPress={handleCreateClass} loading={saving} />
          </EnterpriseCard>

          <EnterpriseCard title="Fee Structures & Components">
            <KeyValueRow label="Fee Components Configured" value={feeComponents.length} isFirst />
            <KeyValueRow label="Published / Draft Class Structures" value={feeStructures.length} />
            {feeStructures.slice(0, 5).map((st: any) => (
              <View key={st.id} style={styles.listRow}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.rowTitle}>{st.my_class?.name || `Class #${st.my_class_id}`}</Text>
                  <Text style={styles.rowMeta}>
                    {st.year} · v{st.version ?? 1} · {st.instalment_count ?? 4} instalments
                  </Text>
                </View>
                <Text style={[styles.statusTag, { color: st.status === 'published' ? LUMORA_COLORS.success : LUMORA_COLORS.warning }]}>
                  {String(st.status || 'draft').toUpperCase()}
                </Text>
              </View>
            ))}
          </EnterpriseCard>

          <EnterpriseCard title="1% Offline Cash Commission Ledger">
            <KeyValueRow
              label="Offline Collected (This Month)"
              value={`₹${Number(commissionData?.accrual?.offline_collected ?? 0).toLocaleString('en-IN')}`}
              isFirst
            />
            <KeyValueRow
              label="1% Platform Commission Accrued"
              value={`₹${Number(commissionData?.accrual?.commission_total ?? 0).toLocaleString('en-IN')}`}
            />
            <KeyValueRow
              label="Pending Platform Settlement"
              value={`₹${Number(commissionData?.accrual?.commission_due ?? 0).toLocaleString('en-IN')}`}
              highlightColor={Number(commissionData?.accrual?.commission_due ?? 0) > 0 ? LUMORA_COLORS.danger : LUMORA_COLORS.success}
            />

            {Array.isArray(commissionData?.invoices) && commissionData.invoices.length > 0 ? (
              <View style={styles.invoiceWrap}>
                <Text style={styles.subHead}>Commission Invoices</Text>
                {commissionData.invoices.slice(0, 4).map((inv: any) => {
                  const active = inv.id === settleInvoiceId;
                  return (
                    <Pressable
                      key={inv.id}
                      onPress={() => inv.status !== 'paid' && setSettleInvoiceId(inv.id)}
                      style={[styles.invoiceRow, active && styles.invoiceRowActive]}
                    >
                      <View style={{ flex: 1 }}>
                        <Text style={styles.rowTitle}>{inv.invoice_number}</Text>
                        <Text style={styles.rowMeta}>{inv.billing_period_start || inv.created_at?.slice(0, 10)}</Text>
                      </View>
                      <View style={{ alignItems: 'flex-end' }}>
                        <Text style={[styles.rowTitle, LUMORA_TYPO.tabular]}>₹{Number(inv.amount || 0).toLocaleString('en-IN')}</Text>
                        <Text style={[styles.statusTag, { color: inv.status === 'paid' ? LUMORA_COLORS.success : LUMORA_COLORS.warning }]}>
                          {String(inv.status).toUpperCase()}
                        </Text>
                      </View>
                    </Pressable>
                  );
                })}
              </View>
            ) : null}

            {settleInvoiceId ? (
              <View style={styles.settleBox}>
                <Text style={styles.subHead}>Settle Invoice #{settleInvoiceId}</Text>
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipRow}>
                  {(['upi', 'bank_transfer', 'netbanking', 'card'] as SettleMethod[]).map((m) => {
                    const active = settleMethod === m;
                    return (
                      <Pressable key={m} onPress={() => setSettleMethod(m)} style={[styles.chip, active && styles.chipActive]}>
                        <Text style={[styles.chipText, active && styles.chipTextActive]}>{m.replace('_', ' ').toUpperCase()}</Text>
                      </Pressable>
                    );
                  })}
                </ScrollView>
                <LabeledInput
                  label="UTR / Settlement Reference"
                  value={settleUtr}
                  onChangeText={setSettleUtr}
                  placeholder="Enter bank/UPI reference (6+ chars)"
                />
                <ActionButton label="Submit 1% Settlement Proof" icon="checkmark-done-outline" onPress={handleSettleCommission} loading={saving} />
              </View>
            ) : null}
          </EnterpriseCard>

          <EnterpriseCard title="Recent Financial & Governance Audit">
            {auditLogs.length === 0 ? (
              <Text style={styles.mutedNote}>No audit ledger entries logged in the current window.</Text>
            ) : (
              auditLogs.map((log: any, idx: number) => (
                <View key={log.id ?? idx} style={styles.listRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.rowTitle}>{log.action || log.event || 'Audit Event'}</Text>
                    <Text style={styles.rowMeta}>{log.details || log.notes || log.created_at?.slice(0, 16) || 'Verified'}</Text>
                  </View>
                </View>
              ))
            )}
          </EnterpriseCard>
        </>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  content: { paddingBottom: 28, gap: 12 },
  splitHeroCard: {
    marginHorizontal: 14,
    backgroundColor: LUMORA_COLORS.navyBrand,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.champagne,
    padding: 16,
    gap: 12,
  },
  splitHeroTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 8 },
  splitHeroAcct: { flex: 1, fontSize: 12.5, fontWeight: '700', color: LUMORA_COLORS.champagneLight },
  splitHeroMetrics: { flexDirection: 'row', justifyContent: 'space-between', gap: 12 },
  splitHeroLabel: { fontSize: 11, color: LUMORA_COLORS.champagneLight },
  splitHeroVal: { fontSize: 20, fontWeight: '800', color: LUMORA_COLORS.white, marginTop: 2 },
  stageGrid: { flexDirection: 'row', gap: 6 },
  stagePill: {
    flex: 1,
    backgroundColor: LUMORA_COLORS.cream,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    borderRadius: LUMORA_RADIUS.md,
    paddingVertical: 6,
    paddingHorizontal: 4,
    alignItems: 'center',
  },
  stageDay: { fontSize: 10, fontWeight: '600', color: LUMORA_COLORS.textMuted },
  stageTag: { fontSize: 11, fontWeight: '700', color: LUMORA_COLORS.textHeading, marginTop: 2 },
  mutedNote: { fontSize: 12, color: LUMORA_COLORS.textMuted, lineHeight: 17 },
  subHead: { fontSize: 12.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  badge: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: LUMORA_RADIUS.sm },
  badgeText: { fontSize: 11, fontWeight: '700' },
  togglePill: {
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.fillSoft,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: LUMORA_RADIUS.pill,
  },
  togglePillOn: { backgroundColor: LUMORA_COLORS.navyBrand, borderColor: LUMORA_COLORS.navyBrand },
  togglePillText: { fontSize: 11.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  togglePillTextOn: { color: LUMORA_COLORS.white },
  ruleBox: {
    backgroundColor: LUMORA_COLORS.creamSurface,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.borderSubtle,
    borderRadius: LUMORA_RADIUS.md,
    padding: 10,
    gap: 6,
  },
  ruleHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 8 },
  twoCol: { flexDirection: 'row', gap: 10 },
  chipRow: { gap: 8, paddingVertical: 2 },
  chip: {
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.creamSurface,
    borderRadius: LUMORA_RADIUS.pill,
    paddingHorizontal: 12,
    paddingVertical: 7,
  },
  chipActive: { backgroundColor: LUMORA_COLORS.navyBrand, borderColor: LUMORA_COLORS.navyBrand },
  chipText: { fontSize: 12, fontWeight: '600', color: LUMORA_COLORS.textHeading },
  chipTextActive: { color: LUMORA_COLORS.white },
  listRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
    gap: 8,
  },
  rowTitle: { fontSize: 13, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  rowMeta: { fontSize: 11.5, color: LUMORA_COLORS.textMuted },
  statusTag: { fontSize: 11, fontWeight: '700' },
  invoiceWrap: { gap: 6, marginTop: 4 },
  invoiceRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    borderRadius: LUMORA_RADIUS.md,
    padding: 10,
    backgroundColor: LUMORA_COLORS.creamSurface,
  },
  invoiceRowActive: { borderColor: LUMORA_COLORS.burgundyDark, backgroundColor: '#FDF6F7' },
  settleBox: {
    marginTop: 4,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.border,
    gap: 8,
  },
});
