
<?php

try {

    $con = mysqli_connect("localhost", "root", "");

    if (!$con) {
        throw new Exception("Connection failed: " . mysqli_connect_error());
    }

    $sql = "CREATE DATABASE IF NOT EXISTS karmasetu";

    if (mysqli_query($con, $sql)) {

        mysqli_select_db($con, "karmasetu");

    } else {
        throw new Exception("Database creation failed: " . mysqli_error($con));
    }

    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fullname VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        phone VARCHAR(15) NOT NULL,
        password VARCHAR(255) NOT NULL,
        date_of_birth DATE NULL,
        city VARCHAR(100) NULL,
        state VARCHAR(100) NULL,
        gender VARCHAR(20) NULL,
        address TEXT NULL,
        profile_photo VARCHAR(255) NULL,
        role ENUM('user', 'ngo', 'admin') NOT NULL DEFAULT 'user',
        status ENUM('active', 'inactive', 'pending', 'blocked')
            NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    if (!mysqli_query($con, $sql)) {
        throw new Exception("Table creation failed: " . mysqli_error($con));
    }

    $contactTableSql = "CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        email VARCHAR(150) NOT NULL,
        phone VARCHAR(20) NULL,
        subject VARCHAR(200) NOT NULL,
        category ENUM('general', 'donation', 'ngo_partnership', 'volunteering', 'technical') NOT NULL DEFAULT 'general',
        message TEXT NOT NULL,
        status ENUM('new', 'read', 'replied') NOT NULL DEFAULT 'new',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    if (!mysqli_query($con, $contactTableSql)) {
        throw new Exception("Contact table creation failed: " . mysqli_error($con));
    }

    $settingsTableSql = "CREATE TABLE IF NOT EXISTS site_settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";

    if (!mysqli_query($con, $settingsTableSql)) {
        throw new Exception("Settings table creation failed: " . mysqli_error($con));
    }

    $defaultSettings = [
        'contact_email' => 'support@karmasetu.org',
        'contact_email_note' => 'Typical reply within 24 hours',
        'contact_phone' => '+91 98765 43210',
        'contact_hours' => 'Mon – Sat, 9:30 AM – 6:30 PM IST',
        'contact_address' => "KarmaSetu Foundation\nAhmedabad, Gujarat, India",
        'about_hero_badge' => 'About KarmaSetu',
        'about_hero_title' => 'Turning Good Intentions Into Real Impact.',
        'about_hero_subtitle' => 'KarmaSetu connects people, communities, and NGOs to make meaningful contributions easier, more transparent, and more impactful.',
        'about_hero_quote' => 'Give with purpose. Participate with meaning. Create lasting change.',
        'about_story_badge' => 'Our Story',
        'about_story_title' => 'Why KarmaSetu Exists',
        'about_story_subtitle' => 'Making Kindness Easier to Turn Into Action.',
        'about_story_p1' => 'KarmaSetu was created to bridge the gap between people who want to help and organizations working every day to create meaningful change.',
        'about_story_p2' => 'From donating money, food, clothes, and essential resources to joining fundraising events and volunteering, KarmaSetu brings meaningful ways to contribute together in one accessible platform.',
        'about_hero_image' => 'https://images.unsplash.com/photo-1579621970588-a35d0e7ab9b6?w=600&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8MTR8fGNoYXJpdHl8ZW58MHx8MHx8fDA%3D',
        'about_story_image' => 'https://images.unsplash.com/photo-1469571486292-0ba58a3f068b?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80',
        'home_hero_title' => 'Every good intention',
        'home_hero_accent' => 'needs a bridge.',
        'home_hero_subtitle' => 'KarmaSetu connects people willing to help with causes, NGOs, and communities that need support.',
        'home_hero_image' => 'https://images.pexels.com/photos/6591154/pexels-photo-6591154.jpeg?auto=compress&cs=tinysrgb&w=1000',
        'site_logo' => '/KaramSetu-Core/uploads/Logo.png'
    ];

    $seedStmt = mysqli_prepare($con, "INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
    if ($seedStmt) {
        foreach ($defaultSettings as $sKey => $sVal) {
            mysqli_stmt_bind_param($seedStmt, "ss", $sKey, $sVal);
            mysqli_stmt_execute($seedStmt);
        }
        mysqli_stmt_close($seedStmt);
    }

    $storiesTableSql = "CREATE TABLE IF NOT EXISTS stories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        quote TEXT NOT NULL,
        author_name VARCHAR(120) NOT NULL,
        author_role VARCHAR(120) NOT NULL DEFAULT 'KarmaSetu Contributor',
        contributor_short VARCHAR(80) NOT NULL,
        ngo_name VARCHAR(120) NOT NULL,
        community_name VARCHAR(120) NOT NULL,
        image_url VARCHAR(500) NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    if (!mysqli_query($con, $storiesTableSql)) {
        throw new Exception("Stories table creation failed: " . mysqli_error($con));
    }

    $storiesSeededRes = mysqli_query($con, "SELECT setting_value FROM site_settings WHERE setting_key = 'stories_seeded' LIMIT 1");
    $storiesAlreadySeeded = ($storiesSeededRes && mysqli_num_rows($storiesSeededRes) > 0);
    if ($storiesSeededRes) {
        mysqli_free_result($storiesSeededRes);
    }

    if (!$storiesAlreadySeeded) {
        $storiesCountRes = mysqli_query($con, "SELECT COUNT(*) AS cnt FROM stories");
        $storiesCount = $storiesCountRes ? (int)(mysqli_fetch_assoc($storiesCountRes)['cnt'] ?? 0) : 0;
        if ($storiesCountRes) {
            mysqli_free_result($storiesCountRes);
        }
        if ($storiesCount === 0) {
            $storyStmt = mysqli_prepare($con, "INSERT INTO stories (quote, author_name, author_role, contributor_short, ngo_name, community_name, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($storyStmt) {
                $sQuote = "I didn't have much money to give. But I had a box of warm clothes my family no longer needed. Knowing exactly which community received them made all the difference.";
                $sAuthor = "Priya Sharma";
                $sRole = "KarmaSetu Contributor";
                $sShort = "Priya";
                $sNgo = "Warmth India";
                $sComm = "Himachal";
                $sImg = "https://images.unsplash.com/photo-1559027615-cd4628902d4a?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80";
                mysqli_stmt_bind_param($storyStmt, "sssssss", $sQuote, $sAuthor, $sRole, $sShort, $sNgo, $sComm, $sImg);
                mysqli_stmt_execute($storyStmt);
                mysqli_stmt_close($storyStmt);
            }
        }
        mysqli_query($con, "INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('stories_seeded', '1')");
    }

} catch (Exception $e) {

    echo $e->getMessage();

}

?>
