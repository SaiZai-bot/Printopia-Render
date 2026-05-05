<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printopia - Custom Design Prints</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-gold: #e7a821;
            --brand-gold-deep: #d79511;
            --brand-navy: #10224f;
            --text-dark: #202327;
            --text-muted: #5a6072;
            --surface: #f5f6f8;
            --white: #ffffff;
            --danger: #b22619;
            --shadow-card: 0 12px 24px rgba(16, 34, 79, 0.14);
            --shadow-soft: 0 8px 18px rgba(16, 34, 79, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        html {
            font-size: 16px;
        }

        body {
            margin: 0;
            font-family: "Sora", sans-serif;
            color: var(--text-dark);
            background: linear-gradient(180deg, #f7f8fb 0%, #eef1f8 100%);
            overflow-x: hidden;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        main {
            flex: 1 0 auto;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .container {
            width: min(1680px, 97vw);
            margin: 0 auto;
        }

        .topbar .container,
        .site-footer .container {
            width: 100%;
            max-width: none;
            padding-left: clamp(20px, 4vw, 84px);
            padding-right: clamp(20px, 4vw, 84px);
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: var(--brand-gold);
            border-bottom: 1px solid rgba(16, 34, 79, 0.15);
            box-shadow: 0 6px 18px rgba(16, 34, 79, 0.15);
        }

        .topbar-inner {
            min-height: 78px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            font-size: 1.25rem;
            color: #0d1f49;
            flex: 1;
        }

        .logo-mark {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #0d1f49;
            color: #f8cd64;
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 1.05rem;
        }

        .main-nav {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: clamp(16px, 1.9vw, 30px);
            font-size: 0.88rem;
            color: #162757;
            flex: 1.15;
        }

        .main-nav a {
            position: relative;
            font-weight: 600;
            opacity: 0.9;
            padding: 8px 0;
        }

        .main-nav a.active::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: 0;
            width: 100%;
            height: 3px;
            background: #112255;
            border-radius: 99px;
        }

        .user-menu {
            position: relative;
            margin-left: auto;
        }

        .user-chip-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 13px;
            border-radius: 12px;
            border: 2px solid #122459;
            background: rgba(255, 255, 255, 0.3);
            font-size: 0.78rem;
            font-weight: 600;
            color: #132559;
            cursor: pointer;
            font-family: inherit;
            line-height: 1;
        }

        .user-dropdown {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            min-width: 180px;
            border: 1px solid #d7deee;
            border-radius: 12px;
            background: #ffffff;
            box-shadow: 0 12px 22px rgba(16, 34, 79, 0.16);
            overflow: hidden;
            display: none;
            z-index: 80;
        }

        .user-menu:hover .user-dropdown,
        .user-menu:focus-within .user-dropdown {
            display: block;
        }

        .hero {
            position: relative;
            min-height: clamp(440px, calc(100vh - 78px), 760px);
            display: grid;
            place-items: center;
            overflow: hidden;
            background:
                linear-gradient(140deg, rgba(16, 34, 79, 0.7), rgba(16, 34, 79, 0.35)),
                url("https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?auto=format&fit=crop&w=1600&q=80") center/cover no-repeat;
        }

        .hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.18), transparent 48%);
        }

        .hero-card {
            position: relative;
            width: min(980px, 92vw);
            background: rgba(20, 36, 72, 0.55);
            backdrop-filter: blur(3px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 14px;
            color: var(--white);
            text-align: center;
            padding: 52px 40px;
            animation: rise-in 0.8s ease-out both;
        }

        .hero h1 {
            margin: 0;
            font-size: clamp(2.4rem, 5vw, 3.8rem);
            line-height: 1.2;
            letter-spacing: 0.2px;
        }

        .hero p {
            margin: 16px auto 28px;
            max-width: 700px;
            color: rgba(255, 255, 255, 0.92);
            font-size: 1.06rem;
            line-height: 1.55;
        }

        .hero-cta {
            display: inline-block;
            padding: 16px 34px;
            border-radius: 9px;
            font-size: 0.97rem;
            font-weight: 700;
            letter-spacing: 0.2px;
            background: linear-gradient(180deg, #bf2e1e 0%, #9c1e13 100%);
            color: var(--white);
            box-shadow: 0 10px 18px rgba(140, 23, 13, 0.4);
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }

        .hero-cta:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 24px rgba(140, 23, 13, 0.5);
        }

        .section {
            padding: clamp(56px, 7vw, 92px) 0;
        }

        .section-title {
            text-align: center;
            margin-bottom: 16px;
            color: var(--brand-navy);
            font-size: clamp(2.1rem, 4vw, 3.2rem);
            line-height: 1.12;
        }

        .section-subtitle {
            margin: 0 auto;
            max-width: 920px;
            text-align: center;
            color: var(--danger);
            font-size: 1.04rem;
            font-weight: 600;
        }

        .features-grid {
            margin-top: 36px;
            display: grid;
            grid-template-columns: repeat(3, minmax(320px, 1fr));
            gap: 30px;
        }

        .feature-card {
            background: var(--white);
            border-radius: 16px;
            box-shadow: var(--shadow-card);
            border: 1px solid #e9edf7;
            min-height: 280px;
            padding: 36px 30px;
            text-align: center;
            animation: rise-in 0.85s ease both;
        }

        .feature-icon {
            font-size: 2.35rem;
            line-height: 1;
            margin-bottom: 16px;
        }

        .feature-card h3 {
            margin: 0 0 12px;
            color: #b32319;
            font-size: 1.34rem;
        }

        .feature-card p {
            margin: 0;
            color: #3f4454;
            font-size: 0.98rem;
            line-height: 1.65;
        }

        .steps-grid {
            margin-top: 34px;
            display: grid;
            grid-template-columns: repeat(5, minmax(220px, 1fr));
            gap: 18px;
        }

        .step-card {
            background: var(--white);
            border-radius: 14px;
            box-shadow: var(--shadow-soft);
            border: 1px solid #e6ebf6;
            min-height: 230px;
            padding: 26px 18px;
            text-align: center;
            animation: rise-in 0.95s ease both;
        }

        .step-icon {
            display: inline-grid;
            place-items: center;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 1px solid #d5dbeb;
            margin-bottom: 14px;
            color: #1f346e;
            font-size: 1.1rem;
        }

        .step-card h4 {
            margin: 0 0 10px;
            font-size: 1.06rem;
            color: #b32319;
        }

        .step-card p {
            margin: 0;
            font-size: 0.91rem;
            line-height: 1.55;
            color: #4d5366;
        }

        .cta-wrap {
            margin-top: 42px;
            display: grid;
            place-items: center;
        }

        .cta-panel {
            width: min(920px, 96vw);
            border-radius: 16px;
            background: var(--white);
            border: 1px solid #e5eaf5;
            box-shadow: var(--shadow-card);
            padding: 48px 36px;
            text-align: center;
        }

        .cta-panel h3 {
            margin: 0;
            font-size: clamp(1.6rem, 4vw, 2.4rem);
            color: #b32319;
        }

        .cta-panel p {
            margin: 12px auto 24px;
            max-width: 760px;
            font-size: 1rem;
            color: #4c5162;
        }

        .cta-button {
            display: inline-block;
            min-width: 300px;
            padding: 16px 30px;
            border-radius: 9px;
            background: linear-gradient(180deg, #bf2e1e 0%, #9c1e13 100%);
            color: var(--white);
            font-weight: 700;
            font-size: 0.98rem;
            box-shadow: 0 10px 16px rgba(146, 23, 12, 0.36);
            transition: transform 0.2s ease;
        }

        .cta-button:hover {
            transform: translateY(-2px);
        }

        .floating-actions {
            position: fixed;
            right: 20px;
            bottom: 120px;
            z-index: 60;
            width: 60px;
            height: 60px; /* Start small so it doesn't block clicks elsewhere */
            display: flex;
            justify-content: center;
            align-items: flex-end;
            transition: height 0.3s ease;
        }
        
        /* Expand the height on hover so you can reach the top bubbles */
        .floating-actions:hover {
            height: 220px;
        }
        
        /* Base bubble style */
        .floating-actions a {
            position: absolute;
            bottom: 0; 
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--brand-gold);
            border: 2px solid #1b2e63;
            display: grid;
            place-items: center;
            color: #14285c;
            font-size: 1.2rem;
            box-shadow: 0 4px 10px rgba(16, 34, 79, 0.3);
            
            /* Smooth bounce transition */
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            
            /* Initially hidden/shrunk behind the main button */
            opacity: 0;
            transform: scale(0.5); 
            pointer-events: none; /* Can't click them while hidden */
        }
        
        /* THE MAIN BUTTON (The trigger) */
        .floating-actions a:last-child {
            z-index: 10;
            opacity: 1;
            transform: scale(1);
            background: var(--brand-navy);
            color: var(--brand-gold);
            pointer-events: auto;
        }
        
        /* EXPAND ON HOVER */
        .floating-actions:hover a {
            opacity: 1;
            transform: scale(1);
            pointer-events: auto;
        }
        
        /* Individual Spacing */
        .floating-actions:hover a:nth-child(1) {
            transform: translateY(-130px);
        }
        
        .floating-actions:hover a:nth-child(2) {
            transform: translateY(-65px);
        }
        
        /* Specific Hover scale for buttons once expanded */
        .floating-actions a:hover {
            filter: brightness(1.1);
            transform: scale(1.1) !important;
        }
        
        /* Ensure the hover state doesn't jitter the scale */
        .floating-actions:hover a:nth-child(1):hover { transform: translateY(-130px) scale(1.1) !important; }
        .floating-actions:hover a:nth-child(2):hover { transform: translateY(-65px) scale(1.1) !important; }
        .floating-actions:hover a:last-child:hover { transform: scale(1.1) !important; }
        
        /* Improved Chat UI */
        .floating-popup {
            position: fixed;
            bottom: 25px;
            right: 25px;
            width: 360px;
            height: 550px;
            background: var(--white);
            border-radius: 16px;
            box-shadow: var(--shadow-card);
            display: none;
            flex-direction: column;
            overflow: hidden;
            z-index: 2000;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            border: 1px solid rgba(16, 34, 79, 0.1);
        }

        /* Header - Solid Navy with Gold accents */
        .popup-header {
            padding: 18px;
            color: var(--white);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--brand-navy);
            border-bottom: 3px solid var(--brand-gold);
        }

        .popup-header span {
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

/* Body - Using your --surface color for contrast */
        .popup-body {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
            background: var(--surface);
        }

        /* Chat Bubbles */
        .msg {
            max-width: 80%;
            padding: 10px 14px;
            border-radius: 15px;
            font-size: 0.9rem;
            line-height: 1.4;
            position: relative;
        }

        .msg.admin {
            align-self: flex-start;
            background: var(--white);
            color: var(--text-dark);
            border-radius: 12px 12px 12px 0;
            padding: 12px 16px;
            font-size: 0.92rem;
            box-shadow: var(--shadow-soft);
            border: 1px solid rgba(16, 34, 79, 0.05);
            max-width: 85%;
        }

        .msg.user {
            align-self: flex-end;
            background: var(--brand-gold);
            color: var(--brand-navy); /* Navy text on gold background is highly readable */
            font-weight: 500;
            border-radius: 12px 12px 0 12px;
            padding: 12px 16px;
            font-size: 0.92rem;
            box-shadow: 0 4px 10px rgba(231, 168, 33, 0.2);
            max-width: 85%;
        }

        .popup-footer {
            padding: 15px;
            display: flex;
            gap: 10px;
            background: var(--white);
            border-top: 1px solid #eee;
        }

        #chat-input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #e0e4ec;
            border-radius: 25px;
            outline: none;
            font-family: inherit;
            transition: border-color 0.2s;
        }

        #chat-input:focus {
            border-color: var(--brand-gold);
        }

        #send-btn {
            background: var(--brand-navy);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            display: grid;
            place-items: center;
            transition: transform 0.2s;
        }

        #send-btn:hover {
            transform: scale(1.1);
            background: #1a357a;
        }

        #ai-input {
            flex: 1;
            border: 2px solid var(--surface);
            padding: 10px 15px;
            border-radius: 25px;
            outline: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        #ai-input:focus {
            border-color: var(--brand-gold);
            background: var(--white);
        }

        #ai-send-btn {
            background: var(--brand-navy);
            color: var(--brand-gold);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.2s, background 0.2s;
        }

        #ai-send-btn:hover {
            background: var(--brand-gold-deep);
            color: var(--brand-navy);
            transform: scale(1.05);
        }

        /* Improved Call UI Specifics */
        .call-ui .popup-body {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            background: radial-gradient(circle at center, #ffffff 0%, #f0f2f5 100%);
        }

        .avatar-circle {
            width: 100px;
            height: 100px;
            background: var(--brand-navy);
            color: var(--brand-gold);
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            box-shadow: 0 0 0 0 rgba(16, 34, 79, 0.2);
            animation: pulse-border 2s infinite;
        }

        #call-label {
            margin: 0;
            font-size: 1.2rem;
            color: var(--brand-navy);
        }

        #call-timer {
            margin: 8px 0 0;
            font-family: monospace;
            font-size: 1.1rem;
            color: var(--text-muted);
            letter-spacing: 1px;
        }

        .call-actions {
            justify-content: center;
            padding: 25px;
            gap: 30px;
        }

        .call-btn {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            display: grid;
            place-items: center;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .call-btn:hover {
            transform: scale(1.1);
        }

        .btn-success { background-color: #28a745; color: white; }
        .btn-danger { background-color: var(--danger); color: white; }

        @keyframes pulse-border {
            0% { box-shadow: 0 0 0 0 rgba(16, 34, 79, 0.4); }
            70% { box-shadow: 0 0 0 20px rgba(16, 34, 79, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 34, 79, 0); }
        }

        .site-footer {
            margin-top: 48px;
            background: var(--brand-gold);
            border-top: 1px solid #cc9516;
            color: #172a5d;
            padding: 44px 0 20px;
            margin-top: auto;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr 1fr 1.2fr;
            gap: 34px;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            margin-bottom: 14px;
            font-size: 1.3rem;
        }

        .site-footer h5 {
            margin: 0 0 14px;
            font-size: 1.12rem;
        }

        .site-footer p,
        .site-footer li {
            margin: 0;
            font-size: 0.95rem;
            line-height: 1.7;
            color: rgba(15, 33, 78, 0.95);
        }

        .site-footer ul {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 8px;
        }

        .footer-bottom {
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid rgba(16, 34, 79, 0.35);
            font-size: 0.9rem;
            font-weight: 600;
            color: #0f2358;
            text-align: center;
        }

        @keyframes rise-in {
            from {
                opacity: 0;
                transform: translateY(16px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 1280px) {
            html {
                font-size: 16px;
            }

            .topbar-inner {
                min-height: 80px;
            }

            .steps-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 1080px) {
            .main-nav {
                font-size: 0.87rem;
                gap: 16px;
            }

            .features-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .steps-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .footer-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 780px) {
            .container {
                width: min(1400px, 94vw);
            }

            .topbar .container,
            .site-footer .container {
                padding-left: 14px;
                padding-right: 14px;
            }

            .topbar-inner {
                flex-wrap: wrap;
                justify-content: center;
                min-height: auto;
                padding: 14px 0;
            }

            .logo,
            .user-menu {
                flex: 0 0 auto;
                margin-left: 0;
            }

            .main-nav {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
                gap: 18px;
                font-size: 0.92rem;
            }

            .hero {
                min-height: 420px;
            }

            .hero-card {
                width: 94vw;
                padding: 34px 22px;
            }

            .hero p {
                font-size: 1rem;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .steps-grid {
                grid-template-columns: 1fr;
            }

            .feature-card,
            .step-card {
                min-height: auto;
            }

            .footer-grid {
                grid-template-columns: 1fr;
            }

            .floating-actions {
                right: 10px;
                bottom: 84px;
            }
        }
    </style>
</head>
<body>
    <?= view('include/nav_view', ['activePage' => 'home']); ?>

    <section class="hero" id="main-content">
        <div class="hero-card">
            <h1>Custom Design Prints</h1>
            <p>Design your custom print products and place orders in minutes with a production-ready workflow.</p>
            <a href="<?= base_url('custom-order'); ?>" class="hero-cta">Start your order now</a>
        </div>
    </section>

    <main>
        <section class="section">
            <div class="container">
                <h2 class="section-title">Why Choose Us</h2>
                <p class="section-subtitle">Complete custom design prints from orders to 3D visuals with professional quality guaranteed.</p>

                <div class="features-grid">
                    <article class="feature-card">
                        <div class="feature-icon">🎨</div>
                        <h3>Easy Design Tools</h3>
                        <p>Create beautiful layouts in minutes using our intuitive, beginner-friendly interface and drag-and-drop features.</p>
                    </article>
                    <article class="feature-card">
                        <div class="feature-icon">✓</div>
                        <h3>Premium Quality Printing</h3>
                        <p>Experience vibrant colors and sharp details with our high-definition, professional-grade production process.</p>
                    </article>
                    <article class="feature-card">
                        <div class="feature-icon">3D</div>
                        <h3>Real Time 3D Preview</h3>
                        <p>Visualize your creation from every angle with an interactive, instant digital render before you commit to final print.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="section" id="workflow">
            <div class="container">
                <h2 class="section-title">How it works</h2>
                <p class="section-subtitle">From design to orders, experience our simple steps in custom print process.</p>

                <div class="steps-grid">
                    <article class="step-card">
                        <div class="step-icon">↖</div>
                        <h4>Select</h4>
                        <p>Browse our extensive catalog to find the perfect product to start your custom canvas project.</p>
                    </article>
                    <article class="step-card">
                        <div class="step-icon">◉</div>
                        <h4>Design</h4>
                        <p>Bring your vision to life using our versatile suite of creative tools and customizable templates.</p>
                    </article>
                    <article class="step-card">
                        <div class="step-icon">◻</div>
                        <h4>Order</h4>
                        <p>Complete your purchase with a streamlined checkout process designed for speed and security.</p>
                    </article>
                    <article class="step-card">
                        <div class="step-icon">⌁</div>
                        <h4>Negotiate price</h4>
                        <p>Request a custom quote for bulk orders to ensure you get the best possible value for your budget.</p>
                    </article>
                    <article class="step-card">
                        <div class="step-icon">☰</div>
                        <h4>Save Designs</h4>
                        <p>Securely store your work-in-progress or finished masterpieces to your account for easy editing and reordering.</p>
                    </article>
                </div>

                <div class="cta-wrap">
                    <div class="cta-panel">
                        <h3>Ready to Order?</h3>
                        <p>Create stunning layouts in minutes using our intuitive, beginner-friendly interface and drag-and-drop features.</p>
                        <a href="<?= base_url('custom-order'); ?>" class="cta-button">Place your order now →</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <aside class="floating-actions" aria-label="Quick actions">
        <a href="javascript:void(0)" onclick="togglePopup('call-popup')" aria-label="Call">☎</a>
        <a href="javascript:void(0)" onclick="togglePopup('ai-chat-popup')" aria-label="AI Assistant">🤖</a>
        <a href="javascript:void(0)" onclick="togglePopup('chat-popup')" aria-label="Chat">💬</a>
    </aside>

    <?= view('include/foot_view'); ?>
    <script src="<?= base_url('hci-assist.js'); ?>"></script>
    
    <!-- customer to Admin Chat UI -->
    <div id="chat-popup" class="floating-popup">
        <div class="popup-header">
            <span>Chat Support</span>
            <button onclick="togglePopup('chat-popup')" style="background:none; border:none; color:white; cursor:pointer; font-size:1.5rem;">&times;</button>
        </div>
        <div id="chat-messages" class="popup-body">
            <div class="msg admin">Hello! How can we help you with your print order today?</div>
        </div>
        <div class="popup-footer">
            <input type="text" id="chat-input" placeholder="Type your message...">
            <button id="send-btn">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
            </button>
        </div>
    </div>

    <!-- Improved AI Chat UI --> 
    <div id="ai-chat-popup" class="floating-popup">
        <div class="popup-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 10px; height: 10px; background: #4ade80; border-radius: 50%; box-shadow: 0 0 8px #4ade80;"></div>
                <span>Printopia AI Assistant</span>
            </div>
            <button onclick="togglePopup('ai-chat-popup')" style="background:none; border:none; color:var(--brand-gold); cursor:pointer; font-size:1.8rem; line-height: 1;">&times;</button>
        </div>
        
        <div id="ai-messages" class="popup-body">
            <div class="msg admin">
                Welcome to <strong>Printopia</strong>! 🏗️ <br><br>
                How can I assist you with your 3D printing project today?
            </div>
        </div>
        
        <div class="popup-footer">
            <input type="text" id="ai-input" placeholder="Type your message...">
            <button id="ai-send-btn">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
                    <path d="M3.4 22L21 12 3.4 2 3 9l13 3-13 3z"></path>
                </svg>
            </button>
        </div>
    </div>

    <!-- customer to admin Call UI -->
    <div id="call-popup" class="floating-popup call-ui">
        <div class="popup-header">
            <span>Voice Call</span>
            <button onclick="togglePopup('call-popup')" style="background:none; border:none; color:white; cursor:pointer; font-size:1.5rem;">&times;</button>
        </div>
        
        <div class="popup-body">
            <div class="avatar-circle">A</div>
            <h4 id="call-label">Ready to call</h4>
            <p id="call-timer">00:00</p>
        </div>
        
        <div class="popup-footer call-actions">
            <button id="start-call-btn" class="call-btn btn-success" title="Start Call">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
            </button>
            
            <button id="end-call-btn" class="call-btn btn-danger" title="End Call">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.68 13.31a16 16 0 0 0 3.41 2.6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7 2 2 0 0 1 1.72 2v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.42 19.42 0 0 1-3.33-2.67m-2.67-3.34a19.79 19.79 0 0 1-3.07-8.63A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91"></path><line x1="23" y1="1" x2="1" y2="23"></line></svg>
            </button>
        </div>
        <audio id="remote-audio" autoplay playsinline></audio>
    </div>
</body>

<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>

<script>
    // 1. INITIALIZE SUPABASE
    const SUPABASE_URL = 'https://minktbutnmxwcinfxwpa.supabase.co';
    const SUPABASE_KEY = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Im1pbmt0YnV0bm14d2NpbmZ4d3BhIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzU3MDkyMTcsImV4cCI6MjA5MTI4NTIxN30.-QS4ldybiYvwmu45frxqOGDXpNWk930bD4Bxt1bnuDs'; // Paste the long string here
    const supabaseClient = supabase.createClient(SUPABASE_URL, SUPABASE_KEY);

    // 2. TOGGLE POPUP FUNCTION
    // We attach it to 'window' to ensure the HTML buttons can always "see" it
    // Global toggle function with focus
    window.togglePopup = function(id) {
        const popup = document.getElementById(id);
        if (!popup) return;

        if (popup.style.display === 'flex') {
            popup.style.display = 'none';
        } else {
            document.querySelectorAll('.floating-popup').forEach(p => p.style.display = 'none');
            popup.style.display = 'flex';

            if (id === 'ai-chat-popup') {
                setTimeout(() => {
                    const aiMessages = document.getElementById('ai-messages');
                    const aiInput = document.getElementById('ai-input');

                    aiInput?.focus();
                    aiMessages.scrollTop = aiMessages.scrollHeight; // 🔥 ensure bottom
                }, 100);
            }
        }
    };

    // --- CHAT SYSTEM ---
    const messageSubscription = supabaseClient
        .channel('public:messages')
        .on('postgres_changes', { event: 'INSERT', schema: 'public', table: 'messages' }, payload => {
            const msg = payload.new;
            displayMessage(msg.content, msg.sender === 'user' ? 'user' : 'admin');
        })
        .subscribe();

    function displayMessage(text, type) {
        const chatMessages = document.getElementById('chat-messages');
        if (!chatMessages) return;

        const shouldAutoScroll = isAtBottom(chatMessages);

        const msgDiv = document.createElement('div');
        msgDiv.className = `msg ${type}`;
        msgDiv.innerText = text;

        chatMessages.appendChild(msgDiv);

        // Only auto-scroll if user was already near bottom
        if (shouldAutoScroll) {
            requestAnimationFrame(() => {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            });
        }
    }

    function isAtBottom(container, threshold = 80) {
        return container.scrollHeight - container.scrollTop - container.clientHeight < threshold;
    }

    const sendBtn = document.getElementById('send-btn');
    if (sendBtn) {
        sendBtn.onclick = async () => {
            const input = document.getElementById('chat-input');
            const text = input.value.trim();
            
            // Pass the PHP session user_id to JavaScript
            const currentUserId = <?= session()->get('user_id') ?? 'null' ?>;

            if (text !== "" && currentUserId) {
                const { error } = await supabaseClient
                    .from('messages')
                    .insert([{ 
                        content: text, 
                        sender: 'user',
                        user_id: currentUserId, // Crucial for Admin notifications
                        is_read: false 
                    }]);
                
                if (error) console.error("Error sending message:", error);
                input.value = "";
            } else if (!currentUserId) {
                alert("Please log in to chat with an admin.");
            }
        };
    }

    // Enter key support for chat 
    const chatInput = document.getElementById('chat-input'); 
        if (chatInput) {
            chatInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendBtn.click();
        });
    }
     
    // --- CALL SYSTEM ---
    let localStream;
    let peerConnection;
    let callId = null;
    let pendingCandidates = [];

    const rtcConfig = {
        iceServers: [
            { urls: 'stun:stun.l.google.com:19302' },
            {
                urls: [
                    'turn:openrelay.metered.ca:80',
                    'turn:openrelay.metered.ca:443?transport=tcp'
                ],
                username: 'openrelayproject',
                credential: 'openrelayproject'
            }
        ]
    };

    // START CALL
    document.getElementById('start-call-btn').onclick = async () => {
        try {
            callId = Date.now().toString();
            console.log("CALL START:", callId);

            peerConnection = new RTCPeerConnection(rtcConfig);

            // 🎤 GET MIC FIRST
            localStream = await navigator.mediaDevices.getUserMedia({
                audio: true
            });

            const track = localStream.getAudioTracks()[0];
            track.enabled = true;

            // 🔥 ADD TRACK FIRST
            peerConnection.addTrack(track, localStream);

            // 🔊 RECEIVE AUDIO
            peerConnection.ontrack = (event) => {
                console.log("USER RECEIVED AUDIO");

                const audio = document.getElementById('remote-audio');
                const stream = event.streams[0] || new MediaStream([event.track]);

                audio.srcObject = stream;
                audio.muted = false;
                audio.volume = 1;

                const play = () => audio.play().catch(() => {});
                play();

                setInterval(() => {
                    if (audio.paused) play();
                }, 1000);
            };

            // ICE
            peerConnection.onicecandidate = (event) => {
                if (!event.candidate) return;

                supabaseClient.from('signaling').insert([{
                    type: 'candidate',
                    data: event.candidate,
                    call_id: callId
                }]);
            };

            // 🔥 CRITICAL DELAY (fixes silent audio)
            await new Promise(r => setTimeout(r, 500));

            // OFFER
            const offer = await peerConnection.createOffer({
                offerToReceiveAudio: true
            });

            await peerConnection.setLocalDescription(offer);

            await supabaseClient.from('signaling').insert([{
                type: 'offer',
                data: {
                    type: offer.type,
                    sdp: offer.sdp
                },
                call_id: callId
            }]);

        } catch (err) {
            console.error("CALL ERROR:", err);
        }
    };

    // LISTEN FOR ANSWER
    supabaseClient.channel('user-call')
    .on('postgres_changes', {
        event: 'INSERT',
        schema: 'public',
        table: 'signaling'
    }, async (payload) => {

        const { type, data, call_id } = payload.new;
        if (call_id !== callId) return;

        if (type === 'answer') {
            await peerConnection.setRemoteDescription(
                new RTCSessionDescription(data)
            );

            for (const c of pendingCandidates) {
                await peerConnection.addIceCandidate(new RTCIceCandidate(c));
            }
            pendingCandidates = [];
        }

        if (type === 'candidate') {
            if (!data) return;

            if (peerConnection.remoteDescription) {
                await peerConnection.addIceCandidate(new RTCIceCandidate(data));
            } else {
                pendingCandidates.push(data);
            }
        }
    })
    .subscribe();

    // END CALL
    document.getElementById('end-call-btn').onclick = async () => {
        if (localStream) localStream.getTracks().forEach(t => t.stop());
        if (peerConnection) peerConnection.close();

        await supabaseClient.from('signaling')
            .delete()
            .eq('call_id', callId);
    };

    // 🔓 AUDIO UNLOCK
    document.addEventListener('click', () => {
        const a = document.getElementById('remote-audio');
        if (a) a.play().catch(() => {});
    }, { once: true });


    // --- AI CHAT SYSTEM ---
    // --- IMPROVED AI CHAT SYSTEM ---
    document.addEventListener('DOMContentLoaded', () => {
        const aiSendBtn = document.getElementById('ai-send-btn');
        const aiInput = document.getElementById('ai-input');
        const aiMessages = document.getElementById('ai-messages');
        
        // --- 1. STORAGE CONFIGURATION ---
        const CHAT_STORAGE_KEY = 'printopia_ai_history';
        const EXPIRY_DAYS = 3;

        // Function to save chat with a timestamp
        function saveChatHistory() {
            const history = {
                timestamp: new Date().getTime(),
                html: aiMessages.innerHTML
            };
            localStorage.setItem(CHAT_STORAGE_KEY, JSON.stringify(history));
        }

        // Function to load and check expiry
        function loadChatHistory() {
            const saved = localStorage.getItem(CHAT_STORAGE_KEY);
            if (!saved) return;

            try {
                const history = JSON.parse(saved);
                const now = new Date().getTime();
                const threeDaysInMs = EXPIRY_DAYS * 24 * 60 * 60 * 1000;

                if (now - history.timestamp > threeDaysInMs) {
                    localStorage.removeItem(CHAT_STORAGE_KEY);
                    return;
                }

                aiMessages.innerHTML = history.html;

                // 🔥 FORCE SCROLL TO BOTTOM AFTER RENDER
                requestAnimationFrame(() => {
                    aiMessages.scrollTop = aiMessages.scrollHeight;
                });

            } catch (e) {
                console.error("Failed to parse chat history", e);
            }
        }

        // Initialize history on page load
        loadChatHistory();

        // --- 2. CHAT LOGIC ---
        async function handleAiChat() {
            const message = aiInput.value.trim();
            if (!message) return;

            // Show User Message
            const userDiv = document.createElement('div');
            userDiv.className = 'msg user'; 
            userDiv.innerText = message;
            aiMessages.appendChild(userDiv);
            aiInput.value = '';
            
            // Save history after user message
            saveChatHistory();

            // Show "Thinking" state
            const loadingDiv = document.createElement('div');
            loadingDiv.className = 'msg admin';
            loadingDiv.innerHTML = `<small style="color: var(--text-muted); font-style: italic">Printopia AI is typing...</small>`;
            aiMessages.appendChild(loadingDiv);
            aiMessages.scrollTo({ top: aiMessages.scrollHeight, behavior: 'smooth' });

            try {
                const formData = new FormData();
                formData.append('message', message);

                const response = await fetch('<?= base_url("chat/send") ?>', {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) throw new Error('Network response was not ok');
                const data = await response.json();
                
                // Format Bold, Links, and New Lines
                let formattedReply = data.reply
                    .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>') 
                    .replace(/\[(.*?)\]\((.*?)\)/g, '<a href="$2" target="_blank" style="color:var(--brand-navy); text-decoration:underline;">$1</a>')
                    .replace(/\n/g, '<br>');

                loadingDiv.innerHTML = formattedReply;
                
                // Save history after AI reply
                saveChatHistory();
                
            } catch (error) {
                console.error("Error:", error);
                loadingDiv.innerText = "Error: AI is currently offline.";
                loadingDiv.style.color = "red";
            }

            const shouldAutoScroll = isAtBottom(aiMessages);

            if (shouldAutoScroll) {
                aiMessages.scrollTo({
                    top: aiMessages.scrollHeight,
                    behavior: 'smooth'
                });
            }
        }

        // --- 3. EVENT LISTENERS ---
        if (aiSendBtn) {
            aiSendBtn.onclick = handleAiChat;
        }

        if (aiInput) {
            aiInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handleAiChat();
                }
            });
        }
    });
</script>
</html>
