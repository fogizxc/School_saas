import React, { useEffect, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import {
  ActionButton,
  EnterpriseCard,
  KeyValueRow,
  PlatformSegmentBar,
  ScreenHeader,
  StatusNotice,
} from '../components/EnterpriseUi';
import { LUMORA_COLORS, LUMORA_RADIUS, LUMORA_TYPO } from '../config/theme';
import { useErp } from '../context/ErpContext';
import { erpApi } from '../services/api';

type AlertsTab = 'alerts' | 'ptm' | 'sync';

export function AlertsPtmScreen() {
  const { user, syncData, connectionState, serverBaseUrl, refreshAll, signOut } = useErp();
  const [segment, setSegment] = useState<AlertsTab>('alerts');

  const role = String(user?.user_type ?? 'student');
  const isParent = role === 'parent';
  const canUsePtm = ['parent', 'student', 'teacher', 'principal', 'school_owner'].includes(role);
  const canReplyPtm = ['teacher', 'principal', 'school_owner'].includes(role);

  const [children, setChildren] = useState<any[]>([]);
  const [teachers, setTeachers] = useState<any[]>([]);
  const [messages, setMessages] = useState<any[]>([]);
  const [slots, setSlots] = useState<any[]>([]);
  const [selectedChildId, setSelectedChildId] = useState<number | null>(null);
  const [selectedTeacherId, setSelectedTeacherId] = useState<number | null>(null);
  const [subject, setSubject] = useState('');
  const [body, setBody] = useState('');
  const [replyDrafts, setReplyDrafts] = useState<Record<number, string>>({});
  const [ptmNotice, setPtmNotice] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (!canUsePtm && segment === 'ptm') {
      setSegment('alerts');
    }
  }, [canUsePtm, segment]);

  useEffect(() => {
    if (segment !== 'ptm' || !canUsePtm) return;
    let mounted = true;
    const loadPtm = async () => {
      try {
        const [msgRes, slotRes, teacherRes] = await Promise.all([
          erpApi.ptmMessages().catch(() => null),
          erpApi.ptmSlots().catch(() => null),
          isParent ? erpApi.ptmTeachers().catch(() => null) : Promise.resolve(null),
        ]);
        if (!mounted) return;
        if (Array.isArray(msgRes?.data)) setMessages(msgRes.data);
        if (Array.isArray(slotRes?.data)) setSlots(slotRes.data);
        if (teacherRes?.data) {
          const ch = Array.isArray(teacherRes.data.children) ? teacherRes.data.children : [];
          const tch = Array.isArray(teacherRes.data.teachers) ? teacherRes.data.teachers : [];
          setChildren(ch);
          setTeachers(tch);
          if (ch.length > 0 && !selectedChildId) setSelectedChildId(ch[0].student_user_id);
          if (tch.length > 0 && !selectedTeacherId) setSelectedTeacherId(tch[0].id);
        }
      } catch {
        // Keep syncData fallback messages
      }
    };
    void loadPtm();
    return () => {
      mounted = false;
    };
  }, [segment, canUsePtm, isParent, syncData?.revision, selectedChildId, selectedTeacherId]);

  async function handleSendPtm() {
    if (!selectedChildId || !selectedTeacherId || subject.trim().length < 2 || body.trim().length < 2) {
      setPtmNotice('Select student, teacher, subject, and message.');
      return;
    }
    setSubmitting(true);
    setPtmNotice(null);
    try {
      const res = await erpApi.sendPtmMessage({
        student_id: selectedChildId,
        teacher_id: selectedTeacherId,
        subject: subject.trim(),
        message: body.trim(),
      });
      setPtmNotice(res?.message || 'Message delivered.');
      setSubject('');
      setBody('');
      await refreshAll(true);
      const latest = await erpApi.ptmMessages().catch(() => null);
      if (Array.isArray(latest?.data)) setMessages(latest.data);
    } catch (err: any) {
      setPtmNotice(err?.message || 'Unable to send PTM message.');
    } finally {
      setSubmitting(false);
    }
  }

  async function handleReply(msgId: number) {
    const replyText = (replyDrafts[msgId] || '').trim();
    if (replyText.length < 2) return;
    setSubmitting(true);
    try {
      await erpApi.replyPtmMessage(msgId, replyText);
      setReplyDrafts((prev) => ({ ...prev, [msgId]: '' }));
      setPtmNotice('Reply synchronized.');
      const latest = await erpApi.ptmMessages().catch(() => null);
      if (Array.isArray(latest?.data)) setMessages(latest.data);
      await refreshAll(true);
    } catch (err: any) {
      setPtmNotice(err?.message || 'Failed to send reply.');
    } finally {
      setSubmitting(false);
    }
  }

  async function handleBookSlot(slotId: number) {
    if (!selectedChildId) {
      setPtmNotice('Select child before booking a PTM slot.');
      return;
    }
    setSubmitting(true);
    try {
      const res = await erpApi.bookPtmSlot({ slot_id: slotId, student_id: selectedChildId });
      setPtmNotice(res?.message || 'Slot confirmed.');
      const latestSlots = await erpApi.ptmSlots().catch(() => null);
      if (Array.isArray(latestSlots?.data)) setSlots(latestSlots.data);
    } catch (err: any) {
      setPtmNotice(err?.message || 'Unable to book slot.');
    } finally {
      setSubmitting(false);
    }
  }

  const ptmRows = messages.length > 0 ? messages : syncData?.ptm_messages ?? [];
  const segmentItems: Array<{ key: AlertsTab; label: string }> = canUsePtm
    ? [
        { key: 'alerts', label: 'Alerts' },
        { key: 'ptm', label: 'PTM Chat' },
        { key: 'sync', label: 'Device & Sync' },
      ]
    : [
        { key: 'alerts', label: 'Alerts' },
        { key: 'sync', label: 'Device & Sync' },
      ];

  return (
    <ScrollView style={styles.page} contentContainerStyle={styles.content}>
      <ScreenHeader
        title={canUsePtm ? 'Notices, PTM & Sync' : 'Alerts & Real-Time Sync'}
        subtitle={user?.email ?? user?.username ?? 'Campus Account'}
        rightText={`Rev #${syncData?.revision ?? 0}`}
      />

      <PlatformSegmentBar selected={segment} onSelect={setSegment} items={segmentItems} />

      {segment === 'alerts' ? (
        <EnterpriseCard title="Live Broadcasts & Directives">
          {(syncData?.urgent_directives ?? []).map((d) => (
            <View key={`dir_${d.id}`} style={styles.alertRow}>
              <Text style={styles.badge}>Principal Directive</Text>
              <Text style={styles.rowTitle}>{d.title}</Text>
              <Text style={styles.rowBody}>{d.message}</Text>
            </View>
          ))}
          {(syncData?.recent_broadcasts ?? []).map((n) => (
            <View key={`not_${n.id}`} style={styles.rowItem}>
              <Text style={styles.rowTitle}>{n.title}</Text>
              <Text style={styles.rowBody}>{n.content}</Text>
            </View>
          ))}
          {(syncData?.urgent_directives?.length ?? 0) === 0 && (syncData?.recent_broadcasts?.length ?? 0) === 0 ? (
            <Text style={styles.rowBody}>No campus alerts posted yet.</Text>
          ) : null}
        </EnterpriseCard>
      ) : null}

      {segment === 'ptm' && canUsePtm ? (
        <View style={{ gap: 12 }}>
          <StatusNotice message={ptmNotice} tone="info" />

          {isParent ? (
            <EnterpriseCard title="Message Faculty">
              {children.length > 0 ? (
                <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                  {children.map((ch) => (
                    <Pressable
                      key={ch.student_user_id}
                      onPress={() => setSelectedChildId(ch.student_user_id)}
                      style={[styles.chip, selectedChildId === ch.student_user_id && styles.chipActive]}
                    >
                      <Text style={[styles.chipText, selectedChildId === ch.student_user_id && { color: LUMORA_COLORS.white }]}>
                        {ch.name}
                      </Text>
                    </Pressable>
                  ))}
                </ScrollView>
              ) : null}

              {teachers.length > 0 ? (
                <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                  {teachers.map((t) => (
                    <Pressable
                      key={t.id}
                      onPress={() => setSelectedTeacherId(t.id)}
                      style={[styles.chip, selectedTeacherId === t.id && styles.chipActive]}
                    >
                      <Text style={[styles.chipText, selectedTeacherId === t.id && { color: LUMORA_COLORS.white }]}>
                        {t.name}
                      </Text>
                    </Pressable>
                  ))}
                </ScrollView>
              ) : (
                <Text style={styles.rowBody}>No faculty assigned yet for this class.</Text>
              )}

              <TextInput
                style={styles.input}
                value={subject}
                onChangeText={setSubject}
                placeholder="Topic / Subject"
                placeholderTextColor={LUMORA_COLORS.textMuted}
              />
              <TextInput
                style={[styles.input, { minHeight: 72, textAlignVertical: 'top', paddingTop: 10 }]}
                multiline
                value={body}
                onChangeText={setBody}
                placeholder="Write a brief message to faculty..."
                placeholderTextColor={LUMORA_COLORS.textMuted}
              />
              <ActionButton label="Send Message" icon="paper-plane-outline" onPress={() => void handleSendPtm()} loading={submitting} />
            </EnterpriseCard>
          ) : null}

          {isParent && slots.length > 0 ? (
            <EnterpriseCard title="Open PTM Consultation Slots">
              {slots.slice(0, 6).map((sl) => (
                <View key={sl.id} style={styles.slotRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.rowTitle}>{sl.teacher?.name ?? 'Teacher'}</Text>
                    <Text style={[styles.rowBody, LUMORA_TYPO.tabular]}>
                      {String(sl.meeting_date).slice(0, 10)} • {sl.start_time}–{sl.end_time} ({sl.mode})
                    </Text>
                  </View>
                  {sl.status === 'open' ? (
                    <Pressable onPress={() => void handleBookSlot(sl.id)} style={styles.bookBtn}>
                      <Text style={styles.actionText}>Book</Text>
                    </Pressable>
                  ) : (
                    <Text style={styles.badge}>Booked</Text>
                  )}
                </View>
              ))}
            </EnterpriseCard>
          ) : null}

          <EnterpriseCard title="Parent-Teacher Threads">
            {ptmRows.length === 0 ? (
              <Text style={styles.rowBody}>No PTM messages yet.</Text>
            ) : (
              ptmRows.map((m) => (
                <View key={m.id} style={styles.rowItem}>
                  <Text style={styles.rowTitle}>{m.subject || 'Parent-Teacher Message'}</Text>
                  <Text style={styles.rowBody}>{m.message}</Text>
                  {m.reply ? (
                    <Text style={styles.replyText}>Reply: {m.reply}</Text>
                  ) : canReplyPtm ? (
                    <View style={styles.replyRow}>
                      <TextInput
                        style={[styles.input, { flex: 1, minHeight: 38 }]}
                        value={replyDrafts[m.id] ?? ''}
                        onChangeText={(txt) => setReplyDrafts((prev) => ({ ...prev, [m.id]: txt }))}
                        placeholder="Write reply..."
                        placeholderTextColor={LUMORA_COLORS.textMuted}
                      />
                      <Pressable onPress={() => void handleReply(m.id)} style={styles.bookBtn}>
                        {submitting ? <ActivityIndicator size="small" color={LUMORA_COLORS.white} /> : <Text style={styles.actionText}>Reply</Text>}
                      </Pressable>
                    </View>
                  ) : null}
                </View>
              ))
            )}
          </EnterpriseCard>
        </View>
      ) : null}

      {segment === 'sync' ? (
        <EnterpriseCard title="Real-Time Connection & Diagnostics">
          <KeyValueRow label="API Server" value={serverBaseUrl} isFirst />
          <KeyValueRow label="Transport State" value={connectionState.toUpperCase()} />
          <KeyValueRow label="Current Revision" value={`#${syncData?.revision ?? 0}`} />
          <KeyValueRow label="Last Synced" value={syncData?.synced_at ?? 'Pending'} />
          <KeyValueRow label="Credential Vault" value={erpApi.getToken() ? 'Hardware Keystore' : 'None'} />
          <Text style={styles.tokenNote}>
            WebSocket Channels: {(syncData?.realtime?.channels ?? []).join(', ') || 'None'}
          </Text>
          <View style={{ flexDirection: 'row', gap: 10, marginTop: 4 }}>
            <ActionButton label="Force Sync Now" variant="navy" onPress={() => void refreshAll(true)} style={{ flex: 1 }} />
            <ActionButton label="Sign Out" variant="primary" onPress={() => void signOut()} style={{ flex: 1 }} />
          </View>
        </EnterpriseCard>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  content: { paddingBottom: 24, gap: 12 },
  alertRow: {
    backgroundColor: LUMORA_COLORS.cream,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.champagne,
    padding: 10,
    gap: 4,
  },
  badge: { fontSize: 11, fontWeight: '700', color: LUMORA_COLORS.burgundyDark },
  rowItem: { paddingTop: 8, borderTopWidth: 1, borderTopColor: LUMORA_COLORS.borderSubtle, gap: 4 },
  rowTitle: { fontSize: 13.5, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  rowBody: { fontSize: 12.5, color: LUMORA_COLORS.textBody, lineHeight: 17 },
  replyText: { fontSize: 12.5, fontWeight: '600', color: LUMORA_COLORS.success, marginTop: 2 },
  chip: {
    paddingHorizontal: 11,
    paddingVertical: 6,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.creamSurface,
    marginRight: 8,
  },
  chipActive: { backgroundColor: LUMORA_COLORS.navyBrand, borderColor: LUMORA_COLORS.navyBrand },
  chipText: { fontSize: 12, fontWeight: '600', color: LUMORA_COLORS.textHeading },
  input: {
    minHeight: 40,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    borderRadius: LUMORA_RADIUS.md,
    backgroundColor: LUMORA_COLORS.creamSurface,
    paddingHorizontal: 10,
    fontSize: 13,
    color: LUMORA_COLORS.textHeading,
  },
  slotRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingTop: 8,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
  },
  bookBtn: {
    backgroundColor: LUMORA_COLORS.navyBrand,
    borderRadius: LUMORA_RADIUS.sm,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  replyRow: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 4 },
  actionText: { color: LUMORA_COLORS.white, fontSize: 12.5, fontWeight: '700' },
  tokenNote: { fontSize: 11.5, color: LUMORA_COLORS.textMuted, marginTop: 2 },
});
