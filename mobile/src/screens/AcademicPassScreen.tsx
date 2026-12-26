import React, { useEffect, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import {
  ActionButton,
  EnterpriseCard,
  KeyValueRow,
  LabeledInput,
  PlatformSegmentBar,
  ScreenHeader,
  StatusNotice,
} from '../components/EnterpriseUi';
import { LUMORA_COLORS, LUMORA_RADIUS, LUMORA_TYPO } from '../config/theme';
import { useErp } from '../context/ErpContext';
import { erpApi } from '../services/api';

type ParentTab = 'grades' | 'pass' | 'excuses' | 'timetable';
type StudentTab = 'grades' | 'assignments' | 'timetable';

function TokenMatrixGraphic({ seed }: { seed: string }) {
  const bits: boolean[] = [];
  for (let i = 0; i < 49; i++) {
    const code = seed.charCodeAt(i % Math.max(1, seed.length)) + i * 17;
    bits.push(code % 3 !== 0);
  }
  return (
    <View style={styles.qrBox}>
      {Array.from({ length: 7 }).map((_, r) => (
        <View key={r} style={{ flexDirection: 'row', gap: 2 }}>
          {Array.from({ length: 7 }).map((__, c) => {
            const on = bits[r * 7 + c];
            return (
              <View
                key={c}
                style={{
                  width: 8,
                  height: 8,
                  borderRadius: 1,
                  backgroundColor: on ? LUMORA_COLORS.navyBrand : LUMORA_COLORS.white,
                }}
              />
            );
          })}
        </View>
      ))}
    </View>
  );
}

export function AcademicPassScreen() {
  const { user, dashboardData, syncData, refreshAll } = useErp();
  const isParent = user?.user_type === 'parent';

  const [parentTab, setParentTab] = useState<ParentTab>('grades');
  const [studentTab, setStudentTab] = useState<StudentTab>('grades');

  const childrenList = Array.isArray(dashboardData?.children) ? dashboardData.children : [];
  const [selectedChildIdx, setSelectedChildIdx] = useState(0);
  const activeChild = childrenList[selectedChildIdx] ?? null;
  const activeChildId = Number(activeChild?.user_id || activeChild?.id || 0);

  const [loading, setLoading] = useState(false);
  const [notice, setNotice] = useState<{ msg: string; tone: 'info' | 'success' | 'danger' } | null>(null);

  const [pickupPass, setPickupPass] = useState<any | null>(null);
  const [excuses, setExcuses] = useState<any[]>([]);
  const [excuseDate, setExcuseDate] = useState(new Date().toISOString().slice(0, 10));
  const [excuseReason, setExcuseReason] = useState('Medical / High Fever');
  const [excuseRemarks, setExcuseRemarks] = useState('');
  const [timetable, setTimetable] = useState<any[]>([]);
  const [assignments, setAssignments] = useState<any[]>([]);
  const [submissionDraft, setSubmissionDraft] = useState<Record<number, string>>({});
  const [studentMarks, setStudentMarks] = useState<any[]>([]);
  const [marksLockedMsg, setMarksLockedMsg] = useState<string | null>(null);

  useEffect(() => {
    let mounted = true;
    const load = async () => {
      setLoading(true);
      setNotice(null);
      try {
        if (isParent) {
          if (!activeChildId) return;
          if (parentTab === 'pass') {
            const res = await erpApi.parentPickupPass(activeChildId);
            if (mounted) setPickupPass(res?.data ?? null);
          } else if (parentTab === 'excuses') {
            const res = await erpApi.parentExcuses();
            if (mounted) setExcuses(Array.isArray(res?.data) ? res.data : []);
          } else if (parentTab === 'timetable') {
            const res = await erpApi.parentTimetable(activeChildId);
            if (mounted) setTimetable(Array.isArray(res?.data) ? res.data : []);
          }
        } else {
          if (studentTab === 'grades') {
            try {
              const res = await erpApi.studentGrades();
              if (mounted) {
                setStudentMarks(Array.isArray(res?.data) ? res.data : []);
                setMarksLockedMsg(null);
              }
            } catch (err: any) {
              if (mounted) setMarksLockedMsg(err?.message || 'Marks await Principal result release.');
            }
          } else if (studentTab === 'assignments') {
            const res = await erpApi.studentAssignments();
            if (mounted) setAssignments(Array.isArray(res?.data) ? res.data : []);
          } else if (studentTab === 'timetable') {
            const res = await erpApi.studentTimetable();
            if (mounted) setTimetable(Array.isArray(res?.data) ? res.data : []);
          }
        }
      } catch (err: any) {
        if (mounted) setNotice({ msg: err?.message || 'Unable to load academic data.', tone: 'danger' });
      } finally {
        if (mounted) setLoading(false);
      }
    };
    void load();
    return () => {
      mounted = false;
    };
  }, [isParent, parentTab, studentTab, activeChildId, syncData?.revision]);

  async function handleExcuseSubmit() {
    if (!activeChildId || excuseRemarks.trim().length < 3) {
      setNotice({ msg: 'Provide a date and short note for the class teacher.', tone: 'danger' });
      return;
    }
    setLoading(true);
    try {
      const res = await erpApi.submitParentExcuse({
        student_id: activeChildId,
        excuse_date: excuseDate,
        reason: excuseReason,
        remarks: excuseRemarks.trim(),
      });
      setNotice({ msg: res?.message || 'Absence notice submitted.', tone: 'success' });
      setExcuseRemarks('');
      const latest = await erpApi.parentExcuses();
      setExcuses(Array.isArray(latest?.data) ? latest.data : []);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Failed to submit absence excuse.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  async function handleAssignmentSubmit(assignmentId: number) {
    const notes = (submissionDraft[assignmentId] || '').trim();
    if (!notes) {
      setNotice({ msg: 'Enter submission notes or link before submitting.', tone: 'danger' });
      return;
    }
    setLoading(true);
    try {
      const res = await erpApi.submitStudentAssignment({ assignment_id: assignmentId, notes });
      setNotice({ msg: res?.message || 'Assignment submitted.', tone: 'success' });
      const latest = await erpApi.studentAssignments();
      setAssignments(Array.isArray(latest?.data) ? latest.data : []);
      await refreshAll(true);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Unable to submit assignment.', tone: 'danger' });
    } finally {
      setLoading(false);
    }
  }

  const allEntries = timetable.flatMap((t: any) => (Array.isArray(t.entries) ? t.entries : []));

  return (
    <ScrollView style={styles.page} contentContainerStyle={styles.content}>
      <ScreenHeader
        title={isParent ? 'Student & Gate Pass' : 'Academics & Assignments'}
        subtitle={activeChild ? `${activeChild.user?.name ?? 'Scholar'} • ${activeChild.my_class?.name ?? ''}` : 'Official term portal'}
      />

      {isParent && childrenList.length > 1 ? (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ paddingHorizontal: 14 }}>
          {childrenList.map((ch: any, idx: number) => {
            const active = idx === selectedChildIdx;
            return (
              <Pressable
                key={ch.id ?? idx}
                onPress={() => setSelectedChildIdx(idx)}
                style={[styles.childPill, active && styles.childPillActive]}
              >
                <Text style={[styles.childText, active && { color: LUMORA_COLORS.white }]}>
                  {ch.user?.name ?? 'Ward'}
                </Text>
              </Pressable>
            );
          })}
        </ScrollView>
      ) : null}

      {isParent ? (
        <PlatformSegmentBar
          items={[
            { key: 'grades', label: 'Grades' },
            { key: 'pass', label: 'Gate Pass' },
            { key: 'excuses', label: 'Excuses' },
            { key: 'timetable', label: 'Timetable' },
          ]}
          selected={parentTab}
          onSelect={setParentTab}
        />
      ) : (
        <PlatformSegmentBar
          items={[
            { key: 'grades', label: 'Report Card' },
            { key: 'assignments', label: 'Homework' },
            { key: 'timetable', label: 'Timetable' },
          ]}
          selected={studentTab}
          onSelect={setStudentTab}
        />
      )}

      <StatusNotice message={notice?.msg ?? null} tone={notice?.tone ?? 'info'} />

      {loading ? <ActivityIndicator style={{ marginTop: 18 }} color={LUMORA_COLORS.navyBrand} /> : null}

      {((isParent && parentTab === 'grades') || (!isParent && studentTab === 'grades')) ? (
        <>
          <EnterpriseCard title="Attendance Standing">
            <KeyValueRow
              isFirst
              label="Overall Rate"
              value={
                syncData?.attendance_summary?.rate !== null && syncData?.attendance_summary?.rate !== undefined
                  ? `${syncData.attendance_summary.rate}%`
                  : 'No rolls yet'
              }
              highlightColor={LUMORA_COLORS.success}
            />
            <KeyValueRow
              label="Present / Absent / Excused"
              value={`${syncData?.attendance_summary?.present ?? 0} / ${syncData?.attendance_summary?.absent ?? 0} / ${syncData?.attendance_summary?.excused ?? 0}`}
            />
          </EnterpriseCard>

          <EnterpriseCard title="Released Term Marks">
            {marksLockedMsg ? (
              <Text style={styles.muted}>{marksLockedMsg}</Text>
            ) : (isParent ? syncData?.recent_marks ?? [] : studentMarks).length === 0 ? (
              <Text style={styles.muted}>No released examination marks available yet.</Text>
            ) : (
              (isParent ? syncData?.recent_marks ?? [] : studentMarks).map((m: any, idx: number) => (
                <KeyValueRow
                  key={m.id ?? idx}
                  isFirst={idx === 0}
                  label={`${m.subject?.name ?? 'Subject'} (${m.exam?.name ?? 'Term'})`}
                  value={`${m.tex1 ?? m.exm ?? '—'}${m.grade?.name ? ` • ${m.grade.name}` : ''}`}
                />
              ))
            )}
          </EnterpriseCard>
        </>
      ) : null}

      {isParent && parentTab === 'pass' ? (
        <EnterpriseCard
          title="Daily Dismissal Gate Pass"
          rightSlot={<Ionicons name="shield-checkmark" size={18} color={LUMORA_COLORS.success} />}
          style={{ borderColor: LUMORA_COLORS.champagne, borderWidth: 1.5 }}
        >
          {pickupPass ? (
            <View style={styles.passRow}>
              <View style={{ flex: 1, gap: 4 }}>
                <Text style={styles.passToken}>{pickupPass.token}</Text>
                <Text style={styles.itemTitle}>{pickupPass.student_name}</Text>
                <Text style={styles.muted}>
                  {pickupPass.class_name} • Adm {pickupPass.adm_no ?? '—'}
                </Text>
                <Text style={styles.muted}>Authorized Guardian: {pickupPass.guardian}</Text>
                <Text style={[styles.muted, LUMORA_TYPO.tabular]}>Valid {pickupPass.valid_label}</Text>
              </View>
              <TokenMatrixGraphic seed={String(pickupPass.token || 'LUMORA')} />
            </View>
          ) : (
            <Text style={styles.muted}>Single-use daily dismissal authorization loads for enrolled wards.</Text>
          )}
        </EnterpriseCard>
      ) : null}

      {isParent && parentTab === 'excuses' ? (
        <>
          <EnterpriseCard title="Submit Absence Notice">
            <LabeledInput label="Absence Date (YYYY-MM-DD)" value={excuseDate} onChangeText={setExcuseDate} />
            <LabeledInput label="Reason" value={excuseReason} onChangeText={setExcuseReason} />
            <LabeledInput
              label="Guardian Note"
              multiline
              value={excuseRemarks}
              onChangeText={setExcuseRemarks}
              placeholder="Explain expected duration of absence..."
            />
            <ActionButton label="Submit to Class Teacher" onPress={() => void handleExcuseSubmit()} />
          </EnterpriseCard>

          <EnterpriseCard title="Submitted Excuses">
            {excuses.length === 0 ? (
              <Text style={styles.muted}>No absence requests recorded yet.</Text>
            ) : (
              excuses.map((ex: any, i: number) => (
                <KeyValueRow
                  key={ex.id ?? i}
                  isFirst={i === 0}
                  label={`${ex.excuse_date} • ${ex.reason}`}
                  value={String(ex.status ?? 'pending').toUpperCase()}
                  highlightColor={
                    ex.status === 'approved'
                      ? LUMORA_COLORS.success
                      : ex.status === 'rejected'
                        ? LUMORA_COLORS.danger
                        : LUMORA_COLORS.warning
                  }
                />
              ))
            )}
          </EnterpriseCard>
        </>
      ) : null}

      {!isParent && studentTab === 'assignments' ? (
        <EnterpriseCard title="Assigned Homework">
          {assignments.length === 0 ? (
            <Text style={styles.muted}>No assignments assigned to your class yet.</Text>
          ) : (
            assignments.map((a: any, i: number) => (
              <View key={a.id ?? i} style={[styles.subRow, i === 0 && { borderTopWidth: 0, paddingTop: 0 }]}>
                <Text style={styles.itemTitle}>
                  {a.subject || 'Subject'} — {a.title}
                </Text>
                <Text style={[styles.muted, LUMORA_TYPO.tabular]}>
                  Due {a.due_date ?? 'TBD'} • Status: {String(a.status).toUpperCase()}
                </Text>
                {a.description ? <Text style={styles.bodyText}>{a.description}</Text> : null}
                {!a.submission ? (
                  <View style={{ gap: 6, marginTop: 4 }}>
                    <LabeledInput
                      label="Work Notes / Response"
                      value={submissionDraft[a.id] ?? ''}
                      onChangeText={(txt) => setSubmissionDraft((prev) => ({ ...prev, [a.id]: txt }))}
                      placeholder="Write solution summary or file link..."
                    />
                    <ActionButton
                      label="Submit Work"
                      variant="navy"
                      onPress={() => void handleAssignmentSubmit(a.id)}
                    />
                  </View>
                ) : (
                  <Text style={styles.submittedLabel}>Submitted on {a.submission.submitted_at?.slice(0, 10)}</Text>
                )}
              </View>
            ))
          )}
        </EnterpriseCard>
      ) : null}

      {((isParent && parentTab === 'timetable') || (!isParent && studentTab === 'timetable')) ? (
        <EnterpriseCard title="Class Schedule">
          {allEntries.length === 0 ? (
            <Text style={styles.muted}>No timetable periods published yet for this class.</Text>
          ) : (
            allEntries.map((entry: any, idx: number) => (
              <KeyValueRow
                key={entry.id ?? idx}
                isFirst={idx === 0}
                label={`${entry.day || 'Schedule'} • ${entry.subject_name || 'Period'}${entry.teacher_name ? ` (${entry.teacher_name})` : ''}`}
                value={entry.time_range || entry.timestamp_from || 'Scheduled'}
              />
            ))
          )}
        </EnterpriseCard>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  content: { paddingBottom: 24, gap: 12 },
  childPill: {
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.white,
    marginRight: 8,
  },
  childPillActive: { backgroundColor: LUMORA_COLORS.burgundyDark, borderColor: LUMORA_COLORS.burgundyDark },
  childText: { fontSize: 12.5, fontWeight: '600', color: LUMORA_COLORS.textHeading },
  muted: { fontSize: 12.5, color: LUMORA_COLORS.textMuted },
  bodyText: { fontSize: 12.5, color: LUMORA_COLORS.textBody },
  itemTitle: { fontSize: 13.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  passRow: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  passToken: {
    fontSize: 18,
    fontWeight: '700',
    color: LUMORA_COLORS.burgundyDark,
    fontVariant: ['tabular-nums'],
  },
  qrBox: {
    padding: 8,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    borderRadius: LUMORA_RADIUS.md,
    backgroundColor: LUMORA_COLORS.white,
    gap: 2,
  },
  subRow: {
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
    gap: 4,
  },
  submittedLabel: { fontSize: 12, fontWeight: '700', color: LUMORA_COLORS.success },
});
