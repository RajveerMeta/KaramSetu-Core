<?php
require_once __DIR__ . '/../Database/db_config.php';

$aboutInfo = [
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
    'about_story_image' => 'https://images.unsplash.com/photo-1469571486292-0ba58a3f068b?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80'
];

if (isset($con) && $con) {
    $aboutRes = mysqli_query($con, "SELECT setting_key, setting_value FROM site_settings WHERE setting_key LIKE 'about_%'");
    if ($aboutRes) {
        while ($row = mysqli_fetch_assoc($aboutRes)) {
            $aboutInfo[$row['setting_key']] = $row['setting_value'];
        }
        mysqli_free_result($aboutRes);
    }
}
?>
<!-- 01. HERO SECTION -->
    <section class="bg-[#F7F5EF] py-10 lg:py-16 relative overflow-hidden">
        <div class="max-w-[1280px] mx-auto px-5 md:px-8 lg:px-10 relative z-10">
            <div class="flex flex-col lg:flex-row items-center justify-between gap-12 lg:gap-16">
                <!-- Left Content -->
                <div class="w-full lg:w-[50%]">
                    <span class="inline-block text-[#C9A45C] font-bold tracking-widest uppercase text-[11px] md:text-[13px] mb-6">
                        <?= e($aboutInfo['about_hero_badge']) ?>
                    </span>
                    <h1 class="font-serif text-[#173D29] leading-[1.1] mb-6" style="font-size: clamp(48px, 5vw, 76px);">
                        <?= e($aboutInfo['about_hero_title']) ?>
                    </h1>
                    <p class="text-[16px] md:text-[18px] text-[#171714] font-sans leading-[1.7] mb-8 max-w-lg">
                        <?= e($aboutInfo['about_hero_subtitle']) ?>
                    </p>
                    <div class="w-16 h-[2px] bg-[#C9A45C] mb-8"></div>
                    <p class="text-[#234D35] font-serif italic text-[18px] md:text-[20px]">
                        <?= e($aboutInfo['about_hero_quote']) ?>
                    </p>
                </div>
                
                <!-- Right Image Composition -->
                <div class="w-full lg:w-[45%] relative mt-8 lg:mt-0 flex justify-center lg:justify-end">
                    <div class="relative w-full max-w-[400px] aspect-[4/3] lg:aspect-square">
                        <!-- Decorative Circle -->
                        <div class="absolute -top-8 -right-8 w-64 h-64 bg-[#C9A45C]/20 rounded-full blur-3xl -z-10"></div>
                        <div class="absolute -bottom-12 -left-12 w-48 h-48 bg-[#234D35]/15 rounded-full blur-2xl -z-10"></div>
                        
                        <!-- Main Image -->
                        <div class="absolute inset-0 rounded-[32px] overflow-hidden shadow-2xl z-10 border-[6px] border-white">
                            <img src="<?= e($aboutInfo['about_hero_image']) ?>" alt="Volunteers engaging in community food distribution" class="w-full h-full object-cover">
                        </div>
                        
                        <!-- Floating Impact Badge -->
                        <div class="absolute -bottom-6 -left-6 lg:bottom-12 lg:-left-12 bg-white px-5 py-3 rounded-2xl shadow-xl z-20 flex items-center gap-3 border border-[#E9E1D0]">
                            <div class="w-10 h-10 bg-[#E9E1D0] rounded-full flex items-center justify-center text-[#234D35]">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            </div>
                            <div>
                                <span class="block font-serif font-bold text-[#173D29] text-[16px] leading-tight">Impact</span>
                                <span class="block text-[11px] text-[#C9A45C] uppercase tracking-widest font-bold mt-0.5">MATTER</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 02. WHY KARMASETU EXISTS -->
    <section class="py-24 lg:py-[100px] bg-white">
        <div class="max-w-[1280px] mx-auto px-5 md:px-8 lg:px-10">
            <div class="flex flex-col lg:flex-row items-center gap-16 lg:gap-20">
                <!-- Left Image -->
                <div class="w-full lg:w-[45%]">
                    <div class="relative w-full aspect-[4/3] max-w-[400px] mx-auto overflow-hidden rounded-[80px_24px_80px_24px] shadow-xl border border-[#E9E1D0]">
                        <img src="<?= e($aboutInfo['about_story_image']) ?>" alt="People gathering to create community impact" class="w-full h-full object-cover">
                    </div>
                </div>
                
                <!-- Right Content -->
                <div class="w-full lg:w-[55%]">
                    <span class="inline-block text-[#C9A45C] font-bold tracking-widest uppercase text-[11px] md:text-[13px] mb-4"><?= e($aboutInfo['about_story_badge']) ?></span>
                    <h2 class="font-serif text-[#173D29] mb-4 leading-[1.1]" style="font-size: clamp(38px, 4vw, 58px);">
                        <?= e($aboutInfo['about_story_title']) ?>
                    </h2>
                    <h3 class="text-[20px] md:text-[24px] font-serif text-[#234D35] mb-8 italic">
                        <?= e($aboutInfo['about_story_subtitle']) ?>
                    </h3>
                    <p class="text-[16px] md:text-[18px] text-[#171714] font-sans leading-[1.7] mb-6">
                        <?= e($aboutInfo['about_story_p1']) ?>
                    </p>
                    <p class="text-[16px] md:text-[18px] text-[#171714] font-sans leading-[1.7] mb-10">
                        <?= e($aboutInfo['about_story_p2']) ?>
                    </p>
                    
                    <div class="flex items-center gap-4 bg-[#F7F5EF] p-5 rounded-2xl border border-[#E9E1D0] inline-flex">
                        <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center shadow-sm text-[#C9A45C] flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        </div>
                        <span class="font-serif text-[#173D29] text-[18px] font-medium italic">
                            Bridging intention and impact.
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 03. PURPOSE / IMPACT -->
    <section class="py-14 lg:py-[100px] bg-[#F7F5EF]">
        <div class="max-w-[1280px] mx-auto px-5 md:px-8 lg:px-10">
            <div class="text-center mb-16">
                <span class="inline-block text-[#C9A45C] font-bold tracking-widest uppercase text-[11px] md:text-[13px] mb-4">Purpose / Impact</span>
                <h2 class="font-serif text-[#173D29] leading-[1.1]" style="font-size: clamp(38px, 4vw, 58px);">
                    Every Contribution Matters.
                </h2>
            </div>
            
            <!-- Cards Grid: 3 columns on desktop -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-[24px] lg:gap-[28px]">
                
                <!-- Card 1: Give -->
                <div class="bg-white rounded-[24px] overflow-hidden shadow-sm hover:shadow-xl transition-shadow duration-300 border border-[#E9E1D0] flex flex-col h-[330px]">
                    <div class="h-[140px] w-full relative flex-shrink-0">
                        <img src="https://images.unsplash.com/photo-1593113646773-028c64a8f1b8?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Food and resource donation" class="w-full h-full object-cover">
                    </div>
                    <div class="relative px-8 pb-8 flex flex-col items-center text-center flex-grow">
                        <!-- Icon overlapping the image edge -->
                        <div class="w-14 h-14 rounded-full flex items-center justify-center shadow-md border-4 border-white -mt-7 mb-4 flex-shrink-0 relative z-10" style="background-color: #234D35;" > 
                            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" > <path d="M21 15.546c-.523 0-1.046.151-1.5.454a2.704 2.704 0 01-3 0 2.704 2.704 0 00-3 0 2.704 2.704 0 01-3 0 2.704 2.704 0 00-3 0 2.704 2.704 0 01-3 0 2.701 2.701 0 00-1.5-.454M9 6v2m3-2v2m3-2v2M9 3h.01M12 3h.01M15 3h.01M21 21v-7a2 2 0 00-2-2H5a2 2 0 00-2 2v7h18zm-3-9v-2a2 2 0 00-2-2H8a2 2 0 00-2 2v2h12z" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /> </svg> 
                        </div>
                        <h3 class="text-[24px] lg:text-[28px] font-serif text-[#173D29] mb-3">Give</h3>
                        <p class="text-[16px] text-[#171714] font-sans leading-[1.6]">
                            Donate money, food, clothes, and essential resources to support meaningful causes.
                        </p>
                    </div>
                </div>

                <!-- Card 2: Participate -->
                <div class="bg-white rounded-[24px] overflow-hidden shadow-sm hover:shadow-xl transition-shadow duration-300 border border-[#E9E1D0] flex flex-col h-[330px]">
                    <div class="h-[140px] w-full relative flex-shrink-0">
                        <img src="https://images.unsplash.com/photo-1559027615-cd4628902d4a?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Volunteers working together" class="w-full h-full object-cover">
                    </div>
                    <div class="relative px-8 pb-8 flex flex-col items-center text-center flex-grow">
                        <!-- Icon overlapping the image edge -->
                       <div class="w-14 h-14 rounded-full flex items-center justify-center shadow-md border-4 border-white -mt-7 mb-4 flex-shrink-0 relative z-10" style="background-color: #FFFFFF;" > 
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" > <path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" stroke="#173D29" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /> </svg>
                     </div>
                        <h3 class="text-[24px] lg:text-[28px] font-serif text-[#173D29] mb-3">Participate</h3>
                        <p class="text-[16px] text-[#171714] font-sans leading-[1.6]">
                            Volunteer, join fundraising events, support NGOs, and become part of community activities.
                        </p>
                    </div>
                </div>

                <!-- Card 3: Create Change -->
                <div class="bg-[#F7F5EF] rounded-[24px] overflow-hidden shadow-sm hover:shadow-xl transition-shadow duration-300 border border-[#C9A45C]/30 flex flex-col h-[330px]">
                    <div class="h-[140px] w-full relative flex-shrink-0">
                        <img src="https://images.unsplash.com/photo-1582213782179-e0d53f98f2ca?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Community gathering for positive change" class="w-full h-full object-cover">
                    </div>
                    <div class="relative px-8 pb-8 flex flex-col items-center text-center flex-grow">
                        <!-- Icon overlapping the image edge -->
                       <div class="w-14 h-14 rounded-full flex items-center justify-center shadow-md border-4 border-white -mt-7 mb-4 flex-shrink-0 relative z-10" style="background-color: #C9A45C;" > 
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" > <path d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /> </svg> 
                    </div>
                        <h3 class="text-[24px] lg:text-[28px] font-serif text-[#173D29] mb-3">Create Change</h3>
                        <p class="text-[16px] text-[#171714] font-sans leading-[1.6]">
                            Turn your contribution into meaningful impact and help communities move forward.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- 04. KARMASETU VALUES -->
    <section class="py-24 lg:py-[100px] bg-white">
        <div class="max-w-[1280px] mx-auto px-5 md:px-8 lg:px-10">
            <div class="bg-[#F7F5EF] rounded-[40px] border border-[#C9A45C]/40 px-8 py-16 lg:p-[80px] shadow-sm relative overflow-hidden">
                <!-- Decorative stars -->
                <svg class="absolute top-8 left-8 w-6 h-6 text-[#C9A45C]/50" fill="currentColor" viewBox="0 0 24 24"><path d="M12 0l2.5 8.5L23 11l-8.5 2.5L12 22l-2.5-8.5L1 11l8.5-2.5L12 0z"/></svg>
                <svg class="absolute bottom-8 right-8 w-8 h-8 text-[#C9A45C]/30" fill="currentColor" viewBox="0 0 24 24"><path d="M12 0l2.5 8.5L23 11l-8.5 2.5L12 22l-2.5-8.5L1 11l8.5-2.5L12 0z"/></svg>
                
                <div class="text-center mb-16 relative z-10">
                    <span class="inline-block text-[#C9A45C] font-bold tracking-widest uppercase text-[11px] md:text-[13px] mb-4">KarmaSetu Values</span>
                    <h2 class="font-serif text-[#173D29] leading-[1.1]" style="font-size: clamp(32px, 4vw, 48px);">
                        Simple. Transparent. Accessible. Meaningful.
                    </h2>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-8 relative z-10">
                    <div class="text-center lg:text-left">
                        <h3 class="text-[20px] lg:text-[24px] font-serif text-[#234D35] mb-3 pb-3 border-b border-[#C9A45C]/30 inline-block lg:block">SIMPLE</h3>
                        <p class="text-[16px] text-[#171714] font-sans leading-[1.6]">
                            Making meaningful contributions easy to understand and easy to make.
                        </p>
                    </div>
                    <div class="text-center lg:text-left">
                        <h3 class="text-[20px] lg:text-[24px] font-serif text-[#234D35] mb-3 pb-3 border-b border-[#C9A45C]/30 inline-block lg:block">TRANSPARENT</h3>
                        <p class="text-[16px] text-[#171714] font-sans leading-[1.6]">
                            Building trust through clear information and responsible processes.
                        </p>
                    </div>
                    <div class="text-center lg:text-left">
                        <h3 class="text-[20px] lg:text-[24px] font-serif text-[#234D35] mb-3 pb-3 border-b border-[#C9A45C]/30 inline-block lg:block">ACCESSIBLE</h3>
                        <p class="text-[16px] text-[#171714] font-sans leading-[1.6]">
                            Creating opportunities for everyone to participate in social impact.
                        </p>
                    </div>
                    <div class="text-center lg:text-left">
                        <h3 class="text-[20px] lg:text-[24px] font-serif text-[#234D35] mb-3 pb-3 border-b border-[#C9A45C]/30 inline-block lg:block">MEANINGFUL</h3>
                        <p class="text-[16px] text-[#171714] font-sans leading-[1.6]">
                            Ensuring every contribution has the potential to create real-world change.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 05. IMPACT STATISTICS -->
    <section class="py-20 lg:py-[90px] bg-white">
        <div class="max-w-[1280px] mx-auto px-5 md:px-8 lg:px-10">
            <div class="text-center mb-16">
                <span class="inline-block text-[#C9A45C] font-bold tracking-widest uppercase text-[11px] md:text-[13px] mb-4">Our Impact</span>
                <h2 class="font-serif text-[#173D29] leading-[1.1]" style="font-size: clamp(38px, 4vw, 58px);">
                    Together, We Can Make a Difference.
                </h2>
            </div>
            
            <?php
                $peopleCount = 0;
                $ngoCount = 0;
                $contributionTotal = 0;
                $eventCount = 0;

                if (isset($con) && $con) {
                    $safeScalar = static function (mysqli $db, string $sql, string $col = 'cnt') {
                        try {
                            $res = mysqli_query($db, $sql);
                            if ($res) {
                                $row = mysqli_fetch_assoc($res);
                                mysqli_free_result($res);
                                return $row[$col] ?? 0;
                            }
                        } catch (Throwable $e) {
                            return 0;
                        }
                        return 0;
                    };

                    $peopleCount = (int)$safeScalar($con, "SELECT COUNT(*) AS cnt FROM users WHERE status = 'active'");
                    $ngoCount = (int)$safeScalar($con, "SELECT COUNT(*) AS cnt FROM ngos WHERE verification_status = 'approved'");
                    $contributionTotal = (float)$safeScalar($con, "SELECT COALESCE(SUM(monetary_amount), 0) AS total FROM contributions WHERE payment_status = 'completed'", 'total');
                    $eventCount = (int)$safeScalar($con, "SELECT COUNT(*) AS cnt FROM events");
                }

                $formatCount = static function (int $n): string {
                    if ($n >= 1000) {
                        return number_format($n / 1000, 1) . 'K+';
                    }
                    return number_format($n);
                };

                $formatRupees = static function (float $amt): string {
                    if ($amt >= 100000) {
                        return '₹' . number_format($amt / 100000, 1) . 'L+';
                    }
                    if ($amt >= 1000) {
                        return '₹' . number_format($amt / 1000, 1) . 'K+';
                    }
                    return '₹' . number_format($amt);
                };

                $impactStats = [
                    ['value' => $formatCount($peopleCount), 'label' => 'People Connected'],
                    ['value' => $formatCount($ngoCount), 'label' => 'NGO Partners'],
                    ['value' => $formatRupees($contributionTotal), 'label' => 'Contributions Facilitated'],
                    ['value' => $formatCount($eventCount), 'label' => 'Community Events'],
                ];
            ?>
            
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-12 divide-x-0 lg:divide-x divide-[#E9E1D0]">
                <?php foreach($impactStats as $stat): ?>
                    <div class="text-center px-4">
                        <div class="text-[36px] md:text-[48px] font-serif text-[#234D35] mb-2 leading-none"><?= e($stat['value']) ?></div>
                        <div class="text-[#171714] font-bold tracking-wider uppercase text-[12px] md:text-[14px] font-sans"><?= e($stat['label']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 06. FINAL CTA -->
    <section class="py-10 lg:py-[40px] bg-[#173D29] relative overflow-hidden">
        <!-- Subtle decorative gold shape -->
        <div class="absolute top-0 right-0 w-96 h-96 bg-[#C9A45C]/10 rounded-full blur-3xl -z-0"></div>
        <div class="absolute bottom-0 left-0 w-64 h-64 bg-[#C9A45C]/10 rounded-full blur-2xl -z-0"></div>
        
        <div class="max-w-[1280px] mx-auto px-5 md:px-8 lg:px-10 relative z-10">
            <div class="text-center py-[30px] lg:py-[40px] px-6 lg:px-12 max-w-4xl mx-auto">
                <span class="inline-block text-[#C9A45C] font-bold tracking-widest uppercase text-[11px] md:text-[13px] mb-6">
                    Make a Difference
                </span>
                <h2 class="font-serif text-white mb-6 leading-[1.1]" style="font-size: clamp(38px, 4vw, 58px);">
                    Be Part of Something Meaningful.
                </h2>
                <p class="text-[16px] md:text-[18px] text-white/90 font-sans leading-[1.7] max-w-2xl mx-auto mb-10">
                    Whether you give, volunteer, participate, or simply spread the word &mdash; your contribution can help create a better tomorrow.
                </p>
                <div class="flex flex-col sm:flex-row justify-center items-center gap-5">
                    <a href="<?= baseUrl('?page=ngos') ?>" class="bg-[#F7F5EF] text-[#173D29] hover:bg-white px-8 py-3.5 rounded-full font-bold transition-all shadow-md text-[16px] md:text-[18px] w-full sm:w-auto min-w-[200px]">
                        Explore NGOs
                    </a>
                    <a href="<?= baseUrl('?page=events') ?>" class="bg-transparent border border-[#F7F5EF]/60 text-[#F7F5EF] hover:border-[#C9A45C] hover:text-[#C9A45C] px-8 py-3.5 rounded-full font-bold transition-all text-[16px] md:text-[18px] w-full sm:w-auto min-w-[200px]">
                        Explore Events
                    </a>
                </div>
            </div>
        </div>
    </section>
