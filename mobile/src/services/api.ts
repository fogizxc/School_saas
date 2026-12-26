import { Platform } from 'react-native';
import * as SecureStore from 'expo-secure-store';
import type { ErpUser, RealtimeConfig, SyncPayload } from '../types/erp';

const TOKEN_KEY = 'lumora_api_token';
const SCHOOL_ID_KEY = 'lumora_school_id';
const BASE_URL_KEY = 'lumora_api_base_url';

function defaultBaseUrl(): string {
  const envUrl = process.env.EXPO_PUBLIC_API_URL;
  if (envUrl && envUrl.trim()) {
    return envUrl.replace(/\/+$/, '');
  }
  // Android emulator routes host loopback via 10.0.2.2; iOS simulator & physical dev default to localhost
  return Platform.OS === 'android'
    ? 'http://10.0.2.2:8000/api/v1'
    : 'http://127.0.0.1:8000/api/v1';
}

export class ErpApiClient {
  private token: string | null = null;
  private schoolId: number | null = null;
  private baseUrl: string = defaultBaseUrl();

  async hydrate(): Promise<{ token: string | null; schoolId: number | null; baseUrl: string }> {
    const [storedToken, storedSchoolId, storedBaseUrl] = await Promise.all([
      SecureStore.getItemAsync(TOKEN_KEY),
      SecureStore.getItemAsync(SCHOOL_ID_KEY),
      SecureStore.getItemAsync(BASE_URL_KEY),
    ]);
    this.token = storedToken;
    this.schoolId = storedSchoolId ? Number(storedSchoolId) : null;
    if (storedBaseUrl) {
      this.baseUrl = storedBaseUrl.replace(/\/+$/, '');
    }
    return { token: this.token, schoolId: this.schoolId, baseUrl: this.baseUrl };
  }

  getBaseUrl(): string {
    return this.baseUrl;
  }

  getWebOrigin(): string {
    return this.baseUrl.replace(/\/api\/v1\/?$/, '');
  }

  getToken(): string | null {
    return this.token;
  }

  async setBaseUrl(url: string): Promise<void> {
    const normalized = url.trim().replace(/\/+$/, '');
    this.baseUrl = normalized || defaultBaseUrl();
    if (normalized) {
      await SecureStore.setItemAsync(BASE_URL_KEY, this.baseUrl);
    } else {
      await SecureStore.deleteItemAsync(BASE_URL_KEY);
    }
  }

  async setSession(token: string | null, schoolId: number | null): Promise<void> {
    this.token = token;
    this.schoolId = schoolId;
    if (token) {
      await SecureStore.setItemAsync(TOKEN_KEY, token);
    } else {
      await SecureStore.deleteItemAsync(TOKEN_KEY);
    }
    if (schoolId) {
      await SecureStore.setItemAsync(SCHOOL_ID_KEY, String(schoolId));
    } else {
      await SecureStore.deleteItemAsync(SCHOOL_ID_KEY);
    }
  }

  private buildHeaders(extra?: Record<string, string>): Record<string, string> {
    const headers: Record<string, string> = {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...extra,
    };
    if (this.token) {
      headers.Authorization = `Bearer ${this.token}`;
    }
    if (this.schoolId) {
      headers['X-School-ID'] = String(this.schoolId);
    }
    return headers;
  }

  async request<T = any>(endpoint: string, init: RequestInit = {}): Promise<T> {
    const url = endpoint.startsWith('http') ? endpoint : `${this.baseUrl}${endpoint}`;
    const response = await fetch(url, {
      ...init,
      headers: this.buildHeaders(init.headers as Record<string, string> | undefined),
    });

    const data = await response.json().catch(() => ({
      ok: false,
      message: `HTTP ${response.status}`,
    }));

    if (!response.ok) {
      const err = new Error(data?.message || `HTTP ${response.status}`) as Error & {
        status?: number;
        data?: any;
      };
      err.status = response.status;
      err.data = data;
      throw err;
    }

    return data as T;
  }

  async status(): Promise<{ ok: boolean; database_connected: boolean; server_timestamp: string; sync_architecture?: any }> {
    return this.request('/mobile/status', { method: 'GET' });
  }

  async login(login: string, password: string): Promise<{ ok: boolean; token?: string; user?: ErpUser; mfa_required?: boolean; challenge_token?: string; message?: string }> {
    const deviceLabel = `${Platform.OS.toUpperCase()} Native (${Platform.Version})`;
    const res = await this.request<{ ok: boolean; token?: string; user?: ErpUser; mfa_required?: boolean; challenge_token?: string; message?: string }>('/auth/login', {
      method: 'POST',
      body: JSON.stringify({ login, password, device_name: deviceLabel }),
    });
    if (res.token && res.user) {
      await this.setSession(res.token, res.user.school_id ?? null);
    }
    return res;
  }

