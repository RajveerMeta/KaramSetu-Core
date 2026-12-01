<?php
require_once __DIR__ . '/../Database/db_config.php';
require_once __DIR__ . '/../includes/mailer.php';

$contactErrors = [];
$contactSuccess = '';
$formData = [
    'name' => $_SESSION['user_name'] ?? '',
    'email' => $_SESSION['user_email'] ?? '',
    'phone' => '',
    'category' => 'general',
    'subject' => '',
    'message' => ''
];

$allowedCategories = [
    'general' => 'General Inquiry',
    'donation' => 'Donations & Causes',
    'ngo_partnership' => 'NGO Partnership',
    'volunteering' => 'Volunteering & Events',
    'technical' => 'Technical Support'
];

$contactInfo = [
    'contact_email' => 'support@karmasetu.org',
    'contact_email_note' => 'Typical reply within 24 hours',
    'contact_phone' => '+91 98765 43210',
    'contact_hours' => 'Mon – Sat, 9:30 AM – 6:30 PM IST',
    'contact_address' => "KarmaSetu Foundation\nAhmedabad, Gujarat, India"
];

if (isset($con) && $con) {
    $settingsRes = mysqli_query($con, "SELECT setting_key, setting_value FROM site_settings WHERE setting_key LIKE 'contact_%'");
    if ($settingsRes) {
        while ($row = mysqli_fetch_assoc($settingsRes)) {
            $contactInfo[$row['setting_key']] = $row['setting_value'];
        }
        mysqli_free_result($settingsRes);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    $formData['name'] = trim((string)($_POST['name'] ?? ''));
    $formData['email'] = trim((string)($_POST['email'] ?? ''));
    $formData['phone'] = trim((string)($_POST['phone'] ?? ''));
    $formData['category'] = trim((string)($_POST['category'] ?? 'general'));
    $formData['subject'] = trim((string)($_POST['subject'] ?? ''));
    $formData['message'] = trim((string)($_POST['message'] ?? ''));

    if ($formData['name'] === '' || mb_strlen($formData['name']) < 2) {
        $contactErrors['name'] = 'Please enter your full name (at least 2 characters).';
    }
    if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $contactErrors['email'] = 'Please enter a valid email address.';
    }
    if ($formData['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $formData['phone'])) {
        $contactErrors['phone'] = 'Please enter a valid phone number.';
    }
    if (!array_key_exists($formData['category'], $allowedCategories)) {
        $formData['category'] = 'general';
    }
    if ($formData['subject'] === '' || mb_strlen($formData['subject']) < 3) {
        $contactErrors['subject'] = 'Please enter a subject (at least 3 characters).';
    }
    if ($formData['message'] === '' || mb_strlen($formData['message']) < 10) {
        $contactErrors['message'] = 'Please enter a message (at least 10 characters).';
    }

    if (empty($contactErrors)) {
        if (!isset($con) || !$con) {
            $contactErrors['general'] = 'Database connection is unavailable. Please try again later.';
        } else {
            $stmt = mysqli_prepare(
                $con,
                "INSERT INTO contact_messages (name, email, phone, subject, category, message) VALUES (?, ?, ?, ?, ?, ?)"
            );
            if ($stmt) {
                $phoneParam = $formData['phone'] !== '' ? $formData['phone'] : null;
                mysqli_stmt_bind_param(
                    $stmt,
                    "ssssss",
                    $formData['name'],
                    $formData['email'],
                    $phoneParam,
                    $formData['subject'],
                    $formData['category'],
                    $formData['message']
                );
                if (mysqli_stmt_execute($stmt)) {
                    $contactSuccess = 'Thank you for reaching out! Your message has been received and our team will get back to you shortly.';

                    // Optional email notification if SMTP is configured in .env
                    $mailerCfg = readMailerEnv();
                    $adminNotifyEmail = trim((string)($mailerCfg['ADMIN_EMAIL'] ?? $mailerCfg['SMTP_FROM_EMAIL'] ?? $mailerCfg['SMTP_USERNAME'] ?? ''));
                    if ($adminNotifyEmail !== '' && filter_var($adminNotifyEmail, FILTER_VALIDATE_EMAIL)) {
                        $categoryLabel = $allowedCategories[$formData['category']];
                        $emailSubject = "[KarmaSetu Contact] {$formData['subject']}";
                        $emailBody = "
                            <h2>New Contact Form Submission</h2>
                            <p><strong>Name:</strong> " . htmlspecialchars($formData['name'], ENT_QUOTES, 'UTF-8') . "</p>
                            <p><strong>Email:</strong> " . htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8') . "</p>
                            <p><strong>Phone:</strong> " . htmlspecialchars($formData['phone'] ?: 'N/A', ENT_QUOTES, 'UTF-8') . "</p>
                            <p><strong>Category:</strong> " . htmlspecialchars($categoryLabel, ENT_QUOTES, 'UTF-8') . "</p>
                            <p><strong>Subject:</strong> " . htmlspecialchars($formData['subject'], ENT_QUOTES, 'UTF-8') . "</p>
                            <p><strong>Message:</strong><br>" . nl2br(htmlspecialchars($formData['message'], ENT_QUOTES, 'UTF-8')) . "</p>
                        ";
                        @sendEmail($adminNotifyEmail, $emailSubject, $emailBody);
                    }

                    // Reset form fields after successful submission
                    $formData = [
                        'name' => $_SESSION['user_name'] ?? '',
                        'email' => $_SESSION['user_email'] ?? '',
                        'phone' => '',
                        'category' => 'general',
                        'subject' => '',
                        'message' => ''
                    ];
                } else {
                    $contactErrors['general'] = 'Failed to save your message. Please try again.';
                }
                mysqli_stmt_close($stmt);
            } else {
                $contactErrors['general'] = 'Unable to process your request right now. Please try again.';
            }
        }
    }
}
?>

<!-- HERO SECTION -->
<section class="bg-[#F7F5EF] py-12 lg:py-20 relative overflow-hidden border-b border-[#E9E1D0]">
    <div class="max-w-[1280px] mx-auto px-5 md:px-8 lg:px-10 relative z-10">
        <div class="max-w-3xl">
            <span class="inline-block text-[#C9A45C] font-bold tracking-widest uppercase text-[11px] md:text-[13px] mb-4">
                Get In Touch
            </span>
            <h1 class="font-serif text-[#173D29] leading-[1.1] mb-6" style="font-size: clamp(42px, 5vw, 68px);">
                We'd Love to Hear From You.
            </h1>
            <p class="text-[16px] md:text-[18px] text-[#171714] font-sans leading-[1.7] max-w-2xl">
                Have questions about a cause, want to partner your NGO with KarmaSetu, or need help with a contribution? Reach out to our team and we'll respond as soon as possible.
            </p>
        </div>
    </div>
</section>

<!-- CONTACT CONTENT & FORM -->
<section class="py-16 lg:py-24 bg-white">
    <div class="max-w-[1280px] mx-auto px-5 md:px-8 lg:px-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-start">

            <!-- Left Column: Contact Info Cards -->
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-[#F7F5EF] p-8 rounded-3xl border border-[#E9E1D0]">
                    <span class="inline-block text-[#C9A45C] font-bold tracking-widest uppercase text-[11px] mb-2">Direct Channels</span>
                    <h2 class="font-serif text-2xl md:text-3xl text-[#173D29] mb-6">Connect With KarmaSetu</h2>

                    <div class="space-y-6">
                        <div class="flex items-start gap-4">
                            <div class="w-11 h-11 rounded-2xl bg-white border border-[#E9E1D0] flex items-center justify-center text-[#173D29] flex-shrink-0 shadow-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-serif font-bold text-[#173D29] text-base">Email Us</h3>
                                <p class="text-sm text-[#171714]/75 mt-0.5"><?= e($contactInfo['contact_email']) ?></p>
                                <p class="text-xs text-[#C9A45C] font-medium mt-1"><?= e($contactInfo['contact_email_note']) ?></p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div class="w-11 h-11 rounded-2xl bg-white border border-[#E9E1D0] flex items-center justify-center text-[#173D29] flex-shrink-0 shadow-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-serif font-bold text-[#173D29] text-base">Call Us</h3>
                                <p class="text-sm text-[#171714]/75 mt-0.5"><?= e($contactInfo['contact_phone']) ?></p>
                                <p class="text-xs text-[#171714]/60 mt-1"><?= e($contactInfo['contact_hours']) ?></p>
                            </div>
                        </div>

                        <div class="flex items-start gap-4">
                            <div class="w-11 h-11 rounded-2xl bg-white border border-[#E9E1D0] flex items-center justify-center text-[#173D29] flex-shrink-0 shadow-sm">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-serif font-bold text-[#173D29] text-base">Office</h3>
                                <p class="text-sm text-[#171714]/75 mt-0.5 leading-relaxed">
                                    <?= nl2br(e($contactInfo['contact_address'])) ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- NGO Partnership Callout -->
                <div class="bg-[#173D29] text-white p-8 rounded-3xl shadow-lg">
                    <span class="inline-block text-[#C9A45C] font-bold tracking-widest uppercase text-[11px] mb-2">For Organizations</span>
                    <h3 class="font-serif text-xl md:text-2xl mb-3">Are You an NGO?</h3>
                    <p class="text-sm text-white/80 leading-relaxed mb-6">
                        Partner with KarmaSetu to list your verified causes, organize volunteer events, and receive transparent contributions.
                    </p>
                    <a href="<?= baseUrl('auth/ngo-register.php') ?>" class="inline-flex items-center gap-2 bg-[#C9A45C] hover:bg-[#b89249] text-[#173D29] font-semibold text-sm px-5 py-2.5 rounded-full transition-colors">
                        Register Your NGO
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                    </a>
                </div>
            </div>

            <!-- Right Column: Contact Form -->
            <div class="lg:col-span-7">
                <div class="bg-[#F7F5EF] p-8 md:p-10 rounded-3xl border border-[#E9E1D0] shadow-sm">
                    <h2 class="font-serif text-2xl md:text-3xl text-[#173D29] mb-2">Send Us a Message</h2>
                    <p class="text-sm text-[#171714]/70 mb-8">Fill out the form below and we will get back to you as soon as possible.</p>

                    <?php if ($contactSuccess !== ''): ?>
                        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-start gap-3">
                            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span><?= e($contactSuccess) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($contactErrors['general'])): ?>
                        <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm">
                            <?= e($contactErrors['general']) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= baseUrl('?page=contact') ?>" class="space-y-5" novalidate>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="contact_name" class="block text-xs font-bold uppercase tracking-wider text-[#173D29] mb-2">Full Name *</label>
                                <input
                                    type="text"
                                    id="contact_name"
                                    name="name"
                                    required
                                    value="<?= e($formData['name']) ?>"
                                    placeholder="Your full name"
                                    class="w-full px-4 py-3 rounded-xl bg-white border <?= isset($contactErrors['name']) ? 'border-red-400' : 'border-[#E9E1D0]' ?> text-[#171714] text-sm focus:outline-none focus:border-[#173D29] transition-colors"
                                >
                                <?php if (isset($contactErrors['name'])): ?>
                                    <p class="text-xs text-red-600 mt-1.5"><?= e($contactErrors['name']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="contact_email" class="block text-xs font-bold uppercase tracking-wider text-[#173D29] mb-2">Email Address *</label>
                                <input
                                    type="email"
                                    id="contact_email"
                                    name="email"
                                    required
                                    value="<?= e($formData['email']) ?>"
                                    placeholder="you@example.com"
                                    class="w-full px-4 py-3 rounded-xl bg-white border <?= isset($contactErrors['email']) ? 'border-red-400' : 'border-[#E9E1D0]' ?> text-[#171714] text-sm focus:outline-none focus:border-[#173D29] transition-colors"
                                >
                                <?php if (isset($contactErrors['email'])): ?>
                                    <p class="text-xs text-red-600 mt-1.5"><?= e($contactErrors['email']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="contact_phone" class="block text-xs font-bold uppercase tracking-wider text-[#173D29] mb-2">Phone Number (Optional)</label>
                                <input
                                    type="tel"
                                    id="contact_phone"
                                    name="phone"
                                    value="<?= e($formData['phone']) ?>"
                                    placeholder="+91 98765 43210"
                                    class="w-full px-4 py-3 rounded-xl bg-white border <?= isset($contactErrors['phone']) ? 'border-red-400' : 'border-[#E9E1D0]' ?> text-[#171714] text-sm focus:outline-none focus:border-[#173D29] transition-colors"
                                >
                                <?php if (isset($contactErrors['phone'])): ?>
                                    <p class="text-xs text-red-600 mt-1.5"><?= e($contactErrors['phone']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div>
                                <label for="contact_category" class="block text-xs font-bold uppercase tracking-wider text-[#173D29] mb-2">Topic</label>
                                <select
                                    id="contact_category"
                                    name="category"
                                    class="w-full px-4 py-3 rounded-xl bg-white border border-[#E9E1D0] text-[#171714] text-sm focus:outline-none focus:border-[#173D29] transition-colors"
                                >
                                    <?php foreach ($allowedCategories as $key => $label): ?>
                                        <option value="<?= e($key) ?>" <?= $formData['category'] === $key ? 'selected' : '' ?>>
                                            <?= e($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="contact_subject" class="block text-xs font-bold uppercase tracking-wider text-[#173D29] mb-2">Subject *</label>
                            <input
                                type="text"
                                id="contact_subject"
                                name="subject"
                                required
                                value="<?= e($formData['subject']) ?>"
                                placeholder="How can we help you?"
                                class="w-full px-4 py-3 rounded-xl bg-white border <?= isset($contactErrors['subject']) ? 'border-red-400' : 'border-[#E9E1D0]' ?> text-[#171714] text-sm focus:outline-none focus:border-[#173D29] transition-colors"
                            >
                            <?php if (isset($contactErrors['subject'])): ?>
                                <p class="text-xs text-red-600 mt-1.5"><?= e($contactErrors['subject']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label for="contact_message" class="block text-xs font-bold uppercase tracking-wider text-[#173D29] mb-2">Message *</label>
                            <textarea
                                id="contact_message"
                                name="message"
                                rows="5"
                                required
                                placeholder="Write your message here..."
                                class="w-full px-4 py-3 rounded-xl bg-white border <?= isset($contactErrors['message']) ? 'border-red-400' : 'border-[#E9E1D0]' ?> text-[#171714] text-sm focus:outline-none focus:border-[#173D29] transition-colors resize-y"
                            ><?= e($formData['message']) ?></textarea>
                            <?php if (isset($contactErrors['message'])): ?>
                                <p class="text-xs text-red-600 mt-1.5"><?= e($contactErrors['message']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                name="contact_submit"
                                value="1"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#173D29] hover:bg-[#234D35] text-white font-medium text-sm px-8 py-3.5 rounded-full transition-all shadow-sm cursor-pointer"
                            >
                                Send Message
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>
