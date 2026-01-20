<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NCC - Certificate Services</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/static/css/index.css">
    <style>
        body {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }

        .landing-container {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 800px;
            width: 100%;
            text-align: center;
        }

        .logo-section {
            margin-bottom: 2rem;
        }

        .logo-section h1 {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin: 0;
        }

        .logo-section p {
            color: var(--text-medium);
            margin-top: 0.5rem;
            font-size: 1.1rem;
        }

        .choice-section {
            margin: 3rem 0;
        }

        .choice-section h2 {
            color: var(--text-dark);
            margin-bottom: 2rem;
            font-size: 1.8rem;
            border: none;
            padding: 0;
        }

        .choice-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .choice-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 2.5rem 2rem;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 3px solid transparent;
        }

        .choice-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
            border-color: var(--primary-color);
        }

        .choice-card.selected {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-hover-color) 100%);
            color: white;
            border-color: var(--primary-color);
        }

        .choice-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
        }

        .choice-card h3 {
            margin: 1rem 0 0.5rem 0;
            font-size: 1.5rem;
            color: inherit;
        }

        .choice-card p {
            margin: 0;
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .type-section {
            display: none;
            margin-top: 3rem;
        }

        .type-section.show {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .type-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .type-card {
            background: white;
            padding: 2rem 1.5rem;
            border-radius: 12px;
            border: 2px solid var(--border-color);
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
        }

        .type-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(54, 117, 136, 0.2);
            border-color: var(--primary-color);
        }

        .type-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .type-card h4 {
            margin: 0.5rem 0;
            color: var(--text-dark);
            font-size: 1.2rem;
        }

        .type-card p {
            margin: 0;
            color: var(--text-medium);
            font-size: 0.9rem;
        }

        .footer-links {
            margin-top: 3rem;
        }

        .footer-links a {
            color: var(--primary-color);
            text-decoration: none;
            margin: 0 1rem;
            font-weight: 500;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .landing-container {
                padding: 2rem;
            }

            .choice-grid {
                grid-template-columns: 1fr;
            }

            .type-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="landing-container">
        <div class="logo-section">
            <h1>NCC Digital Signature Services</h1>
            <p>Secure and reliable certificate management</p>
        </div>

        <div class="choice-section">
            <h2>What would you like to do?</h2>
            <div class="choice-grid">
                <div class="choice-card" onclick="selectChoice('new')">
                    <div class="choice-icon">📄</div>
                    <h3>New Certificate</h3>
                    <p>Apply for a new digital certificate</p>
                </div>
                <div class="choice-card"  onclick="selectChoice('renew')">
                    <div class="choice-icon">🔄</div>
                    <h3>Renew Certificate</h3>
                    <p>Renew your existing certificate</p>
                </div>
            </div>
        </div>

        <div class="type-section" id="newSection">
            <h2>Select Certificate Type</h2>
            <div class="type-grid">
                <a href="/login?type=individual" class="type-card">
                    <div class="type-icon">👤</div>
                    <h4>Individual</h4>
                    <p>For personal use and identification</p>
                </a>
                <a href="/login?type=institutional" class="type-card">
                    <div class="type-icon">🏢</div>
                    <h4>Institutional</h4>
                    <p>For organizations and businesses</p>
                </a>
            </div>
        </div>

        <div class="footer-links">
            <a href="/adminlogin">Admin Login</a>
        </div>
    </div>

    <script>
        let currentChoice = null;

        function selectChoice(choice) {
            currentChoice = choice;
            

            document.getElementById('newSection').classList.remove('show');
            

            if (choice === 'new') {
                document.getElementById('newSection').classList.add('show');
            } else if (choice === 'renew') {
                window.location.href = "/login?type=renew";

            }
        }
    </script>
</body>
</html>