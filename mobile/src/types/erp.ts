export type UserRole =
  | 'software_owner'
  | 'super_admin'
  | 'school_owner'
  | 'principal'
  | 'account_manager'
  | 'accountant'
  | 'teacher'
  | 'librarian'
  | 'parent'
  | 'student';

export interface ErpUser {
  id: number;
  name: string;
  email: string | null;
  username: string | null;
  phone?: string | null;
  user_type: UserRole | string;
  school_id: number | null;
  photo?: string | null;
  code?: string | null;
}

export interface RealtimeConfig {
  enabled: boolean;
  driver: string;
  app_key: string | null;
  host: string;
  port: number;
  scheme: string;
  use_tls: boolean;
  ws_url: string | null;
  auth_endpoint: string;
  sync_endpoint: string;
  channels: string[];
  revision: number;
  server_timestamp: string;
}

export interface NoticeItem {
  id: number;
  title: string;
  content: string;
  updated_at: string;
}

export interface DirectiveItem {
  id: number;
  title: string;
  message: string;
  priority: string;
  audience: string;
  updated_at: string;
}

export interface MarkItem {
  id: number;
  student_id: number;
  tex1: number | null;
  exm: number | null;
  updated_at: string;
  subject?: { id: number; name: string } | null;
  exam?: { id: number; name: string } | null;
  grade?: { id: number; name: string } | null;
}

export interface PtmMessageItem {
  id: number;
  parent_id: number;
  teacher_id: number;
  student_id: number | null;
  subject: string | null;
  message: string;
  reply: string | null;
  status: string;
  updated_at: string;
}

export interface SyncPayload {
  ok: boolean;
  synced_at: string;
  sync_cursor: string;
  revision: number;
  current_session: string;
  changes_count: number;
  recent_broadcasts: NoticeItem[];
  urgent_directives: DirectiveItem[];
  attendance_summary: {
    present: number;
    absent: number;
    excused: number;
    rate: number | null;
  };
  recent_marks: MarkItem[];
  fee_summary: {
    total_due: number;
    total_paid: number;
    unpaid_count: number;
  };
  ptm_messages: PtmMessageItem[];
  library_pending: number;
  realtime: RealtimeConfig;
}

export interface RealtimeFrameEvent {
  domain: string;
  action: string;
  entity_id?: number | null;
  school_id?: number | null;
  revision?: number;
  timestamp_ms?: number;
  meta?: Record<string, unknown>;
}