  async verifyMfa(challengeToken: string, code: string): Promise<{ ok: boolean; token?: string; user?: ErpUser }> {
    const res = await this.request<{ ok: boolean; token?: string; user?: ErpUser }>('/auth/mfa/verify', {
      method: 'POST',
      body: JSON.stringify({ challenge_token: challengeToken, code }),
    });
    if (res.token && res.user) {
      await this.setSession(res.token, res.user.school_id ?? null);
    }
    return res;
  }

  async me(): Promise<{ ok: boolean; user: ErpUser }> {
    return this.request('/auth/me', { method: 'GET' });
  }

  async logout(): Promise<void> {
    try {
      await this.request('/auth/logout', { method: 'POST' });
    } catch {
      // Clear local session even if server token already expired
    }
    await this.setSession(null, null);
  }

  async sync(since?: string | null): Promise<SyncPayload> {
    const qs = since ? `?since=${encodeURIComponent(since)}` : '';
    return this.request(`/mobile/sync${qs}`, { method: 'GET' });
  }

  async realtimeConfig(): Promise<{ ok: boolean; realtime: RealtimeConfig }> {
    return this.request('/realtime/config', { method: 'GET' });
  }

  async roleDashboard(role: string): Promise<any> {
    const map: Record<string, string> = {
      parent: '/parent/dashboard',
      student: '/student/dashboard',
      teacher: '/teacher/dashboard',
      principal: '/principal/dashboard',
      school_owner: '/school-owner/dashboard',
      accountant: '/accountant/dashboard',
      account_manager: '/account-manager/dashboard',
      librarian: '/librarian/dashboard',
      software_owner: '/platform/dashboard',
      super_admin: '/platform/dashboard',
    };
    const path = map[role] || '/mobile/sync';
    return this.request(path, { method: 'GET' });
  }

  async teacherClasses(): Promise<any> {
    return this.request('/teacher/classes', { method: 'GET' });
  }

  async teacherStudents(classId?: number, sectionId?: number): Promise<any> {
    const params = new URLSearchParams();
    if (classId) params.set('class_id', String(classId));
    if (sectionId) params.set('section_id', String(sectionId));
    const qs = params.toString();
    return this.request(`/teacher/students${qs ? `?${qs}` : ''}`, { method: 'GET' });
  }

