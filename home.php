<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BorrowBox - Share Tools, Build Communities</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --accent: #f093fb;
            --dark: #1a1a2e;
            --light: #f8f9fa;
            --text: #2d3748;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            overflow-x: hidden;
            background: var(--dark);
        }

        /* Navbar */
        nav {
            position: fixed;
            top: 0;
            width: 100%;
            padding: 1.5rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(26, 26, 46, 0.8);
            backdrop-filter: blur(20px);
            z-index: 1000;
            transition: all 0.3s ease;
        }

        nav.scrolled {
            background: rgba(26, 26, 46, 0.95);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .logo-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea, #f093fb);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .logo-icon::before {
            content: '🔨';
            position: absolute;
            font-size: 1.2rem;
            transform: rotate(-20deg);
            left: 5px;
            top: 5px;
        }

        .logo-icon::after {
            content: '🔧';
            position: absolute;
            font-size: 1.2rem;
            transform: rotate(20deg);
            right: 5px;
            bottom: 5px;
        }

        .logo:hover .logo-icon {
            transform: rotate(-5deg) scale(1.1);
            background: linear-gradient(135deg, #f093fb, #667eea);
        }

        .logo:hover .logo-icon::before {
            animation: swing 0.5s ease;
        }

        .logo:hover .logo-icon::after {
            animation: swing 0.5s ease 0.1s;
        }

        @keyframes swing {
            0%, 100% { transform: rotate(-20deg); }
            50% { transform: rotate(20deg); }
        }

        .logo-text {
            font-family: 'Impact', 'Arial Black', sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2, #f093fb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 1.8rem;
            letter-spacing: 2px;
            font-weight: 900;
            text-transform: uppercase;
            position: relative;
        }

        .logo-text::before {
            content: '⚒️';
            position: absolute;
            left: -25px;
            top: -5px;
            font-size: 1rem;
            opacity: 0.7;
        }

        .logo-text::after {
            content: '🛠️';
            position: absolute;
            right: -25px;
            top: -5px;
            font-size: 1rem;
            opacity: 0.7;
        }

        .nav-links {
            display: flex;
            gap: 3rem;
            align-items: center;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            transition: width 0.3s ease;
        }

        .nav-links a:hover::after {
            width: 100%;
        }

        .cta-button {
            padding: 0.75rem 2rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .cta-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.6);
        }

        /* Hero Section */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
        }

        /* Decorative images in hero */
        .hero-image-left {
            position: absolute;
            left: 5%;
            bottom: 10%;
            width: 250px;
            height: 250px;
            background: url('https://images.unsplash.com/photo-1530124566582-a618bc2615dc?w=400') center/cover;
            border-radius: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            animation: float 6s ease-in-out infinite;
            border: 3px solid rgba(255, 255, 255, 0.1);
            z-index: 0;
        }

        .hero-image-right {
            position: absolute;
            right: 5%;
            top: 20%;
            width: 200px;
            height: 200px;
            background: url('https://images.unsplash.com/photo-1504148455328-c376907d081c?w=400') center/cover;
            border-radius: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            animation: float 8s ease-in-out infinite reverse;
            border: 3px solid rgba(255, 255, 255, 0.1);
            z-index: 0;
        }

        .hero-image-center-top {
            position: absolute;
            top: 10%;
            left: 15%;
            width: 180px;
            height: 180px;
            background: url('https://images.unsplash.com/photo-1572981779307-38b8cabb2407?w=400') center/cover;
            border-radius: 50%;
            box-shadow: 0 20px 60px rgba(102, 126, 234, 0.4);
            animation: float 7s ease-in-out infinite;
            border: 3px solid rgba(255, 255, 255, 0.15);
            z-index: 0;
            opacity: 0.8;
        }

        .hero-image-center-bottom {
            position: absolute;
            bottom: 15%;
            right: 15%;
            width: 160px;
            height: 160px;
            background: url('https://images.unsplash.com/photo-1581092160562-40aa08e78837?w=400') center/cover;
            border-radius: 20px;
            box-shadow: 0 15px 50px rgba(240, 147, 251, 0.4);
            animation: float 9s ease-in-out infinite reverse;
            border: 3px solid rgba(255, 255, 255, 0.15);
            z-index: 0;
            transform: rotate(15deg);
        }

        .hero::before {
            content: '';
            position: absolute;
            width: 800px;
            height: 800px;
            background: radial-gradient(circle, rgba(102, 126, 234, 0.15), transparent);
            border-radius: 50%;
            top: -400px;
            right: -200px;
            animation: float 8s ease-in-out infinite;
        }

        .hero::after {
            content: '';
            position: absolute;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(240, 147, 251, 0.1), transparent);
            border-radius: 50%;
            bottom: -300px;
            left: -200px;
            animation: float 10s ease-in-out infinite reverse;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(30px, -30px) rotate(5deg); }
            66% { transform: translate(-20px, 20px) rotate(-5deg); }
        }

        .hero-content {
            max-width: 1200px;
            padding: 2rem;
            position: relative;
            z-index: 1;
            text-align: center;
        }

        .hero h1 {
            font-size: clamp(3rem, 8vw, 5.5rem);
            font-weight: 900;
            background: linear-gradient(135deg, #fff, #667eea, #f093fb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1.5rem;
            line-height: 1.1;
            animation: fadeInUp 1s ease;
            font-family: 'Brush Script MT', 'Segoe Script', 'Lucida Handwriting', cursive;
            letter-spacing: 2px;
        }

        .hero p {
            font-size: clamp(1.1rem, 2vw, 1.5rem);
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 3rem;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            animation: fadeInUp 1s ease 0.2s backwards;
        }

        .hero-buttons {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 1s ease 0.4s backwards;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .primary-btn {
            padding: 1.2rem 3rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
            position: relative;
            overflow: hidden;
        }

        .primary-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }

        .primary-btn:hover::before {
            left: 100%;
        }

        .primary-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 45px rgba(102, 126, 234, 0.6);
        }

        .secondary-btn {
            padding: 1.2rem 3rem;
            background: transparent;
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            backdrop-filter: blur(10px);
        }

        .secondary-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: white;
            transform: translateY(-3px);
        }

        /* Stats Section */
        .stats {
            padding: 4rem 5%;
            background: rgba(26, 26, 46, 0.5);
            backdrop-filter: blur(20px);
        }

        .stats-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 3rem;
        }

        .stat-card {
            text-align: center;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-10px);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .stat-number {
            font-size: 3.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1rem;
            font-weight: 500;
        }

        /* Features Section */
        .features {
            padding: 6rem 5%;
            background: linear-gradient(180deg, rgba(26, 26, 46, 0.5), rgba(15, 52, 96, 0.3));
            position: relative;
        }

        /* Background decorative images */
        .features::before {
            content: '';
            position: absolute;
            top: 10%;
            right: 5%;
            width: 300px;
            height: 300px;
            background: url('https://images.unsplash.com/photo-1581092160562-40aa08e78837?w=400') center/cover;
            border-radius: 50%;
            opacity: 0.1;
            filter: blur(3px);
        }

        .features::after {
            content: '';
            position: absolute;
            bottom: 10%;
            left: 5%;
            width: 250px;
            height: 250px;
            background: url('https://images.unsplash.com/photo-1572981779307-38b8cabb2407?w=400') center/cover;
            border-radius: 50%;
            opacity: 0.1;
            filter: blur(3px);
        }

        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-header h2 {
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 900;
            color: white;
            margin-bottom: 1rem;
        }

        .section-header p {
            font-size: 1.3rem;
            color: rgba(255, 255, 255, 0.6);
        }

        .features-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2.5rem;
        }

        .feature-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            padding: 3rem;
            border-radius: 25px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(240, 147, 251, 0.1));
            opacity: 0;
            transition: opacity 0.5s ease;
        }

        .feature-card:hover::before {
            opacity: 1;
        }

        .feature-card:hover {
            transform: translateY(-15px);
            box-shadow: 0 25px 50px rgba(102, 126, 234, 0.3);
            border-color: rgba(102, 126, 234, 0.5);
        }

        .feature-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            display: inline-block;
            transition: transform 0.5s ease;
        }

        .feature-card:hover .feature-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .feature-card h3 {
            font-size: 1.8rem;
            color: white;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .feature-card p {
            color: rgba(255, 255, 255, 0.7);
            line-height: 1.7;
            font-size: 1.05rem;
        }

        /* CTA Section */
        .cta-section {
            padding: 6rem 5%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            position: relative;
            overflow: hidden;
        }

        .cta-section::before {
            content: '';
            position: absolute;
            width: 500px;
            height: 500px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -250px;
            right: -100px;
            animation: float 7s ease-in-out infinite;
        }

        .cta-content {
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .cta-content h2 {
            font-size: clamp(2.5rem, 5vw, 4rem);
            color: white;
            margin-bottom: 1.5rem;
            font-weight: 900;
        }

        .cta-content p {
            font-size: 1.4rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 3rem;
        }

        /* Footer */
        footer {
            background: rgba(26, 26, 46, 0.95);
            padding: 3rem 5%;
            text-align: center;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        footer p {
            color: rgba(255, 255, 255, 0.6);
            margin-bottom: 0.5rem;
        }

        .footer-links {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-top: 2rem;
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: white;
        }

        /* Scroll Indicator */
        .scroll-indicator {
            position: absolute;
            bottom: 50px;
            left: 50%;
            transform: translateX(-50%);
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateX(-50%) translateY(0);
            }
            40% {
                transform: translateX(-50%) translateY(-15px);
            }
            60% {
                transform: translateX(-50%) translateY(-7px);
            }
        }

        .mouse {
            width: 30px;
            height: 50px;
            border: 2px solid rgba(255, 255, 255, 0.5);
            border-radius: 50px;
            position: relative;
        }

        .mouse::before {
            content: '';
            width: 6px;
            height: 10px;
            background: white;
            border-radius: 50%;
            position: absolute;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            animation: scroll 2s infinite;
        }

        @keyframes scroll {
            0% { opacity: 1; top: 10px; }
            100% { opacity: 0; top: 30px; }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }

            .primary-btn, .secondary-btn {
                width: 100%;
                max-width: 300px;
            }

            .hero-image-left, .hero-image-right, 
            .hero-image-center-top, .hero-image-center-bottom {
                display: none;
            }

            .features::before, .features::after {
                display: none;
            }

            .tools-showcase {
                grid-template-columns: repeat(2, 1fr);
            }

            .logo-text::before, .logo-text::after {
                display: none;
            }
        }

        /* Glassmorphism card */
        .glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Tools Showcase Section */
        .tools-showcase {
            padding: 5rem 5%;
            background: linear-gradient(135deg, rgba(26, 26, 46, 0.8), rgba(15, 52, 96, 0.8));
            position: relative;
            overflow: hidden;
        }

        .tools-showcase h2 {
            text-align: center;
            font-size: clamp(2.5rem, 5vw, 3.5rem);
            color: white;
            margin-bottom: 1rem;
            font-weight: 900;
        }

        .tools-showcase p {
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.2rem;
            margin-bottom: 4rem;
        }

        .tools-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }

        .tool-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.4s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .tool-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(102, 126, 234, 0.1), transparent);
            transform: rotate(45deg);
            transition: all 0.6s ease;
        }

        .tool-card:hover::before {
            left: 100%;
        }

        .tool-card:hover {
            transform: translateY(-15px) scale(1.05);
            box-shadow: 0 25px 50px rgba(102, 126, 234, 0.4);
            border-color: rgba(102, 126, 234, 0.6);
            background: rgba(102, 126, 234, 0.1);
        }

        .tool-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 15px;
            margin-bottom: 1rem;
            transition: all 0.4s ease;
        }

        .tool-card:hover .tool-image {
            transform: scale(1.1);
        }

        .tool-name {
            color: white;
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .tool-category {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
        }

        .tool-price {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            display: inline-block;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav id="navbar">
        <a href="home.php" class="logo">
            <div class="logo-icon"></div>
            <span class="logo-text">BorrowBox</span>
        </a>
        <div class="nav-links">
            <a href="#features">Features</a>
            <a href="#tools">Tools</a>
            <a href="#about">About</a>
            <a href="auth/login.php" class="cta-button">Get Started</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-image-left"></div>
        <div class="hero-image-right"></div>
        <div class="hero-image-center-top"></div>
        <div class="hero-image-center-bottom"></div>
        <div class="hero-content">
            <h1>Share Tools.<br>Build Communities.</h1>
            <p>Access professional tools and equipment without the cost of ownership. Join the community-powered tool lending revolution.</p>
            <div class="hero-buttons">
                <a href="auth/register.php" class="primary-btn">Start Borrowing Free</a>
                <a href="auth/login.php" class="secondary-btn">Sign In</a>
            </div>
        </div>
        <div class="scroll-indicator">
            <div class="mouse"></div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number">500+</div>
                <div class="stat-label">Tools Available</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">1K+</div>
                <div class="stat-label">Happy Members</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">5K+</div>
                <div class="stat-label">Successful Rentals</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">4.8★</div>
                <div class="stat-label">Average Rating</div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="section-header">
            <h2>Why BorrowBox?</h2>
            <p>Everything you need for seamless tool sharing</p>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">🔍</div>
                <h3>Smart Search</h3>
                <p>Find the perfect tool instantly with intelligent search and advanced filters tailored to your project needs.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📅</div>
                <h3>Flexible Booking</h3>
                <p>Reserve tools on your schedule. Daily, weekly, or monthly rentals with real-time availability updates.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💰</div>
                <h3>Save Big</h3>
                <p>Access professional-grade equipment at a fraction of the purchase cost. Why buy when you can borrow?</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">⭐</div>
                <h3>Quality Assured</h3>
                <p>Every tool is verified and maintained. Read authentic reviews from community members.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🚀</div>
                <h3>Instant Approval</h3>
                <p>Lightning-fast approval process gets you working on your project without delays.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <h3>Secure Platform</h3>
                <p>Your data is protected. Track rentals, manage returns, and communicate safely all in one place.</p>
            </div>
        </div>
    </section>

    <!-- Tools Showcase Section -->
    <section class="tools-showcase" id="tools">
        <h2>Popular Tools Available</h2>
        <p>Browse our collection of professional-grade equipment</p>
        <div class="tools-grid">
            <div class="tool-card">
                <img src="https://images.unsplash.com/photo-1530124566582-a618bc2615dc?w=400" alt="Power Drill" class="tool-image">
                <div class="tool-name">Power Drill Set</div>
                <div class="tool-category">Power Tools</div>
                <div class="tool-price">₹50/day</div>
            </div>
            <div class="tool-card">
                <img src="https://images.unsplash.com/photo-1572981779307-38b8cabb2407?w=400" alt="Circular Saw" class="tool-image">
                <div class="tool-name">Circular Saw</div>
                <div class="tool-category">Cutting Tools</div>
                <div class="tool-price">₹75/day</div>
            </div>
            <div class="tool-card">
                <img src="https://images.unsplash.com/photo-1504148455328-c376907d081c?w=400" alt="Toolbox" class="tool-image">
                <div class="tool-name">Complete Toolbox</div>
                <div class="tool-category">Hand Tools</div>
                <div class="tool-price">₹40/day</div>
            </div>
            <div class="tool-card">
                <img src="https://images.unsplash.com/photo-1581092160562-40aa08e78837?w=400" alt="Impact Driver" class="tool-image">
                <div class="tool-name">Impact Driver</div>
                <div class="tool-category">Power Tools</div>
                <div class="tool-price">₹60/day</div>
            </div>
            <div class="tool-card">
                <img src="https://images.unsplash.com/photo-1581244277943-fe4a9c777189?w=400" alt="Angle Grinder" class="tool-image">
                <div class="tool-name">Angle Grinder</div>
                <div class="tool-category">Grinding Tools</div>
                <div class="tool-price">₹55/day</div>
            </div>
            <div class="tool-card">
                <img src="https://images.unsplash.com/photo-1588783948922-ac266ecce091?w=400" alt="Sander" class="tool-image">
                <div class="tool-name">Orbital Sander</div>
                <div class="tool-category">Finishing Tools</div>
                <div class="tool-price">₹45/day</div>
            </div>
            <div class="tool-card">
                <img src="https://images.unsplash.com/photo-1599029909331-8a11a9dbf66e?w=400" alt="Ladder" class="tool-image">
                <div class="tool-name">Extension Ladder</div>
                <div class="tool-category">Access Equipment</div>
                <div class="tool-price">₹35/day</div>
            </div>
            <div class="tool-card">
                <img src="https://images.unsplash.com/photo-1513828583688-c52646db42da?w=400" alt="Jigsaw" class="tool-image">
                <div class="tool-name">Jigsaw Pro</div>
                <div class="tool-category">Cutting Tools</div>
                <div class="tool-price">₹65/day</div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="cta-content">
            <h2>Ready to Get Started?</h2>
            <p>Join thousands of makers, builders, and DIY enthusiasts sharing tools and building stronger communities.</p>
            <div class="hero-buttons">
                <a href="auth/register.php" class="primary-btn" style="background: white; color: var(--primary);">Create Free Account</a>
                <a href="auth/login.php" class="secondary-btn" style="border-color: white;">Browse Tools</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <p>&copy; 2024 BorrowBox - Tool & Equipment Lending Library</p>
        <p>Building stronger communities through shared resources</p>
        <div class="footer-links">
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
            <a href="#">Contact Us</a>
        </div>
    </footer>

    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -100px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, index * 100);
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        document.querySelectorAll('.feature-card, .stat-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>