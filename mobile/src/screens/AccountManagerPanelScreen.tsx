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
import { erpApi } from '../services/api';

type AmTab = 'students' | 'admit' | 'credentials';

export function AccountManagerPanelScreen() {
  const [tab, setTab] = useState<AmTab>('students');
  const [search, setSearch] = useState('');
  const [students, setStudents] = useState<any[]>([]);
  const [classes, setClasses] = useState<any[]>([]);
  const [census, setCensus] = useState<any | null>(null);
  const [logs, setLogs] = useState<any[]>([]);

  const [stuName, setStuName] = useState('');
  const [stuDob, setStuDob] = useState('2015-05-14');
  const [stuGender, setStuGender] = useState<'Male' | 'Female'>('Male');
  const [stuClassId, setStuClassId] = useState<number | null>(null);
  const [stuParentName, setStuParentName] = useState('');
  const [stuParentPhone, setStuParentPhone] = useState('');
  const [stuParentEmail, setStuParentEmail] = useState('');

  const [resetUserId, setResetUserId] = useState('');
  const [loading, setLoading] = useState(false);
  const [notice, setNotice] = useState<{ msg: string; tone: 'info' | 'success' | 'danger' } | null>(null);

  async function loadStudents(q = search) {
    setLoading(true);
    try {
      const res = await erpApi.accountManagerStudents(q);
      setStudents(Array.isArray(res?.data) ? res.data : []);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    void loadStudents('');
    Promise.all([
      erpApi.academicClasses().catch(() => null),
      erpApi.credentialsCensus().catch(() => null),
    ]).then(([clsRes, cenRes]) => {
      const cls = Array.isArray(clsRes?.data) ? clsRes.data : [];
      setClasses(cls);
      if (cls.length > 0) setStuClassId(cls[0].id);
      if (cenRes?.data) setCensus(cenRes.data);
    });
  }, []);

  useEffect(() => {
    if (tab === 'credentials') {
      Promise.all([
        erpApi.credentialsCensus().catch(() => null),
        erpApi.accountManagerAuditLog().catch(() => null),
      ]).then(([cenRes, logRes]) => {
        if (cenRes?.data) setCensus(cenRes.data);
        setLogs(Array.isArray(logRes?.data?.data) ? logRes.data.data : []);
      });
    }
  }, [tab]);

  async function handleAdmit() {
    if (!stuClassId || !stuName.trim() || !stuParentName.trim() || !stuParentPhone.trim()) {
      setNotice({ msg: 'Student name, class, guardian name, and phone are required.', tone: 'danger' });
      return;
    }
    setLoading(true);
    try {
      const res = await erpApi.accountManagerCreateStudent({
        name: stuName.trim(),
        dob: stuDob.trim(),
        gender: stuGender,
        my_class_id: stuClassId,
        parent_name: stuParentName.trim(),
        parent_phone: stuParentPhone.trim(),
        parent_email: stuParentEmail.trim() || undefined,
      });
      setNotice({ msg: res?.message || 'Student admitted and credentials provisioned.', tone: 'success' });
      setStuName('');
      setStuParentName('');
      setStuParentPhone('');
      setStuParentEmail('');
      await loadStudents('');
      setTab('students');
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Unable to admit student.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  async function handleForceReset() {
    if (!Number(resetUserId)) {
      setNotice({ msg: 'Enter valid User ID to reset.', tone: 'danger' });
      return;
    }
    setLoading(true);
    try {
      const res = await erpApi.credentialsForceReset(Number(resetUserId));
      setNotice({ msg: res?.message || 'Temporary password reset and forced password change set.', tone: 'success' });
      setResetUserId('');
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Reset failed.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  return (
    <ScrollView style={styles.page} contentContainerStyle={styles.content}>
      <ScreenHeader title="Admissions & Credentials" subtitle="Student Onboarding, Census & Access Control" />

      <MetricStrip
        items={[
          { label: 'Active Accounts', value: census?.total_accounts ?? students.length },
          { label: 'Students', value: census?.by_role?.student ?? students.length, color: LUMORA_COLORS.navyBrand },
          { label: 'Parents', value: census?.by_role?.parent ?? '—', color: LUMORA_COLORS.burgundyDark },
        ]}
      />

      <PlatformSegmentBar
        items={[
          { key: 'students', label: 'Roster' },
          { key: 'admit', label: 'Admit' },
          { key: 'credentials', label: 'Credentials' },
        ]}
        selected={tab}
        onSelect={setTab}
      />

      <StatusNotice message={notice?.msg ?? null} tone={notice?.tone ?? 'info'} />

      {tab === 'students' ? (
        <>
          <EnterpriseCard title="Search Enrolled Scholars">
            <LabeledInput label="Name, Email, or Admission No." value={search} onChangeText={setSearch} />
            <ActionButton label="Filter Directory" variant="navy" onPress={() => void loadStudents(search)} />
          </EnterpriseCard>

          {loading ? (
            <ActivityIndicator style={{ marginTop: 14 }} color={LUMORA_COLORS.navyBrand} />
          ) : (
            <EnterpriseCard title={`Scholars (${students.length})`}>
              {students.length === 0 ? (
                <Text style={styles.muted}>No students matched.</Text>
              ) : (
                students.map((st, idx) => (
                  <View key={st.id ?? idx} style={[styles.row, idx === 0 && { borderTopWidth: 0, paddingTop: 0 }]}>
                    <View style={{ flex: 1 }}>
                      <Text style={styles.title}>{st.name}</Text>
                      <Text style={[styles.muted, LUMORA_TYPO.tabular]}>
                        {st.adm_no ?? '—'} • {st.class_name ?? ''} {st.section_name ?? ''}
                      </Text>
                      <Text style={styles.muted}>
                        Guardian: {st.parent_name ?? '—'} ({st.parent_phone ?? '—'})
                      </Text>
                    </View>
                    <ActionButton
                      label="Reset PW"
                      variant="outline"
                      style={{ minHeight: 34 }}
                      onPress={() => {
                        setResetUserId(String(st.user_id));
                        setTab('credentials');
                      }}
                    />
                  </View>
                ))
              )}
            </EnterpriseCard>
          )}
        </>
      ) : null}

      {tab === 'admit' ? (
        <EnterpriseCard title="Single Scholar Admission & Dual Credentials">
          <LabeledInput label="Student Full Name *" value={stuName} onChangeText={setStuName} />
          <LabeledInput label="Date of Birth (YYYY-MM-DD) *" value={stuDob} onChangeText={setStuDob} />
          <View style={styles.chipRow}>
            {(['Male', 'Female'] as const).map((g) => (
              <Pressable
                key={g}
                onPress={() => setStuGender(g)}
                style={[styles.filterPill, stuGender === g && styles.filterPillActive]}
              >
                <Text style={[styles.chipText, stuGender === g && { color: LUMORA_COLORS.white }]}>{g}</Text>
              </Pressable>
            ))}
          </View>
          <Text style={styles.muted}>Assign Class</Text>
          <ScrollView horizontal showsHorizontalScrollIndicator={false}>
            {classes.map((c) => (
              <Pressable
                key={c.id}
                onPress={() => setStuClassId(c.id)}
                style={[styles.filterPill, stuClassId === c.id && styles.filterPillActive]}
              >
                <Text style={[styles.chipText, stuClassId === c.id && { color: LUMORA_COLORS.white }]}>{c.name}</Text>
              </Pressable>
            ))}
          </ScrollView>
          <LabeledInput label="Father / Guardian Name *" value={stuParentName} onChangeText={setStuParentName} />
          <LabeledInput label="Guardian Mobile Number *" keyboardType="phone-pad" value={stuParentPhone} onChangeText={setStuParentPhone} />
          <LabeledInput label="Guardian Email (Optional)" keyboardType="email-address" value={stuParentEmail} onChangeText={setStuParentEmail} />
          <ActionButton label="Admit Scholar & Provision Login" loading={loading} onPress={() => void handleAdmit()} />
        </EnterpriseCard>
      ) : null}

      {tab === 'credentials' ? (
        <>
          <EnterpriseCard title="Force Password Reset">
            <LabeledInput label="User ID" keyboardType="numeric" value={resetUserId} onChangeText={setResetUserId} placeholder="Enter student or staff user ID" />
            <ActionButton label="Issue Reset & Enforce Rotation" onPress={() => void handleForceReset()} />
          </EnterpriseCard>

          <EnterpriseCard title="Recent Credential Audit Logs">
            {logs.length === 0 ? (
              <Text style={styles.muted}>No recent credential dispatch activity.</Text>
            ) : (
              logs.slice(0, 10).map((lg: any, idx: number) => (
                <KeyValueRow
                  key={lg.id ?? idx}
                  isFirst={idx === 0}
                  label={String(lg.action || 'event').replace(/_/g, ' ')}
                  value={String(lg.created_at || '').slice(0, 10)}
                />
              ))
            )}
          </EnterpriseCard>
        </>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  content: { paddingBottom: 24, gap: 12 },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 8,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
  },
  title: { fontSize: 13.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  muted: { fontSize: 12, color: LUMORA_COLORS.textMuted },
  chipRow: { flexDirection: 'row', gap: 8 },
  filterPill: {
    paddingHorizontal: 11,
    paddingVertical: 7,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.white,
    marginRight: 8,
  },
  filterPillActive: { backgroundColor: LUMORA_COLORS.navyBrand, borderColor: LUMORA_COLORS.navyBrand },
  chipText: { fontSize: 12, fontWeight: '700', color: LUMORA_COLORS.textHeading },
});
