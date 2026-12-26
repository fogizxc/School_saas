import React, { useEffect, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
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

type TeacherTab = 'attendance' | 'gradebook' | 'assignments';
type AttendanceChoice = 'present' | 'absent' | 'late';

export function TeacherPanelScreen() {
  const { refreshAll } = useErp();
  const [tab, setTab] = useState<TeacherTab>('attendance');

  const [classes, setClasses] = useState<any[]>([]);
  const [selectedClassId, setSelectedClassId] = useState<number | null>(null);
  const [selectedSectionId, setSelectedSectionId] = useState<number | null>(null);
  const [students, setStudents] = useState<any[]>([]);
  const [attendanceMap, setAttendanceMap] = useState<Record<number, AttendanceChoice>>({});
  const [subjects, setSubjects] = useState<any[]>([]);
  const [exams, setExams] = useState<any[]>([]);
  const [selectedSubjectId, setSelectedSubjectId] = useState<number | null>(null);
  const [selectedExamId, setSelectedExamId] = useState<number | null>(null);
  const [gradeRows, setGradeRows] = useState<any[]>([]);
  const [examLocked, setExamLocked] = useState(false);

  const [assignments, setAssignments] = useState<any[]>([]);
  const [excuses, setExcuses] = useState<any[]>([]);
  const [timetable, setTimetable] = useState<any[]>([]);
  const [asgTitle, setAsgTitle] = useState('');
  const [asgSubject, setAsgSubject] = useState('Mathematics');
  const [asgDue, setAsgDue] = useState(new Date(Date.now() + 86400000 * 3).toISOString().slice(0, 10));
  const [asgInstructions, setAsgInstructions] = useState('');

  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [notice, setNotice] = useState<{ msg: string; tone: 'info' | 'success' | 'danger' } | null>(null);

  useEffect(() => {
    let mounted = true;
    setLoading(true);
    Promise.all([erpApi.teacherClasses(), erpApi.academicExams().catch(() => null)])
      .then(([clsRes, examRes]) => {
        if (!mounted) return;
        const list = Array.isArray(clsRes?.data) ? clsRes.data : [];
        setClasses(list);
        if (list.length > 0) {
          setSelectedClassId(list[0].id);
          const firstSec = Array.isArray(list[0].sections) ? list[0].sections[0] : null;
          setSelectedSectionId(firstSec?.id ?? null);
        }
        const exList = Array.isArray(examRes?.data) ? examRes.data : [];
        setExams(exList);
        if (exList.length > 0) setSelectedExamId(exList[0].id);
      })
      .catch(() => {})
      .finally(() => {
        if (mounted) setLoading(false);
      });
    return () => {
      mounted = false;
    };
  }, []);

  useEffect(() => {
    if (!selectedClassId) return;
    let mounted = true;
    Promise.all([
      erpApi.teacherStudents(selectedClassId, selectedSectionId ?? undefined),
      erpApi.academicSubjects(selectedClassId).catch(() => null),
    ])
      .then(([stRes, subRes]) => {
        if (!mounted) return;
        const rows = Array.isArray(stRes?.data?.data) ? stRes.data.data : [];
        setStudents(rows);
        const init: Record<number, AttendanceChoice> = {};
        rows.forEach((st: any) => {
          if (st.user_id) init[st.user_id] = 'present';
        });
        setAttendanceMap(init);
        const subList = Array.isArray(subRes?.data) ? subRes.data : [];
        setSubjects(subList);
        if (subList.length > 0) setSelectedSubjectId(subList[0].id);
      })
      .catch(() => {});
    return () => {
      mounted = false;
    };
  }, [selectedClassId, selectedSectionId]);

  useEffect(() => {
    if (tab !== 'gradebook' || !selectedClassId || !selectedSectionId || !selectedSubjectId || !selectedExamId) return;
    let mounted = true;
    setLoading(true);
    erpApi
      .teacherGradebook({
        class_id: selectedClassId,
        section_id: selectedSectionId,
        subject_id: selectedSubjectId,
        exam_id: selectedExamId,
      })
      .then((res) => {
        if (!mounted) return;
        setExamLocked(Boolean(res?.data?.exam_locked));
        setGradeRows(Array.isArray(res?.data?.students) ? res.data.students : []);
      })
      .catch(() => {})
      .finally(() => {
        if (mounted) setLoading(false);
      });
    return () => {
      mounted = false;
    };
  }, [tab, selectedClassId, selectedSectionId, selectedSubjectId, selectedExamId]);

  useEffect(() => {
    if (tab !== 'assignments') return;
    let mounted = true;
    Promise.all([
      erpApi.teacherAssignments().catch(() => null),
      erpApi.teacherExcuses().catch(() => null),
      erpApi.teacherTimetable().catch(() => null),
    ]).then(([asgRes, excRes, ttRes]) => {
      if (!mounted) return;
      if (Array.isArray(asgRes?.data)) setAssignments(asgRes.data);
      if (Array.isArray(excRes?.data)) setExcuses(excRes.data);
      if (Array.isArray(ttRes?.data)) setTimetable(ttRes.data);
    });
    return () => {
      mounted = false;
    };
  }, [tab]);

  async function saveAttendance() {
    if (!selectedClassId || !selectedSectionId || students.length === 0) return;
    setSaving(true);
    try {
      const res = await erpApi.markAttendance({
        class_id: selectedClassId,
        section_id: selectedSectionId,
        date: new Date().toISOString().slice(0, 10),
        records: students
          .filter((s) => Boolean(s.user_id))
          .map((s) => ({ student_id: Number(s.user_id), status: attendanceMap[s.user_id] ?? 'present' })),
      });
      setNotice({ msg: res?.message || 'Roll call saved and broadcast.', tone: 'success' });
      await refreshAll(true);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Failed to save attendance.', tone: 'danger' });
    } finally {
      setSaving(false);
    }
  }

  async function saveGradebook() {
    if (!selectedClassId || !selectedSectionId || !selectedSubjectId || !selectedExamId || gradeRows.length === 0) return;
    setSaving(true);
    try {
      const res = await erpApi.saveTeacherGradebook({
        class_id: selectedClassId,
        section_id: selectedSectionId,
        subject_id: selectedSubjectId,
        exam_id: selectedExamId,
        marks: gradeRows.map((r) => ({
          student_id: Number(r.student_id),
          t1: Math.min(30, Math.max(0, Number(r.t1) || 0)),
          t2: Math.min(30, Math.max(0, Number(r.t2) || 0)),
          exm: Math.min(70, Math.max(0, Number(r.exm) || 0)),
        })),
      });
      setNotice({ msg: res?.message || 'Gradebook synchronized.', tone: 'success' });
      await refreshAll(true);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Failed to save marks.', tone: 'danger' });
    } finally {
      setSaving(false);
    }
  }

  async function publishAssignment() {
    if (!selectedClassId || asgTitle.trim().length < 2 || asgInstructions.trim().length < 2) {
      setNotice({ msg: 'Provide assignment title and instructions.', tone: 'danger' });
      return;
    }
    setSaving(true);
    try {
      const res = await erpApi.createTeacherAssignment({
        title: asgTitle.trim(),
        my_class_id: selectedClassId,
        subject: asgSubject.trim() || 'General',
        due_date: asgDue,
        instructions: asgInstructions.trim(),
      });
      setNotice({ msg: res?.message || 'Assignment published.', tone: 'success' });
      setAsgTitle('');
      setAsgInstructions('');
      const latest = await erpApi.teacherAssignments();
      if (Array.isArray(latest?.data)) setAssignments(latest.data);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Failed to create assignment.', tone: 'danger' });
    } finally {
      setSaving(false);
    }
  }

  async function handleExcuseDecision(id: number, status: 'approved' | 'rejected') {
    setSaving(true);
    try {
      await erpApi.reviewTeacherExcuse(id, status);
      setNotice({ msg: `Absence notice ${status}.`, tone: 'success' });
      const latest = await erpApi.teacherExcuses();
      if (Array.isArray(latest?.data)) setExcuses(latest.data);
    } catch (err: any) {
      setNotice({ msg: err?.message || 'Could not update excuse.', tone: 'danger' });
    } finally {
      setSaving(false);
    }
  }

  return (
    <ScrollView style={styles.page} contentContainerStyle={styles.content}>
      <ScreenHeader
        title="Faculty Desk"
        subtitle="Attendance, Gradebook, Assignments & Notices"
      />

      <PlatformSegmentBar
        items={[
          { key: 'attendance', label: 'Attendance' },
          { key: 'gradebook', label: 'Gradebook' },
          { key: 'assignments', label: 'Plan & Tasks' },
        ]}
        selected={tab}
        onSelect={setTab}
      />

      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ paddingHorizontal: 14 }}>
        {classes.map((c) => {
          const active = c.id === selectedClassId;
          return (
            <Pressable
              key={c.id}
              onPress={() => {
                setSelectedClassId(c.id);
                const firstSec = Array.isArray(c.sections) ? c.sections[0] : null;
                setSelectedSectionId(firstSec?.id ?? null);
              }}
              style={[styles.filterPill, active && styles.filterPillActive]}
            >
              <Text style={[styles.filterText, active && { color: LUMORA_COLORS.white }]}>{c.name}</Text>
            </Pressable>
          );
        })}
      </ScrollView>

      <StatusNotice message={notice?.msg ?? null} tone={notice?.tone ?? 'info'} />
      {loading ? <ActivityIndicator style={{ marginTop: 18 }} color={LUMORA_COLORS.navyBrand} /> : null}

      {tab === 'attendance' ? (
        <>
          <View style={styles.btnRow}>
            <ActionButton
              label="Mark All Present"
              variant="outline"
              style={{ flex: 1 }}
              onPress={() => {
                const next: Record<number, AttendanceChoice> = {};
                students.forEach((s) => {
                  if (s.user_id) next[s.user_id] = 'present';
                });
                setAttendanceMap(next);
              }}
            />
            <ActionButton
              label="Save Roll Call"
              loading={saving}
              style={{ flex: 1 }}
              onPress={() => void saveAttendance()}
            />
          </View>
          <EnterpriseCard title={`Class Roster (${students.length})`}>
            {students.map((st, idx) => {
              const uid = Number(st.user_id);
              const val = attendanceMap[uid] ?? 'present';
              return (
                <View key={st.id ?? idx} style={[styles.rosterRow, idx === 0 && { borderTopWidth: 0, paddingTop: 0 }]}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.studentName}>{st.user?.name ?? `Student #${uid}`}</Text>
                    <Text style={[styles.muted, LUMORA_TYPO.tabular]}>Adm: {st.adm_no ?? '—'}</Text>
                  </View>
                  <View style={{ flexDirection: 'row', gap: 6 }}>
                    {(['present', 'absent', 'late'] as AttendanceChoice[]).map((choice) => {
                      const active = val === choice;
                      return (
                        <Pressable
                          key={choice}
                          onPress={() => setAttendanceMap((prev) => ({ ...prev, [uid]: choice }))}
                          style={[
                            styles.choicePill,
                            active && {
                              backgroundColor:
                                choice === 'present'
                                  ? LUMORA_COLORS.success
                                  : choice === 'absent'
                                    ? LUMORA_COLORS.danger
                                    : LUMORA_COLORS.warning,
                              borderColor: 'transparent',
                            },
                          ]}
                        >
                          <Text style={[styles.choiceText, active && { color: LUMORA_COLORS.white }]}>
                            {choice === 'present' ? 'P' : choice === 'absent' ? 'A' : 'L'}
                          </Text>
                        </Pressable>
                      );
                    })}
                  </View>
                </View>
              );
            })}
          </EnterpriseCard>
        </>
      ) : null}

      {tab === 'gradebook' ? (
        <>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ paddingHorizontal: 14 }}>
            {subjects.map((sub) => (
              <Pressable
                key={sub.id}
                onPress={() => setSelectedSubjectId(sub.id)}
                style={[styles.filterPill, selectedSubjectId === sub.id && styles.filterPillActive]}
              >
                <Text style={[styles.filterText, selectedSubjectId === sub.id && { color: LUMORA_COLORS.white }]}>
                  {sub.name}
                </Text>
              </Pressable>
            ))}
          </ScrollView>
          {exams.length > 0 ? (
            <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ paddingHorizontal: 14 }}>
              {exams.map((ex) => (
                <Pressable
                  key={ex.id}
                  onPress={() => setSelectedExamId(ex.id)}
                  style={[styles.filterPill, selectedExamId === ex.id && styles.filterPillActive]}
                >
                  <Text style={[styles.filterText, selectedExamId === ex.id && { color: LUMORA_COLORS.white }]}>
                    {ex.name}
                  </Text>
                </Pressable>
              ))}
            </ScrollView>
          ) : null}

          <View style={styles.btnRow}>
            <ActionButton
              label={examLocked ? 'Marks Locked by Principal' : 'Save Gradebook'}
              disabled={examLocked || gradeRows.length === 0}
              loading={saving}
              style={{ flex: 1 }}
              onPress={() => void saveGradebook()}
            />
          </View>

          <EnterpriseCard title="Continuous Assessment & Exam">
            {gradeRows.map((row, idx) => {
              const total = (Number(row.t1) || 0) + (Number(row.t2) || 0) + (Number(row.exm) || 0);
              return (
                <View key={row.student_id} style={[styles.rosterRow, { flexDirection: 'column', alignItems: 'stretch' }, idx === 0 && { borderTopWidth: 0, paddingTop: 0 }]}>
                  <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                    <Text style={styles.studentName}>{row.name}</Text>
                    <Text style={[styles.studentName, LUMORA_TYPO.tabular, { color: LUMORA_COLORS.navyBrand }]}>
                      Total: {total}
                    </Text>
                  </View>
                  <View style={{ flexDirection: 'row', gap: 8, marginTop: 6 }}>
                    {(['t1', 't2', 'exm'] as const).map((f) => (
                      <View key={f} style={{ flex: 1, gap: 2 }}>
                        <Text style={styles.muted}>{f === 't1' ? 'CA1 (30)' : f === 't2' ? 'CA2 (30)' : 'Exam (70)'}</Text>
                        <TextInput
                          editable={!examLocked}
                          keyboardType="numeric"
                          style={[styles.scoreBox, LUMORA_TYPO.tabular]}
                          value={String(row[f] ?? 0)}
                          onChangeText={(txt) =>
                            setGradeRows((prev) =>
                              prev.map((r) =>
                                r.student_id === row.student_id
                                  ? { ...r, [f]: Number(txt.replace(/[^0-9.]/g, '') || 0) }
                                  : r,
                              ),
                            )
                          }
                        />
                      </View>
                    ))}
                  </View>
                </View>
              );
            })}
          </EnterpriseCard>
        </>
      ) : null}

      {tab === 'assignments' ? (
        <>
          <EnterpriseCard title="Publish Homework / Assignment">
            <LabeledInput label="Title" value={asgTitle} onChangeText={setAsgTitle} placeholder="e.g. Chapter 4 Fractions" />
            <LabeledInput label="Subject" value={asgSubject} onChangeText={setAsgSubject} />
            <LabeledInput label="Due Date (YYYY-MM-DD)" value={asgDue} onChangeText={setAsgDue} />
            <LabeledInput label="Instructions" multiline value={asgInstructions} onChangeText={setAsgInstructions} />
            <ActionButton label="Publish to Students" loading={saving} onPress={() => void publishAssignment()} />
          </EnterpriseCard>

          <EnterpriseCard title="Parent Absence Excuses">
            {excuses.length === 0 ? (
              <Text style={styles.muted}>No pending parent absence requests.</Text>
            ) : (
              excuses.slice(0, 6).map((ex: any, i: number) => (
                <View key={ex.id ?? i} style={[styles.rosterRow, { flexDirection: 'column', alignItems: 'stretch' }, i === 0 && { borderTopWidth: 0, paddingTop: 0 }]}>
                  <Text style={styles.studentName}>{ex.student?.name ?? 'Student'} — {ex.reason}</Text>
                  <Text style={styles.muted}>{String(ex.excuse_date).slice(0, 10)} • {ex.remarks}</Text>
                  {ex.status === 'pending' ? (
                    <View style={{ flexDirection: 'row', gap: 8, marginTop: 6 }}>
                      <ActionButton label="Approve" variant="navy" style={{ flex: 1 }} onPress={() => void handleExcuseDecision(ex.id, 'approved')} />
                      <ActionButton label="Reject" variant="outline" style={{ flex: 1 }} onPress={() => void handleExcuseDecision(ex.id, 'rejected')} />
                    </View>
                  ) : (
                    <Text style={styles.muted}>Reviewed: {String(ex.status).toUpperCase()}</Text>
                  )}
                </View>
              ))
            )}
          </EnterpriseCard>

          <EnterpriseCard title={`Active Class Assignments (${assignments.length})`}>
            {assignments.slice(0, 8).map((a: any, i: number) => (
              <KeyValueRow
                key={a.id ?? i}
                isFirst={i === 0}
                label={`${a.title} (${a.class_name || 'Class'})`}
                value={`${a.submissions_count ?? 0} turned in`}
              />
            ))}
          </EnterpriseCard>

          {timetable.length > 0 ? (
            <EnterpriseCard title="Published Timetables">
              {timetable.slice(0, 6).map((t: any, i: number) => (
                <KeyValueRow
                  key={t.id ?? i}
                  isFirst={i === 0}
                  label={t.name || t.class || 'Schedule'}
                  value={`${t.entries?.length ?? 0} periods`}
                />
              ))}
            </EnterpriseCard>
          ) : null}
        </>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  content: { paddingBottom: 24, gap: 12 },
  filterPill: {
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.white,
    marginRight: 8,
  },
  filterPillActive: { backgroundColor: LUMORA_COLORS.burgundyDark, borderColor: LUMORA_COLORS.burgundyDark },
  filterText: { fontSize: 12.5, fontWeight: '600', color: LUMORA_COLORS.textHeading },
  btnRow: { flexDirection: 'row', gap: 10, paddingHorizontal: 14 },
  rosterRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
    gap: 8,
  },
  studentName: { fontSize: 13.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  muted: { fontSize: 11.5, color: LUMORA_COLORS.textMuted },
  choicePill: {
    width: 34,
    height: 34,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: LUMORA_COLORS.fillSoft,
  },
  choiceText: { fontSize: 12, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  scoreBox: {
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    borderRadius: LUMORA_RADIUS.sm,
    backgroundColor: LUMORA_COLORS.creamSurface,
    paddingVertical: 6,
    textAlign: 'center',
    fontSize: 13.5,
    fontWeight: '700',
    color: LUMORA_COLORS.textHeading,
  },
});
