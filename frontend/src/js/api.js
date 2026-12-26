/**
 * Inspired Academy / Lumora - Decoupled Frontend API Gateway Client
 * Unified HTTP client for web, desktop, and mobile hybrid wrappers.
 */

class ApiClient {
    constructor(baseURL = (typeof process !== 'undefined' && process.env && process.env.MIX_API_URL) || (typeof window !== 'undefined' && window.__LUMORA_API_URL__) || '/api/v1') {
        this.baseURL = baseURL;
        this.token = localStorage.getItem('lumora_api_token') || null;
        this.schoolId = localStorage.getItem('lumora_school_id') || null;
    }

    setToken(token) {
        this.token = token;
        if (token) {
            localStorage.setItem('lumora_api_token', token);
        } else {
            localStorage.removeItem('lumora_api_token');
        }
    }

    setSchoolId(schoolId) {
        this.schoolId = schoolId;
        if (schoolId) {
            localStorage.setItem('lumora_school_id', schoolId);
        } else {
            localStorage.removeItem('lumora_school_id');
        }
    }

    getHeaders() {
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        };
        if (this.token) {
            headers['Authorization'] = `Bearer ${this.token}`;
        }
        if (this.schoolId) {
            headers['X-School-ID'] = this.schoolId;
        }
        return headers;
    }

    async request(endpoint, options = {}) {
        const url = `${this.baseURL}${endpoint}`;
        const config = {
            headers: this.getHeaders(),
            ...options,
        };

        const response = await fetch(url, config);
        const data = await response.json().catch(() => ({ ok: false, message: 'Invalid server response' }));

        if (!response.ok) {
            const error = new Error(data.message || `HTTP ${response.status}`);
            error.status = response.status;
            error.data = data;
            throw error;
        }

        return data;
    }

    // Auth
    async login(login, password, deviceName = 'Web Browser') {
        const res = await this.request('/auth/login', {
            method: 'POST',
            body: JSON.stringify({ login, password, device_name: deviceName }),
        });
        if (res.token) {
            this.setToken(res.token);
            if (res.user && res.user.school_id) {
                this.setSchoolId(res.user.school_id);
            }
        }
        return res;
    }

    async logout() {
        try {
            await this.request('/auth/logout', { method: 'POST' });
        } finally {
            this.setToken(null);
            this.setSchoolId(null);
        }
    }

    async logoutAll() {
        try {
            await this.request('/auth/logout-all', { method: 'POST' });
        } finally {
            this.setToken(null);
            this.setSchoolId(null);
        }
    }

    // Portal APIs
    async getStudentDashboard() {
        return this.request('/student/dashboard');
    }

    async getTeacherDashboard() {
        return this.request('/teacher/dashboard');
    }

    async getPrincipalDashboard() {
        return this.request('/principal/dashboard');
    }

    async getAccountantDashboard() {
        return this.request('/accountant/dashboard');
    }

    async getSchoolOwnerDashboard() {
        return this.request('/school-owner/dashboard');
    }

    async getSchoolOwnerWhatsAppSettings() {
        return this.request('/school-owner/whatsapp-settings');
    }

    async updateSchoolOwnerWhatsAppSettings(data) {
        return this.request('/school-owner/whatsapp-settings', {
            method: 'POST',
            body: JSON.stringify(data),
        });
    }

    async testSchoolOwnerWhatsAppPing(recipientPhone) {
        return this.request('/school-owner/whatsapp-test', {
            method: 'POST',
            body: JSON.stringify({ recipient_phone: recipientPhone }),
        });
    }

    async getSoftwareOwnerDashboard() {
        return this.request('/software-owner/dashboard');
    }

    async getParentDashboard() {
        return this.request('/parent/dashboard');
    }

    async getLibrarianBooks() {
        return this.request('/librarian/books');
    }

    // Payments
    async createPaymentOrder(paymentRecordId, amount = null) {
        return this.request('/payments/create-order', {
            method: 'POST',
            body: JSON.stringify({ payment_record_id: paymentRecordId, amount }),
        });
    }

    async verifyPayment(orderId, paymentId, signature) {
        return this.request('/payments/verify', {
            method: 'POST',
            body: JSON.stringify({ order_id: orderId, payment_id: paymentId, signature }),
        });
    }

    // Mobile / Cursor Sync
    async sync(since = null) {
        const query = since ? `?since=${encodeURIComponent(since)}` : '';
        return this.request(`/sync${query}`);
    }
}

export default new ApiClient();
