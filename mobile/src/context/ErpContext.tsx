import React, { createContext, useCallback, useContext, useEffect, useRef, useState } from 'react';
import { AppState } from 'react-native';
import { erpApi } from '../services/api';
import { ConnectionState, ReverbRealtimeClient } from '../services/realtime';
import type { ErpUser, RealtimeFrameEvent, SyncPayload } from '../types/erp';

interface ErpContextValue {
  booting: boolean;
  user: ErpUser | null;
  dashboardData: any;
  syncData: SyncPayload | null;
  connectionState: ConnectionState;
  lastEvent: RealtimeFrameEvent | null;
  serverBaseUrl: string;
  setServerBaseUrl: (url: string) => Promise<void>;
  signIn: (login: string, password: string) => Promise<{ mfaRequired?: boolean; challengeToken?: string }>;
  verifyMfa: (challengeToken: string, code: string) => Promise<void>;
  signOut: () => Promise<void>;
  refreshAll: (full?: boolean) => Promise<void>;
}

const ErpContext = createContext<ErpContextValue | null>(null);

export function ErpProvider({ children }: { children: React.ReactNode }) {
  const [booting, setBooting] = useState(true);
  const [user, setUser] = useState<ErpUser | null>(null);
  const [dashboardData, setDashboardData] = useState<any>(null);
  const [syncData, setSyncData] = useState<SyncPayload | null>(null);
  const [connectionState, setConnectionState] = useState<ConnectionState>('disconnected');
  const [lastEvent, setLastEvent] = useState<RealtimeFrameEvent | null>(null);
  const [serverBaseUrl, setServerBaseUrlState] = useState(erpApi.getBaseUrl());

  const cursorRef = useRef<string | null>(null);
  const realtimeRef = useRef<ReverbRealtimeClient | null>(null);
  const pollingRef = useRef<ReturnType<typeof setInterval> | null>(null);
  const userRef = useRef<ErpUser | null>(null);

  useEffect(() => {
    userRef.current = user;
  }, [user]);

  const refreshAll = useCallback(async (full = false) => {
    const activeUser = userRef.current;
    if (!activeUser) return;

    const [syncRes, dashRes] = await Promise.all([
      erpApi.sync(full ? null : cursorRef.current).catch(() => null),
      erpApi.roleDashboard(activeUser.user_type).catch(() => null),
    ]);

    if (syncRes) {
      setSyncData((prev) => ({
        ...syncRes,
        recent_broadcasts: syncRes.recent_broadcasts.length > 0 || !prev ? syncRes.recent_broadcasts : prev.recent_broadcasts,
      }));
      cursorRef.current = syncRes.sync_cursor;
    }
    if (dashRes) {
      setDashboardData(dashRes.data ?? dashRes);
    }
  }, []);

  const connectRealtime = useCallback(async (currentUser: ErpUser) => {
    if (!realtimeRef.current) {
      realtimeRef.current = new ReverbRealtimeClient(
        () => erpApi.getToken(),
        (state) => setConnectionState(state),
        (evt) => {
          setLastEvent(evt);
          // Millisecond update trigger: pull fresh role state immediately
          void refreshAll(true);
        },
      );
    }

    try {
      const syncRes = await erpApi.sync(null);
      setSyncData(syncRes);
      cursorRef.current = syncRes.sync_cursor;
      const dashRes = await erpApi.roleDashboard(currentUser.user_type).catch(() => null);
      if (dashRes) {
        setDashboardData(dashRes.data ?? dashRes);
      }

      if (syncRes.realtime) {
        realtimeRef.current.connect(syncRes.realtime);
      }
    } catch {
      setConnectionState('polling');
    }
  }, [refreshAll]);

  // Background delta fallback when WebSocket server is unavailable in local dev
  useEffect(() => {
    if (pollingRef.current) {
      clearInterval(pollingRef.current);
      pollingRef.current = null;
    }
    if (user && connectionState === 'polling') {
      pollingRef.current = setInterval(() => {
        void refreshAll(true);
      }, 4000);
    }
    return () => {
      if (pollingRef.current) clearInterval(pollingRef.current);
    };
  }, [user, connectionState, refreshAll]);

  // Re-sync instantly whenever device resumes from background
  useEffect(() => {
    const sub = AppState.addEventListener('change', (state) => {
      if (state === 'active' && userRef.current) {
        void refreshAll(true);
      }
    });
    return () => sub.remove();
  }, [refreshAll]);

  useEffect(() => {
    let mounted = true;
    (async () => {
      try {
        const hydrated = await erpApi.hydrate();
        if (!mounted) return;
        setServerBaseUrlState(hydrated.baseUrl);
        if (hydrated.token) {
          const meRes = await erpApi.me();
          if (!mounted) return;
          setUser(meRes.user);
          await connectRealtime(meRes.user);
        }
      } catch {
        await erpApi.setSession(null, null);
      } finally {
        if (mounted) setBooting(false);
      }
    })();

    return () => {
      mounted = false;
      realtimeRef.current?.disconnect();
    };
  }, [connectRealtime]);

  const setServerBaseUrl = useCallback(async (url: string) => {
    await erpApi.setBaseUrl(url);
    setServerBaseUrlState(erpApi.getBaseUrl());
  }, []);

  const signIn = useCallback(async (login: string, password: string) => {
    const res = await erpApi.login(login, password);
    if (res.mfa_required && res.challenge_token) {
      return { mfaRequired: true, challengeToken: res.challenge_token };
    }
    if (res.user) {
      setUser(res.user);
      await connectRealtime(res.user);
    }
    return {};
  }, [connectRealtime]);

  const verifyMfa = useCallback(async (challengeToken: string, code: string) => {
    const res = await erpApi.verifyMfa(challengeToken, code);
    if (res.user) {
      setUser(res.user);
      await connectRealtime(res.user);
    }
  }, [connectRealtime]);

  const signOut = useCallback(async () => {
    realtimeRef.current?.disconnect();
    await erpApi.logout();
    setUser(null);
    setSyncData(null);
    setDashboardData(null);
    cursorRef.current = null;
  }, []);

  return (
    <ErpContext.Provider
      value={{
        booting,
        user,
        dashboardData,
        syncData,
        connectionState,
        lastEvent,
        serverBaseUrl,
        setServerBaseUrl,
        signIn,
        verifyMfa,
        signOut,
        refreshAll,
      }}
    >
      {children}
    </ErpContext.Provider>
  );
}

export function useErp(): ErpContextValue {
  const ctx = useContext(ErpContext);
  if (!ctx) throw new Error('useErp must be used inside ErpProvider');
  return ctx;
}
