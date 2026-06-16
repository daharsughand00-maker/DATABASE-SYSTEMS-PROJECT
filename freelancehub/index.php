<?php
require_once __DIR__ . '/includes/db.php';

$jobsStmt = $pdo->query(
    "SELECT j.*, u.full_name AS client_name
     FROM jobs j
     JOIN users u ON j.client_id = u.user_id
     WHERE j.status = 'open'
     ORDER BY j.created_at DESC
     LIMIT 6"
);
$featuredJobs = $jobsStmt->fetchAll();

$topFreelancersStmt = $pdo->query('SELECT * FROM view_top_rated_freelancers LIMIT 6');
$topFreelancers = $topFreelancersStmt->fetchAll();

$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-inner">
        <div class="hero-content">
            <h1>Find Talent. Get Work Done.</h1>
            <p class="hero-tagline">FreelanceHub connects skilled freelancers with clients who need quality work — from web development to design and beyond.</p>
            <div class="hero-actions">
                <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary btn-lg">Post a Job</a>
                <a href="<?= e(base_url('register.php')) ?>" class="btn btn-outline btn-lg btn-light">Find Work</a>
            </div>
        </div>
        <div class="hero-visual">
            <div class="hero-card">
                <span class="hero-stat">500+</span>
                <span>Projects Completed</span>
            </div>
            <div class="hero-card">
                <span class="hero-stat">200+</span>
                <span>Active Freelancers</span>
            </div>
        </div>
    </div>
</section>

<section class="how-it-works">
    <div class="container">
        <h2 class="section-title">How It Works</h2>
        <div class="steps-grid">
            <div class="step-card">
                <div class="step-number">1</div>
                <h3>Create an Account</h3>
                <p>Sign up as a client to hire talent, or as a freelancer to find projects that match your skills.</p>
            </div>
            <div class="step-card">
                <div class="step-number">2</div>
                <h3>Post or Apply</h3>
                <p>Clients post job listings with budgets and deadlines. Freelancers browse and submit proposals with bids.</p>
            </div>
            <div class="step-card">
                <div class="step-number">3</div>
                <h3>Collaborate & Pay</h3>
                <p>Work together on projects, process payments when complete, and leave reviews to build your reputation.</p>
            </div>
        </div>
    </div>
</section>

<section class="featured-jobs">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Latest Open Jobs</h2>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'freelancer'): ?>
                <a href="<?= e(base_url('freelancer/browse_jobs.php')) ?>" class="btn btn-outline">View All</a>
            <?php endif; ?>
        </div>

        <?php if (empty($featuredJobs)): ?>
            <p class="text-muted">No open jobs at the moment. Check back soon!</p>
        <?php else: ?>
            <div class="jobs-grid">
                <?php foreach ($featuredJobs as $job): ?>
                    <div class="job-card">
                        <div class="job-card-header">
                            <span class="job-category"><?= e($job['category']) ?></span>
                            <span class="job-budget"><?= e(format_money((float) $job['budget'])) ?></span>
                        </div>
                        <h3><?= e($job['title']) ?></h3>
                        <p class="job-excerpt"><?= e(truncate($job['description'], 100)) ?></p>
                        <div class="job-card-meta">
                            <span>📅 <?= e(format_date($job['deadline'])) ?></span>
                            <span>👤 <?= e($job['client_name']) ?></span>
                        </div>
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'freelancer'): ?>
                            <a href="<?= e(base_url('freelancer/apply_job.php?job_id=' . $job['job_id'])) ?>" class="btn btn-primary btn-block">Apply Now</a>
                        <?php else: ?>
                            <a href="<?= e(base_url('register.php')) ?>" class="btn btn-outline btn-block">Sign Up to Apply</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="top-freelancers">
    <div class="container">
        <h2 class="section-title">Top Rated Freelancers</h2>

        <?php if (empty($topFreelancers)): ?>
            <p class="text-muted">No rated freelancers yet.</p>
        <?php else: ?>
            <div class="freelancers-grid">
                <?php foreach ($topFreelancers as $fl): ?>
                    <a href="<?= e(base_url('profile.php?user_id=' . $fl['freelancer_id'])) ?>" class="freelancer-card">
                        <div class="freelancer-avatar"><?= e(strtoupper(substr($fl['full_name'], 0, 1))) ?></div>
                        <h3><?= e($fl['full_name']) ?></h3>
                        <div class="freelancer-rating">
                            <span class="stars-display"><?= str_repeat('★', (int) round((float) $fl['average_rating'])) ?></span>
                            <span><?= e(number_format((float) $fl['average_rating'], 1)) ?></span>
                        </div>
                        <span class="text-muted"><?= (int) $fl['total_reviews'] ?> review<?= (int) $fl['total_reviews'] !== 1 ? 's' : '' ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="cta-section">
    <div class="container cta-inner">
        <h2>Ready to get started?</h2>
        <p>Join FreelanceHub today and connect with the perfect match for your next project.</p>
        <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary btn-lg">Create Free Account</a>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
