@extends('layouts.login_master')

@section('content')
<style>
    :root {
        --lumora-navy: #10223D;
        --lumora-burgundy: #6E1426;
        --lumora-burgundy-hover: #520D1B;
        --lumora-ivory-surface: #FAF5EE;
        --lumora-border-burgundy: #6E1426;
        --lumora-border-input: #DFD5C8;
        --lumora-text-dark: #1F1B1B;
        --lumora-text-muted: #544D4D;
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        font-family: 'Manrope', -apple-system, BlinkMacSystemFont, sans-serif !important;
        overflow-x: hidden;
        min-height: 100vh;
        margin: 0 !important;
        padding: 0 !important;
        background-color: #FAF5EE !important;
    }

    /* ========== FULL-PAGE BACKGROUND LAYER (IMG 1) ========== */
    .login-bg-viewport {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 0;
        background-image: url("{{ asset('assets/images/login-campus-sunset.jpg') }}");
        background-repeat: no-repeat;
        background-position: center center;
        background-size: cover;
    }

    /* Ambient natural lighting overlay matching mockup */
    .login-bg-viewport::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(
            105deg,
            rgba(255, 248, 240, 0.42) 0%,
            rgba(255, 248, 240, 0.20) 45%,
            rgba(18, 22, 34, 0.05) 100%
        );
        pointer-events: none;
    }

    /* ========== VIEWPORT WRAPPER ========== */
    .login-main-wrapper {
        position: relative;
        z-index: 1;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: clamp(20px, 2.4vw, 32px) clamp(28px, 4.5vw, 68px);
        box-sizing: border-box;
    }

    /* ========== TOP BAR: RIGHT MOTTO ONLY (NO BOX) ========== */
    .top-header-bar {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        width: 100%;
        margin-bottom: clamp(4px, 0.8vw, 10px);
    }

    .top-motto-wrap {
        display: inline-flex;
        align-items: center;
        gap: 12px;
    }

    .top-motto-text {
        font-family: 'Playfair Display', Georgia, serif;
        font-style: italic;
        font-size: clamp(15px, 1.1vw, 17px);
        color: #241D2D;
        letter-spacing: 0.2px;
        font-weight: 600;
        text-shadow: 0 1px 3px rgba(255, 255, 255, 0.85);
    }

    .top-motto-dash {
        display: inline-block;
        width: 34px;
        height: 2px;
        background-color: var(--lumora-burgundy);
    }

    /* ========== CONTENT ROW: LEFT HERO + RIGHT CARD ========== */
    .hero-stage-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: clamp(32px, 3.5vw, 56px);
        flex: 1;
        padding: 4px 0 16px 0;
    }

    /* ========== LEFT HERO (SHIFTED UPWARD WITH AMBIENT ENVIRONMENTAL BLUR) ========== */
    .hero-intro-col {
        position: relative;
        flex: 1 1 50%;
        max-width: 580px;
        padding-top: 0;
        margin-top: -14px;
    }

    /* Subtle feathered ambient lighting bloom that preserves 100% background clarity */
    .hero-blur-blend {
        position: absolute;
        top: -60px;
        left: -60px;
        right: -40px;
        bottom: -40px;
        z-index: -1;
        pointer-events: none;
        background: radial-gradient(
            ellipse at 35% 38%,
            rgba(255, 248, 240, 0.40) 0%,
            rgba(255, 248, 240, 0.18) 45%,
            rgba(255, 248, 240, 0) 75%
        );
        mask-image: radial-gradient(ellipse at 40% 42%, black 40%, transparent 80%);
        -webkit-mask-image: radial-gradient(ellipse at 40% 42%, black 40%, transparent 80%);
    }

    /* Script Logo Lockup (Top Left - Shifted Upward, Prominent & Unboxed) */
    .hero-brand-lockup {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        margin-bottom: 0;
    }

    .brand-script-logo {
        height: clamp(94px, 9vw, 136px);
        width: auto;
        max-width: clamp(370px, 33vw, 500px);
        object-fit: contain;
        display: block;
        filter: drop-shadow(0 3px 8px rgba(16, 34, 61, 0.22));
    }

    .brand-academy-title {
        font-family: 'Cinzel', Georgia, serif;
        font-size: clamp(20px, 1.55vw, 25px);
        font-weight: 800;
        letter-spacing: 0.38em;
        color: var(--lumora-burgundy);
        text-transform: uppercase;
        margin-top: 8px;
        margin-bottom: 0;
        line-height: 1.25;
        text-shadow: 0 1px 3px rgba(255, 255, 255, 0.85);
    }

    /* Fine Hairline Divider (Positioned naturally under Inspired Academy) */
    .brand-hairline-separator {
        width: 100%;
        max-width: 480px;
        height: 1.5px;
        background: linear-gradient(to right, rgba(110, 20, 38, 0.35) 0%, rgba(110, 20, 38, 0.05) 100%);
        margin-top: clamp(14px, 1.4vw, 18px);
        margin-bottom: clamp(22px, 2.2vw, 28px);
    }

    /* Editorial Text (Shifted Downward as shown in uploaded crop) */
    .hero-editorial-text {
        font-size: clamp(16.5px, 1.25vw, 19px);
        line-height: 1.65;
        color: #1A1313;
        font-weight: 500;
        max-width: 500px;
        margin-bottom: clamp(26px, 2.5vw, 36px);
        text-shadow: 0 1px 3px rgba(255, 255, 255, 0.8);
    }

    /* 3 Feature Badges in a Row (Matching Uploaded Crop) */
    .hero-features-strip {
        display: inline-flex;
        align-items: center;
        gap: clamp(14px, 1.4vw, 20px);
        flex-wrap: wrap;
    }

    .feature-badge-unit {
        display: flex;
        align-items: center;
        gap: 12px;
        transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: default;
    }

    .feature-badge-unit:hover {
        transform: translateY(-2px);
    }

    .feature-icon-squircle {
        width: clamp(40px, 3vw, 44px);
        height: clamp(40px, 3vw, 44px);
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.50);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1.5px solid rgba(110, 20, 38, 0.20);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(110, 20, 38, 0.06);
        transition: background 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease, transform 0.22s ease;
    }

    .feature-badge-unit:hover .feature-icon-squircle {
        background: rgba(255, 255, 255, 0.82);
        border-color: rgba(110, 20, 38, 0.40);
        box-shadow: 0 4px 14px rgba(110, 20, 38, 0.16);
        transform: scale(1.04);
    }

    .feature-icon-squircle svg {
        color: var(--lumora-burgundy);
        width: clamp(20px, 1.5vw, 22px);
        height: clamp(20px, 1.5vw, 22px);
        transition: transform 0.22s ease;
    }

    .feature-badge-unit:hover .feature-icon-squircle svg {
        transform: scale(1.05);
    }

    .feature-text-block {
        display: flex;
        flex-direction: column;
    }

    .feature-label-line {
        font-size: clamp(13px, 0.95vw, 14.5px);
        line-height: 1.3;
        color: #1A1212;
        font-weight: 600;
        letter-spacing: -0.1px;
        text-shadow: 0 1px 2px rgba(255, 255, 255, 0.6);
    }

    .feature-divider-bar {
        width: 1.5px;
        height: 32px;
        background-color: rgba(110, 20, 38, 0.22);
    }

    /* ========== RIGHT LOGIN CARD (EXPANDED WIDTH & EXECUTIVE PROPORTIONS) ========== */
    .hero-card-col {
        flex: 0 0 clamp(520px, 36vw, 565px);
        max-width: clamp(520px, 36vw, 565px);
        width: 100%;
    }

    /* Seamless, Unboxed Luxury Portal Card (No Box-in-a-Box) */
    .portal-outer-card {
        background: rgba(255, 255, 255, 0.96);
        border-radius: 30px;
        padding: 0;
        border: 1px solid rgba(255, 255, 255, 0.9);
        box-shadow:
            0 30px 70px -15px rgba(16, 24, 40, 0.22),
            0 0 0 1px rgba(255, 255, 255, 0.95),
            0 8px 24px rgba(0, 0, 0, 0.05);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        overflow: hidden;
    }

    /* Inner Card Frame: Seamless, Organic, Integrated */
    .portal-inner-card {
        border: none;
        background: transparent;
        border-radius: 30px;
        padding: clamp(32px, 2.5vw, 42px) clamp(30px, 2.5vw, 40px) clamp(24px, 2vw, 32px) clamp(30px, 2.5vw, 40px);
        position: relative;
        box-sizing: border-box;
    }

    /* Card Top Logo */
    .card-brand-emblem-wrap {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: clamp(12px, 1.2vw, 16px);
    }

    .card-brand-emblem-img {
        height: clamp(54px, 4vw, 62px);
        width: auto;
        max-width: 270px;
        object-fit: contain;
        display: block;
        filter: drop-shadow(0 2px 6px rgba(16, 34, 61, 0.12));
    }

    /* Card Headings */
    .card-portal-heading {
        font-family: 'Playfair Display', Georgia, serif;
        font-size: clamp(25px, 1.9vw, 29px);
        font-weight: 700;
        color: var(--lumora-navy);
        text-align: center;
        margin: 0 0 5px 0;
        letter-spacing: -0.2px;
        line-height: 1.25;
    }

    .card-portal-subcaption {
        font-size: clamp(13.5px, 0.95vw, 15px);
        font-weight: 500;
        color: #475569;
        text-align: center;
        margin: 0 0 16px 0;
    }

    /* Central Book Ornament Divider */
    .card-book-divider {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        margin: 12px 0 18px 0;
    }

    .book-divider-line {
        flex: 1;
        height: 1px;
        background-color: var(--lumora-burgundy);
        opacity: 0.55;
    }

    .book-divider-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--lumora-burgundy);
    }

    /* Secure Access Pill Banner */
    .secure-access-pill {
        display: flex;
        align-items: center;
        gap: 14px;
        background: rgba(110, 20, 38, 0.06);
        border: 1px solid rgba(110, 20, 38, 0.14);
        border-radius: 14px;
        padding: clamp(12px, 1.1vw, 15px) clamp(16px, 1.3vw, 20px);
        margin-bottom: clamp(16px, 1.4vw, 20px);
    }

    .secure-pill-shield {
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--lumora-burgundy);
        flex-shrink: 0;
    }

    .secure-pill-text {
        display: flex;
        flex-direction: column;
    }

    .secure-pill-title {
        font-size: clamp(14px, 0.98vw, 15.5px);
        font-weight: 700;
        color: var(--lumora-text-dark);
        line-height: 1.25;
        margin-bottom: 2px;
    }

    .secure-pill-caption {
        font-size: clamp(12.5px, 0.88vw, 13.5px);
        color: var(--lumora-text-muted);
        line-height: 1.25;
    }

    /* Form Fields */
    .form-field-group {
        margin-bottom: clamp(16px, 1.3vw, 20px);
    }

    .field-label-text {
        display: block;
        font-size: clamp(13.5px, 0.92vw, 15px);
        font-weight: 700;
        color: var(--lumora-text-dark);
        margin-bottom: 7px;
    }

    .field-label-split {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 7px;
    }

    .forgot-link-btn {
        font-size: clamp(13px, 0.88vw, 14px);
        font-weight: 700;
        color: var(--lumora-burgundy);
        text-decoration: none;
        transition: color 0.15s ease;
    }

    .forgot-link-btn:hover {
        color: var(--lumora-burgundy-hover);
        text-decoration: underline;
    }

    .input-box-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        background: #FFFFFF;
        border: 1.5px solid var(--lumora-border-input);
        border-radius: 14px;
        transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
    }

    .input-box-wrapper:focus-within {
        background: #FFFFFF;
        border-color: var(--lumora-burgundy);
        box-shadow: 0 0 0 3px rgba(110, 20, 38, 0.14);
    }

    .input-lead-icon {
        position: absolute;
        left: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748B;
        pointer-events: none;
    }

    .portal-text-input {
        width: 100%;
        height: clamp(48px, 3.4vw, 54px);
        padding: 0 18px 0 50px;
        border: none;
        background: transparent;
        font-family: 'Manrope', sans-serif;
        font-size: clamp(14.5px, 0.98vw, 16px);
        font-weight: 500;
        color: var(--lumora-text-dark);
        outline: none;
    }

    .portal-text-input::placeholder {
        color: #948B82;
        font-weight: 400;
    }

    /* Chrome/Safari Autofill Fix: Keep inputs clean white with dark text and zero yellow flash */
    input:-webkit-autofill,
    input:-webkit-autofill:hover,
    input:-webkit-autofill:focus,
    input:-webkit-autofill:active {
        -webkit-box-shadow: 0 0 0 1000px #FFFFFF inset !important;
        -webkit-text-fill-color: var(--lumora-text-dark) !important;
        caret-color: var(--lumora-text-dark) !important;
        font-family: 'Manrope', -apple-system, sans-serif !important;
        font-size: clamp(14.5px, 0.98vw, 16px) !important;
        font-weight: 500 !important;
        transition: background-color 5000s ease-in-out 0s;
        border-radius: 12px;
    }

    .password-eye-toggle {
        position: absolute;
        right: 16px;
        background: transparent;
        border: none;
        color: #64748B;
        cursor: pointer;
        padding: 5px;
        display: flex;
        align-items: center;
        transition: color 0.15s ease;
    }

    .password-eye-toggle:hover {
        color: var(--lumora-text-dark);
    }

    /* Caps Lock Indicator Pill */
    .caps-lock-pill {
        display: none;
        align-items: center;
        gap: 6px;
        margin-top: 7px;
        padding: 5px 11px;
        background: rgba(217, 119, 6, 0.11);
        border: 1px solid rgba(217, 119, 6, 0.32);
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        color: #9A3412;
        animation: fadeInCaps 0.18s ease;
    }

    .caps-lock-pill svg {
        color: #D97706;
        flex-shrink: 0;
    }

    @keyframes fadeInCaps {
        from { opacity: 0; transform: translateY(-3px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Checkbox */
    .checkbox-row-wrap {
        margin: clamp(14px, 1.2vw, 18px) 0 clamp(18px, 1.5vw, 22px) 0;
    }

    .custom-checkbox-label {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        user-select: none;
    }

    .sr-checkbox-input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .checkbox-styled-box {
        width: 18px;
        height: 18px;
        border-radius: 5px;
        border: 1.5px solid #A89B8C;
        background: #FFFFFF;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease;
        flex-shrink: 0;
    }

    .custom-checkbox-label input:checked + .checkbox-styled-box {
        background: var(--lumora-burgundy);
        border-color: var(--lumora-burgundy);
    }

    .checkbox-styled-box .tick-mark-svg {
        display: none;
    }

    .custom-checkbox-label input:checked + .checkbox-styled-box .tick-mark-svg {
        display: block;
    }

    .checkbox-text-caption {
        font-size: clamp(13px, 0.9vw, 14.5px);
        color: #2D2525;
        font-weight: 500;
    }

    /* Sign In Button with Luxury Liquid Ambient Shimmer */
    .portal-submit-button {
        position: relative;
        overflow: hidden;
        width: 100%;
        height: clamp(50px, 3.4vw, 54px);
        background: linear-gradient(180deg, #6E1426 0%, #560E1D 100%);
        border: none;
        border-radius: 14px;
        color: #FFFFFF;
        font-family: 'Manrope', sans-serif;
        font-size: clamp(15.5px, 1.05vw, 17px);
        font-weight: 700;
        letter-spacing: 0.2px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        cursor: pointer;
        transition: background 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
        box-shadow: 0 6px 20px rgba(102, 18, 36, 0.32);
    }

    /* Ambient Liquid Shimmer Gleam */
    .portal-submit-button::before {
        content: '';
        position: absolute;
        top: 0;
        left: -120%;
        width: 60%;
        height: 100%;
        background: linear-gradient(
            115deg,
            transparent,
            rgba(255, 255, 255, 0.12),
            rgba(255, 255, 255, 0.30),
            rgba(255, 255, 255, 0.12),
            transparent
        );
        transform: skewX(-20deg);
        transition: left 0.75s cubic-bezier(0.4, 0, 0.2, 1);
        pointer-events: none;
    }

    .portal-submit-button:hover::before {
        left: 160%;
    }

    .portal-submit-button:hover {
        background: linear-gradient(180deg, #5A0E1D 0%, #460A16 100%);
        transform: translateY(-1.5px);
        box-shadow: 0 10px 28px rgba(102, 18, 36, 0.44);
    }

    .portal-submit-button:active {
        transform: translateY(0);
        background: #3F0A15;
        box-shadow: 0 4px 12px rgba(102, 18, 36, 0.3);
    }

    /* Submitting / Loading State */
    .portal-submit-button:disabled,
    .portal-submit-button.is-submitting {
        opacity: 0.92;
        cursor: not-allowed;
        pointer-events: none;
        background: linear-gradient(180deg, #4A0B16 0%, #36070E 100%) !important;
        transform: none !important;
        box-shadow: 0 4px 14px rgba(102, 18, 36, 0.25) !important;
    }

    .btn-spinner-icon {
        animation: spinSubmit 0.75s linear infinite;
    }

    @keyframes spinSubmit {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    /* Card Micro Footer */
    .card-security-badge-footer {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: clamp(16px, 1.4vw, 22px);
        font-size: clamp(11.5px, 0.8vw, 12.5px);
        color: #64748B;
        text-align: center;
        line-height: 1.4;
        max-width: 100%;
        word-break: break-word;
        overflow-wrap: break-word;
    }

    .card-security-badge-footer svg {
        color: var(--lumora-burgundy);
        flex-shrink: 0;
    }

    .card-security-badge-footer strong {
        color: #221D1D;
        font-weight: 700;
    }

    /* Error Alert */
    .login-error-alert {
        background: #FDF1F1;
        border: 1px solid #F5C6CB;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 16px;
        color: #842029;
        font-size: 13px;
    }

    .login-error-head {
        display: flex;
        align-items: center;
        gap: 7px;
        font-weight: 700;
        margin-bottom: 4px;
        color: #A9232B;
    }

    .login-error-alert ul {
        margin: 0;
        padding-left: 18px;
        font-size: 12px;
        line-height: 1.45;
    }

    /* Accessibility screen reader */
    .sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    /* ========== RESPONSIVE BREAKPOINTS (MOBILE & APK FIRST) ========== */
    @media (max-width: 991px) {
        .login-main-wrapper {
            display: flex !important;
            flex-direction: column !important;
            justify-content: center !important;
            align-items: center !important;
            min-height: 100vh !important;
            min-height: 100dvh !important;
            padding: 16px 12px !important;
            box-sizing: border-box !important;
        }

        .top-header-bar {
            display: none !important;
        }

        .hero-stage-row {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            width: 100% !important;
            max-width: 365px !important;
            margin: auto !important;
            padding: 0 !important;
            flex: 0 0 auto !important;
        }

        /* Streamline the left hero column on mobile so the login card appears immediately */
        .hero-intro-col {
            display: none !important;
        }

        .hero-card-col {
            width: 100% !important;
            max-width: 365px !important;
            margin: 0 auto !important;
        }

        .login-bottom-spacer {
            display: none !important;
        }

        /* Compact, Native Mobile App Portal Card */
        .portal-outer-card {
            background: rgba(255, 255, 255, 0.96);
            border-radius: 20px;
            padding: 0;
            border: 1px solid rgba(255, 255, 255, 0.95);
            box-shadow:
                0 12px 32px -8px rgba(16, 24, 40, 0.12),
                0 1px 3px rgba(0, 0, 0, 0.04);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }

        .portal-inner-card {
            border: none;
            background: transparent;
            border-radius: 20px;
            padding: 20px 16px 16px 16px;
        }

        .card-brand-emblem-wrap {
            margin-bottom: 6px;
        }

        .card-brand-emblem-img {
            height: 34px;
        }

        .card-portal-heading {
            font-size: 17px;
            letter-spacing: -0.2px;
            margin-bottom: 2px;
        }

        .card-portal-subcaption {
            font-size: 11.5px;
            color: #64748B;
            margin-bottom: 12px;
        }

        .card-book-divider {
            display: none;
        }

        .secure-access-pill {
            padding: 6px 10px;
            border-radius: 8px;
            margin-bottom: 12px;
            background: rgba(110, 20, 38, 0.04);
            border: 1px solid rgba(110, 20, 38, 0.08);
            gap: 8px;
        }

        .secure-pill-title {
            font-size: 11px;
            font-weight: 700;
        }

        .secure-pill-caption {
            font-size: 10.5px;
            color: #64748B;
        }

        .form-field-group {
            margin-bottom: 11px;
        }

        .field-label-text {
            font-size: 11.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 4px;
        }

        .forgot-password-link {
            font-size: 11.5px;
        }

        /* Compact, Native Mobile Touch Inputs */
        .input-box-wrapper {
            height: 42px;
            background: #FFFFFF;
            border: 1.5px solid #E2E8F0;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            transition: all 0.18s ease;
        }

        .input-box-wrapper:focus-within {
            border-color: #6E1426;
            box-shadow: 0 0 0 3px rgba(110, 20, 38, 0.08);
        }

        .portal-text-input {
            height: 100%;
            font-size: 13.5px;
            color: #0F172A;
            padding-left: 38px;
            padding-right: 12px;
            text-overflow: ellipsis;
            white-space: nowrap;
            overflow: hidden;
        }

        .portal-text-input::placeholder {
            color: #94A3B8;
            font-size: 12px;
            letter-spacing: -0.1px;
            text-overflow: ellipsis;
            white-space: nowrap;
            overflow: hidden;
        }

        .input-lead-icon {
            left: 11px;
            color: #94A3B8;
        }

        .input-lead-icon svg {
            width: 17px;
            height: 17px;
        }

        .password-eye-toggle {
            right: 10px;
        }

        .password-eye-toggle svg {
            width: 16px;
            height: 16px;
        }

        .checkbox-row-wrap {
            margin: 8px 0 14px 0;
        }

        .checkbox-text-caption {
            font-size: 11.5px;
            color: #475569;
            line-height: 1.3;
            word-break: break-word;
        }

        /* Compact, Fluid Mobile Action Button */
        .portal-submit-button {
            height: 42px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 700;
            letter-spacing: 0.1px;
            background: linear-gradient(135deg, #6E1426 0%, #4A0B18 100%);
            box-shadow: 0 6px 16px -4px rgba(110, 20, 38, 0.35);
            transition: all 0.18s ease;
        }

        .portal-submit-button:active {
            transform: scale(0.985);
            box-shadow: 0 3px 8px rgba(110, 20, 38, 0.2);
        }

        .card-security-badge-footer {
            margin-top: 12px;
            font-size: 10px;
            color: #94A3B8;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 6px;
            line-height: 1.35;
            max-width: 100%;
            overflow-wrap: break-word;
            word-break: break-word;
        }
    }

    @media (max-width: 480px) {
        .login-main-wrapper {
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            min-height: 100vh !important;
            min-height: 100dvh !important;
            padding: 12px 10px !important;
        }

        .hero-stage-row {
            margin: auto !important;
            max-width: 350px !important;
        }

        .portal-inner-card {
            padding: 18px 14px 14px 14px !important;
        }

        .card-portal-heading {
            font-size: 16.5px !important;
        }

        .card-portal-subcaption {
            font-size: 11px !important;
        }
    }
</style>

<!-- Full-Page Campus Sunset Background with Natural Atmospheric Blur (Img 1) -->
<div class="login-bg-viewport"></div>

<!-- Login Viewport -->
<div class="login-main-wrapper">

    <!-- Top Right Motto Header (No Box) -->
    <header class="top-header-bar">
        <div class="top-motto-wrap">
            <span class="top-motto-text">Shaping Future Leaders</span>
            <span class="top-motto-dash"></span>
        </div>
    </header>

    <!-- Main Content Row -->
    <main class="hero-stage-row">

        <!-- Left Column: Brand & Value Proposition (Shifted Upward, Completely Unboxed with Feathered Blur Blend) -->
        <section class="hero-intro-col">
            <!-- Seamless Organic Blur Blend with Environment -->
            <div class="hero-blur-blend"></div>

            <div class="hero-brand-lockup">
                <!-- Lumora Cluster Script Logo (Top Left - Shifted Upward, Prominent, Large, No Box) -->
                <img src="{{ asset('assets/images/lumora-cluster-script-navy.png') }}" alt="Lumora Cluster" class="brand-script-logo">
                <span class="sr-only">LUMORA CLUSTER</span>
                <!-- Inspired Academy Subheading -->
                <div class="brand-academy-title">INSPIRED ACADEMY</div>
            </div>

            <!-- Fine Hairline Divider (Shifted Downward Slightly) -->
            <div class="brand-hairline-separator"></div>

            <!-- Description (Shifted Downward Slightly for Breathing Room) -->
            <p class="hero-editorial-text">
                A unified, intelligent platform to manage academics, operations, communication and growth — all in one place.
            </p>

            <!-- 3 Value Proposition Features (Shifted Downward, Clean & Open Layout Without Any Box) -->
            <div class="hero-features-strip">
                <!-- Feature 1: All-in-One Platform -->
                <div class="feature-badge-unit">
                    <div class="feature-icon-squircle">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                            <polyline points="2 17 12 22 22 17"></polyline>
                            <polyline points="2 12 12 17 22 12"></polyline>
                        </svg>
                    </div>
                    <div class="feature-text-block">
                        <span class="feature-label-line">All-in-One</span>
                        <span class="feature-label-line">Platform</span>
                    </div>
                </div>

                <div class="feature-divider-bar"></div>

                <!-- Feature 2: Secure & Compliant -->
                <div class="feature-badge-unit">
                    <div class="feature-icon-squircle">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <polyline points="9 12 11 14 15 10"></polyline>
                        </svg>
                    </div>
                    <div class="feature-text-block">
                        <span class="feature-label-line">Secure &amp;</span>
                        <span class="feature-label-line">Compliant</span>
                    </div>
                </div>

                <div class="feature-divider-bar"></div>

                <!-- Feature 3: Scalable for Every School -->
                <div class="feature-badge-unit">
                    <div class="feature-icon-squircle">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="20" x2="18" y2="10"></line>
                            <line x1="12" y1="20" x2="12" y2="4"></line>
                            <line x1="6" y1="20" x2="6" y2="14"></line>
                            <line x1="3" y1="20" x2="21" y2="20"></line>
                        </svg>
                    </div>
                    <div class="feature-text-block">
                        <span class="feature-label-line">Scalable</span>
                        <span class="feature-label-line">for Every School</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Right Column: Institutional Login Card (Expanded Width - The ONLY box on the page) -->
        <section class="hero-card-col">
            <div class="portal-outer-card">
                <div class="portal-inner-card">

                    <!-- Card Header Logo -->
                    <div class="card-brand-emblem-wrap">
                        <img src="{{ asset('assets/images/lumora-logo.png') }}" alt="LUMORA CLUSTER" class="card-brand-emblem-img">
                    </div>

                    <!-- Card Titles -->
                    <h1 class="card-portal-heading">School Management Portal</h1>
                    <p class="card-portal-subcaption">Unified Multi-School Institutional System</p>

                    <!-- Open Book Ornament Divider -->
                    <div class="card-book-divider">
                        <span class="book-divider-line"></span>
                        <span class="book-divider-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                            </svg>
                        </span>
                        <span class="book-divider-line"></span>
                    </div>

                    <!-- Secure Access Banner -->
                    <div class="secure-access-pill">
                        <div class="secure-pill-shield">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <polyline points="9 12 11 14 15 10"></polyline>
                            </svg>
                        </div>
                        <div class="secure-pill-text">
                            <strong class="secure-pill-title">Secure Access</strong>
                            <span class="secure-pill-caption">Please enter your credentials to continue.</span>
                        </div>
                    </div>


                    <!-- Error Alert -->
                    @if ($errors->any())
                        <div class="login-error-alert" role="alert">
                            <div class="login-error-head">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="8" x2="12" y2="12"></line>
                                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                </svg>
                                <span>Authentication Failed:</span>
                            </div>
                            <ul>
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Authentication Form -->
                    <form method="POST" action="{{ route('login') }}" autocomplete="on">
                        @csrf

                        <!-- Username / Admission No. / Email -->
                        <div class="form-field-group">
                            <label for="identity" class="field-label-text">Username / Admission No. / Email</label>
                            <div class="input-box-wrapper">
                                <span class="input-lead-icon">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                </span>
                                <input type="text" id="identity" name="identity" value="{{ old('identity', request('autofill')) }}" required autofocus placeholder="Username, Admission No. or Email" class="portal-text-input">
                            </div>
                        </div>

                        <!-- Password -->
                        <div class="form-field-group">
                            <div class="field-label-split">
                                <label for="password" class="field-label-text" style="margin-bottom: 0;">Password</label>
                                <a href="{{ route('password.request') }}" class="forgot-link-btn">Forgot Password?</a>
                            </div>
                            <div class="input-box-wrapper">
                                <span class="input-lead-icon">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                    </svg>
                                </span>
                                <input type="password" id="password" name="password" value="{{ request('autofill') ? 'lumora123' : '' }}" required placeholder="Password" class="portal-text-input" style="padding-right: 48px;">
                                <button type="button" class="password-eye-toggle" id="togglePwdBtn" aria-label="Toggle password visibility">
                                    <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                            <!-- Real-time Caps Lock Warning Indicator -->
                            <div id="capsLockWarning" class="caps-lock-pill" role="status" aria-live="polite">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 3l7 7h-4v11h-6v-11h-4z"></path>
                                </svg>
                                <span>Caps Lock is ON</span>
                            </div>
                        </div>

                        <!-- Remember Me Checkbox -->
                        <div class="checkbox-row-wrap">
                            <label class="custom-checkbox-label">
                                <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }} class="sr-checkbox-input">
                                <span class="checkbox-styled-box">
                                    <svg class="tick-mark-svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </span>
                                <span class="checkbox-text-caption">Remember login on this device</span>
                            </label>
                        </div>

                        <!-- Sign In Button with Shimmer & Submitting Loading State -->
                        <button type="submit" class="portal-submit-button" id="portalSubmitBtn">
                            <span id="portalSubmitText">Sign In to Portal</span>
                            <svg id="portalSubmitIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </button>
                    </form>

                    <!-- Micro Security Footer -->
                    <div class="card-security-badge-footer">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <polyline points="9 12 11 14 15 10"></polyline>
                        </svg>
                        <span>Protected by <strong>Lumora Security Engine</strong><br><small style="font-size: 10.5px; opacity: 0.85;">Zero Cross-Tenant Leakage &bull; Encrypted</small></span>
                    </div>

                </div>
            </div>
        </section>

    </main>

    <!-- Empty Spacer / Bottom Bar for Balancing (Hidden on mobile) -->
    <div class="login-bottom-spacer"></div>

</div>

<!-- Interactive Client Controls: Visibility, CapsLock & Submit Loading States -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Password Visibility Toggle
    const toggleBtn = document.getElementById('togglePwdBtn');
    const pwdInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');

    if (toggleBtn && pwdInput && eyeIcon) {
        toggleBtn.addEventListener('click', function () {
            const isPassword = pwdInput.type === 'password';
            pwdInput.type = isPassword ? 'text' : 'password';
            eyeIcon.innerHTML = isPassword
                ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>'
                : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
        });
    }

    // 2. Real-time Caps Lock Detection
    const capsWarning = document.getElementById('capsLockWarning');
    if (pwdInput && capsWarning) {
        function evaluateCapsLock(e) {
            let isCaps = false;
            if (e && typeof e.getModifierState === 'function') {
                isCaps = e.getModifierState('CapsLock');
            }
            if (!isCaps && e && e.key && e.key.length === 1) {
                const isUpper = e.key >= 'A' && e.key <= 'Z';
                const isLower = e.key >= 'a' && e.key <= 'z';
                if ((isUpper && !e.shiftKey) || (isLower && e.shiftKey)) {
                    isCaps = true;
                }
            }
            capsWarning.style.display = isCaps ? 'inline-flex' : 'none';
        }
        pwdInput.addEventListener('keydown', evaluateCapsLock);
        pwdInput.addEventListener('keyup', evaluateCapsLock);
        pwdInput.addEventListener('click', evaluateCapsLock);
        pwdInput.addEventListener('blur', function () {
            capsWarning.style.display = 'none';
        });
    }

    // 3. Submit Loading State & Double-Click Prevention
    const loginForm = document.querySelector('form[action="{{ route('login') }}"]');
    const submitBtn = document.getElementById('portalSubmitBtn');

    if (loginForm && submitBtn) {
        loginForm.addEventListener('submit', function (e) {
            if (loginForm.checkValidity()) {
                submitBtn.classList.add('is-submitting');
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <svg class="btn-spinner-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
                        <path d="M12 2a10 10 0 0 1 10 10"></path>
                    </svg>
                    <span>Authenticating...</span>
                `;
            }
        });
    }

    // 4. Restore state on browser back/forward cache navigation
    window.addEventListener('pageshow', function (event) {
        if (submitBtn) {
            submitBtn.classList.remove('is-submitting');
            submitBtn.disabled = false;
            submitBtn.innerHTML = `
                <span id="portalSubmitText">Sign In to Portal</span>
                <svg id="portalSubmitIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            `;
        }
    });
});
</script>
@endsection
