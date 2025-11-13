<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - ACCLATAN</title>
    <link rel="stylesheet" href="/GitHub/ACCLATAN/css/Home.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            box-sizing: border-box;
            background-color: #f7f9fb;
            display: flex;
            flex-direction: column;
            position: relative;
        }
        .about-us-container {
            max-width: 95%; /* Set to maximum width */
            width: 95%;
            margin: 1.4rem auto;
            margin-bottom: 1.4rem;
            padding: 2.5rem 3rem; /* Slightly reduced horizontal padding */
            background: #fff;
            border-radius: 4px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.1);
            position: relative;
            z-index: 20;
            line-height: 1.5;
            color: #333;
            box-sizing: border-box;
        }
        .about-us-container h2 {
            font-size: 2rem;
            color: #132d49ff;
            margin: 0 0 20px 0;
            text-align: center;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
            width: 100%;
        }
        .about-us-container h3 {
            font-size: 1.5rem;
            color: #343a40;
            margin: 30px 0 15px 0;
            width: 100%;
        }
        .about-us-container p {
            font-size: 1rem;
            margin: 0 0 20px 0;
            width: 100%;
            text-align: left;
            line-height: 1.6;
        }
        
        @media (min-width: 768px) {
            .about-us-container {
                padding: 3rem 4rem; /* Reduced horizontal padding */
                margin: 1.4rem auto;
                margin-bottom: 1.4rem;
                max-width: 95%; /* Match the new max-width */
            }
            .about-us-container h2 {
                font-size: 2.2rem;
                color: #1b3d5bff;
                margin-bottom: 1.5rem;
            }
            .about-us-container h3 {
                font-size: 1.6rem;
            }
            .about-us-container p {
                font-size: 1.05rem;
            }
        }
        /* Responsive adjustments for smaller screens */
        @media (max-width: 767px) {
            .about-us-container {
                padding: 1.5rem 1.5rem; /* Adjust padding for smaller screens */
                margin: 1rem auto;
                width: 95%; /* Ensure it takes up most of the width */
            }
            .about-us-container h2 {
                font-size: 1.8rem;
                margin-bottom: 1rem;
            }
            .about-us-container h3 {
                font-size: 1.3rem;
                margin: 20px 0 10px 0;
            }
            .about-us-container p {
                font-size: 0.95rem;
                margin-bottom: 15px;
            }
        }
        @media (max-width: 480px) {
            .about-us-container {
                padding: 1rem 1rem;
            }
            .about-us-container h2 {
                color: #1b3d5bff;
            }
        }
    </style>
</head>
<body>
    <?php include 'navigation-bar.php'; ?>

    <div class="about-us-container">
        <h2>About ACCLATAN</h2>

        <section>
            <h3>Our Mission</h3>
            <p>
                Our mission is to provide seamless and accessible library services to the community of Pamantasan ng Lungsod ng Maynila. We are dedicated to fostering a love for learning and research by leveraging modern technology to manage and deliver information resources effectively.
            </p>
        </section>

        <section>
            <h3>Our Vision</h3>
            <p>
                To be a leading digital library management system that empowers students, faculty, and staff with instant access to a world of knowledge, supporting academic excellence and lifelong learning.
            </p>
        </section>

        <section>
            <h3>What We Do</h3>
            <p>
                ACCLATAN is a web-based e-library management system designed to streamline library operations. From cataloging and borrowing to managing user accounts and finances, our system provides a comprehensive solution for modern libraries. Our goal is to make information more accessible, management more efficient, and the library experience more engaging for everyone.
            </p>
        </section>

        <section>
            <h3>Our Team</h3>
            <p>
                Developed by a dedicated team of innovators passionate about education and technology, ACCLATAN is built with the user in mind. We are committed to continuous improvement and providing the best possible service to our library community.
            </p>
        </section>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>
