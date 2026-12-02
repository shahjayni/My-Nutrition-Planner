<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<?php
$user = wp_get_current_user();
$initial = $user->exists() ? mb_substr( $user->display_name, 0, 1 ) : 'M';
?>

<div class="mcf-my-plan" data-mcf-my-plan>
    <header class="mcf-mp-topbar">
        <div>
            <p class="mcf-mp-eyebrow">My Central Fitness</p>
            <h1 data-title>Today</h1>
        </div>
        <button class="mcf-mp-member" type="button" aria-label="Open Me tab" data-tab-link="me"><?php echo esc_html( strtoupper( $initial ) ); ?></button>
    </header>

    <nav class="mcf-mp-nav" aria-label="My Plan">
        <a href="<?php echo esc_url( home_url( '/my-plan' ) ); ?>" data-tab="today" aria-current="page">Today</a>
        <a href="<?php echo esc_url( home_url( '/my-plan/plan' ) ); ?>" data-tab="plan">Plan</a>
        <a href="<?php echo esc_url( home_url( '/my-plan/shop' ) ); ?>" data-tab="shop">Shop</a>
        <a href="<?php echo esc_url( home_url( '/my-plan/learn' ) ); ?>" data-tab="learn">Learn</a>
        <a href="<?php echo esc_url( home_url( '/my-plan/me' ) ); ?>" data-tab="me">Me</a>
    </nav>

    <main class="mcf-mp-main">
        <section data-view="today">
            <div class="mcf-mp-hero">
                <p class="mcf-mp-eyebrow">Day 1 of 14 · Week 1</p>
                <h2>Let's start with today.</h2>
                <p>Your first session is ready. Take it at your pace and log each set as you go.</p>
            </div>

            <div class="mcf-mp-grid">
                <article class="mcf-mp-card mcf-mp-next">
                    <p class="mcf-mp-label">Next step</p>
                    <h3>Watch the welcome video</h3>
                    <p>Two minutes on how My Plan works and what to expect in your first fortnight.</p>
                    <button class="mcf-btn" type="button">Mark as done</button>
                </article>

                <article class="mcf-mp-card">
                    <p class="mcf-mp-label">Today's session</p>
                    <h3>Lower body</h3>
                    <p>45 minutes · 6 exercises · Must-do</p>
                    <a class="mcf-btn" href="/my-plan/session/1">Start session</a>
                </article>

                <article class="mcf-mp-card">
                    <p class="mcf-mp-label">Today's meals</p>
                    <h3>Four meals planned</h3>
                    <p>Your calorie and protein targets are ready. Open Plan to see the full day.</p>
                    <a class="mcf-btn mcf-btn-ghost" href="/my-plan/plan">View meals</a>
                </article>
            </div>
        </section>

        <section data-view="plan" hidden>
            <div class="mcf-mp-hero">
                <p class="mcf-mp-eyebrow">Foundation · Week 1 of 6</p>
                <h2>Your next 14 days</h2>
                <p>Training and meals in one view. Move a session only to a free day in the same week.</p>
            </div>
            <div class="mcf-mp-card">
                <p class="mcf-mp-label">Plan preview</p>
                <h3>Your plan will appear here</h3>
                <p>This module is ready to read from Jayni's existing quiz, target and meal-plan data.</p>
            </div>
        </section>

        <section data-view="shop" hidden>
            <div class="mcf-mp-hero">
                <p class="mcf-mp-eyebrow">Core and Plus</p>
                <h2>Shopping list</h2>
                <p>Grouped by aisle, with ticks saved per member and a share option.</p>
            </div>
            <div class="mcf-mp-card">
                <p class="mcf-mp-label">Week 1</p>
                <h3>Your list will appear here</h3>
                <p>Ingredients come from the existing recipe data in the nutrition plugin.</p>
            </div>
        </section>

        <section data-view="learn" hidden>
            <div class="mcf-mp-hero">
                <p class="mcf-mp-eyebrow">Learn</p>
                <h2>Watch and read</h2>
                <p>Technique videos for today's session and articles picked for your goal.</p>
            </div>
            <div class="mcf-mp-card">
                <p class="mcf-mp-label">This week</p>
                <h3>Your Learn picks will appear here</h3>
                <p>Links will open the existing Learn articles.</p>
            </div>
        </section>

        <section data-view="me" hidden>
            <div class="mcf-mp-hero">
                <p class="mcf-mp-eyebrow">Me</p>
                <h2>Your progress and settings</h2>
                <p>Targets, answers, reminders and private body measurements.</p>
            </div>
            <div class="mcf-mp-grid">
                <article class="mcf-mp-card">
                    <p class="mcf-mp-label">Your daily targets</p>
                    <h3>Calories and protein</h3>
                    <p>Your targets will be read from the existing nutrition engine.</p>
                </article>
                <article class="mcf-mp-card">
                    <p class="mcf-mp-label">Reminders</p>
                    <h3>Email reminders</h3>
                    <p>Choose a time and channel. Email is the launch channel.</p>
                </article>
                <article class="mcf-mp-card">
                    <p class="mcf-mp-label">Membership</p>
                    <h3>Billing and plan</h3>
                    <p>Subscription links will be added in the final phase.</p>
                </article>
            </div>
        </section>
    </main>

    <button class="mcf-mp-help" type="button">Need a hand?</button>
</div>
