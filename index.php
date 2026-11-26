<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>KIVUHILLS ACADEMY | Excellence in Education</title>
    

    <!-- SEO -->
    <meta name="description" content="KIVUHILLS ACADEMY is a leading school in Rwanda offering programs in Construction, Agriculture, O-Level, and MCE." />
    <meta name="keywords" content="KIVUHILLS ACADEMY, Rwanda, Construction, Agriculture, O-Level, MCE, Education" />
    <meta name="author" content="KIVUHILLS ACADEMY" />
    <meta name="theme-color" content="#0b2a4a" />

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />

    <!-- Google Material Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet" />

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />

    <!-- ====== MAIN STYLES ====== -->
    <style>
        /* ----- RESET & BASE ----- */
        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #0b2a4a;
            --primary-light: #1a3f62;
            --primary-dark: #061a2d;
            --accent: #e8a838;
            --accent-light: #f5c542;
            --gold: #d4a12a;
            --white: #ffffff;
            --off-white: #f4f7fc;
            --gray: #eaeef4;
            --text-dark: #1a2634;
            --text-muted: #5a6b7c;
            --shadow: 0 12px 40px rgba(11, 42, 74, 0.15);
            --shadow-lg: 0 20px 60px rgba(11, 42, 74, 0.25);
            --radius: 16px;
            --radius-sm: 10px;
            --transition: 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            --font: 'Poppins', sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: var(--font);
            background: var(--off-white);
            color: var(--text-dark);
            line-height: 1.6;
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        img {
            max-width: 100%;
            display: block;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* ----- PRELOADER ----- */
        #preloader {
            position: fixed;
            inset: 0;
            background: var(--primary);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: opacity 0.6s ease, visibility 0.6s ease;
        }
        #preloader.fade-out {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
        #preloader .loader-title img {
            height: 56px;
            margin-bottom: 20px;
            filter: brightness(0) invert(1);
        }
        .loader-cubes {
            display: flex;
            gap: 8px;
        }
        .loader-cubes span {
            width: 16px;
            height: 16px;
            background: var(--accent);
            border-radius: 4px;
            animation: cubeBounce 1.2s ease-in-out infinite;
        }
        .loader-cubes span:nth-child(2) {
            animation-delay: 0.15s;
        }
        .loader-cubes span:nth-child(3) {
            animation-delay: 0.30s;
        }
        .loader-cubes span:nth-child(4) {
            animation-delay: 0.45s;
        }
        @keyframes cubeBounce {
            0%,
            100% {
                transform: scale(1);
                opacity: 0.6;
            }
            50% {
                transform: scale(1.4);
                opacity: 1;
            }
        }

        /* ----- NAVBAR ----- */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            padding: 14px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: transparent;
            transition: var(--transition);
        }
        .navbar.scrolled {
            background: rgba(11, 42, 74, 0.94);
            backdrop-filter: blur(16px);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.15);
            padding: 10px 32px;
        }
        .navbar .logo img {
            height: 42px;
            transition: var(--transition);
        }
        .navbar.scrolled .logo img {
            height: 38px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 8px;
            list-style: none;
        }
        .nav-links a {
            color: var(--white);
            font-weight: 500;
            font-size: 0.95rem;
            padding: 8px 16px;
            border-radius: 30px;
            transition: var(--transition);
            position: relative;
            letter-spacing: 0.3px;
        }
        .nav-links a:hover,
        .nav-links a.active {
            background: rgba(255, 255, 255, 0.15);
        }
        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: 2px;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--accent);
            transition: var(--transition);
            transform: translateX(-50%);
        }
        .nav-links a:hover::after {
            width: 60%;
        }

        /* Login Button in Nav */
        .login-nav-btn {
            background: var(--accent);
            color: var(--primary) !important;
            font-weight: 600 !important;
            padding: 8px 22px !important;
            border-radius: 30px !important;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: var(--transition);
            box-shadow: 0 4px 16px rgba(232, 168, 56, 0.35);
        }
        .login-nav-btn:hover {
            background: var(--accent-light) !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(232, 168, 56, 0.45);
        }
        .login-nav-btn::after {
            display: none !important;
        }
        .login-nav-btn .material-icons {
            font-size: 18px;
        }

        .menu-btn {
            display: none;
            color: var(--white);
            font-size: 28px;
            cursor: pointer;
            background: rgba(255, 255, 255, 0.1);
            padding: 4px 10px;
            border-radius: 8px;
            transition: var(--transition);
        }
        .menu-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* ----- HERO ----- */
        .hero {
            position: relative;
            min-height: 100vh;
            height: auto;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(430px, 0.95fr);
            align-items: center;
            justify-content: stretch;
            gap: clamp(32px, 5vw, 72px);
            padding: 120px clamp(24px, 6vw, 88px) 78px;
            overflow: hidden;
            background-color: #122a38;
            background-image: url("https://ariserwanda.org/wp-content/uploads/2025/08/Boneza-Pano.jpg");
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
        }
        .hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(6, 26, 45, 0.78) 0%, rgba(6, 26, 45, 0.76) 52%, rgba(6, 26, 45, 0.56) 100%);
            z-index: 1;
        }
        .hero-content {
            position: relative;
            z-index: 2;
            text-align: left;
            color: var(--white);
            max-width: 680px;
            padding: 0;
            justify-self: end;
            animation: fadeUp 0.8s ease both;
        }
        .hero-content .badge {
            display: inline-block;
            background: var(--accent);
            color: var(--primary);
            font-weight: 600;
            font-size: 0.85rem;
            padding: 6px 20px;
            border-radius: 30px;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        .hero-content h1 {
            font-size: 3.8rem;
            font-weight: 800;
            line-height: 1.15;
            margin-bottom: 16px;
            text-shadow: 0 4px 30px rgba(0, 0, 0, 0.3);
        }
        .hero-content h1 span {
            color: var(--accent);
        }
        .hero-content p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 32px;
            max-width: 600px;
            margin-left: 0;
            margin-right: 0;
            font-weight: 300;
        }
        .hero-actions {
            display: flex;
            gap: 16px;
            justify-content: flex-start;
            flex-wrap: wrap;
        }
        .btn-hero {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 36px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            transition: var(--transition);
            border: none;
            cursor: pointer;
        }
        .btn-hero.primary {
            background: var(--accent);
            color: var(--primary);
            box-shadow: 0 8px 28px rgba(232, 168, 56, 0.4);
        }
        .btn-hero.primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 36px rgba(232, 168, 56, 0.55);
        }
        .btn-hero.outline {
            background: transparent;
            color: var(--white);
            border: 2px solid rgba(255, 255, 255, 0.4);
        }
        .btn-hero.outline:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--white);
            transform: translateY(-3px);
        }

        /* Boneza featured slide inspired by the KHA page's Divi carousel */
        .hero-slider {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 700px;
            justify-self: start;
            color: var(--white);
        }
        .hero-slide {
            display: none;
            grid-template-columns: minmax(150px, 0.86fr) minmax(0, 1.14fr);
            gap: clamp(18px, 2.8vw, 38px);
            align-items: center;
            min-height: 330px;
            padding: 26px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 24px;
            background: linear-gradient(125deg, rgba(7, 25, 36, 0.30), rgba(7, 25, 36, 0.68));
            box-shadow: 0 24px 70px rgba(0, 0, 0, 0.24);
            backdrop-filter: blur(7px);
        }
        .hero-slide.active {
            display: grid;
            animation: diviSlideIn 0.75s cubic-bezier(.2,.7,.25,1) both;
        }
        .hero-slide-image {
            display: grid;
            min-width: 0;
            min-height: 230px;
            place-items: center;
        }
        .hero-slide-image img {
            width: 100%;
            max-width: 280px;
            max-height: 285px;
            object-fit: contain;
            filter: drop-shadow(0 18px 22px rgba(0, 0, 0, .18));
            animation: heroImageFloat 6s ease-in-out infinite;
        }
        .hero-slide-copy .eyebrow {
            margin: 0 0 9px;
            color: var(--accent-light);
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
        }
        .hero-slide-copy h2 {
            margin: 0 0 12px;
            color: var(--white);
            font-size: clamp(2rem, 3.2vw, 3rem);
            line-height: 1.1;
        }
        .hero-slide-copy p {
            margin: 0 0 20px;
            color: rgba(255, 255, 255, .86);
            font-size: .98rem;
            line-height: 1.7;
        }
        .hero-slide-link {
            display: inline-flex;
            min-height: 42px;
            align-items: center;
            justify-content: center;
            padding: 9px 20px;
            border: 2px solid #67bf50;
            border-radius: 999px;
            color: #a7e58d;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            transition: var(--transition);
        }
        .hero-slide-link:hover {
            background: #67bf50;
            color: #102a24;
            transform: translateY(-2px);
        }
        .hero-slider-dots {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
        .hero-slider-dot {
            width: 11px;
            height: 11px;
            padding: 0;
            border: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, .48);
            cursor: pointer;
            transition: transform .2s ease, background-color .2s ease;
        }
        .hero-slider-dot.active {
            background: var(--accent-light);
            transform: scale(1.25);
        }
        .hero-slider-dot:focus-visible {
            outline: 3px solid white;
            outline-offset: 4px;
        }
        @keyframes diviSlideIn {
            from { opacity: 0; transform: translateX(34px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes heroImageFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-9px); }
        }

        /* ----- SECTION TITLES ----- */
        .section-title {
            font-size: 2.4rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 12px;
            color: var(--primary);
        }
        .section-title .material-icons {
            vertical-align: middle;
            font-size: 2.2rem;
            color: var(--accent);
            margin-right: 8px;
        }
        .section-subtitle {
            text-align: center;
            color: var(--text-muted);
            font-size: 1.05rem;
            max-width: 640px;
            margin: 0 auto 48px;
        }

        /* ----- OWNER PROFILE ----- */
        .owner-profile {
            padding: 80px 0;
            background: var(--white);
        }
        .owner-profile .container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 48px;
            align-items: center;
        }
        .profile-placeholder {
            width: 100%;
            min-height: 300px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #0b2a4a, #1e4968);
            color: var(--white);
            font-size: 5rem;
            font-weight: 800;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 4px solid var(--white);
            outline: 1px solid rgba(232, 168, 56, 0.3);
        }
        .profile-text h2 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 6px;
        }
        .profile-text .title-tag {
            color: var(--accent);
            font-weight: 500;
            font-size: 0.95rem;
            margin-bottom: 16px;
            display: block;
        }
        .profile-text p {
            color: var(--text-muted);
            font-size: 1rem;
            line-height: 1.8;
        }

        /* ----- CORE VALUES ----- */
        .core-values {
            padding: 80px 0;
            background: var(--off-white);
        }
        .values-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 32px;
        }
        .value-card {
            background: var(--white);
            padding: 36px 28px;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border-bottom: 4px solid transparent;
        }
        .value-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-bottom-color: var(--accent);
        }
        .value-card .material-icons {
            font-size: 48px;
            color: var(--accent);
            background: rgba(232, 168, 56, 0.10);
            padding: 16px;
            border-radius: 50%;
            margin-bottom: 16px;
        }
        .value-card h3 {
            font-size: 1.3rem;
            margin-bottom: 8px;
            color: var(--primary);
        }
        .value-card p {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        /* ----- APPLY / PROGRAMS ----- */
        .apply-section {
            padding: 80px 0;
            background: var(--primary);
            color: var(--white);
        }
        .apply-section .apply-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            text-align: center;
        }
        .apply-section h2 {
            font-size: 2.4rem;
            font-weight: 700;
            margin-bottom: 16px;
        }
        .apply-section p {
            opacity: 0.85;
            max-width: 700px;
            margin: 0 auto 32px;
            font-size: 1.05rem;
        }
        .apply-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: var(--accent);
            color: var(--primary);
            font-weight: 600;
            padding: 14px 40px;
            border-radius: 50px;
            font-size: 1.05rem;
            transition: var(--transition);
            box-shadow: 0 8px 28px rgba(232, 168, 56, 0.35);
            margin-bottom: 48px;
        }
        .apply-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 40px rgba(232, 168, 56, 0.5);
        }

        .program-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr); /* Changed to 4 columns */
            gap: 28px;
        }
        .program-card {
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(4px);
            padding: 32px 24px;
            border-radius: var(--radius);
            border: 1px solid rgba(255, 255, 255, 0.10);
            transition: var(--transition);
            text-align: center;
        }
        .program-card:hover {
            background: rgba(255, 255, 255, 0.12);
            transform: translateY(-6px);
        }
        .program-card .material-icons {
            font-size: 48px;
            color: var(--accent);
            margin-bottom: 12px;
        }
        .program-card h3 {
            font-size: 1.2rem;
            margin-bottom: 8px;
        }
        .program-card p {
            font-size: 0.92rem;
            opacity: 0.8;
        }

        /* ----- KHA CLASS SECTIONS ----- */
        .kha-class-students,
        .kha-class-parents {
            padding: 80px 0;
        }
        .kha-class-students {
            background: var(--white);
        }
        .kha-class-parents {
            background: var(--off-white);
        }
        .kha-class-students .container,
        .kha-class-parents .container {
            text-align: center;
        }
        .kha-class-students h2,
        .kha-class-parents h2 {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 12px;
        }
        .kha-class-students h2 .material-icons,
        .kha-class-parents h2 .material-icons {
            color: var(--accent);
            font-size: 2.4rem;
            vertical-align: middle;
            margin-right: 8px;
        }
        .kha-class-students p,
        .kha-class-parents p {
            color: var(--text-muted);
            max-width: 680px;
            margin: 0 auto 40px;
            font-size: 1.02rem;
        }

        .features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 28px;
            margin-bottom: 40px;
        }
        .feature-card {
            background: var(--white);
            padding: 32px 24px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-align: center;
            border-top: 4px solid transparent;
        }
        .feature-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-lg);
            border-top-color: var(--accent);
        }
        .feature-card .material-icons {
            font-size: 44px;
            color: var(--accent);
            background: rgba(232, 168, 56, 0.10);
            padding: 14px;
            border-radius: 50%;
            margin-bottom: 14px;
        }
        .feature-card h3 {
            font-size: 1.15rem;
            color: var(--primary);
            margin-bottom: 6px;
        }
        .feature-card p {
            color: var(--text-muted);
            font-size: 0.92rem;
        }

        .continue-btn {
            display: inline-block;
            padding: 14px 44px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            transition: var(--transition);
            color: var(--white);
        }
        .continue-btn.student-btn {
            background: var(--primary);
            box-shadow: 0 6px 20px rgba(11, 42, 74, 0.3);
        }
        .continue-btn.student-btn:hover {
            background: var(--primary-light);
            transform: translateY(-3px);
        }
        .continue-btn.parent-btn {
            background: #2a6b4a;
            box-shadow: 0 6px 20px rgba(42, 107, 74, 0.3);
        }
        .continue-btn.parent-btn:hover {
            background: #1f5237;
            transform: translateY(-3px);
        }

        /* ----- ENHANCEMENTS ----- */
        .kha-class-enhancements {
            padding: 80px 0;
            background: var(--primary);
            color: var(--white);
        }
        .kha-class-enhancements .container {
            text-align: center;
        }
        .kha-class-enhancements h2 {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .kha-class-enhancements h2 .material-icons {
            color: var(--accent);
            vertical-align: middle;
            font-size: 2.4rem;
            margin-right: 8px;
        }
        .kha-class-enhancements p {
            opacity: 0.85;
            max-width: 680px;
            margin: 0 auto 32px;
            font-size: 1.02rem;
        }
        .kha-class-enhancements ol {
            text-align: left;
            max-width: 700px;
            margin: 0 auto 36px;
            padding-left: 24px;
            font-size: 0.98rem;
            opacity: 0.9;
        }
        .kha-class-enhancements ol li {
            margin-bottom: 10px;
        }
        .kha-class-enhancements .btn {
            display: inline-block;
            background: var(--accent);
            color: var(--primary);
            font-weight: 600;
            padding: 14px 40px;
            border-radius: 50px;
            transition: var(--transition);
            box-shadow: 0 6px 24px rgba(232, 168, 56, 0.3);
        }
        .kha-class-enhancements .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 32px rgba(232, 168, 56, 0.45);
        }

        /* ----- RESULTS ----- */
        .online-results-management {
            padding: 80px 0;
            background: var(--white);
        }
        .online-results-management .container {
            text-align: center;
        }
        .online-results-management .section-title .material-icons {
            color: var(--accent);
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 28px;
            margin: 40px 0;
        }
        .features-grid .feature-card {
            background: var(--off-white);
            border: none;
            border-radius: var(--radius);
            padding: 32px 24px;
            transition: var(--transition);
        }
        .features-grid .feature-card:hover {
            background: var(--white);
            box-shadow: var(--shadow-lg);
        }
        .features-grid .icon-box .material-icons {
            font-size: 44px;
            color: var(--accent);
        }
        .btn-glass {
            display: inline-block;
            background: var(--primary);
            color: var(--white);
            font-weight: 600;
            padding: 14px 44px;
            border-radius: 50px;
            transition: var(--transition);
            box-shadow: 0 6px 24px rgba(11, 42, 74, 0.25);
        }
        .btn-glass:hover {
            background: var(--primary-light);
            transform: translateY(-3px);
        }

        /* ----- HIGHLIGHTS / NEWS ----- */
        .kha-highlights {
            padding: 80px 0;
            background: var(--off-white);
        }
        .highlight-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 48px;
        }
        .highlight-left h2 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 12px;
        }
        .highlight-left h2 .material-icons {
            color: var(--accent);
            vertical-align: middle;
            font-size: 2.2rem;
            margin-right: 6px;
        }
        .highlight-left p {
            color: var(--text-muted);
            margin-bottom: 24px;
            font-size: 1rem;
        }
        .performance-stats {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .performance-stats li {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            background: var(--white);
            padding: 14px 20px;
            border-radius: var(--radius-sm);
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
        }
        .performance-stats li .material-icons {
            color: var(--accent);
        }

        .highlight-right h3 {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
        }
        .highlight-right h3 .material-icons {
            color: var(--accent);
            vertical-align: middle;
            font-size: 1.8rem;
            margin-right: 6px;
        }
        .news-card {
            background: var(--white);
            padding: 24px;
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow);
            margin-bottom: 20px;
            transition: var(--transition);
            border-left: 4px solid var(--accent);
        }
        .news-card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateX(4px);
        }
        .news-card h4 {
            font-size: 1.05rem;
            color: var(--primary);
            margin-bottom: 6px;
        }
        .news-card p {
            color: var(--text-muted);
            font-size: 0.92rem;
        }
        .news-card a {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            color: var(--accent);
            font-weight: 500;
            margin-top: 8px;
            transition: var(--transition);
        }
        .news-card a:hover {
            gap: 10px;
        }
        .news-card a .material-icons {
            font-size: 18px;
        }

        /* ----- STUDENT JOURNEY ----- */
        .student-journey {
            padding: 80px 0;
            background: var(--primary);
        }
        .journey-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 24px;
            flex-wrap: wrap;
        }
        .journey-step {
            text-align: center;
            color: var(--white);
            flex: 1;
            min-width: 160px;
        }
        .journey-step .icon-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            border: 2px solid rgba(255, 255, 255, 0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            transition: var(--transition);
        }
        .journey-step:hover .icon-circle {
            background: rgba(232, 168, 56, 0.20);
            border-color: var(--accent);
            transform: scale(1.05);
        }
        .journey-step .icon-circle .material-icons {
            font-size: 36px;
            color: var(--accent);
        }
        .journey-step h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .journey-step p {
            font-size: 0.9rem;
            opacity: 0.75;
        }
        .journey-arrow .material-icons {
            color: var(--accent);
            font-size: 36px;
            opacity: 0.6;
        }

        /* ----- FOOTER ----- */
        .footer {
            background: var(--primary-dark);
            color: rgba(255, 255, 255, 0.8);
            padding: 60px 0 0;
            position: relative;
            overflow: hidden;
        }
        .footer::before {
            content: '';
            position: absolute;
            top: -60%;
            right: -20%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(232, 168, 56, 0.06) 0%, transparent 70%);
            pointer-events: none;
        }
        .footer-container {
            display: grid;
            grid-template-columns: 2fr 1fr 1.5fr 1.5fr;
            gap: 40px;
            position: relative;
            z-index: 1;
        }
        .footer-col h3 {
            color: var(--white);
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 16px;
            position: relative;
        }
        .footer-col h3::after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 0;
            width: 32px;
            height: 3px;
            background: var(--accent);
            border-radius: 4px;
        }
        .footer-col p,
        .footer-col li {
            font-size: 0.92rem;
            opacity: 0.8;
            line-height: 1.8;
        }
        .footer-col ul {
            list-style: none;
        }
        .footer-col ul li {
            margin-bottom: 6px;
        }
        .footer-col ul li a {
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }
        .footer-col ul li a:hover {
            color: var(--accent);
            transform: translateX(4px);
        }
        .footer-col ul li a .material-icons {
            font-size: 18px;
            color: var(--accent);
        }
        .footer-col .input-group {
            display: flex;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 50px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: var(--transition);
        }
        .footer-col .input-group:focus-within {
            border-color: var(--accent);
            background: rgba(255, 255, 255, 0.10);
        }
        .footer-col .input-group input {
            flex: 1;
            padding: 12px 18px;
            border: none;
            background: transparent;
            color: var(--white);
            font-size: 0.92rem;
            outline: none;
        }
        .footer-col .input-group input::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }
        .footer-col .input-group button {
            background: var(--accent);
            border: none;
            color: var(--primary);
            padding: 0 20px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .footer-col .input-group button:hover {
            background: var(--accent-light);
        }
        .newsletter-msg {
            margin-top: 8px;
            font-size: 0.85rem;
            min-height: 24px;
        }
        .social-icons {
            display: flex;
            gap: 12px;
            margin-top: 16px;
        }
        .social-icons a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.06);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            color: var(--white);
        }
        .social-icons a:hover {
            background: var(--accent);
            color: var(--primary);
            transform: translateY(-3px);
        }
        .social-icons a .material-icons {
            font-size: 22px;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            padding: 20px 0;
            text-align: center;
            font-size: 0.85rem;
            opacity: 0.6;
            margin-top: 40px;
            position: relative;
            z-index: 1;
        }

        /* ===== AI BUTTON (Replacing Back to Top) ===== */
        .ai-button {
            position: fixed;
            bottom: 28px;
            right: 28px;
            z-index: 999;
            background: var(--accent);
            color: var(--primary);
            border: none;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(232, 168, 56, 0.4);
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-weight: 700;
            font-size: 18px;
            font-family: var(--font);
        }
        .ai-button:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(232, 168, 56, 0.55);
            background: var(--accent-light);
        }
        .ai-button .material-icons {
            font-size: 28px;
        }

        /* ===== LOGIN MODAL ===== */
        .login-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            z-index: 2000;
            display: none;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .login-modal-overlay.active {
            display: flex;
            opacity: 1;
        }
        .login-modal {
            background: var(--white);
            border-radius: var(--radius);
            max-width: 560px;
            width: 92%;
            padding: 40px 36px;
            box-shadow: var(--shadow-lg);
            position: relative;
            transform: scale(0.95) translateY(20px);
            transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .login-modal-overlay.active .login-modal {
            transform: scale(1) translateY(0);
        }
        .login-modal .close-modal {
            position: absolute;
            top: 16px;
            right: 20px;
            font-size: 28px;
            color: var(--text-muted);
            cursor: pointer;
            transition: var(--transition);
            background: none;
            border: none;
        }
        .login-modal .close-modal:hover {
            color: var(--primary);
            transform: rotate(90deg);
        }
        .login-modal h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 6px;
            text-align: center;
        }
        .login-modal .modal-sub {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 28px;
        }
        .login-modal .modal-sub strong {
            color: var(--accent);
        }

        .role-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .role-card {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 20px;
            border-radius: var(--radius-sm);
            border: 2px solid var(--gray);
            background: var(--white);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
            color: var(--text-dark);
        }
        .role-card:hover {
            border-color: var(--accent);
            background: rgba(232, 168, 56, 0.05);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
        }
        .role-card .material-icons {
            font-size: 28px;
            color: var(--accent);
            flex-shrink: 0;
        }
        .role-card .role-label {
            font-size: 0.95rem;
            font-weight: 600;
        }
        .role-card .role-desc {
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 400;
        }
        .role-card .role-info {
            display: flex;
            flex-direction: column;
        }

        /* ----- RESPONSIVE ----- */
        @media (max-width: 992px) {
            .owner-profile .container {
                grid-template-columns: 1fr;
                text-align: center;
            }
            .profile-image {
                max-width: 260px;
                margin: 0 auto;
            }
            .highlight-container {
                grid-template-columns: 1fr;
            }
            .footer-container {
                grid-template-columns: 1fr 1fr;
            }
            .hero {
                grid-template-columns: minmax(0, 1fr);
                align-content: center;
                gap: 34px;
                padding-top: 132px;
            }
            .hero-content {
                justify-self: center;
                text-align: center;
            }
            .hero-content p {
                margin-left: auto;
                margin-right: auto;
            }
            .hero-actions { justify-content: center; }
            .hero-slider { justify-self: center; }
            .hero-content h1 {
                font-size: 2.8rem;
            }
            .program-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .hero {
                min-height: 100vh;
                padding: 112px 20px 56px;
                gap: 28px;
            }
            .hero-slide {
                min-height: 290px;
                padding: 20px;
            }
            .menu-btn {
                display: block;
            }
            .nav-links {
                position: fixed;
                top: 0;
                right: -100%;
                width: 280px;
                height: 100vh;
                background: var(--primary);
                flex-direction: column;
                padding: 80px 24px 40px;
                gap: 4px;
                transition: var(--transition);
                box-shadow: -8px 0 40px rgba(0, 0, 0, 0.2);
                overflow-y: auto;
            }
            .nav-links.active {
                right: 0;
            }
            .nav-links a {
                width: 100%;
                padding: 12px 16px;
                border-radius: var(--radius-sm);
                font-size: 1rem;
            }
            .nav-links a::after {
                display: none;
            }
            .login-nav-btn {
                margin-top: 8px;
                justify-content: center;
            }

            .values-grid,
            .program-cards,
            .features,
            .features-grid {
                grid-template-columns: 1fr;
            }

            .hero-content h1 {
                font-size: 2.2rem;
            }
            .hero-content p {
                font-size: 1rem;
            }

            .section-title {
                font-size: 1.8rem;
            }
            .apply-section h2 {
                font-size: 1.8rem;
            }
            .journey-container {
                flex-direction: column;
                gap: 12px;
            }
            .journey-arrow {
                transform: rotate(90deg);
            }
            .footer-container {
                grid-template-columns: 1fr;
                gap: 32px;
            }
            .role-grid {
                grid-template-columns: 1fr;
            }
            .login-modal {
                padding: 28px 20px;
            }
        }

        @media (max-width: 480px) {
            .navbar {
                padding: 10px 16px;
            }
            .navbar .logo img {
                height: 32px;
            }
            .hero-content h1 {
                font-size: 1.8rem;
            }
            .hero-slide {
                grid-template-columns: 1fr;
                gap: 8px;
                padding: 18px;
                text-align: center;
            }
            .hero-slide-image {
                min-height: 150px;
            }
            .hero-slide-image img {
                max-width: 190px;
                max-height: 175px;
            }
            .hero-slide-copy h2 { font-size: 1.9rem; }
            .btn-hero {
                padding: 12px 24px;
                font-size: 0.9rem;
            }
            .profile-text h2 {
                font-size: 1.5rem;
            }
        }

        /* Scroll animations */
        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeUp 0.7s ease forwards;
        }
        .fade-in-delay {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeUp 0.7s ease 0.2s forwards;
        }
        @keyframes fadeUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .hero-content,
            .hero-slide.active,
            .hero-slide-image img {
                animation: none !important;
            }
        }
    </style>