  async markAttendance(payload: {
    class_id: number;
    section_id: number;
    date: string;
    records: Array<{ student_id: number; status: 'present' | 'absent' | 'late' | 'excused' }>;
  }): Promise<any> {
    return this.request('/teacher/attendance', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async academicSubjects(classId?: number): Promise<any> {
    const qs = classId ? `?class_id=${classId}` : '';
    return this.request(`/academic/subjects${qs}`, { method: 'GET' });
  }

  async academicExams(): Promise<any> {
    return this.request('/academic/exams', { method: 'GET' });
  }

  async teacherGradebook(params: {
    class_id: number;
    section_id: number;
    subject_id: number;
    exam_id: number;
  }): Promise<any> {
    const qs = new URLSearchParams({
      class_id: String(params.class_id),
      section_id: String(params.section_id),
      subject_id: String(params.subject_id),
      exam_id: String(params.exam_id),
    }).toString();
    return this.request(`/teacher/gradebook?${qs}`, { method: 'GET' });
  }

  async saveTeacherGradebook(payload: {
    class_id: number;
    section_id: number;
    subject_id: number;
    exam_id: number;
    marks: Array<{ student_id: number; t1: number; t2: number; exm: number }>;
  }): Promise<any> {
    return this.request('/teacher/gradebook', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async parentChildInstalments(childUserId: number): Promise<any> {
    return this.request(`/parent/children/${childUserId}/fee-instalments`, { method: 'GET' });
  }

  async studentFees(): Promise<any> {
    return this.request('/student/fees', { method: 'GET' });
  }

  async accountantPayments(): Promise<any> {
    return this.request('/accountant/payments', { method: 'GET' });
  }

  async createPaymentOrder(paymentRecordId: number): Promise<any> {
    return this.request('/payments/create-order', {
      method: 'POST',
      headers: {
        'Idempotency-Key': `mob_${paymentRecordId}_${Date.now()}`,
      },
      body: JSON.stringify({ payment_record_id: paymentRecordId }),
    });
  }

  async submitOfflinePayment(payload: {
    payment_record_id: number;
    amt_paid: number;
    payment_method: 'upi' | 'bank_transfer' | 'cash';
    transaction_reference: string;
    notes?: string;
  }): Promise<any> {
    return this.request('/payments/offline', {
      method: 'POST',
      headers: {
        'Idempotency-Key': `off_${payload.payment_record_id}_${Date.now()}`,
      },
      body: JSON.stringify(payload),
    });
  }

  async downloadReceipt(paymentRecordId: number): Promise<any> {
    return this.request(`/payments/receipt/${paymentRecordId}`, { method: 'GET' });
  }

  async ptmTeachers(studentId?: number): Promise<any> {
    const qs = studentId ? `?student_id=${studentId}` : '';
    return this.request(`/ptm/teachers${qs}`, { method: 'GET' });
  }

  async ptmMessages(): Promise<any> {
    return this.request('/ptm/messages', { method: 'GET' });
  }

  async sendPtmMessage(payload: {
    student_id: number;
    teacher_id: number;
    subject: string;
    message: string;
  }): Promise<any> {
    return this.request('/ptm/messages', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async replyPtmMessage(id: number, reply: string): Promise<any> {
    return this.request(`/ptm/messages/${id}/reply`, {
      method: 'POST',
      body: JSON.stringify({ reply }),
    });
  }

  async ptmSlots(): Promise<any> {
    return this.request('/ptm/slots', { method: 'GET' });
  }

  async bookPtmSlot(payload: { slot_id: number; student_id: number; notes?: string }): Promise<any> {
    return this.request('/ptm/slots/book', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async registerPushToken(token: string): Promise<any> {
    return this.request('/devices/push-token', {
      method: 'POST',
      body: JSON.stringify({
        token,
        platform: Platform.OS === 'ios' ? 'ios' : 'android',
      }),
    });
  }

  // Academic master lists
  async academicClasses(): Promise<any> {
    return this.request('/academic/classes', { method: 'GET' });
  }

  async academicClassTypes(): Promise<any> {
    return this.request('/academic/class-types', { method: 'GET' });
  }

  async academicStates(): Promise<any> {
    return this.request('/academic/states', { method: 'GET' });
  }

  // Parent extensions
  async parentChildren(): Promise<any> {
    return this.request('/parent/children', { method: 'GET' });
  }

  async parentPickupPass(childId: number): Promise<any> {
    return this.request(`/parent/children/${childId}/pickup-pass`, { method: 'GET' });
  }

  async parentTimetable(childId: number): Promise<any> {
    return this.request(`/parent/children/${childId}/timetable`, { method: 'GET' });
  }

  async parentExcuses(): Promise<any> {
    return this.request('/parent/excuses', { method: 'GET' });
  }

  async submitParentExcuse(payload: {
    student_id: number;
    excuse_date: string;
    reason: string;
    remarks: string;
  }): Promise<any> {
    return this.request('/parent/excuses', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  // Student extensions
  async studentGrades(): Promise<any> {
    return this.request('/student/grades', { method: 'GET' });
  }

  async studentTimetable(): Promise<any> {
    return this.request('/student/timetable', { method: 'GET' });
  }

  async studentAssignments(): Promise<any> {
    return this.request('/student/assignments', { method: 'GET' });
  }

  async submitStudentAssignment(payload: { assignment_id: number; notes: string }): Promise<any> {
    return this.request('/student/assignments/submit', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  // Teacher extensions
  async teacherAssignments(): Promise<any> {
    return this.request('/teacher/assignments', { method: 'GET' });
  }

  async createTeacherAssignment(payload: {
    title: string;
    my_class_id: number;
    subject: string;
    due_date: string;
    points?: number;
    instructions: string;
  }): Promise<any> {
    return this.request('/teacher/assignments', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async teacherTimetable(): Promise<any> {
    return this.request('/teacher/timetable', { method: 'GET' });
  }

  async teacherExcuses(): Promise<any> {
    return this.request('/teacher/excuses', { method: 'GET' });
  }

  async reviewTeacherExcuse(id: number, status: 'approved' | 'rejected'): Promise<any> {
    return this.request(`/teacher/excuses/${id}`, {
      method: 'POST',
      body: JSON.stringify({ status }),
    });
  }

  // Accountant operations
  async accountantVerifications(status = 'pending_verification'): Promise<any> {
    return this.request(`/accountant/verifications?status=${encodeURIComponent(status)}`, { method: 'GET' });
  }

  async approveAccountantReceipt(id: number, notes?: string): Promise<any> {
    return this.request(`/accountant/receipts/${id}/verify`, {
      method: 'POST',
      body: JSON.stringify({ notes }),
    });
  }

  async rejectAccountantReceipt(id: number, rejectionReason: string): Promise<any> {
    return this.request(`/accountant/receipts/${id}/reject`, {
      method: 'POST',
      body: JSON.stringify({ rejection_reason: rejectionReason }),
    });
  }

  async accountantStudentRecords(q = ''): Promise<any> {
    const qs = q ? `?q=${encodeURIComponent(q)}` : '';
    return this.request(`/accountant/student-records${qs}`, { method: 'GET' });
  }

  async accountantRecordPayment(payload: {
    payment_record_id: number;
    amount: number;
    method: 'cash' | 'cheque' | 'pos' | 'bank_transfer';
    reference?: string;
  }): Promise<any> {
    return this.request('/accountant/record-payment', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async accountantDefaulters(): Promise<any> {
    return this.request('/accountant/defaulters', { method: 'GET' });
  }

  async accountantExecuteRollover(fromSession: string, toSession: string): Promise<any> {
    return this.request('/accountant/rollover', {
      method: 'POST',
      body: JSON.stringify({ from_session: fromSession, to_session: toSession }),
    });
  }

  async accountantFeeStructures(): Promise<any> {
    return this.request('/accountant/fee-structures', { method: 'GET' });
  }

  async publishAccountantInstalment(id: number, payload: {
    due_date: string;
    grace_period_days?: number;
    late_fee_daily_amount?: number;
  }): Promise<any> {
    return this.request(`/accountant/fee-instalments/${id}/publish`, {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  // Librarian operations
  async librarianBooks(search = ''): Promise<any> {
    const qs = search ? `?search=${encodeURIComponent(search)}` : '';
    return this.request(`/librarian/books${qs}`, { method: 'GET' });
  }

  async librarianStoreBook(payload: {
    name: string;
    author: string;
    my_class_id: number;
    total_copies: number;
    isbn?: string;
    location?: string;
  }): Promise<any> {
    return this.request('/librarian/books', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async librarianDeleteBook(id: number): Promise<any> {
    return this.request(`/librarian/books/${id}`, { method: 'DELETE' });
  }

  async librarianCirculation(): Promise<any> {
    return this.request('/librarian/circulation', { method: 'GET' });
  }

  async librarianIssueBook(bookId: number, userId: number): Promise<any> {
    return this.request('/librarian/issue', {
      method: 'POST',
      body: JSON.stringify({ book_id: bookId, user_id: userId }),
    });
  }

  async librarianReturnBook(id: number): Promise<any> {
    return this.request(`/librarian/return/${id}`, { method: 'POST' });
  }

  // Principal governance
  async principalFaculty(): Promise<any> {
    return this.request('/principal/faculty', { method: 'GET' });
  }

  async principalMarkFacultyAttendance(teacherId: number, status: 'Present' | 'Absent' | 'Late' | 'Half-Day'): Promise<any> {
    return this.request('/principal/faculty/attendance', {
      method: 'POST',
      body: JSON.stringify({ teacher_id: teacherId, status }),
    });
  }

  async principalModerationRadar(examId?: number): Promise<any> {
    const qs = examId ? `?exam_id=${examId}` : '';
    return this.request(`/principal/moderation-radar${qs}`, { method: 'GET' });
  }

  async principalApplyScaling(payload: {
    exam_id: number;
    subject_id: number;
    class_id: number;
    scale_factor: number;
  }): Promise<any> {
    return this.request('/principal/moderation-scaling', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async principalPromotions(): Promise<any> {
    return this.request('/principal/promotions', { method: 'GET' });
  }

  async principalExecutePromotion(payload: {
    from_class_id: number;
    to_class_id: number;
    passing_mark?: number;
  }): Promise<any> {
    return this.request('/principal/promotions/execute', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async principalReportCards(): Promise<any> {
    return this.request('/principal/report-cards', { method: 'GET' });
  }

  async principalEmergencyBroadcast(payload: {
    title: string;
    message: string;
    target: 'all' | 'parents' | 'teachers' | 'students';
  }): Promise<any> {
    return this.request('/principal/emergency-broadcast', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  // School Owner operations
  async schoolOwnerPaymentSettings(): Promise<any> {
    return this.request('/school-owner/payment-settings', { method: 'GET' });
  }

  async schoolOwnerUpdatePaymentSettings(payload: {
    bank_name: string;
    bank_account_number: string;
    bank_ifsc_code: string;
    bank_account_name: string;
    razorpay_account_id?: string;
  }): Promise<any> {
    return this.request('/school-owner/payment-settings', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async schoolOwnerWhatsappSettings(): Promise<any> {
    return this.request('/school-owner/whatsapp-settings', { method: 'GET' });
  }

  async schoolOwnerUpdateWhatsappSettings(payload: Record<string, any>): Promise<any> {
    return this.request('/school-owner/whatsapp-settings', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async schoolOwnerTestWhatsapp(recipientPhone: string): Promise<any> {
    return this.request('/school-owner/whatsapp-test', {
      method: 'POST',
      body: JSON.stringify({ recipient_phone: recipientPhone }),
    });
  }

  async schoolOwnerSubscription(): Promise<any> {
    return this.request('/school-owner/subscription', { method: 'GET' });
  }

  async schoolOwnerAuditLedger(): Promise<any> {
    return this.request('/school-owner/audit-ledger', { method: 'GET' });
  }

  async schoolOwnerStoreClass(name: string, classTypeId: number): Promise<any> {
    return this.request('/school-owner/classes', {
      method: 'POST',
      body: JSON.stringify({ name, class_type_id: classTypeId }),
    });
  }

  async schoolOwnerFeeStructures(): Promise<any> {
    return this.request('/school-owner/fee-structures', { method: 'GET' });
  }

  async schoolOwnerFeeComponents(): Promise<any> {
    return this.request('/school-owner/fee-components', { method: 'GET' });
  }

  async schoolOwnerOfflineCommission(): Promise<any> {
    return this.request('/school-owner/offline-commission', { method: 'GET' });
  }

  async schoolOwnerSettleCommission(invoiceId: number, paymentMethod: string, ref?: string): Promise<any> {
    return this.request(`/school-owner/offline-commission/${invoiceId}/settle`, {
      method: 'POST',
      body: JSON.stringify({ payment_method: paymentMethod, transaction_ref: ref }),
    });
  }

  // Account Manager & Credentials
  async accountManagerStudents(q = ''): Promise<any> {
    const qs = q ? `?q=${encodeURIComponent(q)}` : '';
    return this.request(`/account-manager/students${qs}`, { method: 'GET' });
  }

  async accountManagerCreateStudent(payload: Record<string, any>): Promise<any> {
    return this.request('/account-manager/students', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async accountManagerAuditLog(): Promise<any> {
    return this.request('/account-manager/audit-log', { method: 'GET' });
  }

  async credentialsCensus(): Promise<any> {
    return this.request('/credentials/census', { method: 'GET' });
  }

  async credentialsForceReset(userId: number): Promise<any> {
    return this.request(`/credentials/${userId}/force-reset`, { method: 'POST' });
  }

  async credentialsToggleStatus(userId: number): Promise<any> {
    return this.request(`/credentials/${userId}/toggle-status`, { method: 'POST' });
  }

  // Software Owner Platform Fleet
  async platformOrganizations(): Promise<any> {
    return this.request('/platform/organizations', { method: 'GET' });
  }

  async platformRevenue(): Promise<any> {
    return this.request('/platform/revenue', { method: 'GET' });
  }

  async platformPaymentSettings(): Promise<any> {
    return this.request('/platform/payment-settings', { method: 'GET' });
  }

  async platformUpdatePaymentSettings(payload: Record<string, any>): Promise<any> {
    return this.request('/platform/payment-settings', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async platformOfflineCommissions(): Promise<any> {
    return this.request('/platform/offline-commissions', { method: 'GET' });
  }

  async platformToggleResultGate(schoolId: number, release: boolean): Promise<any> {
    return this.request(`/schools/${schoolId}/result-gate`, {
      method: 'POST',
      body: JSON.stringify({ release }),
    });
  }

  async platformSuspendSchool(schoolId: number): Promise<any> {
    return this.request(`/schools/${schoolId}/suspend`, { method: 'POST' });
  }

  async platformActivateSchool(schoolId: number): Promise<any> {
    return this.request(`/schools/${schoolId}/activate`, { method: 'POST' });
  }

  async platformOnboardSchool(payload: Record<string, any>): Promise<any> {
    return this.request('/platform/onboard', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  }

  async platformGenerateOfflineInvoice(schoolId: number, month?: string): Promise<any> {
    return this.request(`/platform/offline-commissions/generate/${schoolId}`, {
      method: 'POST',
      body: JSON.stringify(month ? { month } : {}),
    });
  }

  async platformReconcileOfflineInvoice(
    invoiceId: number,
    paymentMethod: string,
    transactionRef?: string,
  ): Promise<any> {
    return this.request(`/platform/offline-commissions/${invoiceId}/reconcile`, {
      method: 'POST',
      body: JSON.stringify({
        payment_method: paymentMethod,
        ...(transactionRef ? { transaction_ref: transactionRef } : {}),
      }),
    });
  }
}

export const erpApi = new ErpApiClient();
