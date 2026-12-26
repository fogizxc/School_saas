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
import { LUMORA_COLORS, LUMORA_RADIUS } from '../config/theme';
import { useErp } from '../context/ErpContext';
import { erpApi } from '../services/api';

type PrincipalTab = 'faculty' | 'moderation' | 'broadcast';
type FacultyStatus = 'Present' | 'Absent' | 'Late' | 'Half-Day';

export function PrincipalPanelScreen() {
  const { dashboardData, refreshAll } = useErp();
  const [tab, setTab] = useState<PrincipalTab>('faculty');

  const [faculty, setFaculty] = useState<any[]>([]);
  const [radarData, setRadarData] = useState<any[]>([]);
  const [classes, setClasses] = useState<any[]>([]);
  const [subjects, setSubjects] = useState<any[]>([]);
  const [reportCards, setReportCards] = useState<any[]>([]);

  const [scaleExamId, setScaleExamId] = useState<number | null>(null);
  const [scaleClassId, setScaleClassId] = useState<number | null>(null);
  const [scaleSubjectId, setScaleSubjectId] = useState<number | null>(null);
  const [scaleFactor, setScaleFactor] = useState('1.05');

  const [promoFromId, setPromoFromId] = useState<number | null>(null);
  const [promoToId, setPromoToId] = useState<number | null>(null);

  const [bcTitle, setBcTitle] = useState('');
  const [bcMessage, setBcMessage] = useState('');
  const [bcTarget, setBcTarget] = useState<'all' | 'parents' | 'teachers' | 'students'>('all');

  const [loading, setLoading] = useState(false);
  const [notice, setNotice] = useState<{ msg: string; tone: 'info' | 'success' | 'danger' } | null>(null);

  useEffect(() => {
    setLoading(true);
    Promise.all([
      erpApi.principalFaculty().catch(() => null),
      erpApi.academicClasses().catch(() => null),
      erpApi.academicExams().catch(() => null),
    ])
      .then(([facRes, clsRes, exRes]) => {
        setFaculty(Array.isArray(facRes?.data) ? facRes.data : []);
        const cls = Array.isArray(clsRes?.data) ? clsRes.data : [];
        setClasses(cls);
        if (cls.length > 0) {
          setScaleClassId(cls[0].id);
          setPromoFromId(cls[0].id);
          if (cls.length > 1) setPromoToId(cls[1].id);
        }
        const ex = Array.isArray(exRes?.data) ? exRes.data : [];
        if (ex.length > 0) setScaleExamId(ex[0].id);
      })
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    if (!scaleClassId) return;
    erpApi
      .academicSubjects(scaleClassId)
      .then((res) => {
        const list = Array.isArray(res?.data) ? res.data : [];
        setSubjects(list);
        if (list.length > 0) setScaleSubjectId(list[0].id);
      })
      .catch(() => {});
  }, [scaleClassId]);

  useEffect(() => {
    if (tab === 'moderation') {
      erpApi
        .principalModerationRadar(scaleExamId ?? undefined)
        .then((res) => setRadarData(Array.isArray(res?.data) ? res.data : []))
        .catch(() => {});
    } else if (tab === 'broadcast') {
      erpApi
        .principalReportCards()
        .then((res) => setReportCards(Array.isArray(res?.data?.data) ? res.data.data : []))
        .catch(() => {});
    }
  }, [tab, scaleExamId]);

  async function runAction(fallbackError: string, action: () => Promise<string>) {
    setLoading(true);
    try {
      const msg = await action();
      setNotice({ msg, tone: 'success' });
      await refreshAll(true);
    } catch (err: any) {
      setNotice({ msg: err?.message || fallbackError, tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  async function markFaculty(teacherId: number, status: FacultyStatus) {
    await runAction('Unable to update faculty roll.', async () => {
      const res = await erpApi.principalMarkFacultyAttendance(teacherId, status);
      return res?.message || `Marked ${status}.`;
    });
  }

  async function applyScaling() {
    if (!scaleExamId || !scaleSubjectId || !scaleClassId) {
      setNotice({ msg: 'Select exam, class, and subject first.', tone: 'danger' });
      return;
    }
    const factor = Number(scaleFactor);
    if (!Number.isFinite(factor) || factor < 0.5 || factor > 2.0) {
      setNotice({ msg: 'Scale factor must stay between 0.50 and 2.00.', tone: 'danger' });
      return;
    }
    await runAction('Scaling failed.', async () => {
      const res = await erpApi.principalApplyScaling({
        exam_id: scaleExamId,
        class_id: scaleClassId,
        subject_id: scaleSubjectId,
        scale_factor: factor,
      });
      return res?.message || 'Moderation scaling applied.';
    });
  }

  async function runPromotion() {
    if (!promoFromId || !promoToId) {
      setNotice({ msg: 'Choose source and target classes.', tone: 'danger' });
      return;
    }
    await runAction('Promotion pipeline failed.', async () => {
      const res = await erpApi.principalExecutePromotion({
        from_class_id: promoFromId,
        to_class_id: promoToId,
      });
      return res?.message || 'Batch promotion completed.';
    });
  }

  async function sendEmergencyBroadcast() {
    if (!bcTitle.trim() || !bcMessage.trim()) {
      setNotice({ msg: 'Enter broadcast headline and message.', tone: 'danger' });
      return;
    }
    await runAction('Unable to send broadcast.', async () => {
      const res = await erpApi.principalEmergencyBroadcast({
        title: bcTitle.trim(),
        message: bcMessage.trim(),
        target: bcTarget,
      });
      setBcTitle('');
      setBcMessage('');
      return res?.message || 'Campus broadcast dispatched.';
    });
  }

  function renderSelectPills(
    items: Array<{ id: number; name: string }>,
    selectedId: number | null,
    onSelect: (id: number) => void,
    keyPrefix: string,
  ) {
    return (
      <ScrollView horizontal showsHorizontalScrollIndicator={false}>
        {items.map((item) => (
          <Pressable
            key={`${keyPrefix}_${item.id}`}
            onPress={() => onSelect(item.id)}
            style={[styles.filterPill, selectedId === item.id && styles.filterPillActive]}
          >
            <Text style={[styles.chipText, selectedId === item.id && { color: LUMORA_COLORS.white }]}>
              {item.name}
            </Text>
          </Pressable>
        ))}
      </ScrollView>
    );
  }

  return (
    <ScrollView style={styles.page} contentContainerStyle={styles.content}>
      <ScreenHeader
        title="Principal Governance"
        subtitle="Faculty Roll, Moderation, Promotions & Directives"
      />

      <MetricStrip
        items={[
          { label: 'Students', value: dashboardData?.total_students ?? 0 },
          { label: 'Faculty', value: dashboardData?.total_faculty ?? faculty.length, color: LUMORA_COLORS.navyBrand },
          { label: 'Classes', value: dashboardData?.total_classes ?? classes.length },
        ]}
      />

      <PlatformSegmentBar
        items={[
          { key: 'faculty', label: 'Faculty' },
          { key: 'moderation', label: 'Moderation' },
          { key: 'broadcast', label: 'Broadcast' },
        ]}
        selected={tab}
        onSelect={setTab}
      />

      <StatusNotice message={notice?.msg ?? null} tone={notice?.tone ?? 'info'} />
      {loading ? <ActivityIndicator style={{ marginTop: 14 }} color={LUMORA_COLORS.navyBrand} /> : null}

      {tab === 'faculty' ? (
        <EnterpriseCard title={`Teaching Staff (${faculty.length})`}>
          {faculty.length === 0 ? (
            <Text style={styles.muted}>No faculty members found for this campus.</Text>
          ) : (
            faculty.map((t, i) => (
              <View key={t.id ?? i} style={[styles.rowBlock, i === 0 && { borderTopWidth: 0, paddingTop: 0 }]}>
                <Text style={styles.title}>{t.name}</Text>
                <Text style={styles.muted}>{t.email || t.phone || 'Staff Account'}</Text>
                <View style={styles.chipRow}>
                  {(['Present', 'Absent', 'Late', 'Half-Day'] as FacultyStatus[]).map((st) => (
                    <Pressable key={st} onPress={() => void markFaculty(t.id, st)} style={styles.actionChip}>
                      <Text style={styles.chipText}>{st}</Text>
                    </Pressable>
                  ))}
                </View>
              </View>
            ))
          )}
        </EnterpriseCard>
      ) : null}

      {tab === 'moderation' ? (
        <>
          <EnterpriseCard title="Moderation Scaling">
            {renderSelectPills(classes, scaleClassId, setScaleClassId, 'scale_cls')}
            {renderSelectPills(subjects, scaleSubjectId, setScaleSubjectId, 'scale_sub')}
            <LabeledInput
              label="Scale Factor (0.50 – 2.00)"
              keyboardType="numeric"
              value={scaleFactor}
              onChangeText={setScaleFactor}
            />
            <ActionButton label="Apply Moderation Scaling" variant="navy" onPress={() => void applyScaling()} />
            {radarData.slice(0, 4).map((item: any, idx: number) => (
              <KeyValueRow
                key={idx}
                label={item.subject_name ?? `Subject #${idx + 1}`}
                value={item.mean !== undefined ? `Mean ${Number(item.mean).toFixed(1)}%` : 'Analyzed'}
              />
            ))}
          </EnterpriseCard>

          <EnterpriseCard title="Annual Class Promotion">
            <Text style={styles.muted}>From Class</Text>
            {renderSelectPills(classes, promoFromId, setPromoFromId, 'from')}
            <Text style={styles.muted}>To Target Class</Text>
            {renderSelectPills(classes, promoToId, setPromoToId, 'to')}
            <ActionButton label="Execute Batch Promotion" onPress={() => void runPromotion()} />
          </EnterpriseCard>
        </>
      ) : null}

      {tab === 'broadcast' ? (
        <>
          <EnterpriseCard title="Emergency Campus Broadcast">
            <View style={styles.chipRow}>
              {(['all', 'parents', 'teachers', 'students'] as const).map((tgt) => (
                <Pressable
                  key={tgt}
                  onPress={() => setBcTarget(tgt)}
                  style={[styles.filterPill, bcTarget === tgt && styles.filterPillActive]}
                >
                  <Text style={[styles.chipText, bcTarget === tgt && { color: LUMORA_COLORS.white }]}>
                    {tgt.charAt(0).toUpperCase() + tgt.slice(1)}
                  </Text>
                </Pressable>
              ))}
            </View>
            <LabeledInput label="Directive Headline" value={bcTitle} onChangeText={setBcTitle} placeholder="e.g. Winter Schedule Update" />
            <LabeledInput label="Directive Body" multiline value={bcMessage} onChangeText={setBcMessage} placeholder="Message pushed instantaneously to web & mobile..." />
            <ActionButton label="Dispatch Live Broadcast" onPress={() => void sendEmergencyBroadcast()} />
          </EnterpriseCard>

          <EnterpriseCard title={`Active Student Report Roster (${reportCards.length})`}>
            {reportCards.length === 0 ? (
              <Text style={styles.muted}>No student records loaded.</Text>
            ) : (
              reportCards.slice(0, 12).map((rc: any, i: number) => (
                <KeyValueRow
                  key={rc.id ?? i}
                  isFirst={i === 0}
                  label={`${rc.user?.name ?? 'Scholar'} (${rc.adm_no ?? '—'})`}
                  value={`${rc.my_class?.name ?? ''} ${rc.section?.name ?? ''}`.trim() || 'Active'}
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
  rowBlock: {
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
    gap: 6,
  },
  title: { fontSize: 13.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  muted: { fontSize: 12, color: LUMORA_COLORS.textMuted },
  chipRow: { flexDirection: 'row', gap: 6, flexWrap: 'wrap' },
  actionChip: {
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: LUMORA_RADIUS.sm,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.creamSurface,
  },
  filterPill: {
    paddingHorizontal: 11,
    paddingVertical: 6,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.white,
    marginRight: 8,
  },
  filterPillActive: { backgroundColor: LUMORA_COLORS.navyBrand, borderColor: LUMORA_COLORS.navyBrand },
  chipText: { fontSize: 12, fontWeight: '700', color: LUMORA_COLORS.textHeading },
});
