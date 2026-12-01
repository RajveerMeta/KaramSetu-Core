<?php
$story = [
    'quote' => "I didn't have much money to give. But I had a box of warm clothes my family no longer needed. Knowing exactly which community received them made all the difference.",
    'author_name' => 'Priya Sharma',
    'author_role' => 'KarmaSetu Contributor',
    'contributor_short' => 'Priya',
    'ngo_name' => 'Warmth India',
    'community_name' => 'Himachal',
    'image_url' => 'https://images.unsplash.com/photo-1559027615-cd4628902d4a?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80'
];

if (isset($con) && $con) {
    try {
        $storyRes = mysqli_query($con, "SELECT quote, author_name, author_role, contributor_short, ngo_name, community_name, image_url FROM stories WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
        if ($storyRes && ($row = mysqli_fetch_assoc($storyRes))) {
            $story = $row;
            mysqli_free_result($storyRes);
        }
    } catch (Throwable $e) {
        // Fallback to default story
    }
}
?>
<section class="py-24 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="text-center mb-16">
            <h2 class="text-4xl md:text-5xl font-serif text-forest">Real people. Real contributions. Real impact.</h2>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            
            <!-- Large Image -->
            <div class="lg:col-span-7 relative">
                <div class="aspect-[4/3] rounded-3xl overflow-hidden shadow-2xl relative">
                    <img src="<?= e($story['image_url']) ?>" alt="Real Impact Story" class="w-full h-full object-cover" />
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
    </div>
</section>