</head>

<body>

    <!-- ===== PRELOADER ===== -->
    <div id="preloader">
        <div class="loader-title"><img src="logo.jpg" alt="KIVUHILLS ACADEMY" /></div>
        <div class="loader-cubes">
            <span></span><span></span><span></span><span></span>
        </div>
    </div>

    <!-- ===== NAVBAR ===== -->
    <header class="navbar" id="navbar">
        <div class="logo">
            <img src="  \nyacyina\icon\image.png" alt="KIVUHILLS ACADEMY Logo" />
        </div>
        <div class="menu-btn" onclick="toggleMenu()">&#9776;</div>
        <ul class="nav-links" id="navLinks">
            <a href="#home">Home</a>
            <a href="#about">About</a>
            <a href="#academics">Programs</a>
            <a href="#news">News</a>
            <a href="#footer">Contact</a>
            <a href="/nyacyina/login.php" class="login-nav-btn">
                <span class="material-icons">login</span> Login
            </a>
        </ul>
    </header>

    <!-- ===== HERO ===== -->
    <section class="hero" id="home">
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <div class="badge">School of Excellence</div>
            <h1>KIVU <span>HILLS</span> ACADEMY</h1>
            <p>Empowering Rwanda's future through hands-on training in Construction, Agriculture, O-Level, and MCE.</p>
            <div class="hero-actions">
                <a href="#academics" class="btn-hero primary">
                    <span class="material-icons">school</span> Explore Programs
                </a>
                <button class="btn-hero outline" onclick="window.location.href='/nyacyina/login.php';">
                    <span class="material-icons">login</span> Login
                </button>
            </div>
        </div>
        <div class="hero-slider" id="heroSlider" aria-label="Featured Kivu Hills Academy and Boneza stories">
            <div class="hero-slide active" role="group" aria-label="Slide 1 of 3">
                <div class="hero-slide-image">
                    <img src="https://i0.wp.com/usa.ariserwanda.org/wp-content/uploads/2022/10/Rwanda-cream-with-Boneza-Markings-and-Lake.png?resize=432%2C432&amp;ssl=1" alt="Map of Rwanda highlighting Boneza and Lake Kivu" />
                </div>
                <div class="hero-slide-copy">
                    <p class="eyebrow">Our community</p>
                    <h2>Boneza</h2>
                    <p>Get to know the community we’re dedicated to in the Western Province of Rwanda.</p>
                    <a class="hero-slide-link" href="https://ariserwanda.org/boneza/" target="_blank" rel="noopener noreferrer">Learn More</a>
                </div>
            </div>
            <div class="hero-slide" role="group" aria-label="Slide 2 of 3">
                <div class="hero-slide-image">
                    <img src="parent/ai/aidata/image.png" alt="Kivu Hills Academy campus in Boneza" />
                </div>
                <div class="hero-slide-copy">
                    <p class="eyebrow">Kivu Hills Academy</p>
                    <h2>A place to learn</h2>
                    <p>Discover the Kivu Hills Academy campus and its learning community in Boneza.</p>
                    <a class="hero-slide-link" href="#academics">Explore Programs</a>
                </div>
            </div>
            <div class="hero-slide" role="group" aria-label="Slide 3 of 3">
                <div class="hero-slide-image">
                    <img src="https://i0.wp.com/ariserwanda.org/wp-content/uploads/2025/08/KHA-Tourism-Students-square.jpg?w=1080&amp;ssl=1" alt="Kivu Hills Academy students learning together" />
                </div>
                <div class="hero-slide-copy">
                    <p class="eyebrow">Learning by doing</p>
                    <h2>Skills for the future</h2>
                    <p>Explore practical learning and opportunities at Kivu Hills Academy.</p>
                    <a class="hero-slide-link" href="#academics">Explore Programs</a>
                </div>
            </div>
            <div class="hero-slider-dots" role="group" aria-label="Choose a featured slide">
                <button class="hero-slider-dot active" type="button" aria-label="Show Boneza slide" aria-pressed="true"></button>
                <button class="hero-slider-dot" type="button" aria-label="Show campus slide" aria-pressed="false"></button>
                <button class="hero-slider-dot" type="button" aria-label="Show student learning slide" aria-pressed="false"></button>
            </div>
        </div>
    </section>

    <!-- ===== OWNER PROFILE ===== -->
    <section class="owner-profile" id="about">
        <div class="container">
            <div class="profile-image">
                <div class="profile-placeholder" role="img" aria-label="Portrait placeholder for Mr. John GASANGWA">JG</div>
            </div>
            <div class="profile-text">
                <h2>Mr. John GASANGWA</h2>
                <span class="title-tag">Founder &amp; Director, KIVUHILLS ACADEMY</span>
                <p>
                    KIVUHILLS ACADEMY is a school that began in 2016 with Construction as the only program.
                    The school had 21 students and 5 staff members. The idea was sparked by Mr. John GASANGWA,
                    who, after hearing the community's cry for better education, transformed his coffee business
                    dream into a school. Since then, the school has grown to <strong>354 students</strong> and
                    now offers four programs: <strong>Construction, Agriculture, O-Level (S1-S3), and MCE</strong>.
                </p>
            </div>
        </div>
    </section>

    <!-- ===== CORE VALUES ===== -->
    <section class="core-values">
        <div class="container">
            <h2 class="section-title"><span class="material-icons">star</span> Our Core Values</h2>
            <p class="section-subtitle">Guiding principles that shape our community and drive our mission.</p>
            <div class="values-grid">
                <div class="value-card">
                    <span class="material-icons">gavel</span>
                    <h3>Integrity</h3>
                    <p>We uphold honesty, responsibility, and ethical conduct in everything we do.</p>
                </div>
                <div class="value-card">
                    <span class="material-icons">lightbulb</span>
                    <h3>Innovation</h3>
                    <p>We encourage creativity and forward-thinking in both teaching and learning.</p>
                </div>
                <div class="value-card">
                    <span class="material-icons">groups</span>
                    <h3>Community</h3>
                    <p>We foster a sense of unity through service, respect, and collaboration.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== APPLY / PROGRAMS ===== -->
    <section class="apply-section" id="academics">
        <div class="apply-container">
            <h2>Ready to Build Your Future at <br />KIVUHILLS ACADEMY?</h2>
            <p>
                Take the first step toward a successful career by joining one of our specialized programs.
                Whether you're passionate about construction, agriculture, O-Level, or MCE,
                our hands-on learning will equip you with the skills needed to thrive.
            </p>
            <a href="#" class="apply-btn">
                <span class="material-icons">assignment_turned_in</span> Apply Now
            </a>

            <div class="program-cards">
                <div class="program-card">
                    <span class="material-icons">engineering</span>
                    <h3>Construction</h3>
                    <p>Master construction skills, project planning, and hands-on building experience for real-world success.</p>
                </div>
                <div class="program-card">
                    <span class="material-icons">agriculture</span>
                    <h3>Agriculture</h3>
                    <p>Learn modern farming techniques, crop management, and sustainable agricultural practices for food security.</p>
                </div>
                <div class="program-card">
                    <span class="material-icons">school</span>
                    <h3>O-Level School (S1 - S3)</h3>
                    <p>Complete Ordinary Level education with a strong foundation in sciences, languages, and social studies.</p>
                </div>
                <div class="program-card">
                    <span class="material-icons">calculate</span>
                    <h3>MCE (Math, Comp, Econ)</h3>
                    <p>Specialize in Mathematics, Computer Science, and Economics for a bright future in technology and finance.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== STUDENT PORTAL ===== -->
    <section class="kha-class-students">
        <div class="container">
            <h2 class="fade-in"><span class="material-icons">school</span> Student Portal</h2>
            <p class="fade-in-delay">
                KIVUHILLS ACADEMY offers powerful tools to empower students. Share class notes, take interactive quizzes,
                get real-time results, and manage assignments online from any device.
            </p>
            <div class="features">
                <div class="feature-card">
                    <span class="material-icons">menu_book</span>
                    <h3>Interactive Notes</h3>
                    <p>Exchange course materials and study guides with classmates instantly.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons">quiz</span>
                    <h3>Live Quizzes</h3>
                    <p>Test your understanding through timed, graded quizzes available online.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons">grading</span>
                    <h3>Instant Feedback</h3>
                    <p>Access grades and teacher comments moments after submission.</p>
                </div>
            </div>
            <a href="#" class="continue-btn student-btn" onclick="openLoginModal(); return false;">Continue as Student</a>
        </div>
    </section>

    <!-- ===== PARENT PORTAL ===== -->
    <section class="kha-class-parents">
        <div class="container">
            <h2 class="fade-in"><span class="material-icons">supervisor_account</span> Parent Portal</h2>
            <p class="fade-in-delay">
                Parents can stay involved in their child's academic life. Track performance, check school fees,
                and receive updates on discipline and school activities—all from a single dashboard.
            </p>
            <div class="features">
                <div class="feature-card">
                    <span class="material-icons">visibility</span>
                    <h3>Discipline Monitor</h3>
                    <p>Stay informed about your child's behavior and any disciplinary actions.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons">account_balance_wallet</span>
                    <h3>Tuition Overview</h3>
                    <p>View payment status, receive reminders, and manage fee-related inquiries.</p>
                </div>
                <div class="feature-card">
                    <span class="material-icons">insights</span>
                    <h3>Academic Progress</h3>
                    <p>Track exam results and review analytics on student growth and milestones.</p>
                </div>
            </div>
            <a href="#" class="continue-btn parent-btn" onclick="openLoginModal(); return false;">Continue as Parent</a>
        </div>
    </section>

    <!-- ===== ENHANCEMENTS ===== -->
    <section class="kha-class-enhancements">
        <div class="container">
            <h2><span class="material-icons">settings</span> Enhancements to Our Platform</h2>
            <p>We are continually evolving to provide an even more enriching experience for our students and parents.</p>
            <ol>
                <li><strong>Personalized Learning Paths:</strong> Tailored study plans based on individual performance.</li>
                <li><strong>Integrated Communication Tools:</strong> Seamless messaging between students, parents, and teachers.</li>
                <li><strong>Expanded Resource Library:</strong> Video tutorials, interactive content, and more.</li>
                <li><strong>Advanced Analytics Dashboard:</strong> Insights into progress and engagement.</li>
            </ol>
            <a href="#" class="btn">Explore All Features</a>
        </div>
    </section>

    <!-- ===== RESULTS ===== -->
    <section class="online-results-management">
        <div class="container">
            <h2 class="section-title"><span class="material-icons">assessment</span> Online Result Management</h2>
            <p class="section-subtitle">Track your academic performance with ease. Get instant results, personalized reports, and performance analytics.</p>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="icon-box"><span class="material-icons">access_time</span></div>
                    <h3>Real-Time Results</h3>
                    <p>Instant grade updates whenever results are released.</p>
                </div>
                <div class="feature-card">
                    <div class="icon-box"><span class="material-icons">insert_chart</span></div>
                    <h3>Custom Reports</h3>
                    <p>Download insightful academic reports tailored to your needs.</p>
                </div>
                <div class="feature-card">
                    <div class="icon-box"><span class="material-icons">bar_chart</span></div>
                    <h3>Performance Analytics</h3>
                    <p>Visualize your progress with clean charts and summaries.</p>
                </div>
            </div>
            <a href="#" class="btn-glass">Access Your Results</a>
        </div>
    </section>

    <!-- ===== HIGHLIGHTS / NEWS ===== -->
    <section class="kha-highlights" id="news">
        <div class="highlight-container">
            <div class="highlight-left">
                <h2><span class="material-icons">emoji_events</span> Student Performance</h2>
                <p>
                    Celebrating excellence and dedication at KIVUHILLS ACADEMY. Discover the top-performing students
                    and inspiring achievements from every class.
                </p>
                <ul class="performance-stats">
                    <li><span class="material-icons">trending_up</span> 92% Overall Pass Rate</li>
                    <li><span class="material-icons">star</span> 34 Merit Awards</li>
                    <li><span class="material-icons">school</span> 100% University Admissions</li>
                </ul>
            </div>
            <div class="highlight-right">
                <h3><span class="material-icons">campaign</span> Latest News</h3>
                <div class="news-card">
                    <h4>🏆 National Science Fair: KIVUHILLS ACADEMY Wins Gold</h4>
                    <p>Our brilliant science team secured first place at the National Science Fair 2025! Congratulations to all participants.</p>
                    <a href="#">Read More <span class="material-icons">arrow_forward</span></a>
                </div>
                <div class="news-card">
                    <h4>💻 New ICT Lab Unveiled</h4>
                    <p>KIVUHILLS ACADEMY opens a modern ICT lab to boost digital learning and programming skills.</p>
                    <a href="#">Discover <span class="material-icons">arrow_forward</span></a>
                </div>
            </div>
        </div>
    </section>

    <!-- ===== STUDENT JOURNEY ===== -->
    <section class="student-journey">
        <div class="journey-container">
            <div class="journey-step">
                <div class="icon-circle"><span class="material-icons">self_improvement</span></div>
                <h3>Relax</h3>
                <p>Refresh your mind to begin your academic journey with energy and focus.</p>
            </div>
            <div class="journey-arrow"><span class="material-icons">arrow_forward</span></div>
            <div class="journey-step">
                <div class="icon-circle"><span class="material-icons">school</span></div>
                <h3>Learn</h3>
                <p>Engage with our tools and dedicated teachers to build knowledge every day.</p>
            </div>
            <div class="journey-arrow"><span class="material-icons">arrow_forward</span></div>
            <div class="journey-step">
                <div class="icon-circle"><span class="material-icons">emoji_events</span></div>
                <h3>Success</h3>
                <p>Celebrate your growth, achievements, and bright future at KIVUHILLS ACADEMY.</p>
            </div>
        </div>
    </section>

    <!-- ===== FOOTER ===== -->
    <footer class="footer" id="footer">
        <div class="footer-container container">
            <div class="footer-col about">
                <h3>About KIVUHILLS ACADEMY</h3>
                <p>
                    KIVUHILLS ACADEMY is a premier school in Rwanda, offering hands-on training in
                    Construction, Agriculture, O-Level, and MCE. We are
                    committed to excellence, innovation, and community development.
                </p>
            </div>
            <div class="footer-col links">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="#home"><span class="material-icons">home</span> Home</a></li>
                    <li><a href="#about"><span class="material-icons">info</span> About</a></li>
                    <li><a href="#academics"><span class="material-icons">school</span> Programs</a></li>
                    <li><a href="#news"><span class="material-icons">campaign</span> News</a></li>
                </ul>
            </div>
            <div class="footer-col contact">
                <h3>Contact Us</h3>
                <ul>
                    <li><span class="material-icons">location_on</span> Boneza Sector, Rutsiro District, Western Province, Rwanda</li>
                    <li><span class="material-icons">call</span> +250 788 591 946</li>
                    <li><span class="material-icons">mail</span> esnyacyinatss@gmail.com</li>
                </ul>
            </div>
            <div class="footer-col newsletter">
                <h3>Subscribe</h3>
                <p style="margin-bottom:12px;">Get updates on news, events, and more.</p>
                <form id="newsletter-form" novalidate>
                    <div class="input-group">
                        <input type="email" placeholder="Your email" required />
                        <button type="submit" aria-label="Subscribe">
                            <span class="material-icons">send</span>
                        </button>
                    </div>
                    <p class="newsletter-msg"></p>
                </form>
                <div class="social-icons">
                    <a href="#" aria-label="Facebook"><span class="material-icons">facebook</span></a>
                    <a href="#" aria-label="Instagram"><span class="material-icons">photo_camera</span></a>
                    <a href="#" aria-label="YouTube"><span class="material-icons">smart_display</span></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <span id="year"></span> KIVUHILLS ACADEMY. All rights reserved.</p>
        </div>
    </footer>

    <!-- ===== AI BUTTON (Replaces old Back to Top) ===== -->
    <a href="/nyacyina/parent/ai/gakenkeai.php" class="ai-button" title="AI Assistant" target="_blank" rel="noopener noreferrer">
        <span class="ai-label">AI</span>
    </a>

    <!-- ============================================================ -->
    <!-- ===== LOGIN MODAL (Role Selection) ===== -->
    <!-- ============================================================ -->
    <div class="login-modal-overlay" id="loginModalOverlay">
        <div class="login-modal">
            <button class="close-modal" onclick="closeLoginModal(); return false;">
                <span class="material-icons">close</span>
            </button>
            <h2>Welcome Back</h2>
            <p class="modal-sub">
                Select your role to continue to <strong>KIVUHILLS ACADEMY</strong> portal
            </p>

            <div class="role-grid">
                <!-- Student -->
                <div class="role-card" onclick="handleRoleSelect('student')">
                    <span class="material-icons">school</span>
                    <div class="role-info">
                        <span class="role-label">Student</span>
                        <span class="role-desc">Access classes &amp; results</span>
                    </div>
                </div>
                <!-- Parent -->
                <div class="role-card" onclick="handleRoleSelect('parent')">
                    <span class="material-icons">supervisor_account</span>
                    <div class="role-info">
                        <span class="role-label">Parent</span>
                        <span class="role-desc">Track your child's progress</span>
                    </div>
                </div>
                <!-- Teacher -->
                <div class="role-card" onclick="handleRoleSelect('teacher')">
                    <span class="material-icons">record_voice_over</span>
                    <div class="role-info">
                        <span class="role-label">Teacher</span>
                        <span class="role-desc">Manage classes &amp; grades</span>
                    </div>
                </div>
                <!-- Admin -->
                <div class="role-card" onclick="handleRoleSelect('admin')">
                    <span class="material-icons">admin_panel_settings</span>
                    <div class="role-info">
                        <span class="role-label">Admin</span>
                        <span class="role-desc">System administration</span>
                    </div>
                </div>
                <!-- Accountant -->
                <div class="role-card" onclick="handleRoleSelect('account')">
                    <span class="material-icons">account_balance</span>
                    <div class="role-info">
                        <span class="role-label">Accountant</span>
                        <span class="role-desc">Manage finances &amp; fees</span>
                    </div>
                </div>
                <!-- Deputy -->
                <div class="role-card" onclick="handleRoleSelect('deputy')">
                    <span class="material-icons">analytics</span>
                    <div class="role-info">
                        <span class="role-label">Deputy</span>
                        <span class="role-desc">View assigned category analytics</span>
                    </div>
                </div>
            </div>

            <p style="text-align:center; margin-top:20px; font-size:0.85rem; color:var(--text-muted);">
                <span class="material-icons" style="font-size:16px;vertical-align:middle;">info</span>
                Need help? Contact the school office.
            </p>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- ===== SCRIPTS ===== -->
    <!-- ============================================================ -->
    <script>
        // ---- Preloader ----
        window.addEventListener('load', function() {
            const preloader = document.getElementById('preloader');
            preloader.classList.add('fade-out');
            setTimeout(function() { preloader.remove(); }, 600);
        });

        // ---- Homepage featured slides ----
        (function initializeHeroSlider() {
            var slider = document.getElementById('heroSlider');
            if (!slider) return;

            var slides = Array.prototype.slice.call(slider.querySelectorAll('.hero-slide'));
            var dots = Array.prototype.slice.call(slider.querySelectorAll('.hero-slider-dot'));
            var currentSlide = 0;
            var autoplayTimer = null;
            var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function showSlide(index) {
                currentSlide = (index + slides.length) % slides.length;
                slides.forEach(function(slide, slideIndex) {
                    var isActive = slideIndex === currentSlide;
                    slide.classList.toggle('active', isActive);
                    slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
                });
                dots.forEach(function(dot, dotIndex) {
                    var isActive = dotIndex === currentSlide;
                    dot.classList.toggle('active', isActive);
                    dot.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
            }

            function stopAutoplay() {
                if (autoplayTimer) {
                    window.clearInterval(autoplayTimer);
                    autoplayTimer = null;
                }
            }

            function startAutoplay() {
                stopAutoplay();
                if (!reducedMotion) {
                    autoplayTimer = window.setInterval(function() {
                        showSlide(currentSlide + 1);
                    }, 6500);
                }
            }

            dots.forEach(function(dot, index) {
                dot.addEventListener('click', function() {
                    showSlide(index);
                    startAutoplay();
                });
            });
            slider.addEventListener('mouseenter', stopAutoplay);
            slider.addEventListener('mouseleave', startAutoplay);
            slider.addEventListener('focusin', stopAutoplay);
            slider.addEventListener('focusout', function(event) {
                if (!slider.contains(event.relatedTarget)) startAutoplay();
            });

            showSlide(0);
            startAutoplay();
        }());

        // ---- Navbar scroll ----
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 60) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // ---- Mobile menu toggle ----
        function toggleMenu() {
            document.getElementById('navLinks').classList.toggle('active');
        }
        // Close mobile menu when clicking a link
        document.querySelectorAll('#navLinks a').forEach(function(link) {
            link.addEventListener('click', function() {
                document.getElementById('navLinks').classList.remove('active');
            });
        });

        // ---- Smooth scroll for anchor links ----
        document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
            anchor.addEventListener('click', function(e) {
                var target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // ---- Footer Year ----
        document.getElementById('year').textContent = new Date().getFullYear();

        // ---- Newsletter ----
        document.getElementById('newsletter-form').addEventListener('submit', function(e) {
            e.preventDefault();
            var input = this.querySelector('input[type="email"]');
            var msg = this.querySelector('.newsletter-msg');
            var email = input.value.trim();
            if (!email.match(/^\S+@\S+\.\S+$/)) {
                msg.textContent = 'Please enter a valid email address.';
                msg.style.color = '#ffb3b3';
                input.focus();
                return;
            }
            msg.style.color = '#90ee90';
            msg.textContent = 'Thank you for subscribing!';
            input.value = '';
        });

        // ============================================================
        // LOGIN MODAL
        // ============================================================
        var modalOverlay = document.getElementById('loginModalOverlay');

        function openLoginModal() {
            modalOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeLoginModal() {
            modalOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        // Close on overlay click
        modalOverlay.addEventListener('click', function(e) {
            if (e.target === modalOverlay) {
                closeLoginModal();
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modalOverlay.classList.contains('active')) {
                closeLoginModal();
            }
        });

        // All roles use the same credentials form; the server selects the dashboard.
        function handleRoleSelect() {
            window.location.href = '/nyacyina/login.php';
        }

        // Also expose to global scope for inline onclick
        window.openLoginModal = openLoginModal;
        window.closeLoginModal = closeLoginModal;
        window.handleRoleSelect = handleRoleSelect;
    </script>
</body>
</html>