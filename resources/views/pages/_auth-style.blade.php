<style>
    :root {
        --auth-bg: #08111d;
        --auth-panel: rgba(8, 18, 32, 0.82);
        --auth-panel-border: rgba(101, 164, 232, 0.22);
        --auth-panel-inner: rgba(255, 255, 255, 0.03);
        --auth-panel-inner-border: rgba(255, 255, 255, 0.05);
        --auth-ink: #edf4fd;
        --auth-ink-muted: rgba(237, 244, 253, 0.72);
        --auth-ink-soft: rgba(237, 244, 253, 0.46);
        --auth-accent: #3d86f4;
        --auth-accent-strong: #79caff;
        --auth-accent-ring: rgba(61, 134, 244, 0.18);
        --auth-field: rgba(9, 20, 36, 0.96);
        --auth-field-border: rgba(120, 175, 235, 0.28);
        --auth-field-focus: rgba(103, 170, 244, 0.52);
        --auth-danger: #ff7b7b;
        --auth-radius-xl: 26px;
        --auth-radius-lg: 18px;
        --auth-radius-md: 12px;
        --auth-radius-sm: 10px;
        --auth-font-display: "HarmonyOS Sans SC", "PingFang SC", "Microsoft YaHei", "Noto Sans CJK SC", "Source Han Sans SC", "Heiti SC", sans-serif;
        --auth-font-body: "HarmonyOS Sans SC", "PingFang SC", "Microsoft YaHei", "Noto Sans CJK SC", "Source Han Sans SC", "Heiti SC", sans-serif;
    }

    html,
    body {
        height: 100%;
        overflow: hidden;
    }

    .auth-page,
    .auth-page * {
        box-sizing: border-box;
    }

    .auth-page {
        position: relative;
        min-height: 100svh;
        overflow: hidden;
        font-family: var(--auth-font-body);
        color: var(--auth-ink);
        background: radial-gradient(circle at 18% 18%, rgba(61, 134, 244, 0.12), transparent 30%),
        radial-gradient(circle at 84% 16%, rgba(121, 202, 255, 0.08), transparent 24%),
        linear-gradient(140deg, rgba(5, 12, 22, 0.94), rgba(6, 16, 29, 0.84)),
        url('{{ admin_asset($backgroundImage) }}');
        background-size: cover;
        background-position: center;
    }

    .auth-page::before {
        content: "";
        position: absolute;
        inset: 0;
        background:
            linear-gradient(110deg, rgba(4, 10, 19, 0.94) 18%, rgba(4, 10, 19, 0.78) 46%, rgba(4, 10, 19, 0.88) 100%),
            linear-gradient(180deg, rgba(4, 10, 18, 0.2), rgba(4, 10, 18, 0.58));
        pointer-events: none;
    }

    .auth-page::after {
        content: "";
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(90deg, rgba(121, 202, 255, 0.02) 1px, transparent 1px),
            linear-gradient(180deg, rgba(121, 202, 255, 0.02) 1px, transparent 1px);
        background-size: 160px 160px;
        opacity: 0.22;
        pointer-events: none;
        mix-blend-mode: screen;
    }

    .auth-page .auth-mask {
        position: absolute;
        inset: 0;
        background:
            radial-gradient(circle at 78% 22%, rgba(84, 164, 255, 0.1), transparent 20%),
            radial-gradient(circle at 22% 78%, rgba(31, 93, 212, 0.08), transparent 24%);
        z-index: 1;
        pointer-events: none;
    }

    .auth-page .auth-shell {
        position: relative;
        z-index: 2;
        min-height: 100svh;
        max-width: 1240px;
        margin: 0 auto;
        padding: clamp(1.8rem, 4vw, 3.8rem);
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(390px, 460px);
        gap: clamp(2.4rem, 4vw, 4rem);
        align-items: center;
    }

    .auth-page .auth-branding {
        max-width: 520px;
        display: grid;
        gap: 1.15rem;
        align-content: center;
    }

    .auth-page .auth-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        width: fit-content;
        padding: 0.62rem 0.95rem;
        border: 1px solid rgba(121, 202, 255, 0.12);
        border-radius: 999px;
        background: rgba(10, 23, 40, 0.28);
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.03);
        font-size: 0.68rem;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        color: rgba(227, 241, 255, 0.8);
    }

    .auth-page .auth-title {
        margin: 0;
        font-family: var(--auth-font-display);
        font-weight: 700;
        font-size: clamp(2.1rem, 3.2vw, 2.9rem);
        line-height: 1.22;
        letter-spacing: 0.01em;
        color: #f8fbff;
        word-break: keep-all;
    }

    .auth-page .auth-subtitle {
        margin: 0;
        max-width: 460px;
        font-size: 0.9rem;
        line-height: 1.75;
        color: rgba(237, 244, 253, 0.62);
    }

    .auth-page .auth-points {
        display: grid;
        gap: 0.7rem;
        margin-top: 0.2rem;
        color: var(--auth-ink-soft);
        font-size: 0.9rem;
    }

    .auth-page .auth-points span {
        display: flex;
        align-items: center;
        gap: 0.9rem;
    }

    .auth-page .auth-points span::before {
        content: "";
        width: 7px;
        height: 7px;
        flex: 0 0 auto;
        border-radius: 999px;
        background: linear-gradient(135deg, var(--auth-accent), var(--auth-accent-strong));
        box-shadow: 0 0 0 4px rgba(61, 134, 244, 0.08);
    }

    .auth-page .auth-footer {
        margin-top: 0.2rem;
        font-size: 0.72rem;
        letter-spacing: 0.2em;
        text-transform: uppercase;
        color: rgba(243, 248, 255, 0.42);
    }

    .auth-page .auth-form {
        display: flex;
        justify-content: flex-end;
    }

    .auth-page .auth-card {
        position: relative;
        width: 100%;
        padding: 1.5rem;
        border-radius: var(--auth-radius-xl);
        background: linear-gradient(180deg, rgba(10, 21, 37, 0.94), rgba(8, 16, 28, 0.98));
        border: 1px solid var(--auth-panel-border);
        box-shadow: 0 28px 70px rgba(2, 10, 22, 0.44), inset 0 1px 0 rgba(255, 255, 255, 0.03);
        overflow: hidden;
    }

    .auth-page .auth-card::before {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: inherit;
        padding: 1px;
        background: linear-gradient(155deg, rgba(121, 202, 255, 0.22), rgba(255, 255, 255, 0.02), rgba(61, 134, 244, 0.12));
        -webkit-mask:
            linear-gradient(#fff 0 0) content-box,
            linear-gradient(#fff 0 0);
        -webkit-mask-composite: xor;
        mask-composite: exclude;
        pointer-events: none;
    }

    .auth-page .auth-card-header {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .auth-page .auth-brand {
        font-family: var(--auth-font-display);
        font-size: 1.2rem;
        font-weight: 700;
        line-height: 1.1;
        letter-spacing: 0.01em;
        color: #f8fbff;
    }

    .auth-page .auth-meta {
        font-size: 0.66rem;
        letter-spacing: 0.26em;
        text-transform: uppercase;
        color: rgba(243, 248, 255, 0.48);
        white-space: nowrap;
    }

    .auth-page .auth-form-panel {
        padding: 1.1rem;
        border-radius: 18px;
        background: rgba(255, 255, 255, 0.035);
        border: 1px solid rgba(255, 255, 255, 0.06);
    }

    .auth-page .login-box {
        margin: 0;
        width: 100%;
    }

    .auth-page .login-card-body {
        padding: 0;
        background: transparent;
    }

    .auth-page .login-box-msg {
        margin: 0 0 0.85rem;
        color: rgba(237, 244, 253, 0.72);
        font-weight: 600;
        letter-spacing: 0.02em;
    }

    .auth-page .auth-remember {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        margin: 0.85rem 0 0.25rem;
        color: rgba(237, 244, 253, 0.72);
        font-size: 0.85rem;
    }

    .auth-page .auth-remember input[type="checkbox"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .auth-page .auth-remember label {
        position: relative;
        margin: 0;
        padding-left: 26px;
        cursor: pointer;
        user-select: none;
        color: rgba(237, 244, 253, 0.72);
    }

    .auth-page .auth-remember label::before {
        content: "";
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        width: 16px;
        height: 16px;
        border-radius: 6px;
        background: rgba(9, 20, 36, 0.72);
        border: 1px solid rgba(120, 175, 235, 0.28);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
    }

    .auth-page .auth-remember input[type="checkbox"]:focus + label::before {
        box-shadow: 0 0 0 4px var(--auth-accent-ring);
        border-color: rgba(103, 170, 244, 0.62);
    }

    .auth-page .auth-remember input[type="checkbox"]:checked + label::before {
        background: linear-gradient(135deg, var(--auth-accent), var(--auth-accent-strong));
        border-color: rgba(121, 202, 255, 0.55);
        box-shadow: 0 0 0 4px var(--auth-accent-ring);
    }

    .auth-page .auth-remember input[type="checkbox"]:checked + label::after {
        content: "";
        position: absolute;
        left: 5px;
        top: 50%;
        width: 6px;
        height: 10px;
        transform: translateY(-55%) rotate(45deg);
        border-right: 2px solid rgba(255, 255, 255, 0.95);
        border-bottom: 2px solid rgba(255, 255, 255, 0.95);
    }

    .auth-page .auth-divider {
        height: 1px;
        margin: 1rem 0 1.05rem;
        background: linear-gradient(90deg, transparent, rgba(121, 202, 255, 0.18), transparent);
    }

    .auth-page .login-btn {
        width: 100%;
        min-height: 46px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.6rem;
        border-radius: 14px;
        letter-spacing: 0.12em;
        font-weight: 700;
        text-transform: uppercase;
        box-shadow: 0 0 0 4px var(--auth-accent-ring);
    }

    .auth-page .auth-hint {
        margin-top: 0.85rem;
        color: rgba(237, 244, 253, 0.52);
        font-size: 0.78rem;
        line-height: 1.6;
    }

    .auth-page .recaptcha-group .recaptcha-wrap {
        border-radius: 16px;
        padding: 0.85rem 0.9rem;
        background: rgba(255, 255, 255, 0.03);
        border: 1px dashed rgba(121, 202, 255, 0.18);
    }

    .auth-page .auth-recaptcha-note {
        color: rgba(237, 244, 253, 0.6);
        font-size: 0.78rem;
        line-height: 1.6;
    }

    .auth-page .twofactor-qr {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        border-radius: 16px;
        background: rgba(255, 255, 255, 0.04);
        border: 1px dashed rgba(121, 202, 255, 0.18);
        margin: 0.75rem 0 0.5rem;
    }

    .auth-page .twofactor-secret {
        user-select: all;
        padding: 0.7rem 0.85rem;
        border-radius: 14px;
        background: rgba(9, 20, 36, 0.72);
        border: 1px solid rgba(120, 175, 235, 0.22);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        letter-spacing: 0.08em;
        color: rgba(237, 244, 253, 0.86);
        font-size: 0.82rem;
    }

    .auth-page .twofactor-footer {
        margin-top: 0.85rem;
        font-size: 0.78rem;
        color: rgba(237, 244, 253, 0.55);
    }

    @media (max-width: 980px) {
        html, body { overflow: auto; }

        .auth-page .auth-shell {
            grid-template-columns: 1fr;
            align-items: start;
        }

        .auth-page .auth-form {
            justify-content: stretch;
        }
    }
</style>
