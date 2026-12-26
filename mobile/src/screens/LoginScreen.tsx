import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Linking,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { LUMORA_COLORS, LUMORA_RADIUS } from '../config/theme';
import { useErp } from '../context/ErpContext';
import { erpApi } from '../services/api';

export function LoginScreen() {
  const { signIn, verifyMfa, serverBaseUrl, setServerBaseUrl } = useErp();

  const [login, setLogin] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [mfaChallenge, setMfaChallenge] = useState<string | null>(null);
  const [mfaCode, setMfaCode] = useState('');
  const [showEndpointEditor, setShowEndpointEditor] = useState(false);
  const [endpointDraft, setEndpointDraft] = useState(serverBaseUrl);
  const [serverOnline, setServerOnline] = useState<boolean | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  useEffect(() => {
    setEndpointDraft(serverBaseUrl);
    let mounted = true;
    erpApi
      .status()
      .then((res) => {
        if (mounted) setServerOnline(Boolean(res.ok && res.database_connected));
      })
      .catch(() => {
        if (mounted) setServerOnline(false);
      });
    return () => {
      mounted = false;
    };
  }, [serverBaseUrl]);

  async function handleSignIn() {
    if (!login.trim() || !password) {
      setErrorMsg('Enter your registered email, admission number, or phone and password.');
      return;
    }
    setSubmitting(true);
    setErrorMsg(null);
    try {
      const res = await signIn(login.trim(), password);
      if (res.mfaRequired && res.challengeToken) {
        setMfaChallenge(res.challengeToken);
      }
    } catch (err: any) {
      setErrorMsg(err?.message || 'Unable to sign in. Check credentials and server URL.');
    } finally {
      setSubmitting(false);
    }
  }

  async function handleMfaSubmit() {
    if (!mfaChallenge || mfaCode.trim().length !== 6) {
      setErrorMsg('Enter the 6-digit authenticator code.');
      return;
    }
    setSubmitting(true);
    setErrorMsg(null);
    try {
      await verifyMfa(mfaChallenge, mfaCode.trim());
    } catch (err: any) {
      setErrorMsg(err?.message || 'Invalid MFA verification code.');
    } finally {
      setSubmitting(false);
    }
  }

  async function handleSaveServerUrl() {
    await setServerBaseUrl(endpointDraft);
    setShowEndpointEditor(false);
  }

  return (
    <SafeAreaView style={styles.safeArea}>
      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView contentContainerStyle={styles.container} keyboardShouldPersistTaps="handled">
          <View style={styles.header}>
            <View style={styles.emblem}>
              <Ionicons name="school" size={26} color={LUMORA_COLORS.champagneLight} />
            </View>
            <View style={styles.sessionBadge}>
              <Ionicons name="checkmark-circle" size={13} color={LUMORA_COLORS.burgundyDark} />
              <Text style={styles.sessionBadgeText}>SESSION 2026–2027</Text>
            </View>
            <Text style={styles.brandTitle}>Lumora School ERP</Text>
            <Text style={styles.brandSub}>Unified Multi-Campus Portal • iOS, Android &amp; Web</Text>
          </View>

          <View style={styles.card}>
            <Text style={styles.cardTitle}>
              {mfaChallenge ? 'Two-Factor Verification' : 'Institutional Sign In'}
            </Text>
            <Text style={styles.cardSub}>
              {mfaChallenge
                ? 'Enter the 6-digit verification code from your authenticator app.'
                : 'Parents, Students, Teachers, Principal, Accountant, and Staff portals.'}
            </Text>

            {errorMsg ? (
              <View style={styles.errorBanner}>
                <Ionicons name="alert-circle" size={16} color={LUMORA_COLORS.danger} />
                <Text style={styles.errorText}>{errorMsg}</Text>
              </View>
            ) : null}

            {!mfaChallenge ? (
              <>
                <View style={styles.fieldGroup}>
                  <Text style={styles.label}>Email, Admission No, or Registered Phone</Text>
                  <View style={styles.passwordWrap}>
                    <Ionicons name="card-outline" size={17} color={LUMORA_COLORS.textMuted} style={{ marginLeft: 12 }} />
                    <TextInput
                      style={[styles.input, { flex: 1, borderWidth: 0, backgroundColor: 'transparent', paddingLeft: 8 }]}
                      value={login}
                      onChangeText={setLogin}
                      autoCapitalize="none"
                      keyboardType="email-address"
                      placeholder="parent@school.edu or LPS-2026-001"
                      placeholderTextColor={LUMORA_COLORS.textMuted}
                    />
                  </View>
                </View>

                <View style={styles.fieldGroup}>
                  <Text style={styles.label}>Password</Text>
                  <View style={styles.passwordWrap}>
                    <Ionicons name="lock-closed-outline" size={17} color={LUMORA_COLORS.textMuted} style={{ marginLeft: 12 }} />
                    <TextInput
                      style={[styles.input, { flex: 1, borderWidth: 0, backgroundColor: 'transparent', paddingLeft: 8 }]}
                      value={password}
                      onChangeText={setPassword}
                      secureTextEntry={!showPassword}
                      placeholder="Enter your password"
                      placeholderTextColor={LUMORA_COLORS.textMuted}
                    />
                    <Pressable onPress={() => setShowPassword((v) => !v)} style={styles.eyeBtn}>
                      <Ionicons
                        name={showPassword ? 'eye-off-outline' : 'eye-outline'}
                        size={18}
                        color={LUMORA_COLORS.navy}
                      />
                    </Pressable>
                  </View>
                </View>

                <Pressable
                  onPress={() => void Linking.openURL(`${erpApi.getWebOrigin()}/password/reset`)}
                  style={styles.forgotLink}
                >
                  <Text style={styles.forgotText}>Reset Password via Email or WhatsApp OTP</Text>
                </Pressable>

                <Pressable
                  onPress={handleSignIn}
                  disabled={submitting}
                  style={({ pressed }) => [styles.primaryBtn, pressed && { opacity: 0.9 }]}
                >
                  {submitting ? (
                    <ActivityIndicator color={LUMORA_COLORS.white} />
                  ) : (
                    <Text style={styles.primaryBtnText}>Sign In</Text>
                  )}
                </Pressable>
              </>
            ) : (
              <>
                <View style={styles.fieldGroup}>
                  <Text style={styles.label}>6-Digit Security Code</Text>
                  <TextInput
                    style={[styles.input, { textAlign: 'center', letterSpacing: 4, fontSize: 18 }]}
                    value={mfaCode}
                    onChangeText={setMfaCode}
                    keyboardType="number-pad"
                    maxLength={6}
                    placeholder="000000"
                    placeholderTextColor={LUMORA_COLORS.textMuted}
                  />
                </View>
                <Pressable onPress={handleMfaSubmit} disabled={submitting} style={styles.primaryBtn}>
                  {submitting ? (
                    <ActivityIndicator color={LUMORA_COLORS.white} />
                  ) : (
                    <Text style={styles.primaryBtnText}>Verify & Continue</Text>
                  )}
                </Pressable>
                <Pressable onPress={() => setMfaChallenge(null)} style={styles.forgotLink}>
                  <Text style={styles.forgotText}>Back to Sign In</Text>
                </Pressable>
              </>
            )}

            <View style={styles.securityFooter}>
              <Ionicons name="shield-checkmark-outline" size={14} color={LUMORA_COLORS.textMuted} />
              <Text style={styles.securityNote}>Token-secured session with real-time campus sync</Text>
            </View>
          </View>

          <View style={styles.footer}>
            <Pressable
              onPress={() => setShowEndpointEditor((v) => !v)}
              style={styles.statusPill}
            >
              <View
                style={[
                  styles.dot,
                  {
                    backgroundColor:
                      serverOnline === true
                        ? LUMORA_COLORS.success
                        : serverOnline === false
                          ? LUMORA_COLORS.danger
                          : LUMORA_COLORS.champagne,
                  },
                ]}
              />
              <Text style={styles.statusText}>
                {serverOnline === true
                  ? 'API Connected • Server Settings'
                  : serverOnline === false
                    ? 'Backend Unreachable • Configure Server URL'
                    : 'Checking Campus API...'}
              </Text>
            </Pressable>

            {showEndpointEditor ? (
              <View style={styles.endpointBox}>
                <Text style={styles.label}>Campus API URL (`/api/v1`)</Text>
                <TextInput
                  style={styles.input}
                  value={endpointDraft}
                  onChangeText={setEndpointDraft}
                  autoCapitalize="none"
                  placeholder="https://campus.yourdomain.com/api/v1"
                  placeholderTextColor={LUMORA_COLORS.textMuted}
                />
                <Pressable onPress={handleSaveServerUrl} style={[styles.primaryBtn, { marginTop: 8 }]}>
                  <Text style={styles.primaryBtnText}>Save Endpoint</Text>
                </Pressable>
              </View>
            ) : null}

            <Text style={styles.versionText}>Lumora Multi-Campus ERP</Text>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  container: { flexGrow: 1, justifyContent: 'space-between', padding: 18 },
  header: { alignItems: 'center', marginTop: 12, marginBottom: 16 },
  emblem: {
    width: 58,
    height: 58,
    borderRadius: 14,
    backgroundColor: LUMORA_COLORS.navyBrand,
    borderWidth: 2,
    borderColor: LUMORA_COLORS.champagne,
    alignItems: 'center',
    justifyContent: 'center',
  },
  sessionBadge: {
    marginTop: 10,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: LUMORA_COLORS.cream,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.champagne,
    borderRadius: LUMORA_RADIUS.pill,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  sessionBadgeText: { fontSize: 10.5, fontWeight: '700', color: LUMORA_COLORS.textHeading, letterSpacing: 0.4 },
  brandTitle: { fontSize: 21, fontWeight: '700', color: LUMORA_COLORS.textHeading, marginTop: 8 },
  brandSub: { fontSize: 12.5, color: LUMORA_COLORS.textMuted, marginTop: 2 },
  card: {
    backgroundColor: LUMORA_COLORS.white,
    borderRadius: LUMORA_RADIUS.lg,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    padding: 18,
    gap: 12,
  },
  cardTitle: { fontSize: 17, fontWeight: '700', color: LUMORA_COLORS.textHeading },
  cardSub: { fontSize: 12.5, color: LUMORA_COLORS.textMuted, lineHeight: 18 },
  errorBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: LUMORA_COLORS.dangerBg,
    borderWidth: 1,
    borderColor: '#FECACA',
    borderRadius: LUMORA_RADIUS.sm,
    padding: 10,
  },
  errorText: { flex: 1, color: LUMORA_COLORS.danger, fontSize: 12.5, fontWeight: '600' },
  fieldGroup: { gap: 5 },
  label: { fontSize: 12, fontWeight: '600', color: LUMORA_COLORS.textHeading },
  input: {
    minHeight: 48,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.creamSurface,
    paddingHorizontal: 12,
    fontSize: 14,
    color: LUMORA_COLORS.textHeading,
  },
  passwordWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    backgroundColor: LUMORA_COLORS.creamSurface,
    paddingRight: 4,
  },
  eyeBtn: { paddingHorizontal: 10, paddingVertical: 10 },
  forgotLink: { paddingVertical: 2 },
  forgotText: { color: LUMORA_COLORS.burgundyDark, fontSize: 12.5, fontWeight: '600' },
  primaryBtn: {
    minHeight: 46,
    borderRadius: LUMORA_RADIUS.md,
    backgroundColor: LUMORA_COLORS.navyBrand,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 16,
  },
  primaryBtnText: { color: LUMORA_COLORS.white, fontSize: 14.5, fontWeight: '700' },
  securityFooter: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: LUMORA_COLORS.borderSubtle,
  },
  securityNote: { fontSize: 11.5, color: LUMORA_COLORS.textMuted },
  footer: { alignItems: 'center', marginTop: 18, gap: 10 },
  statusPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: LUMORA_COLORS.white,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    borderRadius: LUMORA_RADIUS.md,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  dot: { width: 8, height: 8, borderRadius: 99 },
  statusText: { fontSize: 12, fontWeight: '600', color: LUMORA_COLORS.textHeading },
  endpointBox: {
    width: '100%',
    backgroundColor: LUMORA_COLORS.white,
    borderRadius: LUMORA_RADIUS.md,
    borderWidth: 1,
    borderColor: LUMORA_COLORS.border,
    padding: 12,
    gap: 6,
  },
  versionText: { fontSize: 11, color: LUMORA_COLORS.textMuted },
});
