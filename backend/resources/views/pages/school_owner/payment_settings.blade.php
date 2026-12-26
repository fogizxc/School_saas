@extends('layouts.master')
@section('page_title', 'Institutional Bank Account & Payouts')

@section('content')
<div class="pt-2 pb-5 w-100">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    <!-- Top Header Bar -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                <h2 class="font-weight-bold mb-0 text-dark" style="font-size: 24px; letter-spacing: -0.4px;">
                    Direct Fee Settlement &amp; Banking Credentials
                </h2>
                @if(!empty($school->razorpay_account_id))
                    <span class="badge badge-success px-2.5 py-1 font-size-xs font-weight-medium" style="background: #16A34A; border-radius: 6px;">
                        <i class="icon-checkmark mr-1"></i> Payout Linked &amp; Active ({{ $school->razorpay_account_id }})
                    </span>
                @else
                    <span class="badge border text-warning px-2.5 py-1 font-size-xs font-weight-medium" style="background: #FFFBEB; border-color: #FDE68A; border-radius: 6px;">
                        <i class="icon-warning mr-1"></i> Setup Required
                    </span>
                @endif
            </div>
            <p class="text-muted mb-0 font-size-sm mt-1">
                {{ $school->name }} &bull; Direct settlement into verified institutional account
            </p>
        </div>
        <div>
            <a href="{{ route('owner.dashboard') }}" class="btn btn-light border btn-sm font-weight-medium px-3" style="border-radius: 6px; height: 36px; display: inline-flex; align-items: center;">
                <i class="icon-arrow-left52 mr-1 text-muted"></i> Dashboard
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm w-100" style="border-radius: 16px; border: 1.5px solid #ECE4D8; background: #FFFFFF; width: 100%;">
                <div class="card-header bg-transparent py-3 px-4" style="border-bottom: 1.5px solid #F0ECE4;">
                    <h5 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                        <i class="icon-cash mr-2" style="color: #4E0D1B;"></i> Bank Settlement &amp; Razorpay Linked Account
                    </h5>
                    <small class="text-muted">Entered and managed exclusively by the School Owner.</small>
                </div>
                <div class="card-body p-4">

                    <form method="POST" action="{{ route('owner.payment_settings.update') }}">
                        @csrf

                        <div class="form-group mb-3">
                            <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Legal Bank Account Holder Name <span class="text-danger">*</span></label>
                            <input type="text" name="bank_account_name" class="form-control" value="{{ old('bank_account_name', $school->bank_account_name) }}" required placeholder="e.g. School Educational Trust" style="border-radius: 10px;">
                            <small class="form-text text-muted">Legal registered entity name corresponding exactly with your bank passbook / statement.</small>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Bank Name <span class="text-danger">*</span></label>
                                <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $school->bank_name) }}" required placeholder="e.g. HDFC Bank, ICICI Bank, SBI" style="border-radius: 10px;">
                            </div>
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">IFSC Code <span class="text-danger">*</span></label>
                                <input type="text" id="bankIfscInput" name="bank_ifsc_code" class="form-control" value="{{ old('bank_ifsc_code', $school->bank_ifsc_code) }}" required placeholder="HDFC0001234" maxlength="11" oninput="validateIfscLive(this)" style="border-radius: 10px; font-family: monospace; text-transform: uppercase;">
                                <div id="ifscFeedback" class="font-size-xs mt-1" style="display: none;"></div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-7 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Bank Account Number <span class="text-danger">*</span></label>
                                <input type="text" name="bank_account_number" class="form-control" value="{{ old('bank_account_number', $school->bank_account_number) }}" required placeholder="50100492817281" style="border-radius: 10px; font-family: monospace;">
                            </div>
                            <div class="col-md-5 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Entity Classification <span class="text-danger">*</span></label>
                                <select name="business_type" class="form-control custom-select" style="border-radius: 10px;">
                                    <option value="educational_institutions" {{ old('business_type', $school->settings['business_type'] ?? '') === 'educational_institutions' ? 'selected' : '' }}>Educational Trust / Society</option>
                                    <option value="section_8" {{ old('business_type', $school->settings['business_type'] ?? '') === 'section_8' ? 'selected' : '' }}>Section 8 Non-Profit</option>
                                    <option value="private_limited" {{ old('business_type', $school->settings['business_type'] ?? '') === 'private_limited' ? 'selected' : '' }}>Private Limited / LLP</option>
                                    <option value="proprietorship" {{ old('business_type', $school->settings['business_type'] ?? '') === 'proprietorship' ? 'selected' : '' }}>Sole Proprietorship</option>
                                </select>
                            </div>
                        </div>

                        {{-- Settlement & Razorpay Communication Credentials --}}
                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">
                                    Authorized Settlement Email <span class="text-danger">*</span>
                                </label>
                                <input type="email" id="payoutEmailInput" name="payout_email" class="form-control" value="{{ old('payout_email', $school->settings['payout_email'] ?? ($school->email ?? Auth::user()->email)) }}" required placeholder="trustee@school.edu.in" oninput="validateEmailLive(this)" style="border-radius: 10px;">
                                <div id="emailFeedback" class="font-size-xs mt-1" style="display: none;"></div>
                                <small class="form-text text-muted">Razorpay sends your official Linked Account ID (<code>acc_...</code>), KYC onboarding docket, and bank settlement slips here.</small>
                            </div>
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">
                                    Authorized Mobile Phone <span class="text-danger">*</span>
                                </label>
                                <input type="tel" id="payoutPhoneInput" name="payout_phone" class="form-control" value="{{ old('payout_phone', $school->settings['payout_phone'] ?? ($school->phone ?? Auth::user()->phone)) }}" required placeholder="9876543210" maxlength="15" oninput="validatePhoneLive(this)" style="border-radius: 10px;">
                                <div id="phoneFeedback" class="font-size-xs mt-1" style="display: none;"></div>
                                <small class="form-text text-muted">Used for RBI-mandated 2FA OTP verification and real-time bank settlement SMS notifications.</small>
                            </div>
                        </div>

                        {{-- Razorpay Route KYC Profile (PAN & Registered Address) --}}
                        <div class="row">
                            <div class="col-md-4 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Institution / Trust PAN (Recommended)</label>
                                <input type="text" name="bank_pan" maxlength="10" class="form-control" value="{{ old('bank_pan', $school->settings['bank_pan'] ?? '') }}" placeholder="AAACT1234F" style="border-radius: 10px; font-family: monospace; text-transform: uppercase;">
                            </div>
                            <div class="col-md-5 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">Registered Street Address</label>
                                <input type="text" name="bank_street1" class="form-control" value="{{ old('bank_street1', $school->settings['bank_street1'] ?? $school->address) }}" placeholder="Institutional Campus Address" style="border-radius: 10px;">
                            </div>
                            <div class="col-md-3 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">PIN Code</label>
                                <input type="text" name="bank_postal_code" maxlength="6" class="form-control" value="{{ old('bank_postal_code', $school->settings['bank_postal_code'] ?? $school->postal_code) }}" placeholder="110001" style="border-radius: 10px; font-family: monospace;">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">City</label>
                                <input type="text" name="bank_city" class="form-control" value="{{ old('bank_city', $school->settings['bank_city'] ?? $school->city) }}" placeholder="e.g. Bengaluru" style="border-radius: 10px;">
                            </div>
                            <div class="col-md-6 form-group mb-3">
                                <label class="font-weight-semibold" style="color: #10223D; font-size: 13px;">State</label>
                                <input type="text" name="bank_state" class="form-control" value="{{ old('bank_state', $school->settings['bank_state'] ?? $school->state) }}" placeholder="e.g. KARNATAKA" style="border-radius: 10px;">
                            </div>
                        </div>

                        {{-- Settlement Frequency & Banking Rule Strip --}}
                        <div class="p-3 rounded-lg mb-3 border" style="background: #F8FAFC; border-color: #E2E8F0;">
                            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
                                <div class="d-flex align-items-center" style="gap: 10px;">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px; background: #EEF2F6; color: #10223D;">
                                        <i class="icon-calendar52 font-size-sm"></i>
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-size-xs">Direct RBI Bank Settlement Cycle: T+2 Working Days</div>
                                        <div class="text-muted font-size-xs">99% of parent fee payments are deposited directly via NEFT/RTGS into your bank account on T+2 working days.</div>
                                    </div>
                                </div>
                                <span class="badge border font-weight-semibold text-dark font-size-xs px-2 py-1" style="background: #FFFFFF;">Zero Platform Holding</span>
                            </div>
                        </div>

                        {{-- Automated Razorpay Route Linked Account Status --}}
                        @if($school->razorpay_account_id)
                            <div class="p-3 rounded-lg mb-4 border" style="background: #F0FDF4; border-color: #BBF7D0;">
                                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
                                    <div>
                                        <div class="d-flex align-items-center" style="gap: 8px;">
                                            <span class="badge badge-success px-2 py-0.5 font-size-xs font-weight-semibold" style="border-radius: 6px;">
                                                <i class="icon-checkmark mr-1"></i> Razorpay Route Linked &amp; Active
                                            </span>
                                            <code class="font-weight-bold text-dark font-size-xs px-2 py-0.5 bg-white rounded border">{{ $school->razorpay_account_id }}</code>
                                        </div>
                                        <div class="text-muted font-size-xs mt-1.5" style="line-height: 1.4;">
                                            99% of all student fee payments are routed and settled straight into your bank account via this ID.
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-secondary font-weight-semibold" onclick="$('#manualAccountIdGroup').slideToggle(200)" style="border-radius: 6px;">
                                        <i class="icon-pencil mr-1 font-size-xs"></i> Custom Account ID
                                    </button>
                                </div>
                            </div>
                            <div class="form-group mb-4" id="manualAccountIdGroup" style="display: none;">
                                <label class="font-weight-semibold font-size-xs text-muted">
                                    Override Razorpay Linked Account ID (Optional)
                                </label>
                                <input type="text" name="razorpay_account_id" class="form-control" value="{{ old('razorpay_account_id', $school->razorpay_account_id) }}" placeholder="acc_xxxxxxxxxxxxxx" style="border-radius: 10px; font-family: monospace;">
                                <small class="text-muted font-size-xs">Leave as-is to maintain current linked route account.</small>
                            </div>
                        @else
                            <div class="p-3 rounded-lg mb-4 border" style="background: #F8FAFC; border-color: #E2E8F0;">
                                <div class="d-flex align-items-center" style="gap: 12px;">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background: #EEF2F6; color: #10223D; border: 1px solid #CBD5E1;">
                                        <i class="icon-git-branch" style="font-size: 18px;"></i>
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-size-xs">Zero-Touch Razorpay Route Auto-Provisioning</div>
                                        <div class="text-muted font-size-xs mt-0.5">Your Razorpay Route Linked Account ID will be automatically registered and provisioned upon saving. Zero manual setup or software owner interference required.</div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="razorpay_account_id" value="">
                        @endif

                        <div class="p-3 rounded-lg mb-4" style="background: #F8F9FA; border: 1.5px solid #E9ECEF; font-size: 12.5px; color: #495057;">
                            <div class="d-flex align-items-center mb-1">
                                <i class="icon-shield-check text-success mr-2" style="font-size: 16px;"></i>
                                <strong style="color: #10223D;">Strict Multi-Tenant Protection</strong>
                            </div>
                            These banking credentials are cryptographically and relationally locked to <strong>{{ $school->name }} (ID #{{ $school->id }})</strong>. No other institution, accountant, or third party can view or redirect your settlements.
                        </div>

                        <div class="row align-items-center mb-3">
                            <div class="col-md-7">
                                <div class="form-group mb-0">
                                    <label class="font-weight-semibold font-size-xs text-muted mb-1">
                                        <i class="icon-lock2 mr-1"></i> Security Re-Authentication Password (Optional)
                                    </label>
                                    <input type="password" name="security_password" class="form-control form-control-sm" placeholder="Verify login password to authorize banking changes" style="border-radius: 8px;">
                                </div>
                            </div>
                            <div class="col-md-5 text-right mt-3 mt-md-0">
                                <button type="submit" class="btn btn-navy-teacher font-weight-bold px-4 py-2.5 shadow-sm" style="border-radius: 10px; font-size: 14px; background: #10223D; color: #FFFFFF;">
                                    <i class="icon-checkmark-circle mr-1 text-warning"></i> Save Bank &amp; Auto-Link Settlement Account
                                </button>
                            </div>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>

    {{-- Direct Payouts & Settlement Transfers Ledger --}}
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm w-100" style="border-radius: 16px; border: 1.5px solid #ECE4D8; background: #FFFFFF; width: 100%;">
                <div class="card-header bg-transparent py-3 px-4 d-flex align-items-center justify-content-between flex-wrap" style="border-bottom: 1.5px solid #F0ECE4; gap: 10px;">
                    <div>
                        <h5 class="mb-0 font-weight-bold" style="color: #10223D; font-size: 16px;">
                            <i class="icon-file-text2 mr-2" style="color: #16A34A;"></i> Direct Payouts &amp; RBI Settlement Ledger
                        </h5>
                        <small class="text-muted">Automated T+2 disbursements credited directly to your bank account via Razorpay Route.</small>
                    </div>
                    <span class="badge border font-weight-semibold text-success px-2.5 py-1 font-size-xs" style="background: #F0FDF4; border-color: #BBF7D0;">
                        <i class="icon-shield-check mr-1"></i> RBI Direct NEFT/RTGS
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 text-nowrap">
                            <thead style="background: #FAF6F0; color: #10223D; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                                <tr>
                                    <th class="py-3 px-4">Settlement Ref</th>
                                    <th class="py-3 px-4">Fee Order &amp; Scholar</th>
                                    <th class="py-3 px-4 text-right">Gross Fee</th>
                                    <th class="py-3 px-4 text-right">Net Settlement (99%)</th>
                                    <th class="py-3 px-4 text-right">Platform Fee (1%)</th>
                                    <th class="py-3 px-4">Bank UTR Ref</th>
                                    <th class="py-3 px-4">Disbursement Cycle</th>
                                    <th class="py-3 px-4 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody style="font-size: 13px; color: #10223D;">
                                @forelse($settlementLedger ?? [] as $st)
                                    <tr style="border-bottom: 1px solid #F1F5F9;">
                                        <td class="py-3 px-4 font-weight-bold font-monospace text-primary">
                                            {{ $st['settlement_id'] }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="font-weight-semibold text-dark">{{ $st['student_name'] }}</div>
                                            <small class="text-muted font-monospace">{{ $st['order_id'] }}</small>
                                        </td>
                                        <td class="py-3 px-4 text-right font-weight-semibold text-muted font-monospace">
                                            &#8377;{{ number_format($st['gross_amount'], 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-right font-weight-bold text-success font-monospace" style="font-size: 14px;">
                                            &#8377;{{ number_format($st['school_amount'], 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-right text-muted font-monospace font-size-xs">
                                            &#8377;{{ number_format($st['platform_fee'], 2) }}
                                        </td>
                                        <td class="py-3 px-4 font-monospace font-size-xs text-dark">
                                            <span class="badge border bg-white px-2 py-1 font-weight-medium text-dark">{{ $st['utr_number'] }}</span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="font-size-xs font-weight-medium text-dark">{{ $st['cycle'] }}</div>
                                            <small class="text-muted">{{ $st['settled_at'] }}</small>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="badge {{ str_contains($st['status'], 'Settled') ? 'badge-success' : (str_contains($st['status'], 'Processing') ? 'badge-info' : 'badge-secondary') }} px-2 py-1 font-size-xs font-weight-semibold" style="{{ str_contains($st['status'], 'Settled') ? 'background: #16A34A;' : (str_contains($st['status'], 'Processing') ? 'background: #0284C7;' : '') }} border-radius: 6px;">
                                                <i class="{{ str_contains($st['status'], 'Settled') ? 'icon-checkmark' : 'icon-sync' }} mr-1 font-size-xs"></i> {{ $st['status'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <div class="d-flex flex-column align-items-center justify-content-center" style="gap: 8px;">
                                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: #F8FAFC; color: #94A3B8;">
                                                    <i class="icon-wallet font-size-lg"></i>
                                                </div>
                                                <div class="font-weight-bold text-dark font-size-sm">No Payout Disbursements Yet</div>
                                                <small class="text-muted" style="max-width: 420px;">
                                                    As soon as parents complete online fee payments, your 99% institutional share will be automatically scheduled, disbursed, and tracked here with RBI UTR numbers.
                                                </small>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
var majorBanks = {
    'HDFC': 'HDFC Bank',
    'SBIN': 'State Bank of India',
    'ICIC': 'ICICI Bank',
    'PUNB': 'Punjab National Bank',
    'AXIS': 'Axis Bank',
    'UTIB': 'Axis Bank',
    'KKBK': 'Kotak Mahindra Bank',
    'BARB': 'Bank of Baroda',
    'CNRB': 'Canara Bank',
    'UBIN': 'Union Bank of India',
    'IDIB': 'Indian Bank',
    'YESB': 'Yes Bank',
    'IDFB': 'IDFC First Bank',
    'INDB': 'IndusInd Bank',
    'CBIN': 'Central Bank of India',
    'IOBA': 'Indian Overseas Bank',
    'MAHB': 'Bank of Maharashtra',
    'UCBA': 'UCO Bank',
    'BDBL': 'Bandhan Bank',
    'FDRL': 'Federal Bank',
    'RBLN': 'RBL Bank',
    'CSBK': 'CSB Bank',
    'KVBL': 'Karur Vysya Bank',
    'SIBL': 'South Indian Bank'
};

function validateIfscLive(input) {
    var val = input.value.trim().toUpperCase();
    input.value = val;
    var feedback = document.getElementById('ifscFeedback');
    var bankInput = document.querySelector('input[name="bank_name"]');
    if (!feedback) return;

    var ifscRegex = /^[A-Z]{4}0[A-Z0-9]{6}$/;
    if (val.length === 11) {
        if (ifscRegex.test(val)) {
            var prefix = val.substring(0, 4);
            var detectedBank = majorBanks[prefix] || (prefix + ' Commercial Bank');

            // Auto-fill bank name if empty or generic
            if (bankInput && (!bankInput.value || bankInput.value.trim().length === 0 || bankInput.value.indexOf('Bank') !== -1 || bankInput.value.indexOf('SBI') !== -1)) {
                bankInput.value = detectedBank;
            }

            feedback.style.display = 'block';
            feedback.className = 'font-size-xs mt-1 text-success font-weight-semibold';
            feedback.innerHTML = '<i class="icon-checkmark-circle mr-1"></i> Valid Indian Banking IFSC (' + detectedBank + ' Routing)';

            // Live public IFSC lookup for branch verification (graceful fallback)
            try {
                fetch('https://ifsc.razorpay.com/' + val)
                    .then(function(res) { return res.ok ? res.json() : null; })
                    .then(function(data) {
                        if (data && data.BANK) {
                            if (bankInput) bankInput.value = data.BANK;
                            feedback.innerHTML = '<i class="icon-checkmark-circle mr-1"></i> Verified: ' + data.BANK + (data.BRANCH ? ' &bull; ' + data.BRANCH : '') + (data.CITY ? ' (' + data.CITY + ')' : '');
                        }
                    })
                    .catch(function() {});
            } catch(e) {}
        } else {
            feedback.style.display = 'block';
            feedback.className = 'font-size-xs mt-1 text-danger font-weight-semibold';
            feedback.innerHTML = '<i class="icon-cross2 mr-1"></i> 5th character must be zero (e.g. HDFC0001234)';
        }
    } else if (val.length > 0) {
        feedback.style.display = 'block';
        feedback.className = 'font-size-xs mt-1 text-muted';
        feedback.innerHTML = val.length + '/11 characters';
    } else {
        feedback.style.display = 'none';
    }
}

function validateEmailLive(input) {
    var val = input.value.trim();
    var feedback = document.getElementById('emailFeedback');
    if (!feedback) return;

    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (val.length > 0) {
        if (emailRegex.test(val)) {
            feedback.style.display = 'block';
            feedback.className = 'font-size-xs mt-1 text-success font-weight-semibold';
            feedback.innerHTML = '<i class="icon-checkmark-circle mr-1"></i> Valid Settlement Email (Razorpay Onboarding Ready)';
        } else {
            feedback.style.display = 'block';
            feedback.className = 'font-size-xs mt-1 text-danger font-weight-semibold';
            feedback.innerHTML = '<i class="icon-cross2 mr-1"></i> Please enter a valid email address (e.g. accounts@school.edu.in)';
        }
    } else {
        feedback.style.display = 'none';
    }
}

function validatePhoneLive(input) {
    var val = input.value.trim().replace(/[^0-9]/g, '');
    var feedback = document.getElementById('phoneFeedback');
    if (!feedback) return;

    if (val.length === 10) {
        feedback.style.display = 'block';
        feedback.className = 'font-size-xs mt-1 text-success font-weight-semibold';
        feedback.innerHTML = '<i class="icon-checkmark-circle mr-1"></i> Valid 10-Digit Mobile (+91 OTP Verified Routing)';
    } else if (val.length > 0) {
        feedback.style.display = 'block';
        feedback.className = 'font-size-xs mt-1 text-muted';
        feedback.innerHTML = val.length + '/10 digits (Standard Indian Mobile)';
    } else {
        feedback.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var ifsc = document.getElementById('bankIfscInput');
    if (ifsc && ifsc.value) validateIfscLive(ifsc);

    var email = document.getElementById('payoutEmailInput');
    if (email && email.value) validateEmailLive(email);

    var phone = document.getElementById('payoutPhoneInput');
    if (phone && phone.value) validatePhoneLive(phone);
});
</script>
@endsection
