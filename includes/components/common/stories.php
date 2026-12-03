<?php
$defaultStory = [
    'quote' => "I didn't have much money to give. But I had a box of warm clothes my family no longer needed. Knowing exactly which community received them made all the difference.",
    'author_name' => 'Priya Sharma',
    'author_role' => 'KarmaSetu Contributor',
    'contributor_short' => 'Priya',
    'ngo_name' => 'Warmth India',
    'community_name' => 'Himachal',
    'image_url' => 'https://images.unsplash.com/photo-1559027615-cd4628902d4a?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80'
];

$stories = [];

if (isset($con) && $con) {
    try {
        $storyRes = mysqli_query($con, "SELECT id, quote, author_name, author_role, contributor_short, ngo_name, community_name, image_url FROM stories WHERE is_active = 1 ORDER BY id DESC");
        if ($storyRes) {
            while ($row = mysqli_fetch_assoc($storyRes)) {
                $stories[] = $row;
            }
            mysqli_free_result($storyRes);
        } else {
            $stories[] = $defaultStory;
        }
    } catch (Throwable $e) {
        $stories[] = $defaultStory;
    }
} else {
    $stories[] = $defaultStory;
}

if (empty($stories)) {
    return;
}

$totalStories = count($stories);
?>
<section class="py-24 bg-white" id="impact-stories-section">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-serif text-forest">Real people. Real contributions. Real impact.</h2>
        </div>

        <?php foreach ($stories as $idx => $story): ?>
            <div class="story-slide grid grid-cols-1 lg:grid-cols-12 gap-12 items-center<?= $idx === 0 ? '' : ' hidden' ?>" data-story-index="<?= $idx ?>">

                <!-- Large Image -->
                <div class="lg:col-span-7 relative">
                    <div class="aspect-[4/3] rounded-3xl overflow-hidden shadow-2xl relative">
                        <img src="<?= e($story['image_url']) ?>" alt="<?= e($story['author_name']) ?> - Real Impact Story" class="w-full h-full object-cover" />
                    </div>
                    <!-- Abstract elements -->
                    <div class="absolute -bottom-6 -right-6 w-32 h-32 bg-gold/10 rounded-full blur-2xl -z-10"></div>
                </div>

                <!-- Story Text -->
                <div class="lg:col-span-5 flex flex-col justify-center">
                    <svg class="w-12 h-12 text-gold/50 mb-6" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z" />
                    </svg>

                    <p class="text-2xl font-serif text-forest italic leading-relaxed mb-8">
                        "<?= e($story['quote']) ?>"
                    </p>

                    <div class="mb-10">
                        <p class="font-bold text-charcoal text-lg"><?= e($story['author_name']) ?></p>
                        <p class="text-charcoal-light text-sm"><?= e($story['author_role']) ?></p>
                    </div>

                    <!-- Simple Journey -->
                    <div class="flex items-center text-sm font-medium text-forest bg-ivory p-4 rounded-xl border border-gold/20">
                        <div class="flex-1 text-center">
                            <span class="block text-gold mb-1">Contributor</span>
                            <?= e($story['contributor_short']) ?>
                        </div>
                        <svg class="w-5 h-5 text-gold mx-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        <div class="flex-1 text-center border-l border-gold/20">
                            <span class="block text-gold mb-1">NGO</span>
                            <?= e($story['ngo_name']) ?>
                        </div>
                        <svg class="w-5 h-5 text-gold mx-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        <div class="flex-1 text-center border-l border-gold/20">
                            <span class="block text-gold mb-1">Community</span>
                            <?= e($story['community_name']) ?>
                        </div>
                    </div>
                </div>

            </div>
        <?php endforeach; ?>

        <?php if ($totalStories > 1): ?>
            <div class="mt-10 flex items-center justify-center gap-4">
                <button type="button" id="storyPrevBtn" class="px-4 py-2 rounded-full border border-charcoal/15 bg-ivory text-forest hover:bg-forest hover:text-white transition-colors text-sm font-medium cursor-pointer">
                    &larr; Prev
                </button>
                <div class="flex items-center gap-2" id="storyDots">
                    <?php for ($i = 0; $i < $totalStories; $i++): ?>
                        <button type="button"
                                class="story-dot rounded-full transition-colors cursor-pointer"
                                data-target-index="<?= $i ?>"
                                aria-label="Show story <?= $i + 1 ?>"
                                style="width: 10px; height: 10px; background-color: <?= $i === 0 ? '#173D29' : '#D6CFC0' ?>;"></button>
                    <?php endfor; ?>
                </div>
                <button type="button" id="storyNextBtn" class="px-4 py-2 rounded-full border border-charcoal/15 bg-ivory text-forest hover:bg-forest hover:text-white transition-colors text-sm font-medium cursor-pointer">
                    Next &rarr;
                </button>
            </div>

            <script>
            document.addEventListener('DOMContentLoaded', function () {
                var section = document.getElementById('impact-stories-section');
                if (!section) return;
                var slides = section.querySelectorAll('.story-slide');
                var dots = section.querySelectorAll('.story-dot');
                var prevBtn = document.getElementById('storyPrevBtn');
                var nextBtn = document.getElementById('storyNextBtn');
                if (slides.length <= 1) return;

                var current = 0;
                function showSlide(idx) {
                    current = (idx + slides.length) % slides.length;
                    for (var i = 0; i < slides.length; i++) {
                        if (i === current) {
                            slides[i].classList.remove('hidden');
                        } else {
                            slides[i].classList.add('hidden');
                        }
                    }
                    for (var j = 0; j < dots.length; j++) {
                        dots[j].style.backgroundColor = j === current ? '#173D29' : '#D6CFC0';
                    }
                }

                if (prevBtn) {
                    prevBtn.addEventListener('click', function () { showSlide(current - 1); });
                }
                if (nextBtn) {
                    nextBtn.addEventListener('click', function () { showSlide(current + 1); });
                }
                for (var k = 0; k < dots.length; k++) {
                    dots[k].addEventListener('click', function () {
                        var target = parseInt(this.getAttribute('data-target-index'), 10);
                        if (!isNaN(target)) showSlide(target);
                    });
                }
            });
            </script>
        <?php endif; ?>

    </div>
</section>


