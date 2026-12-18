<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>ISPMAN — BOL ISP Manager | Smart ISP Management. Simplified.</title>
<meta name="description" content="ISPMAN by Baizid Online — AI-assisted ISP billing and network management platform. Subscriber management, billing automation, MikroTik integration, and AI intelligence in one platform.">
<meta name="claude:search" content="Marketing landing page for ISPMAN, an ISP billing and network management platform by Baizid Online. Shows a hero pitch, usage stats, six core feature cards (subscriber management, billing, packages, MikroTik integration, monitoring, AI), an AI intelligence section, network automation and security sections, and a closing call to action linking to GitHub. Dark navy and blue enterprise software style, similar to a SaaS product homepage.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  /* =========================================================
     ISPMAN Professional Homepage
     Brand: Baizid Online
     Colors: Navy #0B1F3A | Corporate Blue #1264B5 | Electric Blue #168BFF | Orange #F58220
     ========================================================= */
  :root {
    --navy: #0B1F3A;
    --navy-light: #12294A;
    --blue: #1264B5;
    --blue2: #168BFF;
    --orange: #F58220;
    --white: #FFFFFF;
    --light: #F3F6FA;
    --gray: #64748B;
    --gray-light: #E2E8F0;
    --success: #4ADE80;
    --mono: 'IBM Plex Mono', 'SFMono-Regular', Consolas, monospace;
    --shadow: 0 16px 40px -16px rgba(0, 0, 0, 0.55);
    --bg: #05080F;
    --surface: rgba(255,255,255,0.035);
    --surface-hover: rgba(255,255,255,0.06);
    --border: rgba(255,255,255,0.09);
    --border-hover: rgba(255,255,255,0.2);
    --text: #EDF1F8;
    --text-dim: #8E9BB3;
    color-scheme: dark;
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }

  html { scroll-behavior: smooth; }

  body {
    font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
    color: var(--text);
    background: var(--bg);
    line-height: 1.6;
    font-size: 15px;
    -webkit-font-smoothing: antialiased;
  }

  h1, h2, h3, h4, h5, h6 {
    font-family: 'Inter', sans-serif;
    font-weight: 700;
    letter-spacing: -0.02em;
    line-height: 1.15;
    color: var(--text);
  }

  p { color: var(--text-dim); margin-bottom: 1rem; line-height: 1.7; }
  a { color: var(--blue2); text-decoration: none; transition: color 0.15s; }
  a:hover { color: var(--blue); }

  /* ===================== NAVIGATION ===================== */
  nav {
    position: fixed;
    top: 0; left: 0; right: 0;
    z-index: 1000;
    background: rgba(5, 8, 15, 0.72);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border-bottom: 1px solid var(--border);
    height: 72px;
  }

  .nav-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .logo {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 700;
    font-size: 1.3rem;
    letter-spacing: -0.3px;
    color: var(--text);
  }

  .logo .mark {
    width: 32px; height: 32px;
    border-radius: 8px;
    background: linear-gradient(135deg, var(--blue) 0%, var(--blue2) 100%);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 700; font-size: 1rem;
  }

  .nav-links { display: flex; gap: 2.5rem; align-items: center; }
  .nav-links a {
    font-size: 0.9rem;
    font-weight: 500;
    color: var(--text-dim);
    transition: color 0.15s;
  }
  .nav-links a:hover { color: var(--text); }

  .nav-cta {
    background: var(--blue2);
    color: #fff;
    padding: 0.6rem 1.4rem;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.9rem;
    transition: background 0.2s, transform 0.2s;
  }
  .nav-cta:hover { background: var(--blue); transform: translateY(-1px); }

  /* ===================== HERO ===================== */
  .hero {
    position: relative;
    padding: 120px 2rem 100px;
    background: linear-gradient(135deg, var(--navy) 0%, #12294A 60%, var(--navy) 100%);
    color: #fff;
    overflow: hidden;
  }

  .hero::before {
    content: ''; position: absolute; inset: 0;
    background-image:
      linear-gradient(rgba(255,255,255,0.045) 1px, transparent 1px),
      linear-gradient(90deg, rgba(255,255,255,0.045) 1px, transparent 1px);
    background-size: 56px 56px;
    mask-image: radial-gradient(ellipse 80% 70% at 70% 30%, #000 0%, transparent 72%);
    pointer-events: none;
  }

  .hero-content {
    position: relative;
    z-index: 2;
    max-width: 800px;
  }

  .badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(22, 139, 255, 0.12);
    color: #7fc2ff;
    padding: 7px 14px;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 600;
    border: 1px solid rgba(22, 139, 255, 0.25);
    margin-bottom: 1.5rem;
  }
  .badge svg { width: 14px; height: 14px; flex-shrink: 0; }

  .hero h1 {
    font-size: 3.25rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    line-height: 1.12;
    letter-spacing: -0.02em;
    max-width: 18ch;
  }

  .hero p.sub {
    font-size: 1.25rem;
    color: #cbd5e1;
    max-width: 600px;
    margin-bottom: 2.5rem;
    line-height: 1.6;
  }

  .hero-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
  }

  .btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.9rem 1.75rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.95rem;
    transition: background 0.15s, border-color 0.15s;
    border: none;
    cursor: pointer;
  }

  .btn-primary {
    background: var(--blue2);
    color: #fff;
  }
  .btn-primary:hover { background: #0d76d8; }

  .btn-outline {
    background: transparent;
    color: #fff;
    border: 1px solid rgba(255,255,255,0.3);
  }
  .btn-outline:hover { background: rgba(255,255,255,0.08); border-color: rgba(255,255,255,0.5); }

  /* ===================== STATS ===================== */
  .stats {
    background: rgba(255,255,255,0.015);
    padding: 60px 2rem;
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
  }

  .stats-grid {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 2rem;
    padding: 0 2rem;
  }

  .stat-item {
    background: var(--surface);
    backdrop-filter: blur(8px);
    padding: 2rem;
    border-radius: 16px;
    border: 1px solid var(--border);
    text-align: center;
    transition: border-color 0.2s, background 0.2s;
  }
  .stat-item:hover { border-color: var(--border-hover); background: var(--surface-hover); }

  .stat-number {
    font-family: var(--mono);
    font-size: 2.25rem;
    font-weight: 500;
    color: var(--blue2);
    display: block;
    line-height: 1.1;
  }
  .stat-label {
    font-size: 0.85rem;
    color: var(--text-dim);
    margin-top: 0.5rem;
    font-weight: 500;
  }

  /* ===================== SECTIONS ===================== */
  .section {
    padding: 100px 2rem;
  }

  .container {
    max-width: 1200px;
    margin: 0 auto;
  }

  .section-header {
    text-align: center;
    max-width: 700px;
    margin: 0 auto 4rem;
  }

  .kicker {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--blue);
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 0.75rem;
  }
  .kicker::before { content: ''; width: 16px; height: 2px; background: var(--orange); border-radius: 1px; }

  .section-header h2 {
    font-size: 2.25rem;
    margin-bottom: 1.25rem;
  }

  .section-header p {
    color: var(--text-dim);
    font-size: 1.1rem;
  }

  /* ===================== FEATURES GRID ===================== */
  .features-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 2rem;
  }

  .feature-card {
    background: var(--surface);
    backdrop-filter: blur(8px);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 2.5rem 2rem;
    transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
    display: flex;
    flex-direction: column;
    height: 100%;
  }

  .feature-card:hover {
    box-shadow: var(--shadow);
    border-color: var(--border-hover);
    background: var(--surface-hover);
  }

  .feature-icon {
    width: 44px; height: 44px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 1.5rem;
    background: rgba(22, 139, 255, 0.12);
    color: var(--blue2);
  }
  .feature-icon svg { width: 22px; height: 22px; }

  .feature-card h3 {
    font-size: 1.25rem;
    margin-bottom: 1rem;
  }

  .feature-card p {
    font-size: 0.95rem;
    color: var(--text-dim);
    margin-bottom: 1.5rem;
    flex: 1;
  }

  .feature-tag {
    display: inline-block;
    font-size: 0.78rem;
    font-weight: 600;
    border-radius: 6px;
    padding: 4px 12px;
  }
  .tag-done { background: rgba(74, 222, 128, 0.12); color: var(--success); }
  .tag-planned { background: rgba(251, 191, 36, 0.12); color: #FBBF24; }

  /* ===================== AI SECTION ===================== */
  .ai-section {
    background: linear-gradient(135deg, var(--navy) 0%, var(--navy-light) 100%);
    color: #fff;
    position: relative;
    overflow: hidden;
  }

  .ai-section::before {
    content: ''; position: absolute; inset: 0;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ccircle cx='10' cy='10' r='1.5' fill='white' fill-opacity='0.06'/%3E%3Ccircle cx='90' cy='90' r='1.5' fill='white' fill-opacity='0.04'/%3E%3Ccircle cx='50' cy='30' r='1' fill='white' fill-opacity='0.05'/%3E%3C/svg%3E") repeat;
    opacity: 0.5;
    pointer-events: none;
  }

  .ai-content {
    position: relative;
    z-index: 2;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
  }

  .ai-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4rem;
    align-items: center;
  }

  @media (max-width: 900px) {
    .ai-grid { grid-template-columns: 1fr; gap: 2.5rem; }
    .features-grid { grid-template-columns: 1fr; }
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .hero h1 { font-size: 2.5rem; }
  }

  .ai-text h2 { color: #fff; font-size: 2.25rem; margin-bottom: 1.5rem; }
  .ai-text p { color: #cbd5e1; font-size: 1.1rem; margin-bottom: 2rem; max-width: 500px; }

  .ai-features {
    list-style: none;
    margin-bottom: 2rem;
  }

  .ai-features li {
    margin-bottom: 1rem;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #e2e8f0;
  }

  .ai-features li::before {
    content: '✓';
    color: var(--blue2);
    font-weight: 900;
    flex-shrink: 0;
  }

  .ai-visual {
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px;
    padding: 2rem;
  }

  .ai-card {
    background: rgba(255,255,255,0.03);
    border: 1px solid rgba(255,255,255,0.08);
    border-left: 2px solid var(--blue2);
    border-radius: 8px;
    padding: 1.25rem 1.5rem;
    margin-bottom: 1rem;
  }
  .ai-card:last-child { margin-bottom: 0; }

  .ai-card h4 {
    display: flex; align-items: center; gap: 0.6rem;
    font-size: 1rem; font-weight: 600; color: #fff; margin-bottom: 0.4rem;
  }
  .ai-card h4 svg { width: 18px; height: 18px; color: var(--blue2); flex-shrink: 0; }
  .ai-card p { font-size: 0.9rem; color: #94a3b8; margin: 0; }

  /* ===================== SECURITY ===================== */
  .security-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 2rem;
  }

  .security-item {
    text-align: center;
    padding: 2rem 1.5rem;
    background: var(--surface);
    backdrop-filter: blur(8px);
    border: 1px solid var(--border);
    border-radius: 16px;
    transition: border-color 0.2s, background 0.2s;
  }
  .security-item:hover { border-color: var(--border-hover); background: var(--surface-hover); }

  .security-icon {
    width: 44px; height: 44px;
    border-radius: 10px;
    margin: 0 auto 1.25rem;
    display: flex; align-items: center; justify-content: center;
    background: rgba(22, 139, 255, 0.12);
    color: var(--blue2);
  }
  .security-icon svg { width: 22px; height: 22px; }

  .security-item h4 { font-size: 1rem; margin-bottom: 0.75rem; }
  .security-item p { font-size: 0.85rem; color: var(--text-dim); margin: 0; line-height: 1.5; }

  /* ===================== CTA ===================== */
  .cta {
    background: var(--navy);
    color: #fff;
    padding: 80px 2rem;
    text-align: center;
  }

  .cta-content { max-width: 800px; margin: 0 auto; }

  .cta h2 { color: #fff; font-size: 2.25rem; margin-bottom: 1rem; }
  .cta p { color: #cbd5e1; font-size: 1.15rem; margin-bottom: 2.5rem; }

  .cta-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
  }

  .btn-white {
    background: #fff;
    color: var(--navy);
  }
  .btn-white:hover { background: #f1f5f9; transform: translateY(-2px); }

  /* ===================== FOOTER ===================== */
  footer {
    background: var(--navy);
    color: #94a3b8;
    padding: 60px 2rem 30px;
    border-top: 1px solid rgba(255,255,255,0.08);
  }

  .footer-grid {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 3rem;
    padding: 0 2rem;
  }

  .footer-brand .logo { color: #fff; margin-bottom: 1rem; }
  .footer-brand p { font-size: 0.9rem; line-height: 1.7; max-width: 300px; }

  .footer-col h5 {
    color: #fff;
    font-size: 0.95rem;
    margin-bottom: 1.5rem;
    font-weight: 600;
  }

  .footer-col ul { list-style: none; }
  .footer-col li { margin-bottom: 0.75rem; }
  .footer-col a { color: #94a3b8; font-size: 0.9rem; }
  .footer-col a:hover { color: var(--blue2); }

  .footer-bottom {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem 2rem 1rem;
    border-top: 1px solid rgba(255,255,255,0.08);
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.8rem;
    color: #64748b;
    flex-wrap: wrap;
    gap: 1rem;
  }

  /* ===================== UTILS ===================== */
  .text-center { text-align: center; }
  .orange { color: var(--orange); }
  .blue-text { color: var(--blue2); }
  .navy-text { color: var(--text); }
  .fw-900 { font-weight: 900; }

  /* Mobile menu toggle (hidden by default) */
  .menu-toggle { display: none; background: none; border: none; font-size: 1.5rem; color: var(--text); cursor: pointer; }

  @media (max-width: 768px) {
    .nav-links { display: none; }
    .menu-toggle { display: block; }
    .hero h1 { font-size: 2.2rem; }
    .section { padding: 60px 1.5rem; }
    .section-header h2 { font-size: 2rem; }
    .footer-grid { grid-template-columns: 1fr 1fr; gap: 2rem; }
    .hero-actions { flex-direction: column; align-items: center; }
    .btn { width: 100%; justify-content: center; }
  }
</style>
</head>
<body>

<!-- ================= NAVIGATION ================= -->
<nav>
  <div class="nav-container">
    <a href="#" class="logo">
      <div class="mark">I</div>
      <div>ISP<span class="orange">MAN</span></div>
    </a>
    <div class="nav-links">
      <a href="#features">Features</a>
      <a href="#ai">AI Intelligence</a>
      <a href="#network">Network</a>
      <a href="#security">Security</a>
      <a href="#pricing">Plans</a>
    </div>
    <a href="https://github.com/osman149/ispman" class="nav-cta">Get Started</a>
    <button class="menu-toggle">☰</button>
  </div>
</nav>

<!-- ================= HERO ================= -->
<section class="hero">
  <div class="hero-content">
    <div class="badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="14" width="20" height="6" rx="1.5"></rect><path d="M6 14v-3a6 6 0 0 1 12 0v3"></path><circle cx="7" cy="17" r="0.6" fill="currentColor" stroke="none"></circle><circle cx="11" cy="17" r="0.6" fill="currentColor" stroke="none"></circle></svg>Self-hosted and AI-assisted</div>
    <h1>Smart ISP management, simplified</h1>
    <p class="sub">ISPMAN by Baizid Online is a complete ISP billing and AI-assisted network management platform. Manage subscribers, automate billing, control MikroTik routers, and run your ISP from one unified platform.</p>
    <div class="hero-actions">
      <a href="#features" class="btn btn-primary">Explore features</a>
      <a href="https://github.com/osman149/ispman" class="btn btn-outline">View on GitHub</a>
    </div>
  </div>
</section>

<!-- ================= STATS ================= -->
<section class="stats">
  <div class="stats-grid">
    <div class="stat-item">
      <span class="stat-number">5</span>
      <span class="stat-label">AI Phases Delivered</span>
    </div>
    <div class="stat-item">
      <span class="stat-number">18</span>
      <span class="stat-label">Additive Migrations</span>
    </div>
    <div class="stat-item">
      <span class="stat-number">6</span>
      <span class="stat-label">LLM Providers</span>
    </div>
    <div class="stat-item">
      <span class="stat-number">48+</span>
      <span class="stat-label">Database Tables</span>
    </div>
  </div>
</section>

<!-- ================= FEATURES ================= -->
<section class="section" id="features">
  <div class="container">
    <div class="section-header">
      <div class="kicker">Core Capabilities</div>
      <h2>Everything an ISP Needs</h2>
      <p>Centralized subscriber management, billing automation, network control and business intelligence — built for ISPs, telecoms and broadband operators.</p>
    </div>

    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"></circle><path d="M3 20c0-3 2.5-5 6-5s6 2 6 5"></path><path d="M16 8a3 3 0 1 1 0 6"></path><path d="M16.5 14.5c2 .3 3.5 1.8 3.5 4.5"></path></svg></div>
        <h3>Subscriber Management</h3>
        <p>Complete customer lifecycle — activation, suspension, package assignment, connection details and account history in one view.</p>
        <span class="feature-tag tag-done">Implemented</span>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5.5" width="19" height="13" rx="2"></rect><line x1="2.5" y1="10" x2="21.5" y2="10"></line><line x1="6" y1="14.5" x2="10" y2="14.5"></line></svg></div>
        <h3>Billing &amp; Finance</h3>
        <p>Automated invoicing, flexible billing cycles, payment collection, overdue tracking, credit notes and double-entry ledger.</p>
        <span class="feature-tag tag-done">Implemented</span>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8l9-4 9 4-9 4-9-4z"></path><path d="M3 8v8l9 4 9-4V8"></path><path d="M12 12v8"></path></svg></div>
        <h3>Package Management</h3>
        <p>Flexible package definitions with calendar, fixed-monthly and anniversary billing modes, plus pro-rating for partial periods.</p>
        <span class="feature-tag tag-done">Implemented</span>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18"></path><path d="M12 3c2.5 2.5 3.8 5.7 3.8 9s-1.3 6.5-3.8 9c-2.5-2.5-3.8-5.7-3.8-9S9.5 5.5 12 3z"></path></svg></div>
        <h3>MikroTik Integration</h3>
        <p>Direct RouterOS API (v6/v7) integration for PPP/Hotspot provisioning, speed changes, suspension and session management.</p>
        <span class="feature-tag tag-done">Implemented</span>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10"></path><path d="M12 20V4"></path><path d="M20 20v-6"></path></svg></div>
        <h3>Network Monitoring</h3>
        <p>Router health scoring, CPU/memory/temperature, bandwidth utilization, active sessions and network incident tracking.</p>
        <span class="feature-tag tag-done">Implemented</span>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="7" width="10" height="10" rx="1.5"></rect><path d="M10 2.5v3M14 2.5v3M10 18.5v3M14 18.5v3M2.5 10h3M2.5 14h3M18.5 10h3M18.5 14h3"></path></svg></div>
        <h3>AI Intelligence</h3>
        <p>Natural-language queries, revenue forecasting, churn prediction, anomaly detection and predictive maintenance.</p>
        <span class="feature-tag tag-done">Implemented</span>
      </div>
    </div>
  </div>
</section>

<!-- ================= AI INTELLIGENCE ================= -->
<section class="ai-section" id="ai">
  <div class="ai-content">
    <div class="ai-grid">
      <div class="ai-text">
        <div class="kicker" style="color: var(--blue2);">AI intelligence engine</div>
        <h2>Smarter ISP operations through AI</h2>
        <p>ISPMAN's AI Intelligence Engine provides provider-independent AI assistance across operations, billing and network management. Works fully without an API key using a local deterministic engine.</p>
        <ul class="ai-features">
          <li><strong>AI Management Assistant:</strong> natural-language queries in English and Bengali</li>
          <li><strong>Revenue Forecasting:</strong> linear trend forecasts for financial planning</li>
          <li><strong>Churn Prediction:</strong> identify at-risk subscribers before they leave</li>
          <li><strong>Anomaly Detection:</strong> spot unusual network behavior automatically</li>
          <li><strong>Predictive Maintenance:</strong> bandwidth exhaustion and recurring problem detection</li>
          <li><strong>Health Scoring:</strong> router (0–100) and business (0–100) health scores</li>
        </ul>
        <a href="#" class="btn btn-primary" style="background: var(--blue2);">Learn more about AI</a>
      </div>
      <div class="ai-visual">
        <div class="ai-card">
          <h4><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="9" rx="1.5"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>Secure by design</h4>
          <p>API keys encrypted at rest (AES-256-GCM), never displayed after saving.</p>
        </div>
        <div class="ai-card">
          <h4><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6l7-3z"></path></svg>Read-only by default</h4>
          <p>AI diagnostics never execute destructive actions on routers or billing data.</p>
        </div>
        <div class="ai-card">
          <h4><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6l7-3z"></path><line x1="12" y1="9" x2="12" y2="13"></line><circle cx="12" cy="16.3" r="0.6" fill="currentColor" stroke="none"></circle></svg>Prompt injection protection</h4>
          <p>16-pattern detection with audit logging blocks jailbreak attempts.</p>
        </div>
        <div class="ai-card">
          <h4><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15a8 8 0 1 1 16 0"></path><path d="M12 15l4-5"></path></svg>Rate limiting</h4>
          <p>Per-user/provider quotas for requests, tokens and USD cost ceilings.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= NETWORK ================= -->
<section class="section" id="network">
  <div class="container">
    <div class="section-header text-center">
      <div class="kicker">Network automation</div>
      <h2>Your entire network, one control center</h2>
      <p>Centralized MikroTik router management with the BOL Network Agent — your servers never connect directly to customer routers.</p>
    </div>

    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 2v6"></path><path d="M15 2v6"></path><path d="M6 8h12v4a6 6 0 0 1-12 0V8z"></path><path d="M12 18v4"></path></svg></div>
        <h3>Direct RouterOS API</h3>
        <p>Native MikroTik RouterOS v6/v7 integration without exposing router credentials to the public internet.</p>
        <span class="feature-tag tag-done">Implemented</span>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="14" width="18" height="6" rx="1.5"></rect><path d="M7 14v-3a5 5 0 0 1 10 0v3"></path><circle cx="7.5" cy="17" r="0.6" fill="currentColor" stroke="none"></circle><circle cx="11" cy="17" r="0.6" fill="currentColor" stroke="none"></circle></svg></div>
        <h3>Multi-Router Management</h3>
        <p>Manage 5–10+ routers from one console with per-router health, status and automatic operation controls.</p>
        <span class="feature-tag tag-done">Implemented</span>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="3.5"></circle><path d="M10.5 12.5L19 4"></path><path d="M16 7l2.5 2.5"></path><path d="M13 10l2 2"></path></svg></div>
        <h3>PPPoE Subscriber Management</h3>
        <p>Create, update and remove PPP secrets, assign profiles, set rate limits and manage static addresses.</p>
        <span class="feature-tag tag-done">Implemented</span>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z"></path></svg></div>
        <h3>Active Session Monitoring</h3>
        <p>View live PPP/Hotspot sessions, disconnect users and track session history per router.</p>
        <span class="feature-tag tag-done">Implemented</span>
      </div>
    </div>
  </div>
</section>

<!-- ================= SECURITY ================= -->
<section class="section" id="security">
  <div class="container">
    <div class="section-header text-center">
      <div class="kicker">Enterprise security</div>
      <h2>Built for reliable ISP operations</h2>
      <p>Role-based access, encrypted credentials and audit-grade logging for mission-critical ISP infrastructure.</p>
    </div>

    <div class="security-grid">
      <div class="security-item">
        <div class="security-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="5" x2="5" y2="19"></line><line x1="12" y1="5" x2="12" y2="19"></line><line x1="19" y1="5" x2="19" y2="19"></line><circle cx="5" cy="9" r="2"></circle><circle cx="12" cy="15" r="2"></circle><circle cx="19" cy="7" r="2"></circle></svg></div>
        <h4>Role-Based Access</h4>
        <p>Fine-grained permissions on every route and controller for admin, accountant, support and technician roles.</p>
      </div>
      <div class="security-item">
        <div class="security-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="3.5"></circle><path d="M10.5 12.5L19 4"></path><path d="M16 7l2.5 2.5"></path></svg></div>
        <h4>Secure Auth</h4>
        <p>Bcrypt password hashing, isolated admin and portal sessions, CSRF protection on all POST routes.</p>
      </div>
      <div class="security-item">
        <div class="security-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6l7-3z"></path></svg></div>
        <h4>Encrypted Secrets</h4>
        <p>AES-256-GCM encryption for stored router passwords, AI API keys and integration secrets.</p>
      </div>
      <div class="security-item">
        <div class="security-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="12" height="17" rx="1.5"></rect><path d="M9 4V3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v1"></path><line x1="9" y1="10" x2="15" y2="10"></line><line x1="9" y1="14" x2="15" y2="14"></line><line x1="9" y1="18" x2="13" y2="18"></line></svg></div>
        <h4>Audit Logging</h4>
        <p>Hash-chain integrity audit logging for all state changes plus dedicated AI audit logs.</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= CTA ================= -->
<section class="cta" id="pricing">
  <div class="cta-content">
    <h2>Ready to modernize your ISP?</h2>
    <p>Download ISPMAN from GitHub and deploy on cPanel, VPS or your own infrastructure in minutes.</p>
    <div class="cta-actions">
      <a href="https://github.com/osman149/ispman" class="btn btn-white">View on GitHub</a>
      <a href="#features" class="btn btn-outline">Feature tour</a>
    </div>
  </div>
</section>

<!-- ================= FOOTER ================= -->
<footer>
  <div class="footer-grid">
    <div class="footer-brand">
      <div class="logo">
        <div class="mark">I</div>
        <div>ISP<span class="blue-text">MAN</span></div>
      </div>
      <p>ISP billing and network management, built by Baizid Online.</p>
    </div>
    <div class="footer-col">
      <h5>Product</h5>
      <ul>
        <li><a href="#features">Features</a></li>
        <li><a href="#ai">AI Intelligence</a></li>
        <li><a href="#network">Network</a></li>
        <li><a href="#security">Security</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h5>Resources</h5>
      <ul>
        <li><a href="https://github.com/osman149/ispman">GitHub Repository</a></li>
        <li><a href="#">Documentation</a></li>
        <li><a href="#">Deployment Guide</a></li>
        <li><a href="#">API Reference</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h5>Company</h5>
      <ul>
        <li><a href="https://www.baizid.online">Baizid Online</a></li>
        <li><a href="#">About</a></li>
        <li><a href="#">Contact</a></li>
        <li><a href="#">Privacy</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <span>© 2026 Baizid Online. All rights reserved.</span>
    <span>ISPMAN v1.0</span>
  </div>
</footer>

</body>
</html>
