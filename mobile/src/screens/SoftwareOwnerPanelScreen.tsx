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

type PlatformTab = 'fleet' | 'onboard' | 'revenue';

export function SoftwareOwnerPanelScreen() {
  const { dashboardData, refreshAll } = useErp();
  const [tab, setTab] = useState<PlatformTab>('fleet');

  // Fleet state
  const [schools, setSchools] = useState<any[]>([]);
  const [statesList, setStatesList] = useState<any[]>([]);

  // Onboard state (matches InstitutionalOnboardingService validation rules)
  const [schoolName, setSchoolName] = useState('');
  const [schoolEmail, setSchoolEmail] = useState('');
  const [schoolPhone, setSchoolPhone] = useState('');
  const [address, setAddress] = useState('');
  const [stateId, setStateId] = useState<number | null>(null);
  const [city, setCity] = useState('');
  const [postalCode, setPostalCode] = useState('');
  const [currentSession, setCurrentSession] = useState('2026-2027');
  const [plan, setPlan] = useState<'starter' | 'growth' | 'enterprise'>('growth');
  const [subMonths, setSubMonths] = useState('12');
  const [ownerName, setOwnerName] = useState('');
  const [ownerEmail, setOwnerEmail] = useState('');
  const [ownerPhone, setOwnerPhone] = useState('');
  const [mgrName, setMgrName] = useState('');
  const [mgrEmail, setMgrEmail] = useState('');
  const [mgrPhone, setMgrPhone] = useState('');

  // Revenue, Razorpay Route & Offline 1% Commissions state
  const [revenue, setRevenue] = useState<any | null>(null);
  const [offComm, setOffComm] = useState<any | null>(null);
  const [rzpKeyId, setRzpKeyId] = useState('');
  const [rzpKeySecret, setRzpKeySecret] = useState('');
  const [rzpWebhookSecret, setRzpWebhookSecret] = useState('');
  const [hasCofounder, setHasCofounder] = useState(false);
  const [cofounderName, setCofounderName] = useState('');
  const [cofounderEmail, setCofounderEmail] = useState('');
  const [cofounderAccId, setCofounderAccId] = useState('');
  const [mdrMode, setMdrMode] = useState<'deduct_from_school' | 'legacy_split'>('deduct_from_school');
  const [mdrRate, setMdrRate] = useState('2.36');
  const [reconcileId, setReconcileId] = useState<number | null>(null);
  const [reconcileMethod, setReconcileMethod] = useState<'bank_transfer' | 'upi' | 'razorpay'>('bank_transfer');
  const [reconcileRef, setReconcileRef] = useState('');

  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [notice, setNotice] = useState<{ msg: string; tone: 'info' | 'success' | 'danger' } | null>(null);

  async function loadFleet() {
    setLoading(true);
    try {
      const [orgRes, stRes] = await Promise.all([
        erpApi.platformOrganizations().catch(() => null),
        erpApi.academicStates().catch(() => null),
      ]);
      const list = Array.isArray(orgRes?.data?.schools)
        ? orgRes.data.schools
        : Array.isArray(orgRes?.data?.data)
          ? orgRes.data.data
          : Array.isArray(orgRes?.data)
            ? orgRes.data
            : [];
      setSchools(list);

      const sts = Array.isArray(stRes?.data) ? stRes.data : [];
      setStatesList(sts);
      if (sts.length > 0 && !stateId) setStateId(sts[0].id);
    } finally {
      setLoading(false);
    }
  }

  async function loadRevenueAndConfig() {
    setLoading(true);
    try {
      const [revRes, payRes, comRes] = await Promise.all([
        erpApi.platformRevenue().catch(() => null),
        erpApi.platformPaymentSettings().catch(() => null),
        erpApi.platformOfflineCommissions().catch(() => null),
      ]);
      setRevenue(revRes?.data ?? revRes ?? null);

      const p = payRes?.data ?? payRes ?? {};
      setRzpKeyId(String(p.razorpay_key_id ?? p.key_id ?? ''));
      setHasCofounder(Boolean(p.has_cofounder));
      setCofounderName(String(p.cofounder_name ?? ''));
      setCofounderEmail(String(p.cofounder_email ?? ''));
      setCofounderAccId(String(p.cofounder_razorpay_account_id ?? ''));
      if (p.gateway_mdr_mode === 'legacy_split') setMdrMode('legacy_split');
      else setMdrMode('deduct_from_school');
      setMdrRate(String(p.gateway_mdr_rate ?? '2.36'));

      const com = comRes?.data ?? null;
      const offInvoices = Array.isArray(com?.invoices?.data)
        ? com.invoices.data
        : Array.isArray(com?.invoices)
          ? com.invoices
          : [];
      setOffComm(com ? { ...com, invoices: offInvoices } : null);
      const pending = offInvoices.find((inv: any) => inv.status !== 'paid');
      if (pending) setReconcileId(pending.id);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    if (tab === 'fleet' || tab === 'onboard') void loadFleet();
    else void loadRevenueAndConfig();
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

  async function handleToggleGate(school: any) {
    const nextRelease = !Boolean(school.result_gate_released ?? school.results_released);
    await runAction('Unable to toggle result gate.', async () => {
      const res = await erpApi.platformToggleResultGate(school.id, nextRelease);
      await loadFleet();
      return res?.message || `Result gate updated for ${school.name}.`;
    });
  }

  async function handleToggleCampusStatus(school: any) {
    const isActive = school.status === 'active';
    await runAction('Unable to update campus status.', async () => {
      const res = isActive
        ? await erpApi.platformSuspendSchool(school.id)
        : await erpApi.platformActivateSchool(school.id);
      await loadFleet();
      return res?.message || `Campus status updated for ${school.name}.`;
    });
  }

  async function handleGenerateSchoolInvoice(schoolId: number) {
    await runAction('Unable to generate 1% commission invoice.', async () => {
      const res = await erpApi.platformGenerateOfflineInvoice(schoolId);
      return res?.message || 'Monthly 1% offline commission invoice generated.';
    });
  }

  async function handleOnboardInstitution() {
    const requiredText = [schoolName, schoolEmail, schoolPhone, address, city, postalCode, ownerName, ownerEmail, ownerPhone, mgrName, mgrEmail, mgrPhone];
    if (!stateId || requiredText.some((v) => !v.trim())) {
      setNotice({
        msg: 'All campus details, state/city/PIN, School Owner, and Account Manager fields are required.',
        tone: 'danger',
      });
      return;
    }

    await runAction('Unable to provision institution.', async () => {
      const provisionedName = schoolName.trim();
      const res = await erpApi.platformOnboardSchool({
        school_name: provisionedName,
        school_email: schoolEmail.trim(),
        school_phone: schoolPhone.trim(),
        address: address.trim(),
        state_id: stateId,
        city: city.trim(),
        postal_code: postalCode.trim(),
        current_session: currentSession.trim() || '2026-2027',
        subscription_plan: plan,
        subscription_months: Math.max(1, Number(subMonths) || 12),
        school_owner_name: ownerName.trim(),
        school_owner_email: ownerEmail.trim(),
        school_owner_phone: ownerPhone.trim(),
        account_manager_name: mgrName.trim(),
        account_manager_email: mgrEmail.trim(),
        account_manager_phone: mgrPhone.trim(),
      });
      setSchoolName('');
      setSchoolEmail('');
      setSchoolPhone('');
      setAddress('');
      setCity('');
      setPostalCode('');
      setOwnerName('');
      setOwnerEmail('');
      setOwnerPhone('');
      setMgrName('');
      setMgrEmail('');
      setMgrPhone('');
      await loadFleet();
      await refreshAll(true);
      setTab('fleet');
      return res?.message || `Institution ${provisionedName} provisioned with Owner & Account Manager credentials.`;
    });
  }

  async function handleSaveMasterGateway() {
    if (!rzpKeyId.trim()) {
      setNotice({ msg: 'Master Razorpay Key ID is required.', tone: 'danger' });
      return;
    }
    await runAction('Unable to save platform gateway settings.', async () => {
      const payload: Record<string, any> = {
        razorpay_key_id: rzpKeyId.trim(),
        has_cofounder: hasCofounder,
        cofounder_name: cofounderName.trim() || undefined,
        cofounder_email: cofounderEmail.trim() || undefined,
        cofounder_razorpay_account_id: cofounderAccId.trim() || undefined,
        gateway_mdr_mode: mdrMode,
        gateway_mdr_rate: mdrRate.trim() !== '' && Number.isFinite(Number(mdrRate)) ? Number(mdrRate) : 2.36,
      };
      if (rzpKeySecret.trim()) payload.razorpay_key_secret = rzpKeySecret.trim();
      if (rzpWebhookSecret.trim()) payload.razorpay_webhook_secret = rzpWebhookSecret.trim();

      const res = await erpApi.platformUpdatePaymentSettings(payload);
      setRzpKeySecret('');
      setRzpWebhookSecret('');
      await loadRevenueAndConfig();
      await refreshAll(true);
      return res?.message || 'Master Razorpay Route & Co-Founder split saved.';
    });
  }

  async function handleReconcileInvoice() {
    if (!reconcileId || reconcileRef.trim().length < 6) {
      setNotice({ msg: 'Select an invoice and enter at least 6 chars for bank/UTR reference.', tone: 'danger' });
      return;
    }
    await runAction('Unable to reconcile commission invoice.', async () => {
      const res = await erpApi.platformReconcileOfflineInvoice(reconcileId, reconcileMethod, reconcileRef.trim());
      setReconcileRef('');
      await loadRevenueAndConfig();
      return res?.message || 'Offline commission invoice reconciled and marked paid.';
    });
  }

  const totalCampuses = dashboardData?.schools?.total ?? schools.length;
  const activeCampuses = dashboardData?.schools?.active ?? schools.filter((s) => s.status === 'active').length;
  const revMetrics = revenue?.metrics ?? revenue;
  const mrr = dashboardData?.financials?.mrr ?? revMetrics?.mrr ?? 0;

  return (
    <ScrollView style={styles.container} contentContainerStyle={styles.content} showsVerticalScrollIndicator={false}>
      <ScreenHeader title="Platform Command" subtitle="Multi-School Fleet & SaaS Settlement" rightText="1% Split" />

      <MetricStrip
        items={[
          { label: 'Active Fleet', value: `${activeCampuses}/${totalCampuses}` },
          { label: 'Monthly MRR', value: `₹${Number(mrr).toLocaleString('en-IN')}` },
          {
            label: 'Co-Founder',
            value: hasCofounder || dashboardData?.platform_split?.has_cofounder ? '50/50' : '100%',
            color: LUMORA_COLORS.navyBrand,
          },
        ]}
      />

      <PlatformSegmentBar
        selected={tab}
        onSelect={setTab}
        items={[
          { key: 'fleet', label: 'Fleet' },
          { key: 'onboard', label: 'Onboard' },
          { key: 'revenue', label: 'Revenue & 1%' },
        ]}
      />

      <StatusNotice message={notice?.msg ?? null} tone={notice?.tone ?? 'info'} />

      {loading ? <ActivityIndicator color={LUMORA_COLORS.navyBrand} style={{ marginTop: 12 }} /> : null}

      {tab === 'fleet' ? (
        <EnterpriseCard title={`Provisioned Campuses (${schools.length})`}>
          {schools.length === 0 ? (
            <Text style={styles.mutedNote}>No schools returned by platform registry yet.</Text>
          ) : (
            schools.map((sch) => {
              const isActive = sch.status === 'active';
              const gateOpen = Boolean(sch.result_gate_released ?? sch.results_released);
              return (
                <View key={sch.id} style={styles.campusCard}>
                  <View style={styles.campusHead}>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.campusTitle}>{sch.name}</Text>
                      <Text style={styles.campusMeta}>
                        {sch.code || `SCH-${sch.id}`} · {String(sch.subscription_plan || 'growth').toUpperCase()} · {sch.students_count ?? sch.enrolled_students ?? 0} students
                      </Text>
                    </View>
                    <View style={[styles.statusBadge, { backgroundColor: isActive ? LUMORA_COLORS.successBg : LUMORA_COLORS.dangerBg }]}>
                      <Text style={[styles.statusBadgeText, { color: isActive ? LUMORA_COLORS.success : LUMORA_COLORS.danger }]}>
                        {String(sch.status || 'active').toUpperCase()}
                      </Text>
                    </View>
                  </View>

                  <View style={styles.campusActions}>
                    <ActionButton
                      label={gateOpen ? 'Lock Results' : 'Release Results'}
                      variant="outline"
                      onPress={() => handleToggleGate(sch)}
                      loading={saving}
                      style={{ flex: 1 }}
                    />
                    <ActionButton
                      label={isActive ? 'Suspend' : 'Activate'}
                      variant={isActive ? 'danger' : 'navy'}
                      onPress={() => handleToggleCampusStatus(sch)}
                      loading={saving}
                      style={{ flex: 1 }}
                    />
                  </View>
                  <ActionButton
                    label="Generate 1% Offline Invoice"
                    variant="outline"
                    icon="document-text-outline"
                    onPress={() => handleGenerateSchoolInvoice(sch.id)}
                    loading={saving}
                  />
                </View>
              );
            })
          )}
        </EnterpriseCard>
      ) : null}

      {tab === 'onboard' ? (
        <EnterpriseCard title="Onboard New School Tenant">
          <LabeledInput label="School Name" value={schoolName} onChangeText={setSchoolName} placeholder="St. Xavier Public School" />
          <View style={styles.twoCol}>
            <View style={{ flex: 1 }}>
              <LabeledInput label="Official Email" value={schoolEmail} onChangeText={setSchoolEmail} keyboardType="email-address" autoCapitalize="none" />
            </View>
            <View style={{ flex: 1 }}>
              <LabeledInput label="Official Phone" value={schoolPhone} onChangeText={setSchoolPhone} keyboardType="phone-pad" />
            </View>
          </View>
          <LabeledInput label="Campus Street Address" value={address} onChangeText={setAddress} />

          <Text style={styles.fieldLabel}>State Jurisdiction</Text>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipRow}>
            {statesList.map((st) => {
              const active = st.id === stateId;
              return (
                <Pressable key={st.id} onPress={() => setStateId(st.id)} style={[styles.chip, active && styles.chipActive]}>
                  <Text style={[styles.chipText, active && styles.chipTextActive]}>{st.name}</Text>
                </Pressable>
              );
            })}
          </ScrollView>

          <View style={styles.twoCol}>
            <View style={{ flex: 1 }}>
              <LabeledInput label="City" value={city} onChangeText={setCity} />
            </View>
            <View style={{ flex: 1 }}>
              <LabeledInput label="Postal / PIN Code" value={postalCode} onChangeText={setPostalCode} keyboardType="number-pad" />
            </View>
          </View>

          <View style={styles.twoCol}>
            <View style={{ flex: 1 }}>
              <LabeledInput label="Academic Session" value={currentSession} onChangeText={setCurrentSession} />
            </View>
            <View style={{ flex: 1 }}>
              <LabeledInput label="Months" value={subMonths} onChangeText={setSubMonths} keyboardType="number-pad" />
            </View>
          </View>

          <Text style={styles.fieldLabel}>SaaS Plan</Text>
          <View style={styles.planRow}>
            {(['starter', 'growth', 'enterprise'] as const).map((p) => {
              const active = plan === p;
              return (
                <Pressable key={p} onPress={() => setPlan(p)} style={[styles.chip, { flex: 1, alignItems: 'center' }, active && styles.chipActive]}>
                  <Text style={[styles.chipText, active && styles.chipTextActive]}>{p.toUpperCase()}</Text>
                </Pressable>
              );
            })}
          </View>

          <Text style={styles.subHead}>Primary School Owner Account</Text>
          <LabeledInput label="Owner Full Name" value={ownerName} onChangeText={setOwnerName} />
          <View style={styles.twoCol}>
            <View style={{ flex: 1 }}>
              <LabeledInput label="Owner Email" value={ownerEmail} onChangeText={setOwnerEmail} keyboardType="email-address" autoCapitalize="none" />
            </View>
            <View style={{ flex: 1 }}>
              <LabeledInput label="Owner Phone" value={ownerPhone} onChangeText={setOwnerPhone} keyboardType="phone-pad" />
            </View>
          </View>

          <Text style={styles.subHead}>Campus Account Manager Account</Text>
          <LabeledInput label="Manager Full Name" value={mgrName} onChangeText={setMgrName} />
          <View style={styles.twoCol}>
            <View style={{ flex: 1 }}>
              <LabeledInput label="Manager Email" value={mgrEmail} onChangeText={setMgrEmail} keyboardType="email-address" autoCapitalize="none" />
            </View>
            <View style={{ flex: 1 }}>
              <LabeledInput label="Manager Phone" value={mgrPhone} onChangeText={setMgrPhone} keyboardType="phone-pad" />
            </View>
          </View>

          <ActionButton label="Provision School & Dual Accounts" icon="business-outline" onPress={handleOnboardInstitution} loading={saving} />
        </EnterpriseCard>
      ) : null}

      {tab === 'revenue' ? (
        <>
          <EnterpriseCard title="SaaS Revenue Telemetry">
            <KeyValueRow label="Monthly Recurring Revenue (MRR)" value={`₹${Number(revMetrics?.mrr ?? mrr).toLocaleString('en-IN')}`} isFirst />
            <KeyValueRow label="Annual Run Rate (ARR)" value={`₹${Number(revMetrics?.arr ?? Number(mrr) * 12).toLocaleString('en-IN')}`} />
            <KeyValueRow
              label="Total Offline Cash Tracked"
              value={`₹${Number(offComm?.overview?.total_all_offline ?? 0).toLocaleString('en-IN')}`}
            />
            <KeyValueRow
              label="Total 1% Platform Commission"
              value={`₹${Number(offComm?.overview?.total_commission ?? 0).toLocaleString('en-IN')}`}
              highlightColor={LUMORA_COLORS.success}
            />
          </EnterpriseCard>

          <EnterpriseCard
            title="Master Razorpay Route & Co-Founder Split"
            rightSlot={
              <Pressable onPress={() => setHasCofounder((v) => !v)} style={[styles.togglePill, hasCofounder && styles.togglePillOn]}>
                <Text style={[styles.togglePillText, hasCofounder && styles.togglePillTextOn]}>
                  {hasCofounder ? '50/50 Co-Founder' : '100% Founder'}
                </Text>
              </Pressable>
            }
          >
            <LabeledInput label="Master Razorpay Key ID" value={rzpKeyId} onChangeText={setRzpKeyId} autoCapitalize="none" placeholder="rzp_live_..." />
            <LabeledInput label="Master Key Secret" value={rzpKeySecret} onChangeText={setRzpKeySecret} secureTextEntry placeholder="Leave blank to retain stored key" />
            <LabeledInput label="Webhook Secret" value={rzpWebhookSecret} onChangeText={setRzpWebhookSecret} secureTextEntry placeholder="Leave blank to retain webhook secret" />

            {hasCofounder ? (
              <View style={styles.splitBox}>
                <LabeledInput label="Co-Founder Full Name" value={cofounderName} onChangeText={setCofounderName} />
                <LabeledInput label="Co-Founder Email" value={cofounderEmail} onChangeText={setCofounderEmail} keyboardType="email-address" autoCapitalize="none" />
                <LabeledInput label="Co-Founder Linked Razorpay ID" value={cofounderAccId} onChangeText={setCofounderAccId} autoCapitalize="none" placeholder="acc_..." />
              </View>
            ) : null}

            <View style={styles.planRow}>
              {(['deduct_from_school', 'legacy_split'] as const).map((m) => {
                const active = mdrMode === m;
                return (
                  <Pressable key={m} onPress={() => setMdrMode(m)} style={[styles.chip, { flex: 1, alignItems: 'center' }, active && styles.chipActive]}>
                    <Text style={[styles.chipText, active && styles.chipTextActive]}>
                      {m === 'deduct_from_school' ? 'School Pays MDR' : 'Legacy Split'}
                    </Text>
                  </Pressable>
                );
              })}
            </View>
            <LabeledInput label="MDR Rate (%)" value={mdrRate} onChangeText={setMdrRate} keyboardType="decimal-pad" />
            <ActionButton label="Save Master Gateway & Split" icon="git-branch-outline" onPress={handleSaveMasterGateway} loading={saving} />
          </EnterpriseCard>

          <EnterpriseCard title="Reconcile 1% Offline Commission Invoices">
            {(() => {
              const invoiceRows = Array.isArray(offComm?.invoices?.data)
                ? offComm.invoices.data
                : Array.isArray(offComm?.invoices)
                  ? offComm.invoices
                  : [];
              return invoiceRows.length > 0 ? (
              invoiceRows.slice(0, 6).map((inv: any) => {
                const active = inv.id === reconcileId;
                return (
                  <Pressable
                    key={inv.id}
                    onPress={() => inv.status !== 'paid' && setReconcileId(inv.id)}
                    style={[styles.invoiceRow, active && styles.invoiceRowActive]}
                  >
                    <View style={{ flex: 1 }}>
                      <Text style={styles.campusTitle}>{inv.invoice_number}</Text>
                      <Text style={styles.campusMeta}>
                        {inv.school?.name || `School #${inv.school_id}`} · {inv.billing_period_start || ''}
                      </Text>
                    </View>
                    <View style={{ alignItems: 'flex-end' }}>
                      <Text style={[styles.campusTitle, LUMORA_TYPO.tabular]}>₹{Number(inv.amount || 0).toLocaleString('en-IN')}</Text>
                      <Text style={[styles.statusBadgeText, { color: inv.status === 'paid' ? LUMORA_COLORS.success : LUMORA_COLORS.warning }]}>
                        {String(inv.status).toUpperCase()}
                      </Text>
                    </View>
                  </Pressable>
                );
              })
            ) : (
              <Text style={styles.mutedNote}>No monthly 1% commission invoices in queue.</Text>
            );
            })()}

            {reconcileId ? (
              <View style={styles.splitBox}>
                <Text style={styles.subHead}>Reconcile Selected Invoice #{reconcileId}</Text>
                <View style={styles.planRow}>
                  {(['bank_transfer', 'upi', 'razorpay'] as const).map((m) => {
                    const active = reconcileMethod === m;
                    return (
                      <Pressable key={m} onPress={() => setReconcileMethod(m)} style={[styles.chip, { flex: 1, alignItems: 'center' }, active && styles.chipActive]}>
                        <Text style={[styles.chipText, active && styles.chipTextActive]}>{m.replace('_', ' ').toUpperCase()}</Text>
                      </Pressable>
                    );
                  })}
                </View>
                <LabeledInput label="UTR / Settlement Reference" value={reconcileRef} onChangeText={setReconcileRef} placeholder="NEFT / UPI Reference (6+ chars)" />
                <ActionButton label="Mark Invoice Reconciled & Paid" icon="checkmark-done-outline" onPress={handleReconcileInvoice} loading={saving} />
              </View>
            ) : null}
          </EnterpriseCard>
        </>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  content: { paddingBottom: 28, gap: 12 },
  mutedNote: { fontSize: 12, color: LUMORA_COLORS.textMuted, lineHeight: 17 },
  fieldLabel: { fontSize: 12, fontWeight: '600', color: LUMORA_COLORS.textHeading },
  subHead: { fontSize: 12.5, fontWeight: '700', color: LUMORA_COLORS.textHeading, marginTop: 4 },
  twoCol: { flexDirection: 'row', gap: 10 },
  chipRow: { gap: 8, paddingVertical: 2 },
  planRow: { flexDirection: 'row', gap: 8 },
  chip: {
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.creamSurface,
    borderRadius: LUMORA_RADIUS.pill,
    paddingHorizontal: 11,
    paddingVertical: 7,
  },
  chipActive: { backgroundColor: LUMORA_COLORS.navyBrand, borderColor: LUMORA_COLORS.navyBrand },
  chipText: { fontSize: 11.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  chipTextActive: { color: LUMORA_COLORS.white },
  campusCard: {
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
    paddingTop: 10,
    gap: 8,
  },
  campusHead: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start', gap: 8 },
  campusTitle: { fontSize: 13.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  campusMeta: { fontSize: 11.5, color: LUMORA_COLORS.textMuted, marginTop: 2 },
  campusActions: { flexDirection: 'row', gap: 8 },
  statusBadge: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: LUMORA_RADIUS.sm },
  statusBadgeText: { fontSize: 10.5, fontWeight: '700' },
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
  splitBox: {
    padding: 10,
    borderRadius: LUMORA_RADIUS.md,
    backgroundColor: LUMORA_COLORS.creamSurface,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.borderSubtle,
    gap: 8,
  },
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
});
