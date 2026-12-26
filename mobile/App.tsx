import React, { useEffect, useState } from 'react';
import { ActivityIndicator, BackHandler, Platform, Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { StatusBar } from 'expo-status-bar';
import { LUMORA_COLORS, LUMORA_RADIUS } from './src/config/theme';
import { ErpProvider, useErp } from './src/context/ErpContext';
import { LoginScreen } from './src/screens/LoginScreen';
import { HomeDashboardScreen } from './src/screens/HomeDashboardScreen';
import { AcademicPassScreen } from './src/screens/AcademicPassScreen';
import { TeacherPanelScreen } from './src/screens/TeacherPanelScreen';
import { AccountantPanelScreen } from './src/screens/AccountantPanelScreen';
import { LibrarianPanelScreen } from './src/screens/LibrarianPanelScreen';
import { PrincipalPanelScreen } from './src/screens/PrincipalPanelScreen';
import { SchoolOwnerPanelScreen } from './src/screens/SchoolOwnerPanelScreen';
import { AccountManagerPanelScreen } from './src/screens/AccountManagerPanelScreen';
import { SoftwareOwnerPanelScreen } from './src/screens/SoftwareOwnerPanelScreen';
import { FeesLedgerScreen } from './src/screens/FeesLedgerScreen';
import { AlertsPtmScreen } from './src/screens/AlertsPtmScreen';

export type TabKey = 'home' | 'workspace' | 'fees' | 'alerts';

const IS_IOS = Platform.OS === 'ios';

function getWorkspaceMeta(role: string, active: boolean): { label: string; icon: keyof typeof Ionicons.glyphMap } {
  switch (role) {
    case 'teacher':
      return { label: 'Class Desk', icon: active ? 'easel' : 'easel-outline' };
    case 'accountant':
      return { label: 'Bursar', icon: active ? 'calculator' : 'calculator-outline' };
    case 'librarian':
      return { label: 'Library', icon: active ? 'library' : 'library-outline' };
    case 'principal':
      return { label: 'Principal', icon: active ? 'ribbon' : 'ribbon-outline' };
    case 'school_owner':
      return { label: 'Chancellor', icon: active ? 'shield-checkmark' : 'shield-checkmark-outline' };
    case 'account_manager':
      return { label: 'Admissions', icon: active ? 'person-add' : 'person-add-outline' };
    case 'software_owner':
    case 'super_admin':
      return { label: 'Fleet SaaS', icon: active ? 'server' : 'server-outline' };
    default:
      return { label: 'Academics', icon: active ? 'school' : 'school-outline' };
  }
}

function renderWorkspaceByRole(role: string) {
  switch (role) {
    case 'teacher':
      return <TeacherPanelScreen />;
    case 'accountant':
      return <AccountantPanelScreen />;
    case 'librarian':
      return <LibrarianPanelScreen />;
    case 'principal':
      return <PrincipalPanelScreen />;
    case 'school_owner':
      return <SchoolOwnerPanelScreen />;
    case 'account_manager':
      return <AccountManagerPanelScreen />;
    case 'software_owner':
    case 'super_admin':
      return <SoftwareOwnerPanelScreen />;
    default:
      return <AcademicPassScreen />;
  }
}

function AppShell() {
  const { booting, user } = useErp();
  const [activeTab, setActiveTab] = useState<TabKey>('home');

  useEffect(() => {
    setActiveTab('home');
  }, [user?.id]);

  useEffect(() => {
    const sub = BackHandler.addEventListener('hardwareBackPress', () => {
      if (activeTab !== 'home') {
        setActiveTab('home');
        return true;
      }
      return false;
    });
    return () => sub.remove();
  }, [activeTab]);

  if (booting) {
    return (
      <SafeAreaView style={styles.loader}>
        <StatusBar style="dark" />
        <ActivityIndicator size="large" color={LUMORA_COLORS.navyBrand} />
        <Text style={styles.loaderText}>Connecting to Lumora School ERP...</Text>
      </SafeAreaView>
    );
  }

  if (!user) {
    return (
      <>
        <StatusBar style="light" />
        <LoginScreen />
      </>
    );
  }

  const role = String(user.user_type || 'student');
  const wsMeta = getWorkspaceMeta(role, activeTab === 'workspace');
  const isOwnerOrSaas = ['school_owner', 'software_owner', 'super_admin'].includes(role);
  const canUsePtm = ['parent', 'student', 'teacher', 'principal', 'school_owner'].includes(role);

  const tabs: Array<{ key: TabKey; label: string; icon: keyof typeof Ionicons.glyphMap }> = [
    { key: 'home', label: 'Home', icon: activeTab === 'home' ? 'home' : 'home-outline' },
    { key: 'workspace', label: wsMeta.label, icon: wsMeta.icon },
    {
      key: 'fees',
      label: isOwnerOrSaas ? 'Commissions' : 'Fees',
      icon: activeTab === 'fees' ? (isOwnerOrSaas ? 'cash' : 'wallet') : isOwnerOrSaas ? 'cash-outline' : 'wallet-outline',
    },
    {
      key: 'alerts',
      label: canUsePtm ? 'PTM & Sync' : 'Alerts & Sync',
      icon:
        activeTab === 'alerts'
          ? canUsePtm
            ? 'chatbubbles'
            : 'notifications'
          : canUsePtm
            ? 'chatbubbles-outline'
            : 'notifications-outline',
    },
  ];

  const useLightTop = IS_IOS;

  return (
    <SafeAreaView style={[styles.shell, useLightTop ? styles.shellIos : styles.shellAndroid]} edges={['top', 'bottom']}>
      <StatusBar style={useLightTop ? 'dark' : 'light'} />
      <View style={styles.body}>
        {activeTab === 'home' ? <HomeDashboardScreen onNavigateTab={setActiveTab} /> : null}
        {activeTab === 'workspace' ? renderWorkspaceByRole(role) : null}
        {activeTab === 'fees' ? <FeesLedgerScreen /> : null}
        {activeTab === 'alerts' ? <AlertsPtmScreen /> : null}
      </View>

      <View style={[styles.bottomNav, IS_IOS ? styles.bottomNavIos : styles.bottomNavAndroid]}>
        {tabs.map((tab) => {
          const active = activeTab === tab.key;
          const activeTint = IS_IOS ? LUMORA_COLORS.navyBrand : LUMORA_COLORS.burgundyDark;
          return (
            <Pressable
              key={tab.key}
              onPress={() => setActiveTab(tab.key)}
              android_ripple={{ color: 'rgba(16,34,61,0.08)', borderless: true }}
              style={styles.navBtn}
              accessibilityRole="tab"
              accessibilityState={{ selected: active }}
            >
              <View style={[!IS_IOS && styles.materialIndicator, !IS_IOS && active && styles.materialIndicatorActive]}>
                <Ionicons
                  name={tab.icon}
                  size={20}
                  color={active ? activeTint : LUMORA_COLORS.textMuted}
                />
              </View>
              <Text
                numberOfLines={1}
                style={[styles.navLabel, active && { color: activeTint, fontWeight: '700' }]}
              >
                {tab.label}
              </Text>
            </Pressable>
          );
        })}
      </View>
    </SafeAreaView>
  );
}

export default function App() {
  return (
    <SafeAreaProvider>
      <ErpProvider>
        <AppShell />
      </ErpProvider>
    </SafeAreaProvider>
  );
}

const styles = StyleSheet.create({
  loader: {
    flex: 1,
    backgroundColor: LUMORA_COLORS.creamLight,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 10,
  },
  loaderText: { color: LUMORA_COLORS.textHeading, fontSize: 13.5, fontWeight: '700' },
  shell: { flex: 1 },
  shellIos: { backgroundColor: LUMORA_COLORS.creamLight },
  shellAndroid: { backgroundColor: LUMORA_COLORS.navyBrand },
  body: { flex: 1, backgroundColor: LUMORA_COLORS.creamLight },
  bottomNav: {
    flexDirection: 'row',
    backgroundColor: LUMORA_COLORS.white,
    borderTopWidth: 1,
  },
  bottomNavIos: {
    borderTopColor: LUMORA_COLORS.borderSubtle,
    paddingTop: 6,
    paddingBottom: 4,
  },
  bottomNavAndroid: {
    borderTopColor: LUMORA_COLORS.border,
    paddingTop: 6,
    paddingBottom: 6,
  },
  navBtn: { flex: 1, alignItems: 'center', justifyContent: 'center', minHeight: IS_IOS ? 46 : 54, gap: 3 },
  materialIndicator: {
    width: 56,
    height: 30,
    borderRadius: LUMORA_RADIUS.pill,
    alignItems: 'center',
    justifyContent: 'center',
  },
  materialIndicatorActive: {
    backgroundColor: 'rgba(78, 13, 27, 0.12)',
  },
  navLabel: { fontSize: 11, fontWeight: '600', color: LUMORA_COLORS.textMuted },
});
